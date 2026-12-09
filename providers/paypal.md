# PayPal

## Keys to paste (3, + mode)
| Field | Where to find it |
|---|---|
| `client_id` | PayPal Developer → Apps & Credentials → (Live or Sandbox) → Client ID |
| `client_secret` | Same page → Secret |
| `webhook_id` | PayPal Developer → app → Webhooks → "Webhook ID" (after adding the webhook URL) |
| mode | `live` or `sandbox` (toggle on the sheet) |

## Webhook
- Generated automatically: `https://{tenant_domain}/api/payments/paypal/webhook`
- In PayPal Developer → your app → Add webhook, paste this URL and subscribe to **`PAYMENT.CAPTURE.COMPLETED`** (and `CHECKOUT.ORDER.APPROVED` for the Orders flow).

## Verification applied by the system
1. **Official PayPal verification:** call `/v1/notifications/verify-webhook-signature` with `auth_algo`, `cert_url`, `transmission_id`, `transmission_sig`, `transmission_time`, `webhook_id` (the system uses `client_id`/`client_secret` for the access token). `SUCCESS` required.
2. Anti-replay: `transmission_time` < 5 min.
3. Idempotency on the webhook resource `id` (unique `(tenant_id, provider_event_id)`).
4. The credited amount is the capture's `amount.value`, currency checked against the method.
5. Credit inside a `DB::transaction`.

## Recommended anti-fraud
- Always enable `min_total_spent` (rule 4): fresh accounts don't see PayPal until they reach the configured lifetime amount (classic protection against PayPal disputes/chargebacks).
- Set a moderate `max_amount` and an `extra_fee_percent` covering PayPal commissions.
