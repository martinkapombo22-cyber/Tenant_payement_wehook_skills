<?php
// examples/webhooks/verifiers/PaystackVerifier.php — M4, M5, M6
namespace App\Payments\Verifiers;

use App\Payments\AbstractWebhookVerifier;
use Illuminate\Http\Request;

class PaystackVerifier extends AbstractWebhookVerifier
{
    // M4: x-paystack-signature = HMAC-SHA512(rawBody, secret_key) hex, constant-time.
    public function signatureValid(Request $r, array $c): bool
    {
        $expected = hash_hmac('sha512', $r->getContent(), $c['secret_key']);
        return hash_equals($expected, (string) $r->header('x-paystack-signature'));
    }

    public function isSuccessful(Request $r): bool
    {
        return $r->json('event') === 'charge.success'
            && $r->json('data.status') === 'success';
    }

    public function extractEventId(Request $r): string { return (string) $r->json('data.id'); }

    public function extractEventTime(Request $r): ?\Carbon\Carbon
    {
        $t = $r->json('data.paid_at');
        return $t ? \Carbon\Carbon::parse($t) : null; // M5
    }

    public function extractDeposit(Request $r): array
    {
        $d = $r->json('data');
        return [
            (string) ($d['reference'] ?? ''), // tenant-local client reference (M2)
            (int) ($d['amount'] ?? 0), // Paystack already sends minor units (kobo/pesewas) — never re-multiply
            (string) ($d['currency'] ?? 'NGN'),
        ];
    }
}
