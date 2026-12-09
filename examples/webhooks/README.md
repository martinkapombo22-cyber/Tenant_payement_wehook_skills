# examples/webhooks/ — PHP webhook verifiers (Laravel)

One verifier class per gateway, each implementing the exact provider signature scheme (see providers/*.md guides). The controller (`services/PaymentWebhookController.php`) resolves the tenant by domain (M1), then delegates to `AbstractWebhookVerifier::for($gateway)`.

| Verifier | Gateway | Rules |
|---|---|---|
| `StripeVerifier.php` | Stripe | M4, M5, M6 |
| `PaypalVerifier.php` | PayPal (official API verify) | M4, M5, M6, N4 |
| `CryptomusVerifier.php` | Cryptomus | M4, M5, M6 |
| `BinancePayVerifier.php` | Binance Pay | M4, M5, M6 |
| `CoinbaseCommerceVerifier.php` | Coinbase Commerce | M4, M5, M6 |
| `NowPaymentsVerifier.php` | NowPayments (sorted-JSON exception) | M4, M5, M6 |
| `CinetPayVerifier.php` | CinetPay (server-side check) | M5, M6, N4 |
| `IkeepayVerifier.php` | iKeePay | M4, M5, M6 |
| `GeniusPayVerifier.php` | GeniusPay | M4, M5, M6 |
| `SkrillVerifier.php` | Skrill (form-encoded md5sig) | M4, M5, M6 |
| `PerfectMoneyVerifier.php` | Perfect Money (API-verified flow) | M6, N10 |
| `FlutterwaveVerifier.php` | Flutterwave | M4, M5, M6 |
| `PaystackVerifier.php` | Paystack | M4, M5, M6 |
| `MpesaDarajaVerifier.php` | M-Pesa Daraja (STK Push callback) | M4, M5, M6 |
| `GenericHmacVerifier.php` | any HMAC gateway (configurable) | M4, M5, M6 |
| `BtcpayVerifier.php` | BTCPay Server (Greenfield invoice re-fetch) | M4, M5, M6, N4 |
| `BitpayVerifier.php` | BitPay | M4, M5, M6 |
| `CoinGateVerifier.php` | CoinGate (server-side order re-fetch) | M5, M6, N4 |
| `CoinpaymentsVerifier.php` | CoinPayments | M4, M5, M6 |
| `MobileMoneyManualVerifier.php` | manual modes (Orange/Airtel/M-PESA/Afrimoney, bank transfer) | admin flow |
| `VerifierFactory.php` | slug -> class map; unknown slug rejected | N10 |
| `routes.php` | Laravel route registration + throttle | M1 |

`manual` has no automated verifier: admin validation in a DB::transaction (providers/manual.md).
