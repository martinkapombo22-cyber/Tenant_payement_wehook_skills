<?php
// examples/webhooks/verifiers/FlutterwaveVerifier.php — M4, M5, M6
namespace App\Payments\Verifiers;

use App\Payments\AbstractWebhookVerifier;
use Illuminate\Http\Request;

class FlutterwaveVerifier extends AbstractWebhookVerifier
{
    // M4: verif-hash = SHA256(secret_hash) over the raw body, constant-time.
    public function signatureValid(Request $r, array $c): bool
    {
        $expected = hash('sha256', $c['secret_hash']);
        return hash_equals($expected, (string) $r->header('verif-hash'));
    }

    public function isSuccessful(Request $r): bool
    {
        return $r->json('event') === 'charge.completed'
            && $r->json('data.status') === 'successful';
    }

    public function extractEventId(Request $r): string { return (string) $r->json('data.id'); }

    public function extractEventTime(Request $r): ?\Carbon\Carbon
    {
        $t = $r->json('data.created_at');
        return $t ? \Carbon\Carbon::parse($t) : null; // M5
    }

    public function extractDeposit(Request $r): array
    {
        $d = $r->json('data');
        return [
            (string) ($d['tx_ref'] ?? ''), // must embed the tenant-local client reference (M2)
            (int) round(((float) ($d['amount'] ?? 0)) * 100),
            (string) ($d['currency'] ?? 'NGN'),
        ];
    }
}
