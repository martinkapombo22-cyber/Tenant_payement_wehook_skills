# webhooks/ — Standalone per-gateway webhook endpoints (framework-free PHP)

One `{gateway}_webhook.php` file per payment method. Each file is a complete, production-ready
endpoint: tenant resolution by domain (M1), gateway-exact signature verification (M4), anti-replay
(M5), idempotency (M6), transactional locked crediting (M7), silent 204 responses (M8).

**No framework required** — plain PHP 8.2+ with PDO. The shared pipeline lives in `common.php`.

| Endpoint file | Gateway | Verification scheme |
|---|---|---|
| `stripe_webhook.php` | Stripe | HMAC-SHA256 over `{t}.{rawBody}` (`Stripe-Signature`) |
| `paypal_webhook.php` | PayPal | Official verify API (N4, server-to-server) |
| `cryptomus_webhook.php` | Cryptomus | `sign = base64(md5(rawBody + api_secret))` |
| `binancepay_webhook.php` | Binance Pay | uppercase HMAC-SHA512 over `{ts}\n{rawBody}` |
| `coinbase_commerce_webhook.php` | Coinbase Commerce | HMAC-SHA256 hex (`X-CC-Webhook-Signature`) |
| `nowpayments_webhook.php` | NowPayments | HMAC-SHA512 over sorted JSON (documented exception) |
| `cinetpay_webhook.php` | CinetPay | server-side `/v2/payment/check` (N4) |
| `ibeepay_webhook.php` | iKeePay | HMAC-SHA256 hex (`X-Signature`) |
| `geniuspay_webhook.php` | GeniusPay | HMAC-SHA256 hex (`X-Signature`) |
| `skrill_webhook.php` | Skrill | legacy `md5sig` over concatenated fields |
| `perfectmoney_webhook.php` | Perfect Money | server-side batch check via `history.asp` (N10) |
| `flutterwave_webhook.php` | Flutterwave | `verif-hash = sha256(secret_hash)` |
| `paystack_webhook.php` | Paystack | HMAC-SHA512 hex (`x-paystack-signature`) |
| `mpesa_daraja_webhook.php` | M-Pesa Daraja | STK Push: ResultCode == 0 + optional Basic token |
| `generic_hmac_webhook.php` | any documented HMAC gateway | configurable scheme (N10: unknown = reject) |
| `btcpay_webhook.php` | BTCPay Server | `BTCPay-Sig: sha256=HMAC-SHA256` + Greenfield invoice re-fetch (N4) |
| `bitpay_webhook.php` | BitPay | `x-signature` = base64 HMAC-SHA256 (whitespace-stripped body) |
| `coingate_webhook.php` | CoinGate | server-side order re-fetch `GET /v2/orders/{id}` (N4) |
| `coinpayments_webhook.php` | CoinPayments | canonical HMAC-SHA256 (BOM + POST + URL + client + ts + body) |

Manual methods (Orange Money, Airtel Money, M-PESA DRC, Afrimoney, bank transfer) have **no webhook**:
they follow the admin validation flow (see `providers/manual.md`).

## Deployment

1. Point the gateway's webhook URL at the matching file, e.g.
   `https://{tenant_domain}/webhooks/stripe_webhook.php` (one rewrite rule per file, no framework).
2. Configure the DB connection via env vars:
   - `WEBHOOK_DB_DSN` e.g. `pgsql:host=localhost;port=5432;dbname=app`
   - `WEBHOOK_DB_USER` / `WEBHOOK_DB_PASS`
3. Required tables (see `05_DATABASE_SCHEMA.md`): `tenants`, `tenant_payment_methods`,
   `wallets`, `wallet_transactions`, `payment_webhook_events`.

Expected columns: `tenants(id, domain)`;
`tenant_payment_methods(id, tenant_id, gateway, credentials JSON, bonus_percent, min_amount, max_amount, is_active)`;
`wallets(id, tenant_id, client_ref, balance_minor)`;
`wallet_transactions(id, tenant_id, wallet_id, payment_method_id, gross_minor, bonus_minor, credited_minor, currency)`;
`payment_webhook_events(id, tenant_id, payment_method_id, provider_event_id UNIQUE(tenant_id, provider_event_id), status, payload, processed_at)`.

## Security hardening (built in)

- **POST-only**: any other HTTP method is dropped (405).
- **Body size guard**: webhook bodies larger than 64 KB are rejected before parsing (DoS guard).
- **Host-header spoofing guard (M1)**: optionally pin the allowed tenant domains with
  `WEBHOOK_TRUSTED_HOSTS="tenant1.example,tenant2.example"`. When unset, make sure your
  reverse proxy is the authoritative source of the Host header.
- **No information leaks (M8/N9)**: `display_errors` off, unexpected exceptions answered
  with a silent 204, `X-Content-Type-Options: nosniff` on every response.
- Keep HTTPS termination in front of these endpoints and enable your platform rate limiter
  (Laravel: `throttle:60,1` as shown in `examples/webhooks/routes.php`).

## Tests

`tests/run_tests.php` runs the full suite on an in-memory SQLite database:
signature valid/invalid, replay, duplicate (idempotency), crediting with bonus, unknown wallet.

```bash
php webhooks/tests/run_tests.php
```

Also executed by CI on every push (`.github/workflows/webhooks-tests.yml`).
