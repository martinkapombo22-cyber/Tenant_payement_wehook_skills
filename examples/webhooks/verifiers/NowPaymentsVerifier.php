<?php
// examples/webhooks/verifiers/NowPaymentsVerifier.php — M4 (sorted-JSON exception), M5, M6
namespace App\Payments\Verifiers;

use App\Payments\AbstractWebhookVerifier;
use Illuminate\Http\Request;

class NowPaymentsVerifier extends AbstractWebhookVerifier
{
    // M4 (documented exception): x-nowpayments-sig = HMAC-SHA512(sorted JSON, ipn_secret).
    // The sort is RECURSIVE (nested keys too) and the encoding matches JSON.stringify
    // (no escaped slashes, no escaped unicode).
    public function signatureValid(Request $r, array $c): bool
    {
        $sorted = json_encode($this->deepKsort($r->json()->all()), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $expected = hash_hmac('sha512', (string) $sorted, $c['ipn_secret']);
        return hash_equals($expected, (string) $r->header('x-nowpayments-sig'));
    }

    public function isSuccessful(Request $r): bool { return $r->json('payment_status') === 'finished'; }

    public function extractEventId(Request $r): string { return (string) $r->json('payment_id'); }

    public function extractEventTime(Request $r): ?\Carbon\Carbon
    {
        $t = $r->json('created_at');
        return $t ? \Carbon\Carbon::parse($t) : null; // M5
    }

    public function extractDeposit(Request $r): array
    {
        return [
            (string) ($r->json('order_id') ?? $r->json('order_description') ?? ''),
            (int) round(((float) ($r->json('price_amount') ?? $r->json('actually_paid') ?? 0)) * 100),
            (string) ($r->json('price_currency') ?? 'usd'),
        ];
    }

    private function deepKsort(array $a): array
    {
        ksort($a, SORT_STRING);
        foreach ($a as $k => $v) {
            if (is_array($v)) { $a[$k] = $this->deepKsort($v); }
        }
        return $a;
    }
}
