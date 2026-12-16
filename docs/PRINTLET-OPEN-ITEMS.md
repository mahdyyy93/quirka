# Printlet integration: open items

Everything the Printlet contract (OpenAPI 1.0.0-rc.1 and the integration guide) leaves unspecified, with
what the code assumes today and the one place to change when Printlet answers. Delete an item once it is
resolved and its code is confirmed.

## Waiting on Printlet

### 1. Webhook signing and delivery
- **Missing:** signature and timestamp header names, timestamp format, exact signed string, algorithm,
  encoding (hex/base64, `sha256=` prefix), secret-rotation behaviour; how to register the endpoint and
  choose events; retry schedule.
- **Assumed:** `X-Printlet-Signature` and `X-Printlet-Timestamp` headers; unix-seconds (or ISO-8601) timestamp;
  hex `HMAC-SHA256("{timestamp}.{raw_body}", PRINTLET_WEBHOOK_SECRET)`; five-minute tolerance; timestamp required.
- **Change in:** `app/Services/Printlet/Events/WebhookVerifier.php` (signed string, encoding) and
  `config/services.php` → `printlet.webhook` (header names via `PRINTLET_WEBHOOK_SIGNATURE_HEADER`,
  `PRINTLET_WEBHOOK_TIMESTAMP_HEADER`, `PRINTLET_WEBHOOK_TOLERANCE`). Tests: `WebhookAndEventsTest`.
- **Until then:** polling `printlet:sync-events` (every minute) is the reliable channel; the webhook is a fast path.

### 2. Event types and resource shape
- **Missing:** the list of `Event.type` values and the `resource` object for each.
- **Assumed:** the resource family is the part of `type` before the first dot (`order`, `artwork`, `preview`,
  `catalog`); `resource.id` is the Printlet id. The processor ignores the payload's state and refetches with
  `getOrder` / `getArtwork` / a preview refresh, so only the family and id matter. Unknown types are stored and ignored.
- **Change in:** `PrintletEvent::kind()` / `resourceId()` and `ProcessPrintletEventJob`.

### 3. Rate limits
- **Missing:** limits per key, response headers, recommended backoff.
- **Assumed:** a 429 or `error.retryable=true` is retried by the queue, honouring `Retry-After`, otherwise
  15 s doubling to 10 min. No client-side throttling.
- **Change in:** `HttpPrintletClient::exceptionFrom()`, `Jobs\Printlet\InteractsWithPrintlet`; add a
  `RateLimited` job middleware once limits are known.

### 4. Catalog prices and cost probes
- **Missing:** whether product/variant base cost can be read without a quote; whether throw-away probe quotes
  are acceptable and at what volume.
- **Today:** print cost per listing variant is entered by an admin (`Livewire/Admin/ListingCosts`,
  `cost_source=manual`); the order-time margin guard in `SubmitOrderToPrintletJob` protects against underpricing.
- **Planned if probes are allowed:** `ProbeListingCostJob` → `createQuote` once per listing variant with a reference
  recipient, `print_cost = total − shipping`, `cost_source=quote_probe`, rate-limited, re-run when a catalog
  revision changes. Manual cost stays as an override.

### 5. Error codes
- **Missing:** the set of `error.code` values.
- **Assumed:** only `retryable`, status and `code` (logged, never branched on). An expired quote is avoided by
  creating the quote and the order back to back in one job.
- **Change in:** `SubmitOrderToPrintletJob` (add re-quote on an "expired quote" code), `InteractsWithPrintlet`.

### 6. Order line items and tracking
- **Missing:** line items, tracking numbers and carriers are not in the `Order` schema or documented events.
- **Today:** only status, payment status and `resource_version` are stored; customers see no tracking.
- **Change in:** `PrintletOrderStatusMapper`, `orders` table, customer order views.

### 7. Automatic wallet fulfillment settings
- **Missing:** where Printlet configures the separate prepaid/COD auto-wallet settings and how they interact with
  `createOrderPaymentSession`.
- **Assumed:** our own `fulfillment_settings` (`Livewire/Admin/FulfillmentSettings`), both off by default.
  Prepaid: pay from the wallet right after submission. COD: pay only after COD verification. An unverified COD order
  is never committed.
- **Change in:** `SubmitOrderToPrintletJob`, `AdminOrderController::verifyCod`, `FulfillmentSetting`.

### 8. Variant labels
- **Missing:** a human-readable option (size, colour) beyond `sku`.
- **Today:** the sync labels new variants with the sku (or id) and keeps admin edits (`CatalogManager`).

### 9. Catalog change entity types
- **Missing:** the `entity_type` values from `listCatalogChanges`.
- **Assumed:** a type containing `product` (not `variant`) refetches that product; anything else triggers a full
  resync. Change in `CatalogSync::changes()`.

## Our side, not yet built
- Lazy preview generation for non-default variants (only the first variant of each listing is generated when a
  design is approved or its artwork becomes ready).
- Orders admin page buttons for "Pay Printlet from wallet" and "Cancel" (the endpoints exist:
  `orders.pay-fulfillment`, `orders.cancel`).
- Re-uploading artwork after Printlet rejects it (the artist currently has to upload a new design).
- A visible `submission_error` / on-hold reason on the orders page.
- The acceptance run against a `prnt_test_` installation and the test → live switch (see `docs/PRINTLET.md`).

## Message to send Printlet
> Hi Printlet team, we're integrating API Integration v1 (OpenAPI 1.0.0-rc.1). The contract and guide don't
> specify a few things we need for production. Could you confirm:
> 1. **Webhook signing:** header names for the signature and timestamp, timestamp format, the exact signed string
>    (e.g. `"{timestamp}.{raw_body}"`), algorithm, signature encoding, and rotation behaviour.
> 2. **Webhook registration:** how to register or change the endpoint and subscribe to events, and the retry schedule.
> 3. **Event types:** the full list of `Event.type` values and the `resource` shape for each.
> 4. **Rate limits:** limits per key, response status/headers, recommended backoff.
> 5. **Pricing:** can variant/print-area base costs be read without a quote? If not, may we create probe quotes
>    (never ordered) to price the catalog, and how many per minute?
> 6. **Error codes:** the `error.code` values we should handle (especially an expired quote).
> 7. **Orders:** will line items, tracking numbers and carriers be added to `Order` or to events?
> 8. **Automatic wallet fulfillment:** where the card/prepaid and COD settings live and how they interact with
>    `createOrderPaymentSession`.
> 9. **Variants:** is there a human-readable option label beyond `sku`?
> 10. **Catalog changes:** the `entity_type` values from `GET /catalog/changes`.
