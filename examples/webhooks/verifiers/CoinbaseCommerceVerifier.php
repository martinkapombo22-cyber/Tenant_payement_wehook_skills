<?php
// examples/webhooks/verifiers/CoinbaseCommerceVerifier.php — M4, M5, M6
namespace App\Payments\Verifiers;

use App\Payments\AbstractWebhookVerifier;
use Illuminate\Http\Request;

class CoinbaseCommerceVerifier extends AbstractWebhookVerifier
{
    // M4: X-CC-Webhook-Signature = HMAC-SHA256(rawBody, shared secret) hex
    public function signatureValid(Request $r, array $c): bool
    {
        $secret = $c['shared_secret'] ?? $c['webhook_shared_secret'] ?? '';
        if ($secret === '') return false;
        $expected = hash_hmac('sha256', $r->getContent(), $secret);
        return hash_equals($expected, (string) $r->header('X-CC-Webhook-Signature'));
    }

    public function isSuccessful(Request $r): bool { return $r->json('event.type') === 'charge:confirmed'; }

    public function extractEventId(Request $r): string { return (string) $r->json('event.id'); }

    public function extractEventTime(Request $r): ?\Carbon\Carbon
    {
        $t = $r->json('event.created_at');
        return $t ? \Carbon\Carbon::parse($t) : null; // M5
    }

    public function extractDeposit(Request $r): array
    {
        $d = $r->json('event.data');
        return [
            (string) ($d['metadata']['client_ref'] ?? $d['id'] ?? ''),
            (int) round(((float) ($d['pricing']['local']['amount'] ?? 0)) * 100),
            (string) ($d['pricing']['local']['currency'] ?? 'USD'),
        ];
    }
}
