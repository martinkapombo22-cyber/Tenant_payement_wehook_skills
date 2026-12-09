<?php
// examples/webhooks/verifiers/VerifierFactory.php — gateway slug -> verifier class
namespace App\Payments\Verifiers;

use App\Payments\AbstractWebhookVerifier;
use InvalidArgumentException;

class VerifierFactory
{
    /** @var array<string, class-string<AbstractWebhookVerifier>> */
    private const MAP = [
        'stripe'        => StripeVerifier::class,
        'paypal'        => PaypalVerifier::class,
        'cryptomus'     => CryptomusVerifier::class,
        'binance_pay'   => BinancePayVerifier::class,
        'coinbase'      => CoinbaseCommerceVerifier::class,
        'nowpayments'   => NowPaymentsVerifier::class,
        'cinetpay'      => CinetPayVerifier::class,
        'ikeepay'       => IkeepayVerifier::class,
        'geniuspay'     => GeniusPayVerifier::class,
        'skrill'        => SkrillVerifier::class,
        'perfectmoney'  => PerfectMoneyVerifier::class,
        'flutterwave'   => FlutterwaveVerifier::class,
        'paystack'      => PaystackVerifier::class,
        'mpesa_daraja'  => MpesaDarajaVerifier::class,
        'generic_hmac'  => GenericHmacVerifier::class,
        'btcpay'        => BtcpayVerifier::class,
        'bitpay'        => BitpayVerifier::class,
        'coingate'      => CoinGateVerifier::class,
        'coinpayments'  => CoinpaymentsVerifier::class,
        // 'manual' intentionally excluded: manual deposits require admin-side validation flow.
    ];

    public static function for(string $gateway): AbstractWebhookVerifier
    {
        $class = self::MAP[$gateway] ?? throw new InvalidArgumentException("Unknown gateway [{$gateway}].");
        return new $class();
    }

    public static function supported(): array { return array_keys(self::MAP); }
}
