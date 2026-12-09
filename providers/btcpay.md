# BTCPay Server (self-hosted crypto, no KYC)

## Keys to paste (3)
| Field | Where to find it |
|---|---|
| `server_url` | Your BTCPay Server instance, e.g. `https://btcpay.yourdomain.com` |
| `api_key` | BTCPay → Account → Manage account → API keys → create a Greenfield API token |
| `webhook_secret` | Register a store webhook (Settings → Webhooks, or Greenfield `POST /api/v1/stores/{storeId}/webhooks`) and copy the returned `secret` |

## Webhook
- Generated automatically: `https://{tenant_domain}/api/payments/btcpay/webhook`
- Subscribe it to `InvoiceSettled` (fully paid).

## Verification applied by the system
1. **BTCPay-Sig:** `sha256=HMAC-SHA256(webhook_secret, rawBody)` (lowercase hex), constant-time compare over the exact raw body.
2. Anti-replay (< 5 min) on the payload `timestamp`.
3. **Server-side re-fetch (N4):** `InvoiceSettled` payloads carry no amount — the invoice is re-fetched via Greenfield `GET /api/v1/stores/{storeId}/invoices/{invoiceId}`; only `status = Settled` credits, with the fetched amount.
4. Idempotency on `provider_event_id` (the invoice id).
5. Credit inside a `DB::transaction`.

## Specifics
- Self-hosted: the tenant keeps full custody of funds (no KYC).
- Official docs: https://docs.btcpayserver.org/API/GreenField/v1/Webhooks/ — official PHP client: btcpayserver/btcpayserver-greenfield-php.
