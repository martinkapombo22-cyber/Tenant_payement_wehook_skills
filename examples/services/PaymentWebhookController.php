<?php
// examples/services/PaymentWebhookController.php — pipeline complet (M1 à M8)

namespace App\Http\Controllers\Api\Payments;

use App\Models\PaymentWebhookEvent;
use App\Models\Tenant;
use App\Models\TenantPaymentMethod;
use App\Payments\AbstractWebhookVerifier;
use App\Payments\DepositCreditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentWebhookController extends Controller
{
    public function __invoke(Request $request, string $gateway)
    {
        // 1. M1: résolution du tenant PAR DOMAINE, méthode scopée par tenant
        $tenant = Tenant::where('domain', $request->host())->firstOrFail();
        $method = TenantPaymentMethod::forTenant($tenant->id)
            ->where('gateway', $gateway)
            ->where('is_active', true)
            ->firstOrFail();

        /** @var AbstractWebhookVerifier $verifier — schéma par passerelle (providers/*.md) */
        $verifier = AbstractWebhookVerifier::for($gateway);

        // 2. M4/M5/M6: signature -> anti-rejeu -> idempotence
        if (! $verifier->signatureValid($request, $method->credentials ?? [])) {
            $this->record($tenant, $method, $verifier, $request, 'invalid_signature');
            return response()->noContent(); // M8: 204 silencieux
        }
        if ($verifier->isReplay($request)) {
            $this->record($tenant, $method, $verifier, $request, 'replay');
            return response()->noContent();
        }
        if ($verifier->isDuplicate($tenant, $request)) {
            return response()->noContent(); // doublon déjà traité
        }

        [$clientRef, $amountMinor, $currency] = $verifier->extractDeposit($request);

        // 5. Validation montant / limites
        if ($amountMinor <= 0
            || ($method->min_amount && $amountMinor < (int) round($method->min_amount * 100))
            || ($method->max_amount && $amountMinor > (int) round($method->max_amount * 100))) {
            $this->record($tenant, $method, $verifier, $request, 'amount_rejected');
            return response()->noContent();
        }

        // 7. M7: crédit atomique avec verrouillage
        DB::transaction(function () use ($tenant, $method, $verifier, $request, $clientRef, $amountMinor, $currency) {
            // l'insertion de l'événement verrouille l'idempotence
            PaymentWebhookEvent::create([
                'tenant_id' => $tenant->id,
                'payment_method_id' => $method->id,
                'provider_event_id' => $verifier->extractEventId($request),
                'status' => 'processed',
                'payload' => $this->sanitized($request), // N3: pas de signature/secret
                'processed_at' => now(),
            ]);

            app(DepositCreditService::class)->credit(
                tenant: $tenant,
                method: $method,
                clientRef: $clientRef,
                amountMinor: $amountMinor,
                currency: $currency,
            );
        });

        return response()->noContent();
    }

    // N3: ne jamais stocker/logger le brut contenant signature ou secrets
    private function sanitized(Request $request): array
    {
        $data = $request->json()->all();
        unset($data['sign'], $data['signature'], $data['hash'], $data['secret']);
        return $data;
    }
}
