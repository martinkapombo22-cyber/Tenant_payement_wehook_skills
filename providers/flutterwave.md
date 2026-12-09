# Flutterwave

## Keys to paste (4)
| Field | Where to find it |
|---|---|
| `public_key` | Flutterwave Dashboard → Settings → API → Public key (`FLWPUBK-...`) |
| `secret_key` | Same page → Secret key (`FLWSECK-...`) |
| `encryption_key` | Same page → Encryption key |
| `secret_hash` | Settings → Webhooks → "Secret hash" (set it if empty) — used to sign webhooks |

## Webhook
- Generated automatically: `https://{tenant_domain}/api/payments/flutterwave/webhook`
- In Settings → Webhooks, paste this URL and set the same `secret_hash`.

## Verification applied by the system
1. **Flutterwave signature:** `verif-hash` = `SHA256(secret_hash)` sent by Flutterwave in the `verif-hash` header; the system recomputes and compares in constant time.
2. Anti-replay (< 5 min) on the event timestamp.
3. Idempotency on the Flutterwave transaction `data.id`.
4. Credit only on `event = "charge.completed"` with `status = "successful"` and amount/currency checked, inside a `DB::transaction`.

## Specifics
- Supports Mobile Money in many countries (DRC depending on availability) and cards; pairs well with `min_amount`/`max_amount` rules.
