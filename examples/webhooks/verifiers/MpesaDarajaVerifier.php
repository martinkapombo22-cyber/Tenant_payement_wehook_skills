<?php
// examples/webhooks/verifiers/MpesaDarajaVerifier.php — M5, M6 (+ optional Basic Auth)
namespace App\Payments\Verifiers;

use App\Payments\AbstractWebhookVerifier;
use Illuminate\Http\Request;

class MpesaDarajaVerifier extends AbstractWebhookVerifier
{
    // M4 (Daraja callbacks carry no HMAC): if the portal configured a gateway token,
    // require it via Basic auth; otherwise rely on CheckoutRequestID matching + M5.
    public function signatureValid(Request $r, array $c): bool
    {
        $token = $c['callback_token'] ?? '';
        if ($token === '') return true; // documented limitation: match-based instead
        $expected = 'Basic ' . base64_encode($token . ':');
        return hash_equals($expected, (string) $r->header('Authorization'));
    }

    public function extractEventId(Request $r): string
    {
        return (string) ($r->json('Body.stkCallback.CheckoutRequestID')
            ?? $r->json('Body.stkCallback.CheckoutRequestId')
            ?? $r->json('CheckoutRequestID')
            ?? $r->json('CheckoutRequestId'));
    }

    public function extractEventTime(Request $r): ?\Carbon\Carbon { return now(); }

    public function isSuccessful(Request $r): bool
    {
        return (int) $r->json('Body.stkCallback.ResultCode') === 0; // 0 = success, anything else: reject
    }

    public function extractDeposit(Request $r): array
    {
        $cb = $r->json('Body.stkCallback');
        $amount = 0; $phone = '';
        foreach ($cb['CallbackMetadata']['Item'] ?? [] as $item) {
            if (($item['Name'] ?? '') === 'Amount') $amount = (float) $item['Value'];
            if (($item['Name'] ?? '') === 'PhoneNumber') $phone = (string) $item['Value'];
        }
        return [ $phone, (int) round($amount * 100), 'KES' ];
    }
}
