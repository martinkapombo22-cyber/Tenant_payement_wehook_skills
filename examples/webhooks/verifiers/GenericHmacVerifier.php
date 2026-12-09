<?php
// examples/webhooks/verifiers/GenericHmacVerifier.php — M4 (scheme-driven), M5, M6, N10
namespace App\Payments\Verifiers;

use App\Payments\AbstractWebhookVerifier;
use Illuminate\Http\Request;

class GenericHmacVerifier extends AbstractWebhookVerifier
{
    // Config keys: signature_scheme, signature_header, secret
    // Supported schemes: hmac_sha256_hex, hmac_sha256_base64, hmac_sha512_hex, raw_md5_body (N10: logged, discouraged)
    public function signatureValid(Request $r, array $c): bool
    {
        $scheme = (string) ($c['signature_scheme'] ?? '');
        $header = (string) ($c['signature_header'] ?? 'X-Signature');
        $secret = (string) ($c['secret'] ?? '');
        if ($scheme === '' || $secret === '') return false; // N10: unknown scheme -> reject

        $provided = (string) $r->header($header);
        if ($provided === '') return false;

        return match ($scheme) {
            'hmac_sha256_hex'    => hash_equals(hash_hmac('sha256', $r->getContent(), $secret), $provided),
            'hmac_sha256_base64' => hash_equals(base64_encode(hash_hmac('sha256', $r->getContent(), $secret, true)), $provided),
            'hmac_sha512_hex'    => hash_equals(hash_hmac('sha512', $r->getContent(), $secret), $provided),
            'raw_md5_body'       => hash_equals(md5($r->getContent()), $provided), // legacy fallback only
            default              => false, // N10
        };
    }

    public function extractEventId(Request $r): string
    {
        return (string) ($r->json('event_id') ?? $r->json('id') ?? $r->input('transaction_id') ?? '');
    }

    public function extractEventTime(Request $r): ?\Carbon\Carbon
    {
        $t = $r->json('timestamp') ?? $r->input('timestamp');
        return $t ? \Carbon\Carbon::parse($t) : null; // M5
    }

    public function extractDeposit(Request $r): array
    {
        return [
            (string) ($r->json('order_id') ?? $r->input('order_id') ?? ''),
            (int) round(((float) ($r->json('amount') ?? $r->input('amount') ?? 0)) * 100),
            (string) ($r->json('currency') ?? $r->input('currency') ?? 'USD'),
        ];
    }
}
