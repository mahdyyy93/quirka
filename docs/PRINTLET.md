# Printlet integration (API Integration v1)

- Integration guide: https://printleteg.com/developers/api-integration
- OpenAPI 3.1 contract: https://printleteg.com/api/developer-docs/api-integration/openapi
- Interactive reference: https://printleteg.com/developers/api-integration/reference
- Credentials: https://printleteg.com/dashboard/settings/integrations/api
- API base URL: `https://printleteg.com/api/integrations/v1`

Unspecified behaviour is tracked in [PRINTLET-OPEN-ITEMS.md](PRINTLET-OPEN-ITEMS.md).

## Environment (server-side only)

| Variable | Purpose |
|---|---|
| `PRINTLET_API_BASE_URL` | Defaults to the URL above. |
| `PRINTLET_API_KEY` | `prnt_test_…` or `prnt_live_…`. No default; unset means the integration is off. Never commit or log it. |
| `PRINTLET_WEBHOOK_SECRET` | HMAC secret for webhooks; with no secret the receiver answers 503. |
| `PRINTLET_ALLOW_LIVE` | Must be `true` before a `prnt_live_` key is used. |
| `PRINTLET_COUNTRY_CODE` | Market to sell into (default `EG`). |
| `PRINTLET_REQUIRE_READY_ARTWORK` | When `true`, a design is sellable only after Printlet validated its artwork. |
| `PRINTLET_WEBHOOK_SIGNATURE_HEADER` / `_TIMESTAMP_HEADER` / `_TOLERANCE` | Override the documented `Printlet-Signature`, `Printlet-Timestamp` and 300 s tolerance (normally unset). |

The key selects the environment (test or live). Every response carrying `environment` must match the key's
environment or the call fails, and tests never reach the network (`Http::preventStrayRequests()`).

## Where each operation lives

| operationId | Used by |
|---|---|
| `listCatalogCountries`, `listCatalogProducts`, `getCatalogProduct`, `listCatalogShippingMethods` | `Services\Printlet\Catalog\CatalogSync` (`printlet:sync-catalog`) |
| `listCatalogChanges` | `CatalogSync::changes()` (`printlet:sync-catalog --changes`) |
| `createArtworkUploadIntent`, `completeArtworkUploadIntent`, `getArtwork` | `Jobs\Printlet\UploadDesignArtworkJob`, `PollArtworkJob` |
| `createArtwork` | not used (direct upload is used instead) |
| `createPreview`, `getPreview` | `GenerateListingPreviewJob`, `RefreshListingPreviewJob` |
| `createQuote`, `createOrder` | `SubmitOrderToPrintletJob` |
| `setCodVerification` | `AdminOrderController::verifyCod` |
| `createOrderPaymentSession` | `Services\Printlet\Orders\FulfillmentPayment` (wallet only) |
| `cancelOrder` | `AdminOrderController::cancel` |
| `getOrder` | `ProcessPrintletEventJob`, `PrintletOrderStatusMapper` |
| `listEvents` | `printlet:sync-events` |
| `getWalletBalances`, `getQuote`, `listOrders`, `amendOrder`, `createSandboxSimulation` | implemented on the client, not yet called by the app |

All of these go through `Contracts\PrintletClient` (`HttpPrintletClient`). Every POST gets an `Idempotency-Key`
stored in `printlet_operations`; a retry of the same operation with the same payload reuses it.

## Flow

1. Admin runs `php artisan printlet:sync-catalog`, enables products in **Catalog**, sets costs in **Listing costs**.
2. Artist uploads a design, adds products, submits it. The original is uploaded to Printlet and validated
   asynchronously; an admin approves the design; previews are generated.
3. Checkout saves a local order. COD orders are quoted and ordered immediately; Instapay orders after an admin
   verifies the transfer. A quote above the price snapshot puts the order on hold for review.
4. Printlet is paid from the wallet (manually, or automatically per **Fulfillment** settings). Card payment is
   done in the Printlet dashboard.
5. Status comes back through `/webhooks/printlet` and `printlet:sync-events` (scheduled hourly as a backup; run
   `php artisan schedule:run` from cron and keep a queue worker running).

## Tests

```bash
php artisan test tests/Feature/Printlet            # client, catalog, artwork, submission, events, previews
composer test                                       # pint + phpstan + full suite
```

## Going live

1. Run the whole flow against a `prnt_test_` installation, using the sandbox simulations
   (`order.in_production` … `order.delivered`) and `printlet:sync-events`; confirm orders reach `delivered`.
2. Check `PRINTLET-OPEN-ITEMS.md` for anything still open that affects production.
3. Create a live installation and key in the dashboard; put it in the server environment only.
4. In the dashboard (Settings → Integrations → API): set the webhook endpoint to `https://<host>/webhooks/printlet`,
   copy the secret (it is shown once) and send a test event. Leave **Wallet auto-fulfillment** off: Quirka decides
   when to pay through its own **Fulfillment** settings, after the margin guard and COD verification. Turning both on
   would make Printlet commit orders Quirka has not yet approved.
5. Set `PRINTLET_ALLOW_LIVE=true`, replace `PRINTLET_API_KEY` and `PRINTLET_WEBHOOK_SECRET`, clear the config cache.
6. Run `printlet:sync-catalog` against live, re-check enabled products, costs and the webhook endpoint.
7. Place one real low-value COD order and follow it end to end before opening the store.
8. Optionally set `PRINTLET_REQUIRE_READY_ARTWORK=true` so designs are only sold once Printlet validated them.

Test and live data are isolated by key; a test key can never create live fulfillment.
