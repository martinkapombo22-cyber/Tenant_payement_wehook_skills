<?php
// examples/webhooks/verifiers/CoinGateVerifier.php — M5, M6, N4
namespace App\Payments\Verifiers;

use App\Payments\AbstractWebhookVerifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class CoinGateVerifier extends AbstractWebhookVerifier
{
    // N4: the callback carries only a per-order token; per the official recommendation the
    // order is re-fetched server-side and only the fetched status "paid" is trusted.
    public function signatureValid(Request $r, array $c): bool
    {
        $id = (string) ($r->input('id') ?? '');
        if ($id === '' || empty($c['api_token'])) return false;

        $expectedToken = (string) ($c['callback_token'] ?? '');
        if ($expectedToken !== '' && !hash_equals($expectedToken, (string) $r->input('token'))) {
            return false;
        }

        $order = Http::withHeaders(['Authorization' => 'Token ' . $c['api_token']])
            ->get('https://api.coingate.com/v2/orders/' . rawurlencode($id))->json();
        return is_array($order) && ($order['status'] ?? '') === 'paid';
    }

    public function isSuccessful(Request $r): bool { return true; } // status enforced server-side above

    public function extractEventId(Request $r): string { return (string) $r->input('id'); }

    public function extractEventTime(Request $r): ?\Carbon\Carbon { return null; }

    public function extractDeposit(Request $r): array
    {
        if ($this->credentials === []) {
            return ['', 0, 'USD']; // fail closed: credentials must be injected via using()
        }
        $order = Http::withHeaders(['Authorization' => 'Token ' . $this->credentials['api_token']])
            ->get('https://api.coingate.com/v2/orders/' . rawurlencode((string) $r->input('id')))->json();
        if (!is_array($order)) return ['', 0, 'USD'];
        return [
            (string) ($order['order_id'] ?? ''),
            (int) round(((float) ($order['price_amount'] ?? 0)) * 100),
            (string) ($order['price_currency'] ?? 'USD'),
        ];
    }
}
