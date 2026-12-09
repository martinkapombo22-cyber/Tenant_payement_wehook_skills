# Providers — Guides de configuration no-code

Chaque fichier documente **uniquement** les clés que le tenant doit coller, où les trouver chez le fournisseur, comment configurer le webhook côté fournisseur, et le schéma de vérification de signature appliqué par le système.

| Fichier | Passerelle |
|---|---|
| `manual.md` | Paiement manuel (Mobile Money, virement, liens externes) |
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
| `perfectmoney.md` | Perfect Money (semi-automatique vérifié par API) |
| `flutterwave.md` | Flutterwave |
| `paystack.md` | Paystack |
| `mpesa-daraja.md` | M-Pesa Daraja (Kenya, STK Push) |
| `mobile-money-rdc.md` | Mobile Money RDC (Orange, Airtel, M-PESA, Afrimoney) |
| `generic.md` | Toute autre passerelle HMAC standard |

Règle universelle: le système ne demande **jamais** au tenant plus de champs que ceux listés dans le guide. Tout le reste (URL webhook, vérification, crédit) est automatique.
