# Providers — No-code configuration guides

Each file documents **only** the keys the tenant must paste, where to find them at the provider, how to register the webhook on the provider side, and the signature verification scheme the system applies.

| File | Gateway |
|---|---|
| `manual.md` | Manual payment (Mobile Money, bank transfer, external links) |
| `cinetpay.md` | CinetPay |
| `ibeepay.md` | iKeePay |
| `geniuspay.md` | GeniusPay |
| `cryptomus.md` | Cryptomus |
| `binancepay.md` | Binance Pay |
| `coinbase-commerce.md` | Coinbase Commerce |
| `nowpayments.md` | NowPayments |
| `stripe.md` | Stripe |
| `paypal.md` | PayPal |
| `skrill.md` | Skrill |
| `perfectmoney.md` | Perfect Money (semi-automatic, API-verified) |
| `flutterwave.md` | Flutterwave |
| `paystack.md` | Paystack |
| `mpesa-daraja.md` | M-Pesa Daraja (Kenya, STK Push) |
| `mobile-money-rdc.md` | Mobile Money DRC (Orange, Airtel, M-PESA, Afrimoney) |
| `generic.md` | Any other standard HMAC gateway |

Universal rule: the system **never** asks the tenant for more fields than the guide lists. Everything else (webhook URL, verification, crediting) is automatic.
