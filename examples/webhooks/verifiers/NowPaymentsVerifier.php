<?php
// examples/webhooks/verifiers/NowPaymentsVerifier.php — M4 (sorted-JSON exception), M5, M6
namespace App\Payments\Verifiers;

use App\Payments\AbstractWebhookVerifier;
use Illuminate\Http\Request;

class NowPaymentsVerifier extends AbstractWebhookVerifier
{
    // M4 (documented exception): x-nowpayments-sig = HMAC-SHA512(ksorted JSON, ipn_secret)
    public function signatureValid(Request $r, array $c): bool
    {
        $payload = $r->json()->all();
        ksort($payload); // keys sorted, then re-encoded
        $sorted = json_encode($payload, JSON_UNESCAPED_SLASHES);
        $expected = hash_hmac('sha512', $sorted, $c['ipn_secret']);
        return hash_equals($expected, (string) $r->header('x-nowpayments-sig'));
    }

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
}
