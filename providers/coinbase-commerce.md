# Coinbase Commerce (crypto, no-KYC)

## Keys to paste (2)
| Field | Where to find it |
|---|---|
| `api_key` | Coinbase Commerce → Settings → API keys → create a "Merchant" key |
| `webhook_shared_secret` | Settings → Webhooks → add the URL → "Shared secret" (shown once) |

## Webhook
- Generated automatically: `https://{tenant_domain}/api/payments/coinbase/webhook`
- Subscribe to `charge:resolved` (and `charge:pending` if partial credits are configured).

## Verification applied by the system
1. **Coinbase signature:** `X-CC-Webhook-Signature` = `HMAC-SHA256(raw body, webhook_shared_secret)` in hex; constant-time verification over the raw body.
2. Idempotency on the webhook `event.id`.
3. Credit on `charge:resolved`: amount = `pricing.local.amount` (fiat agreed at charge creation), never the raw crypto value.
4. Credit inside a DB transaction with a row lock.

## Specifics
- "No personal data required" badge (`no_kyc_required = true`).
- `charge:pending` can fund a partial credit if the tenant's policy allows it; otherwise ignore and wait for `resolved`.
