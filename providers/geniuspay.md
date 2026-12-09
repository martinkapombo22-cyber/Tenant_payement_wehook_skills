# GeniusPay

## Keys to paste (2)
| Field | Where to find it |
|---|---|
| `merchant_id` | GeniusPay merchant area → API / Settings → "Merchant ID" |
| `api_key` | Merchant area → API → "API Key" |

## Webhook
- Generated automatically: `https://{tenant_domain}/api/payments/geniuspay/webhook`
- Register it in GeniusPay → Webhooks, completed payment event.

## Verification applied by the system
1. HMAC over the raw body with the shared key from the merchant area (if GeniusPay exposes a separate webhook secret, it is requested as an optional third field `webhook_secret`; otherwise the `api_key` is used).
2. Anti-replay (< 5 min) + idempotency on the transaction reference.
3. Credit inside a `DB::transaction`.

## Specifics
- Local/aggregating gateway (Central Africa); currencies per merchant account.
- Domain verification: file or meta tag if required by the portal.
