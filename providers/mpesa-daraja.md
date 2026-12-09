# M-Pesa Daraja (Kenya, Safaricom) — STK Push

## Keys to paste (5)
| Field | Where to find it |
|---|---|
| `consumer_key` | Safaricom Daraja portal (developer.safaricom.co.ke) → My Apps → app → Consumer Key |
| `consumer_secret` | Same page → Consumer Secret |
| `short_code` | The tenant's Till/Paybill (e.g. `174379` in sandbox) |
| `passkey` | Daraja → Lipa Na M-Pesa → Passkey (or provided with the production shortcode) |
| `callback_password` (optional) | username/password Basic Auth required on the callback URL if configured |

## Webhook (callback)
- Generated automatically: `https://{tenant_domain}/api/payments/mpesa/webhook`
- Passed as `CallbackURL` when creating the STK Push (the client gets the payment prompt on their phone).

## Verification applied by the system
1. **Callback authentication:** Basic Auth (`callback_password`) if configured; otherwise validation by matching `MerchantRequestID`/`CheckoutRequestID` with a pending STK Push request on the system side.
2. Credit only on `ResultCode = 0` (`ResultDesc = "The service request is processed successfully."`); any other code = failure shown to the client.
3. Idempotency on `CheckoutRequestID`.
4. Amount = the callback's `Amount`, currency KES, compared with the original STK request (never credit more than requested).
5. Credit inside a DB transaction with a lock.

## Specifics
- OAuth: the system gets a token via `consumer_key`/`consumer_secret` (`GET /oauth/v1/generate?grant_type=client_credentials`), never stored in plaintext.
- STK expiry: ~60 s; the client must confirm on their phone.
- For DRC, use Vodacom M-PESA through an aggregator (see `mobile-money-rdc.md`), not Daraja.
