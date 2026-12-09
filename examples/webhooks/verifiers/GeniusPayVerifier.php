<?php
// examples/webhooks/verifiers/GeniusPayVerifier.php — M4, M5, M6
namespace App\Payments\Verifiers;

use App\Payments\AbstractWebhookVerifier;
use Illuminate\Http\Request;

class GeniusPayVerifier extends AbstractWebhookVerifier
{
    // M4: X-Signature = HMAC-SHA256(rawBody, api_secret), hex, constant-time compare
    public function signatureValid(Request $r, array $c): bool
    {
        $expected = hash_hmac('sha256', $r->getContent(), $c['api_secret']);
        return hash_equals($expected, (string) $r->header('X-Signature'));
    }

    public function isSuccessful(Request $r): bool
    {
        return ! $r->has('status')
            || in_array((string) $r->json('status'), ['success', 'completed', 'paid'], true);
    }

    public function extractEventId(Request $r): string { return (string) ($r->json('transaction_id') ?? $r->json('id')); }

    public function extractEventTime(Request $r): ?\Carbon\Carbon
    {
        $t = $r->json('created_at');
        return $t ? \Carbon\Carbon::parse($t) : null; // M5
    }

    public function extractDeposit(Request $r): array
    {
        return [
            (string) ($r->json('order_id') ?? $r->json('reference') ?? ''),
            (int) round(((float) ($r->json('amount') ?? 0)) * 100),
            (string) ($r->json('currency') ?? 'USD'),
        ];
    }
}
