# Quirka System Flowcharts

This document maps the current implementation of Quirka across storefront browsing, checkout & Printlet fulfillment integration, order lifecycle reconciliation, dynamic pricing, and the artist/platform escrow wallet ledger.

---

## 1. End-to-End System Architecture

```mermaid
flowchart TD
    %% Actors
    Customer["Customer (Browser)"]
    Artist["Artist (Auth User)"]
    Admin["Admin (Auth + EnsureUserIsAdmin)"]
    Printlet["Printlet Fulfillment API v1"]
    Cron["Scheduler / CLI"]

    %% Storefront & Auth
    Customer -->|"GET / , /products/{slug}"| ShopCtrl["ShopController"]
    Customer -->|"POST/PATCH/DELETE /cart/*"| CartCtrl["CartController (Session Cart)"]
    Customer -->|"GET/POST /checkout, /order-now"| CheckoutCtrl["CheckoutController / OrderNowController -> CheckoutFlow -> PlaceOrder"]

    %% Artist & Admin Interfaces
    Artist -->|"/artist/pricing , /artist/wallet"| ArtistLW["Livewire: PricingSettings & WalletDashboard"]
    Admin -->|"/products , /orders , /roles , /pricing-limits , /wallets , /revenue-report"| AdminPanel["Admin Controllers & Livewire Components"]

    %% Checkout -> Printlet
    CheckoutCtrl -->|"1. POST /quotes & POST /orders"| PrintletSvc["PrintletApiService"]
    PrintletSvc <-->|"HTTP + Idempotency-Key"| Printlet
    CheckoutCtrl -->|"2. Create Order & Frozen OrderItem Snapshot"| DB[("Database: Orders, Products, Variants, Wallets")]

    %% Fulfillment Reconciliation
    Printlet -->|"POST /webhooks/printlet (HMAC-SHA256)"| WebhookCtrl["WebhookController"]
    Cron -->|"printlet:sync-events"| SyncEvents["SyncPrintletEvents"]
    Cron -->|"printlet:sync-poster-catalog"| SyncCatalog["SyncPrintletPosterCatalog"]
    SyncEvents -->|"GET /events"| PrintletSvc
    SyncCatalog -->|"GET /catalog/*"| PrintletSvc

    %% State & Side Effects
    WebhookCtrl -->|"Update Order status"| DB
    SyncEvents -->|"Reconcile Order status"| DB
    AdminPanel -->|"verify-cod / verify-instapay / updateStatus"| DB
    AdminPanel -->|"POST /orders/{id}/cod-verification"| PrintletSvc

    %% Observers & Services
    DB -->|"Model Events"| OrderObs["OrderObserver"]
    OrderObs -->|"Queue OrderStatusUpdated"| Mail["Mail Queue"]
    OrderObs -->|"Delivered / Cancelled"| WalletSvc["WalletService"]
    WalletSvc -->|"Escrow Hold / Cancel / Payout / Remittance"| DB

    DB -->|"Pricing Changes"| PricingObs["Product / ArtistProfile / PricingSetting Observers"]
    PricingObs -->|"Dispatch Reprice Jobs"| Repricer["RepriceProductVariants + PricingCalculator"]
    SyncCatalog --> Repricer
    Repricer -->|"Update Variant prices"| DB
```

---

## 2. Order, Payment & Fulfillment Lifecycle

```mermaid
flowchart TD
    Start(["Customer browses Shop"]) --> Entry{"Add to bag or Order now?"}
    Entry -- "Add to bag" --> AuthCheck{"Signed in?"}
    AuthCheck -- No --> Login["Email -> 6-digit emailed code (routes/auth.php, EmailLogin)"]
    Login --> Checkout
    AuthCheck -- Yes --> Checkout["POST /checkout (CheckoutController@store)"]
    Entry -- "Order now" --> OrderNow["POST /order-now (OrderNowController)\nguests also enter name + email; guests pay COD only"]

    Checkout --> Flow{"CheckoutFlow::begin\nCOD from a phone the customer\nhas not verified?"}
    OrderNow --> Flow
    Flow -- Yes --> WaCode["WhatsApp code (PhoneVerification -> Meta Cloud API)\nGET/POST /checkout/verify-phone"]
    WaCode -->|"code ok; guest: create User + Customer, sign in"| SaveDB
    Flow -- No --> SaveDB["PlaceOrder: Order + OrderItems (frozen snapshot)\ncart cleared (cart checkout only)"]

    SaveDB --> CreatedEvt["OrderObserver::created -> queue 'confirmed' email\n(+ one-time sign-in link for never-signed-in accounts)"]
    SaveDB --> MethodBranch{"Payment Method?"}

    %% Payment branches
    MethodBranch -- "cod" --> CodPending["status: pending_verification\npayment_status: unpaid\nSubmitOrderToPrintletJob (quote -> order)"]
    CodPending -->|"phone verified by WhatsApp: VerifyCodOrderJob"| VerifyCod["CodVerifier: setCodVerification\nstatus: processing, payment_status: verified"]
    CodPending -->|"legacy / unverified phone: Admin POST /admin/orders/{order}/verify-cod"| VerifyCod

    MethodBranch -- "instapay" --> InstaPending["status: pending_payment\npayment_status: unpaid"]
    InstaPending -->|"Customer submits reference\nPOST /order/{order}/instapay-reference"| InstaRef["Saved payment_reference"]
    InstaRef -->|"Admin: POST /admin/orders/{order}/verify-instapay"| VerifyInsta["status: processing\npayment_status: paid"]

    MethodBranch -- "prepaid" --> PrepaidPaid["status: processing / pending\npayment_status: paid"]

    %% Status updates & sync
    VerifyCod --> SyncChannel["Status Updates via:\n1. WebhookController (POST /webhooks/printlet)\n2. SyncPrintletEvents (GET /events)\n3. Admin OrderController@updateStatus"]
    VerifyInsta --> SyncChannel
    PrepaidPaid --> SyncChannel

    SyncChannel -->|"payment_status = paid/verified"| MailPaid["OrderObserver -> Queue 'payment_verified' email"]
    SyncChannel -->|"status = shipped"| MailShipped["OrderObserver -> Queue 'shipped' email"]
    SyncChannel -->|"status = delivered / completed"| Delivered["OrderObserver -> Queue 'delivered' email\n+ WalletService::holdOrderEarnings"]
    SyncChannel -->|"status = cancelled"| Cancelled["OrderObserver -> WalletService::cancelOrderEscrow"]
    SyncChannel -->|"order.payment_required"| OnHold["status: on_hold"]
```

---

## 3. Dynamic Pricing & Escrow Wallet Flow

```mermaid
flowchart LR
    %% Pricing Pipeline
    subgraph Pricing["Dynamic Pricing Pipeline"]
        direction TB
        Trigger1["printlet:sync-poster-catalog\n(Variants & print_cost)"] --> Reprice["RepriceProductVariants::reprice"]
        Trigger2["Admin ProductController@store\n(Default poster variants)"] --> Reprice
        Trigger3["Observers: ProductPricing / ArtistProfile / PricingSetting\n-> RepriceProductJob / RepriceAllProductsJob"] --> Reprice
        Reprice --> Calc["PricingCalculator::calculate (integer piastres)\nInterpolates artist profit + platform % + fixed fee + rounding step"]
        Calc --> UpdateVar["Updates Variant.price"]
    end

    %% Checkout Snapshot
    UpdateVar -->|"Frozen at Checkout"| Snapshot["OrderItem Snapshot:\nunit_price, print_cost,\nartist_profit, platform_cut,\nplatform_fixed_fee"]

    %% Wallet & Escrow
    subgraph Escrow["Wallet Micro-Ledger & Payouts"]
        direction TB
        Snapshot -->|"On Order Delivered / Completed"| Hold["WalletService::holdOrderEarnings"]
        Hold -->|"artist_profit * qty"| ArtistPending["Artist Wallet: +pending_balance\n(order_escrow_hold, held payout_holding_days)"]
        Hold -->|"(platform_cut + fixed_fee) * qty"| PlatformBal["Platform Wallet: +balance\n(platform_fee_collected)"]

        ArtistPending -->|"If Order Cancelled"| CancelEscrow["WalletService::cancelOrderEscrow\n(-pending_balance, order_escrow_cancel)"]
        ArtistPending -->|"After hold_until passes\nAdmin: WalletManager"| ManualPayout["WalletService::recordManualArtistPayout\n(-pending_balance, +total_paid_out,\nmanual_artist_payout)"]
        AdminRemit["Printlet COD Settlement\nAdmin: WalletManager"] --> Remittance["WalletService::recordPrintletRemittance\n(PrintletRemittance record)"]
    end
```

---

## 4. Key Source Files

| Area | Files |
| --- | --- |
| **Routing & Bootstrap** | `routes/web.php`, `routes/auth.php`, `app/Providers/AppServiceProvider.php` |
| **Storefront, Cart & Checkout** | `app/Http/Controllers/ShopController.php`, `app/Http/Controllers/CartController.php`, `app/Http/Controllers/CheckoutController.php` |
| **Printlet Integration & Sync** | `app/Services/PrintletApiService.php`, `app/Http/Controllers/WebhookController.php`, `app/Console/Commands/SyncPrintletEvents.php`, `app/Console/Commands/SyncPrintletPosterCatalog.php` |
| **Orders & Admin Verification** | `app/Models/Order.php`, `app/Observers/OrderObserver.php`, `app/Http/Controllers/AdminOrderController.php`, `app/Http/Controllers/Admin/OrderController.php`, `app/Enums/OrderStatus.php`, `app/Enums/PrintletStatus.php` |
| **Dynamic Pricing** | `app/Services/Pricing/PricingCalculator.php`, `app/Services/Pricing/RepriceProductVariants.php`, `app/Observers/ProductPricingObserver.php`, `app/Observers/ArtistPricingProfileObserver.php`, `app/Observers/PricingSettingObserver.php` |
| **Wallets & Reporting** | `app/Services/WalletService.php`, `app/Livewire/Admin/WalletManager.php`, `app/Livewire/Artist/WalletDashboard.php`, `app/Http/Controllers/Admin/RevenueReportController.php` |
