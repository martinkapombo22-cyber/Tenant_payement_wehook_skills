<?php
// examples/webhooks/verifiers/CoinpaymentsVerifier.php — M4, M5, M6
namespace App\Payments\Verifiers;

use App\Payments\AbstractWebhookVerifier;
use Illuminate\Http\Request;

class CoinpaymentsVerifier extends AbstractWebhookVerifier
{
    // M4: canonical = BOM + "POST" + registered URL + client header + timestamp header + RAW body,
    // signature = base64(HMAC-SHA256(canonical, client_secret)) vs X-CoinPayments-Signature.
    public function signatureValid(Request $r, array $c): bool
    {
        $clientId = (string) ($c['client_id'] ?? '');
        $secret   = (string) ($c['client_secret'] ?? '');
        $url      = (string) ($c['webhook_url'] ?? '');
        if ($clientId === '' || $secret === '' || $url === '') return false;

        $hClient = (string) $r->header('X-CoinPayments-Client');
        $hTs     = (string) $r->header('X-CoinPayments-Timestamp');
        $hSig    = (string) $r->header('X-CoinPayments-Signature');
        if ($hClient === '' || $hTs === '' || $hSig === '' || !hash_equals($clientId, $hClient)) return false;

        $canonical = "\u{FEFF}" . 'POST' . $url . $hClient . $hTs . (string) $r->getContent();
        $expected  = base64_encode(hash_hmac('sha256', $canonical, $secret, true));
        return hash_equals($expected, $hSig);
    }

    // Docs: subscribe in camelCase, receive PascalCase — compare case-insensitively.
    public function isSuccessful(Request $r): bool
    {
        return strcasecmp((string) $r->json('type'), 'InvoiceCompleted') === 0;
    }

    public function extractEventId(Request $r): string { return (string) ($r->json('invoiceId') ?? $r->json('id')); }

    // M5: UTC ISO-8601 timestamp without a zone suffix, ~5-minute window (AbstractWebhookVerifier).
    public function extractEventTime(Request $r): ?\Carbon\Carbon
    {
        $ts = (string) $r->header('X-CoinPayments-Timestamp');
        if ($ts === '') return null;
        try {
            return \Carbon\Carbon::createFromFormat('Y-m-d\TH:i:s', $ts, 'UTC');
        } catch (\Throwable) {
            return null;
        }
    }

    // Payload field names follow the CoinPayments payload reference (integration dashboard).
    public function extractDeposit(Request $r): array
    {
        return [
            (string) ($r->json('customId') ?? $r->json('orderId') ?? ''),
            (int) round(((float) ($r->json('amount') ?? $r->json('invoiceAmount') ?? 0)) * 100),
            (string) ($r->json('currency') ?? $r->json('invoiceCurrency') ?? 'USD'),
        ];
    }
}
