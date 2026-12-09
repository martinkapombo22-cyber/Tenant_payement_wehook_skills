<?php
// examples/webhooks/verifiers/BinancePayVerifier.php — M4, M5, M6
namespace App\Payments\Verifiers;

use App\Payments\AbstractWebhookVerifier;
use Illuminate\Http\Request;

class BinancePayVerifier extends AbstractWebhookVerifier
{
    // M4: signature = UPPERCASE HMAC-SHA512("{timestamp}\n{rawBody}", api_secret).
    // M5: BinancePay-Timestamp is in MILLISECONDS — divide by 1000 before comparing to time().
    public function signatureValid(Request $r, array $c): bool
    {
        $ts  = (string) $r->header('BinancePay-Timestamp');
        $sig = (string) $r->header('BinancePay-Signature');
        if ($ts === '' || $sig === '') return false;
        if (abs(time() - intdiv((int) $ts, 1000)) > self::MAX_AGE_SECONDS) return false; // M5 (ms)
        $expected = strtoupper(hash_hmac('sha512', $ts . "\n" . $r->getContent(), $c['api_secret']));
        return hash_equals($expected, $sig);
    }

    public function isSuccessful(Request $r): bool
    {
        if ($r->json('bizType') !== 'PAY') return false;
        return (($this->innerData($r)['bizStatus'] ?? '') === 'PAY_SUCCESS');
    }

    public function extractEventId(Request $r): string { return (string) $r->json('id'); }

    public function extractEventTime(Request $r): ?\Carbon\Carbon
    {
        $ts = (string) $r->header('BinancePay-Timestamp');
        return $ts !== '' ? \Carbon\Carbon::createFromTimestampUTC(intdiv((int) $ts, 1000)) : null;
    }

    public function extractDeposit(Request $r): array
    {
        $d = $this->innerData($r);
        return [
            (string) ($d['merchantTradeNo'] ?? $d['referenceId'] ?? ''),
            (int) round(((float) ($d['payAmount'] ?? $d['amount'] ?? 0)) * 100),
            (string) ($d['currency'] ?? 'USDT'),
        ];
    }

    /** Binance sends data as a JSON STRING inside the webhook body. */
    private function innerData(Request $r): array
    {
        $data = $r->json('data');
        if (is_string($data)) {
            $decoded = json_decode($data, true);
            $data = is_array($decoded) ? $decoded : [];
        }
        return is_array($data) ? $data : [];
    }
}
