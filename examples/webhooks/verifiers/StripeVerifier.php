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
        $header = (string) $request->header('Stripe-Signature', '');
        $parts = [];
        foreach (explode(',', $header) as $p) {
            [$k, $v] = array_pad(explode('=', $p, 2), 2, '');
            $parts[$k] = $v;
        }
        if (empty($parts['t']) || empty($parts['v1'])) return false;
        $expected = hash_hmac('sha256', $parts['t'] . '.' . $request->getContent(), $c['webhook_secret']);
        return hash_equals($expected, $parts['v1']);
    }

    public function extractEventId(Request $r): string { return (string) $r->json('id'); }

    // M5: Stripe tolerance 5 min, from the signature timestamp
    public function extractEventTime(Request $r): ?\Carbon\Carbon
    {
        $t = explode('=', substr((string) $r->header('Stripe-Signature'), 2), 2)[0] ?? null;
        return $t ? \Carbon\Carbon::createFromTimestampUTC((int) $t) : null;
    }

    public function extractDeposit(Request $r): array
    {
        $s = $r->json('data.object'); // checkout.session
        return [ (string) ($s['client_reference_id'] ?? ''), (int) ($s['amount_total'] ?? 0), (string) ($s['currency'] ?? 'usd') ];
    }
}
