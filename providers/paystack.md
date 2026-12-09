# Paystack

## Keys to paste (2)
| Field | Where to find it |
|---|---|
| `public_key` | Paystack Dashboard → Settings → API Keys → Public key (`pk_...`) |
| `secret_key` | Same page → Secret key (`sk_...`) |

## Webhook
- Generated automatically: `https://{tenant_domain}/api/payments/paystack/webhook`
- In Paystack → Settings → API Keys & Webhooks → Webhooks, paste this URL; enable "Charge success".

## Verification applied by the system
1. **Paystack signature:** `x-paystack-signature` = `HMAC-SHA512(raw body, secret_key)`; constant-time comparison over the raw body.
2. Idempotency on the event's `data.id` (Paystack replays webhooks; the unique `(tenant_id, provider_event_id)` constraint absorbs duplicates).
3. Credit only on `event = "charge.success"` with amount/currency checked, inside a `DB::transaction`.

## Specifics
- Anti-replay: Paystack retries notifications; the first received within 5 minutes wins, later ones are ignored as duplicates.
