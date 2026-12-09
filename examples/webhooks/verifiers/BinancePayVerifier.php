<?php
// examples/webhooks/verifiers/BinancePayVerifier.php — M4, M5, M6
namespace App\Payments\Verifiers;

use App\Payments\AbstractWebhookVerifier;
use Illuminate\Http\Request;

class BinancePayVerifier extends AbstractWebhookVerifier
{
    // M4: HMAC-SHA512(rawBody, apiSecret) UPPERCASE hex + BinancePay-Timestamp (M5)
    public function signatureValid(Request $r, array $c): bool
    {
        $ts = (string) $r->header('BinancePay-Timestamp');
        if ($ts === '' || abs(time() - (int) $ts) > self::MAX_AGE_SECONDS) return false;
        $expected = strtoupper(hash_hmac('sha512', $r->getContent(), $c['api_secret']));
        return hash_equals($expected, (string) $r->header('BinancePay-Signature'));
    }

    public function extractEventId(Request $r): string
    {
        return (string) ($r->json('bizId') ?? $r->json('data.prepayId'));
    }

    public function extractEventTime(Request $r): ?\Carbon\Carbon
    {
        $ts = $r->header('BinancePay-Timestamp');
        return $ts ? \Carbon\Carbon::createFromTimestampUTC((int) $ts) : null;
    }

    public function extractDeposit(Request $r): array
    {
        $d = $r->json('data') ?? [];
        return [
            (string) ($d['referenceId'] ?? ''),
            (int) round(((float) ($d['amount'] ?? 0)) * 100),
            (string) ($d['currency'] ?? 'USDT'),
        ];
    }
}
