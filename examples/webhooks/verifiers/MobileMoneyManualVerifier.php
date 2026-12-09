<?php
// examples/webhooks/verifiers/MobileMoneyManualVerifier.php — manual modes (Orange Money, Airtel Money, Vodacom M-PESA, Afrimoney, bank transfer)
// Manual methods have NO automated webhook. Per the skill: they follow the admin validation
// flow (staff confirms the transfer in the panel), NOT this automated pipeline.
namespace App\Payments\Verifiers;

use App\Payments\AbstractWebhookVerifier;
use Illuminate\Http\Request;

class MobileMoneyManualVerifier extends AbstractWebhookVerifier
{
    public function signatureValid(Request $r, array $c): bool { return false; } // no webhook exists
    public function extractEventId(Request $r): string { return ''; }
    public function extractDeposit(Request $r): array { return ['', 0, 'USD']; }
}
