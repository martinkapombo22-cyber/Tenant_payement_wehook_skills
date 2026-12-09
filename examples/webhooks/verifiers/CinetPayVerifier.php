<?php
// examples/webhooks/verifiers/CinetPayVerifier.php — M4 (server-to-server), M5, M6, N4
namespace App\Payments\Verifiers;

use App\Payments\AbstractWebhookVerifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class CinetPayVerifier extends AbstractWebhookVerifier
{
    // N4: CinetPay has no local HMAC; call the official check API from the server only.
    public function signatureValid(Request $r, array $c): bool
    {
        $body = $r->json()->all();
        if (($body['type'] ?? '') !== 'PAYMENT') return false;

        $token = $body['data']['token'] ?? '';
        $siteId = $c['site_id'];

        $resp = Http::asForm()->post('https://api-checkout.cinetpay.com/v2/payment/check', [
            'apikey'   => $c['api_key'],
            'site_id'  => $siteId,
            'token'    => $token,
        ])->json();

        return (($resp['code'] ?? null) === '00') && ($resp['data']['status'] ?? '') === 'ACCEPTED';
    }

    public function extractEventId(Request $r): string { return (string) $r->json('data.token'); }

    public function extractEventTime(Request $r): ?\Carbon\Carbon
    {
        $t = $r->json('data.payment_date');
        return $t ? \Carbon\Carbon::parse($t) : null; // M5
    }

    public function extractDeposit(Request $r): array
    {
        $d = $r->json('data');
        return [
            (string) ($d['custom_field'] ?? ''), // must carry the tenant-local client reference (M2)
            (int) round(((float) ($d['amount'] ?? 0)) * 100),
            (string) ($d['currency'] ?? 'XOF'),
        ];
    }
}
