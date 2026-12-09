# Generic HMAC gateway (any other gateway)

To add an unlisted gateway, the system requires at minimum:

| Field | Role |
|---|---|
| `merchant_id` (optional) | merchant identifier if the gateway uses one |
| `api_key` / `client_id` | public identifier |
| `api_secret` / `client_secret` | secret used for signing |
| `webhook_secret` (optional) | dedicated webhook-signing secret, if separate |
| `signature_scheme` | select: `hmac_sha256_hex`, `hmac_sha256_base64`, `hmac_sha512_hex`, `raw_md5_body` (per provider docs) |
| `signature_header` | name of the header carrying the signature (e.g. `X-Signature`, `verif-hash`, `sign`) |

## Pipeline applied
The standard pipeline from `03_WEBHOOK_VERIFICATION.md` applies as-is:
1. HMAC over the raw body per `signature_scheme`, constant-time compare against the `signature_header`.
2. Anti-replay < 5 min.
3. Idempotency on `provider_event_id` (the payload's `id` / `transaction_id`, configurable).
4. Credit inside a `DB::transaction`.

## Checklist before catalog validation
- [ ] The gateway publishes webhook documentation with a signing secret.
- [ ] The "paid" status is unambiguously identifiable (field + value).
- [ ] The amount and currency are present in the webhook payload.
- [ ] A unique transaction identifier exists (idempotency).
- If any point is missing, the gateway must ship in **manual** mode.
