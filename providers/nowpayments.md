# NowPayments (multi-currency crypto, no-KYC)

## Keys to paste (2)
| Field | Where to find it |
|---|---|
| `api_key` | NowPayments → Account → API Keys → create a key (sent as the `x-api-key` header) |
| `ipn_secret` | Account → IPN callback secret → set it if empty (used to sign notifications) |

## Webhook (IPN)
- Generated automatically: `https://{tenant_domain}/api/payments/nowpayments/webhook`
- Paste it in Settings → IPN callback URL.

## Verification applied by the system
1. **NowPayments signature:** `x-nowpayments-sig` = `HMAC-SHA512( sorted_json_keys(payload), ipn_secret )` in hex. The JSON must be re-serialized with sorted keys (documented exception: the signature is computed over the sorted JSON, not the raw body).
2. Idempotency on `payment_id`.
3. Credited statuses: `finished` (full) and `confirmed` (partial if policy accepts); amount per tenant policy; currency checked.
4. Credit inside a DB transaction with a lock.

## Specifics
- No-KYC badge. Crypto volatility: cap with `max_amount` and prefer crediting on `finished`.
- Server-to-server confirmation possible via `GET /v1/payment/{id}` with `x-api-key` in case of doubt.
