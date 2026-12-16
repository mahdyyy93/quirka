# Printlet integration: open items

What the Printlet contract (OpenAPI 1.0.0-rc.1,
https://printleteg.com/api/developer-docs/api-integration/openapi) still leaves open after Printlet's answers of
December 2026, what the code does meanwhile, and where to change it. Delete an item once it is resolved.

## Resolved (for reference)
- **Webhook signing:** `Printlet-Signature: v1=<hex>[,v1=<hex>]` over `"{Printlet-Timestamp}.{raw body}"` (Unix seconds,
  300 s tolerance); any matching entry is accepted, which covers the 24-hour rotation overlap. `WebhookVerifier`.
- **Webhook setup:** dashboard only (Settings → Integrations → API); all event types are delivered. Retries back off
  from about 1 minute to 12 hours, up to 15 attempts; events stay in `GET /events` for 30 days, so the per-minute
  `printlet:sync-events` poll recovers anything missed. An endpoint failing 20 times in a row for 72 hours is disabled
  and must be resumed in the dashboard.
- **Event routing:** by `resource.type` (`artwork`, `preview`, `order`, `catalog_entity`, `installation`);
  `PrintletEvent::kind()`. The job still refetches the resource, so delivery order does not matter.
- **Errors and rate limits:** retry only when `error.retryable` is true; a 429 (`rate_limited`) is retried once
  `error.details.reset_at` (or `Retry-After`) has passed. `HttpPrintletClient::exceptionFrom()`.
- **Variant labels:** `variants[].options[]` (name, value, colour) are stored on `catalog_variants.options`; new or
  never-edited variants are labelled from the option values (`XL / Black`). Identity stays `id` + `revision`.
- **Wallet auto-fulfillment:** Printlet has its own dashboard toggles. Keep them off and let Quirka's
  **Fulfillment** settings decide (see `docs/PRINTLET.md`, Going live).

## Still open

### 1. Tracking numbers and carriers
- **Printlet:** not in the `Order` schema or events, and not committed to.
- **Workaround:** store tracking manually: nullable `tracking_number`, `carrier`, `tracking_url` on `orders`, entered by
  an admin, shown on the customer's order page and in the shipped email. Not built yet.

### 2. Print cost without a quote
- **Printlet:** `print_areas[].techniques[].market_prices[]` (`country_id`, `amount`) gives the per-unit printing price
  per market. Variant base prices and quantity tiers come only from quotes.
- **Today:** admins enter `print_cost` per listing variant (`ListingCosts`); the order-time margin guard protects margins.
- **Option:** store `market_prices` on `catalog_techniques` and show it next to the cost field as a floor; a full
  automatic cost still needs probe quotes, which Printlet has not approved.

### 3. Error codes
- **Printlet:** not enumerated yet; only `rate_limited` and `open_package_unavailable` are named.
- **Today:** branching is on HTTP status and `retryable` only. An expired quote is avoided by quoting and ordering
  back to back in `SubmitOrderToPrintletJob`.

### 4. Rate-limit classes
- **Printlet:** per installation, one-minute windows: catalog 120, read 120, write 60, preview 20; operations are not
  mapped to classes.
- **Today:** reactive only (wait for `reset_at`). Add a `RateLimited` job middleware per class if previews or catalog
  syncs start hitting 429s.

### 5. Catalog change `entity_type` values
- **Printlet:** still a free string. `CatalogSync::changes()` refetches products and does a full resync for anything else.

## Our side, not yet built
- Lazy preview generation for non-default variants (only the first variant of each listing is generated when a
  design is approved or its artwork becomes ready).
- Orders admin page buttons for "Pay Printlet from wallet" and "Cancel" (the endpoints exist:
  `orders.pay-fulfillment`, `orders.cancel`).
- Re-uploading artwork after Printlet rejects it (the artist currently has to upload a new design).
- A visible `submission_error` / on-hold reason on the orders page.
- Manual tracking fields (open item 1).
- The acceptance run against a `prnt_test_` installation and the test → live switch (see `docs/PRINTLET.md`).
