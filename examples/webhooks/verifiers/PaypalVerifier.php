<?php
// examples/webhooks/verifiers/PaypalVerifier.php — M4 (server-side verify), M5, M6, N4
namespace App\Payments\Verifiers;

use App\Payments\AbstractWebhookVerifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class PaypalVerifier extends AbstractWebhookVerifier
{
    // N4: PayPal has no local HMAC; the official API verifies the signature.
    public function signatureValid(Request $request, array $c): bool
    {
        $base = (($c['mode'] ?? 'live') === 'sandbox')
            ? 'https://api-m.sandbox.paypal.com'
            : 'https://api-m.paypal.com';

        $token = Http::asForm()->withBasicAuth($c['client_id'], $c['client_secret'])
            ->post($base . '/v1/oauth2/token', ['grant_type' => 'client_credentials'])
            ->json('access_token');

        if (! $token) return false;

        $resp = Http::withToken($token)->post($base . '/v1/notifications/verify-webhook-signature', [
            'auth_algo'         => $request->header('PAYPAL-AUTH-ALGO'),
            'cert_url'          => $request->header('PAYPAL-CERT-URL'),
            'transmission_id'   => $request->header('PAYPAL-TRANSMISSION-ID'),
            'transmission_sig'  => $request->header('PAYPAL-TRANSMISSION-SIG'),
            'transmission_time' => $request->header('PAYPAL-TRANSMISSION-TIME'),
            'webhook_id'        => $c['webhook_id'],
        ])->json();

        // PayPal answers verification_status: VERIFIED (it does NOT return 'SUCCESS')
        return (($resp['verification_status'] ?? '') === 'VERIFIED');
    }

    public function isSuccessful(Request $r): bool
    {
        return $r->json('event_type') === 'PAYMENT.CAPTURE.COMPLETED';
    }

    public function extractEventId(Request $r): string { return (string) ($r->json('id') ?: $r->json('resource.id')); }

    public function extractEventTime(Request $r): ?\Carbon\Carbon
    {
        $t = $r->header('PAYPAL-TRANSMISSION-TIME');
        return $t ? \Carbon\Carbon::parse($t) : null; // M5
    }

    public function extractDeposit(Request $r): array
    {
        $res = $r->json('resource');
        return [
            (string) ($res['custom_id'] ?? $res['invoice_id'] ?? ''),
            (int) round(((float) ($res['amount']['value'] ?? 0)) * 100),
            strtoupper((string) ($res['amount']['currency'] ?? 'USD')),
        ];
    }
}
