<?php
// examples/webhooks/verifiers/BtcpayVerifier.php — M4, M5, M6, N4
namespace App\Payments\Verifiers;

use App\Payments\AbstractWebhookVerifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class BtcpayVerifier extends AbstractWebhookVerifier
{
    // M4: "BTCPay-Sig: sha256=<hex>" — HMAC-SHA256 over the RAW body with the webhook secret.
    public function signatureValid(Request $r, array $c): bool
    {
        $secret = $c['webhook_secret'] ?? '';
        if ($secret === '') return false;
        $sig = (string) $r->header('BTCPay-Sig');
        if (!str_starts_with($sig, 'sha256=')) return false;
        $expected = 'sha256=' . hash_hmac('sha256', $r->getContent(), (string) $secret);
        return hash_equals($expected, $sig);
    }

    // Docs: credit only on InvoiceSettled (the invoice is fully paid).
    public function isSuccessful(Request $r): bool { return $r->json('type') === 'InvoiceSettled'; }

    public function extractEventId(Request $r): string { return (string) $r->json('invoiceId'); }

    public function extractEventTime(Request $r): ?\Carbon\Carbon
    {
        $ts = $r->json('timestamp');
        return $ts ? \Carbon\Carbon::createFromTimestampUTC((int) $ts) : null; // M5
    }

    // N4: the webhook payload carries no amount — re-fetch the invoice via the Greenfield API.
    // Inject credentials first: VerifierFactory::for('btcpay')->using($credentials).
    public function extractDeposit(Request $r): array
    {
        if ($this->credentials === []) {
            return ['', 0, 'USD']; // fail closed: no credentials -> no unverified credit (N10)
        }
        $inv = Http::withHeaders(['Authorization' => 'token ' . $this->credentials['api_key']])
            ->get(rtrim($this->credentials['server_url'], '/') . '/api/v1/stores/'
                . rawurlencode((string) $r->json('storeId')) . '/invoices/' . rawurlencode((string) $r->json('invoiceId')))
            ->json();
        if (!is_array($inv) || ($inv['status'] ?? '') !== 'Settled') {
            return ['', 0, 'USD']; // fail closed
        }
        return [
            (string) ($inv['metadata']['orderId'] ?? $r->json('metadata.orderId') ?? ''),
            (int) round(((float) ($inv['amount'] ?? 0)) * 100),
            (string) ($inv['currency'] ?? 'USD'),
        ];
    }
}
