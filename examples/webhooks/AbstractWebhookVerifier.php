<?php
// examples/webhooks/AbstractWebhookVerifier.php — squelette du vérificateur HMAC (M4, M5, M6)

namespace App\Payments;

use App\Models\Tenant;
use App\Models\TenantPaymentMethod;
use Illuminate\Http\Request;

abstract class AbstractWebhookVerifier
{
    abstract public function signatureValid(Request $request, array $credentials): bool;
    abstract public function extractEventId(Request $request): string;
    abstract public function extractEventTime(Request $request): ?\Carbon\Carbon;
    abstract public function extractDeposit(Request $request): array; // [client_ref, amount_minor, currency]

    public const MAX_AGE_SECONDS = 300; // M5: anti-rejeu < 5 minutes

    public function isReplay(Request $request): bool
    {
        $time = $this->extractEventTime($request);
        return $time !== null && $time->diffInSeconds(now()) > self::MAX_AGE_SECONDS;
    }

    public function isDuplicate(Tenant $tenant, Request $request): bool
    {
        return \App\Models\PaymentWebhookEvent::where('tenant_id', $tenant->id)
            ->where('provider_event_id', $this->extractEventId($request))
            ->exists();
    }
}

// Exemple concret: Cryptomus (voir providers/cryptomus.md)
class CryptomusVerifier extends AbstractWebhookVerifier
{
    public function signatureValid(Request $request, array $credentials): bool
    {
        $raw = $request->getContent(); // M4: TOUJOURS le corps brut, jamais ré-encodé
        $expected = base64_encode(md5($raw . $credentials['webhook_secret']));
        return hash_equals($expected, (string) $request->header('sign'));
    }

    public function extractEventId(Request $request): string
    {
        return (string) $request->json('uuid');
    }

    public function extractEventTime(Request $request): ?\Carbon\Carbon
    {
        $ts = $request->json('created_at'); // epoch
        return $ts ? \Carbon\Carbon::createFromTimestampUTC((int) $ts) : null;
    }

    public function extractDeposit(Request $request): array
    {
        $d = $request->json('order_amount') ?? $request->json('amount');
        return [
            (string) ($request->json('order_id') ?? $request->json('payer_amount_currency')),
            (int) round(((float) $d) * 100), // unités mineures entières
            (string) ($request->json('currency') ?? 'USD'),
        ];
    }
}
