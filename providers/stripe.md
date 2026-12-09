# Stripe (international, cards + wallets)

## Keys to paste (3)
| Field | Where to find it |
|---|---|
| `publishable_key` | Stripe Dashboard → Developers → API keys → Publishable key (`pk_live_...` / `pk_test_...`) |
| `secret_key` | Same page → Secret key (`sk_live_...` / `sk_test_...`) |
| `webhook_secret` | Developers → Webhooks → added endpoint → "Signing secret" (`whsec_...`) |

## Webhook
- Generated automatically: `https://{tenant_domain}/api/payments/stripe/webhook`
- In Developers → Webhooks → Add endpoint, paste this URL and subscribe to `checkout.session.completed` (and `charge.refunded` for refunds).

## Verification applied by the system
1. **Stripe signature:** header `Stripe-Signature: t={timestamp},v1={hmac}`. `signed = timestamp + '.' + raw_body`, `expected = HMAC-SHA256(signed, webhook_secret)`; constant-time compare. Reject if the timestamp is older than 5 minutes (standard Stripe tolerance).
2. Idempotency on `event.id` (Stripe replays events).
3. Credit only on `checkout.session.completed` with `payment_status = 'paid'`; amount = `amount_total` (minor units, no conversion), currency compared with the method.
4. Credit inside a DB transaction with a row lock.

## Specifics
- Test mode auto-detected (`_test_` in the keys).
- Always enable `min_total_spent` (rule 4) and an `extra_fee_percent` covering card commissions + chargeback risk.
