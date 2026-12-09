<?php
// examples/webhooks/verifiers/SkrillVerifier.php — M4 (md5 legacy scheme, documented), M5, M6
namespace App\Payments\Verifiers;

use App\Payments\AbstractWebhookVerifier;
use Illuminate\Http\Request;

class SkrillVerifier extends AbstractWebhookVerifier
{
    // M4 (documented legacy exception): md5sig over concatenated fields with the secret word.
    public function signatureValid(Request $r, array $c): bool
    {
        $f = $r->all(); // form-encoded POST
        if (($f['status'] ?? '') !== '2') return false; // 2 = processed; pending/failed never passes
        $fields = [
            'merchant_id', 'transaction_id', 'mb_transaction_id', 'amount',
            'amount2', 'currency', 'status',
        ];
        $joined = '';
        foreach ($fields as $k) $joined .= (string) ($f[$k] ?? '') . ':';
        $expected = strtoupper(md5($joined . $c['secret_word']));
        return hash_equals($expected, (string) ($f['md5sig'] ?? ''));
    }

    public function extractEventId(Request $r): string { return (string) $r->input('mb_transaction_id'); }

    public function extractEventTime(Request $r): ?\Carbon\Carbon
    {
        $t = $r->input('transaction_date');
        return $t ? \Carbon\Carbon::parse($t) : null; // M5
    }

    public function extractDeposit(Request $r): array
    {
        return [
            (string) $r->input('user_id'), // tenant-local client reference (M2)
            (int) round(((float) $r->input('amount')) * 100),
            (string) $r->input('currency', 'USD'),
        ];
    }
}
