# Providers — keys the tenant pastes (English quick reference)

The tenant ONLY pastes these keys. The system generates the webhook `https://{tenant_domain}/api/payments/{gateway}/webhook` and does the rest. Full French guides live in `providers/`.

| Gateway | Keys to paste | Signature scheme | Credited status |
|---|---|---|---|
| Manual | none (instructions only) | none (admin validation) | admin approval |
| CinetPay | site_id, api_key, secret_key | server-side /v2/payment/check confirmation | accepted |
| iKeePay | merchant_id, api_key | HMAC-SHA256 per provider docs | confirmed |
| GeniusPay | merchant_id, api_key | HMAC per provider docs | completed |
| Cryptomus | merchant_id, payment_api_key, webhook_secret | sign = base64(md5(raw + secret)) | payment.paid |
| Binance Pay | api_key, api_secret | HMAC-SHA512 uppercase hex + timestamp header | PAID/SUCCESS |
| Coinbase Commerce | api_key, webhook_shared_secret | X-CC-Webhook-Signature = HMAC-SHA256(raw) | charge:resolved |
| NowPayments | api_key, ipn_secret | x-nowpayments-sig = HMAC-SHA512(sorted JSON) | finished |
| Stripe | publishable_key, secret_key, webhook_secret | Stripe-Signature t=...,v1=HMAC-SHA256(ts.body) | checkout.session.completed (paid) |
| PayPal | client_id, client_secret, webhook_id (+ mode) | /v1/notifications/verify-webhook-signature | CAPTURE.COMPLETED (SUCCESS) |
| Skrill | merchant_email, secret_word | md5sig over documented field order | status = 2 |
| Perfect Money | payee_account, member_id, api_password | none: authenticated API verification | API-verified batch |
| Flutterwave | public_key, secret_key, encryption_key, secret_hash | verif-hash = SHA256(secret_hash) | charge.completed (successful) |
| Paystack | public_key, secret_key | x-paystack-signature = HMAC-SHA512(raw, secret) | charge.success |
| M-Pesa Daraja (Kenya) | consumer_key, consumer_secret, short_code, passkey | CheckoutRequestID match + Basic Auth callback | ResultCode = 0 |
| Mobile Money RDC | manual numbers, or aggregator keys | per aggregator | per aggregator |

Universal rule: the system **never** asks the tenant for more fields than the guide lists (rule N6). Everything else (webhook URL, verification, crediting) is automatic.
