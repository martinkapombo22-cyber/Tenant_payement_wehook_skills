<?php
// examples/webhooks/verifiers/PerfectMoneyVerifier.php — N10 (no cryptographic local verification), M5, M6
namespace App\Payments\Verifiers;

use App\Payments\AbstractWebhookVerifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class PerfectMoneyVerifier extends AbstractWebhookVerifier
{
    // N10: Perfect Money status callbacks carry a V2_HASH but it is MD5-based and weak;
    // there is NO trusted local check. The batch is confirmed server-side instead.
    public function signatureValid(Request $r, array $c): bool
    {
        return $this->verifyBatch($r, $c);
    }

    // N10: mandatory server-side batch confirmation against acct/history.asp.
    public function verifyBatch(Request $r, array $c): bool
    {
        $batch = (string) $r->input('PAYMENT_BATCH_NUM');
        if ($batch === '') return false;

        $params = [
            'AccountID'       => $c['account_id'],
            'PassPhrase'      => $c['passphrase'],
            'startmonth'      => now()->subDays(2)->format('m'),
            'startday'        => now()->subDays(2)->format('d'),
            'startyear'       => now()->subDays(2)->format('Y'),
            'endmonth'        => now()->format('m'),
            'endday'          => now()->format('d'),
            'endyear'         => now()->format('Y'),
        ];

        $xml = Http::asForm()->get('https://perfectmoney.is/acct/history.asp', $params)->body();
        return str_contains($xml, '<batch>' . $batch . '</batch>');
    }

    public function extractEventId(Request $r): string { return (string) $r->input('PAYMENT_BATCH_NUM'); }

    public function extractEventTime(Request $r): ?\Carbon\Carbon
    {
        $t = $r->input('TIMESTAMPGMT');
        return $t ? \Carbon\Carbon::createFromTimestampUTC((int) $t) : null; // M5
    }

    public function extractDeposit(Request $r): array
    {
        return [
            (string) $r->input('PAYMENT_ID'), // tenant-local client reference (M2)
            (int) round(((float) $r->input('PAYMENT_AMOUNT')) * 100),
            (string) $r->input('PAYMENT_UNITS', 'USD'),
        ];
    }
}
