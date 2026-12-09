# Cryptomus (crypto, no-KYC)

## Keys to paste (3)
| Field | Where to find it |
|---|---|
| `merchant_id` | Cryptomus → Profile → Developer settings → "Merchant ID" (UUID) |
| `payment_api_key` | Cryptomus → Developer settings → API → "Payment API key" (create it if absent) |
| `webhook_secret` | Cryptomus → Developer settings → Webhooks → "Webhook secret key" |

## Webhook
- Generated automatically: `https://{tenant_domain}/api/payments/cryptomus/webhook`
- In Cryptomus → Webhooks, paste this URL and select `payment.paid` (and `payment.confirmed` per your confirmation settings).

## Verification applied by the system
1. **Cryptomus signature:** `sign = base64( md5( body + webhook_secret, hex ) )` computed over the **exact raw body**, constant-time compared against the `sign` header. Always verify over the raw body, never re-encoded JSON.
2. Anti-replay (< 5 min) on the event timestamp.
3. Idempotency on `provider_event_id` (the Cryptomus payment UUID).
4. The credited amount follows the payment rate, never the raw crypto value.
5. Credit inside a `DB::transaction`.

## Specifics
- "No personal data required" badge (`no_kyc_required = true`).
- Volatility: cap deposits with `max_amount` and require enough confirmations via Cryptomus settings.
