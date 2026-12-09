# Binance Pay

## Keys to paste (2)
| Field | Where to find it |
|---|---|
| `api_key` | Binance Pay → Developer → Merchant/API → "API Key" |
| `api_secret` | Binance Pay → Developer → "API Secret" (shown once at creation) |

## Webhook
- Generated automatically: `https://{tenant_domain}/api/payments/binancepay/webhook`
- Binance Pay sends payment notifications to the URL configured in Developer → Webhook.

## Verification applied by the system
1. **Binance Pay signature:** `HMAC-SHA512(payload, api_secret)` in uppercase hex, compared against the `BinancePay-Signature` header (with the `BinancePay-Timestamp` checked, tolerance < 5 min).
2. Idempotency on the event's external/prepayId.
3. Credit only on confirmed `PAID`/`SUCCESS` status, inside a `DB::transaction`.

## Specifics
- No-KYC badge for the payer (crypto payment on the client side).
- The key must have "Payment" permission only; never enable withdrawal permissions on this API key.
