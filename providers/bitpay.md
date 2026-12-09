# BitPay (crypto)

## Keys to paste (1)
| Field | Where to find it |
|---|---|
| `api_token` | BitPay dashboard → API tokens (the token paired to the merchant account; the same token used to create invoices) |

## Webhook
- Generated automatically: `https://{tenant_domain}/api/payments/bitpay/webhook`
- Set it as the invoice's notification URL (dashboard or `notificationURL` when creating invoices via API).

## Verification applied by the system
1. **x-signature:** `base64(HMAC-SHA256(body with ALL whitespace removed, api_token))`, constant-time compare.
2. Credit only when the invoice `status` is `confirmed` (paid AND confirmed on-chain).
3. Idempotency on `provider_event_id` (the BitPay invoice id).
4. Credit inside a `DB::transaction`.

## Specifics
- Official docs: https://developer.bitpay.com/reference/hmac-verification
