<?php
// examples/webhooks/verifiers/StripeVerifier.php — M4, M5, M6, N4
namespace App\Payments\Verifiers;

use App\Payments\AbstractWebhookVerifier;
use Illuminate\Http\Request;

class StripeVerifier extends AbstractWebhookVerifier
{
    // M4: Stripe-Signature: t=timestamp,v1=HMAC-SHA256(timestamp.body, whsec)
    public function signatureValid(Request $request, array $c): bool
    {
        $parts = self::signatureParts((string) $request->header('Stripe-Signature'));
        if (empty($parts['t']) || empty($parts['v1'])) return false;
        $expected = hash_hmac('sha256', $parts['t'] . '.' . $request->getContent(), $c['webhook_secret']);
        return hash_equals($expected, $parts['v1']);
    }

    // Only successful payment events are credited (never charge.refunded etc.)
    public function isSuccessful(Request $r): bool
    {
        return in_array((string) $r->json('type'),
            ['checkout.session.completed', 'payment_intent.succeeded'], true);
    }

    public function extractEventId(Request $r): string { return (string) $r->json('id'); }

    // M5: from the signature timestamp
    public function extractEventTime(Request $r): ?\Carbon\Carbon
    {
        $parts = self::signatureParts((string) $r->header('Stripe-Signature'));
        return isset($parts['t']) ? \Carbon\Carbon::createFromTimestampUTC((int) $parts['t']) : null;
    }

    public function extractDeposit(Request $r): array
    {
        $s = $r->json('data.object'); // checkout.session or payment_intent
        return [
            (string) ($s['client_reference_id'] ?? $s['metadata']['client_ref'] ?? ''),
            (int) ($s['amount_total'] ?? $s['amount'] ?? 0),
            (string) ($s['currency'] ?? 'usd'),
        ];
    }

    /** @return array<string, string> */
    private static function signatureParts(string $header): array
    {
        $parts = [];
        foreach (explode(',', $header) as $p) {
            [$k, $v] = array_pad(explode('=', trim($p), 2), 2, '');
            $parts[$k] = $v;
        }
        return $parts;
    }
}
