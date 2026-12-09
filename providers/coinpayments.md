# CoinPayments (crypto)

## Keys to paste (3)
| Field | Where to find it |
|---|---|
| `client_id` | CoinPayments dashboard → your integration → Client ID |
| `client_secret` | CoinPayments dashboard → your integration → Client Secret |
| `webhook_url` | The exact endpoint URL registered for the integration (must match byte-for-byte: `https://{tenant_domain}/api/payments/coinpayments/webhook`) |

## Webhook
- Generated automatically: `https://{tenant_domain}/api/payments/coinpayments/webhook`
- Register it under the integration's client webhooks and subscribe to `invoiceCompleted`.

## Verification applied by the system
1. **X-CoinPayments-Signature:** `base64(HMAC-SHA256(canonical, client_secret))` with canonical = BOM + `POST` + registered URL + `X-CoinPayments-Client` + `X-CoinPayments-Timestamp` + raw body; constant-time compare; the client id must match the integration.
2. Anti-replay: the timestamp header (UTC ISO-8601 without zone) is rejected beyond ~5 minutes.
3. Credit only on `InvoiceCompleted` (funds reflected in the merchant balance); the delivered `type` arrives in PascalCase and is compared case-insensitively.
4. Idempotency on `provider_event_id` (the invoice id).
5. Credit inside a `DB::transaction`.

## Specifics
- Official docs: https://docs.coinpayments.net/api/webhooks/authenticating-requests/ — always verify with the RAW body, never re-serialised JSON.
- Confirm the payload field names against your integration's payload reference in the dashboard.
