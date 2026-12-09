# 02 — No-Code Gateway Catalog (`/panel/{tenant}/payments/systems`)

Each tenant activates payment methods without writing code. The flow is always:

1. **Choose** a gateway from the catalog (instant search).
2. **Paste keys** exactly as listed in that provider's guide (`providers/`).
3. **The system does the rest:** generates the webhook URL `https://{tenant_domain}/api/payments/{gateway}/webhook`, offers copy-in-1-click, optional domain verification (file or meta tag), health test, and activation.

## A. List of active methods (`/payments/systems`)

- Instant ON/OFF toggle (AJAX), icon + display name shown to clients.
- `⚙️` opens the edit sheet (`/payments/systems/{id}`).
- **`Change order`**: drag & drop updating `sort_order` (client deposit page order).

## B. Catalog gateways

| Gateway | Type | Credentials the tenant pastes | KYC badge |
|---|---|---|---|
| Manual Payment | manual | none (instructions only) | No KYC |
| CinetPay | auto | `site_id`, `api_key`, `secret_key` | Standard |
| iKeePay | auto | `merchant_id`, `api_key` | No KYC |
| GeniusPay | auto | `merchant_id`, `api_key` | Standard |
| Cryptomus | auto | `merchant_id`, `payment_api_key`, `webhook_secret` | No KYC |
| Binance Pay | auto | `api_key`, `api_secret` | No KYC |
| Coinbase Commerce | auto | `api_key`, `webhook_shared_secret` | No KYC |
| NowPayments | auto | `api_key`, `ipn_secret` | No KYC |
| BTCPay Server | auto | `server_url`, `api_key`, `webhook_secret` | No KYC |
| BitPay | auto | `api_token` | Standard |
| CoinGate | auto | `api_token` (+ optional `callback_token`) | Standard |
| CoinPayments | auto | `client_id`, `client_secret`, registered `webhook_url` | No KYC |
| Stripe | auto | `publishable_key`, `secret_key`, `webhook_secret` | Standard |
| PayPal | auto | `client_id`, `client_secret`, `webhook_id` (live/sandbox mode) | Standard |
| Skrill | auto | `merchant_email`, `secret_word` | Standard |
| Perfect Money | semi-auto | `payee_account`, `member_id`, `api_password` | No KYC |
| Flutterwave | auto | `public_key`, `secret_key`, `encryption_key`, webhook `secret_hash` | Standard |
| Paystack | auto | `public_key`, `secret_key` | Standard |
| M-Pesa Daraja (Kenya) | auto | `consumer_key`, `consumer_secret`, `short_code`, `passkey` | Standard |
| Mobile Money DRC (Orange/Airtel/M-PESA/Afrimoney) | manual or via aggregator | instructions + numbers, or aggregator keys | Standard |

- `No personal data required` badge shown when `no_kyc_required = true` (crypto, no-KYC gateways).

## C. 4-step no-code integration guide (displayed dynamically)

1. Create a merchant account on the provider's platform (direct link to its developer space).
2. Copy the keys listed in the provider's guide (no other data required).
3. Paste the keys here; the webhook is generated automatically, copy it in 1 click to the provider's portal.
4. Test with a micro-transaction; the gateway's health turns to `active`.

## D. Edit sheet (`/payments/systems/{id}`)

- All credential fields show masked values (`si****ex`), never plaintext.
- Empty or `*`-masked submissions preserve the existing encrypted value.
- The 5 commercial toggles are documented in `04_COMMERCIAL_RULES.md`.
- `Remove method` (red) deletes the method; secrets are hard-deleted with the row.

## E. Adding a new gateway

Follow `CONTRIBUTING.md` + `providers/generic.md`: guide with exact keys and signature scheme, CI validates structure. Without a documented signing secret, the gateway must ship in manual mode or with authenticated server-side verification (rule N10).
