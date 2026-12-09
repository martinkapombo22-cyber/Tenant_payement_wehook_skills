# CinetPay

## Keys to paste (3)
| Field | Where to find it |
|---|---|
| `site_id` | CinetPay merchant area → My account / Integration → "Site ID" (numeric merchant site identifier) |
| `api_key` | Merchant area → Integration → "API Key" |
| `secret_key` | Merchant area → Integration → "Secret Key" (notification verification key) |

## Webhook
- URL to copy into CinetPay (generated automatically): `https://{tenant_domain}/api/payments/cinetpay/webhook`
- CinetPay POSTs (JSON) to this URL with the payment token; the system then queries the CinetPay API (`/v2/payment/check`) with `api_key` + `site_id` to confirm amount and status.

## Verification applied by the system
1. Tenant resolution by domain, then method by `cinetpay` slug.
2. Anti-replay (< 5 min) and idempotency on the `payment_token`.
3. Server-to-server confirmation with CinetPay (never trust the payload alone): `accepted` status, amount and currency compared with the local transaction.
4. Credit inside a `DB::transaction` with bonus/fee.

## Specifics
- Currencies: XOF, XAF, CDF, USD, GNF... check that the configured currency matches the merchant account.
- Sandbox available (UGX/TEST) via a test account; the mode is auto-detected from the keys.
