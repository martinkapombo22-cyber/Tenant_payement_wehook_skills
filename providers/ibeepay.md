# iKeePay

## Keys to paste (2)
| Field | Where to find it |
|---|---|
| `merchant_id` | iKeePay merchant area → Settings / API → "Merchant ID" |
| `api_key` | Merchant area → API → "API Key" |

## Webhook
- Generated automatically: `https://{tenant_domain}/api/payments/ibeepay/webhook`
- Paste it in the iKeePay portal → Notifications / Webhooks, "payment confirmed" event.

## Verification applied by the system
1. HMAC-SHA256 computed over the raw body with a secret derived from the `api_key` (per iKeePay's documented signature header), constant-time compare (`hash_equals`).
2. Anti-replay (< 5 min) on the event timestamp.
3. Idempotency on `provider_event_id` (the iKeePay transaction reference).
4. Credit inside a `DB::transaction`.

## Specifics
- "No personal data required" badge (`no_kyc_required = true`).
- Local DRC gateway: default currency CDF/USD depending on the merchant account.
- If iKeePay requires domain verification, use the verification-file upload or meta tag provided by the sheet.
