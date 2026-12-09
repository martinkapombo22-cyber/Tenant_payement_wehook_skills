<?php
// examples/webhooks/verifiers/CryptomusVerifier.php — M4, M5, M6
namespace App\Payments\Verifiers;

use App\Payments\AbstractWebhookVerifier;
use Illuminate\Http\Request;

class CryptomusVerifier extends AbstractWebhookVerifier
{
    // M4: sign = base64( md5( rawBody + webhook_secret ) ) over the RAW body
    public function signatureValid(Request $r, array $c): bool
    {
        $expected = base64_encode(md5($r->getContent() . $c['webhook_secret']));
        return hash_equals($expected, (string) $r->header('sign'));
    }

    public function extractEventId(Request $r): string { return (string) $r->json('uuid'); }

    public function extractEventTime(Request $r): ?\Carbon\Carbon
    {
        $ts = $r->json('created_at');
        return $ts ? \Carbon\Carbon::createFromTimestampUTC((int) $ts) : null; // M5
    }

    public function extractDeposit(Request $r): array
    {
        return [
            (string) ($r->json('order_id') ?? ''),
            (int) round(((float) ($r->json('order_amount') ?? $r->json('amount') ?? 0)) * 100),
            (string) ($r->json('currency') ?? 'USD'),
        ];
    }
}
