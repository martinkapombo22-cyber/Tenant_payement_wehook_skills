<?php
// examples/webhooks/verifiers/BitpayVerifier.php — M4, M5, M6
namespace App\Payments\Verifiers;

use App\Payments\AbstractWebhookVerifier;
use Illuminate\Http\Request;

class BitpayVerifier extends AbstractWebhookVerifier
{
    // M4: BitPay signs the JSON body with ALL whitespace removed:
    // x-signature = base64(HMAC-SHA256(stripped body, api_token)).
    public function signatureValid(Request $r, array $c): bool
    {
        $token = $c['api_token'] ?? '';
        if ($token === '') return false;
        $stripped = (string) preg_replace('/\s+/', '', (string) $r->getContent());
        $expected = base64_encode(hash_hmac('sha256', $stripped, (string) $token, true));
        return hash_equals($expected, (string) $r->header('x-signature'));
    }

    // Credit only when BitPay marks the invoice "confirmed" (paid + confirmed on-chain).
    public function isSuccessful(Request $r): bool { return $r->json('status') === 'confirmed'; }

    public function extractEventId(Request $r): string { return (string) $r->json('id'); }

    public function extractEventTime(Request $r): ?\Carbon\Carbon { return null; }

    public function extractDeposit(Request $r): array
    {
        return [
            (string) ($r->json('orderID') ?? $r->json('posData') ?? ''),
            (int) round(((float) ($r->json('price') ?? 0)) * 100),
            (string) ($r->json('currency') ?? 'USD'),
        ];
    }
}
