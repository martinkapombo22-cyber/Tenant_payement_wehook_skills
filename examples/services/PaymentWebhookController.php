<?php
// examples/services/PaymentWebhookController.php — full pipeline (M1 to M8)

namespace App\Http\Controllers\Api\Payments;

use App\Models\PaymentWebhookEvent;
use App\Models\Tenant;
use App\Models\TenantPaymentMethod;
use App\Payments\AbstractWebhookVerifier;
use App\Payments\DepositCreditService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentWebhookController extends Controller
{
    public function __invoke(Request $request, string $gateway)
    {
        // 1. M1: tenant resolution BY DOMAIN, method scoped by tenant
        $tenant = Tenant::where('domain', $request->host())->firstOrFail();
        $method = TenantPaymentMethod::forTenant($tenant->id)
            ->where('gateway', $gateway)
            ->where('is_active', true)
            ->firstOrFail();

        /** @var AbstractWebhookVerifier $verifier — per-gateway scheme (providers/*.md) */
        $verifier = AbstractWebhookVerifier::for($gateway);

        // 2. M4/M5/M6: signature -> success -> anti-replay -> idempotency
        if (! $verifier->signatureValid($request, $method->credentials ?? [])) {
            $this->record($tenant, $method, $verifier, $request, 'invalid_signature');
            return response()->noContent(); // M8: silent 204
        }
        if (! $verifier->isSuccessful($request)) {
            return response()->noContent(); // failed/pending event: never credited
        }
        if ($verifier->isReplay($request)) {
            $this->record($tenant, $method, $verifier, $request, 'replay');
            return response()->noContent();
        }
        if ($verifier->isDuplicate($tenant, $request)) {
            return response()->noContent(); // duplicate already processed
        }

        [$clientRef, $amountMinor, $currency] = $verifier->extractDeposit($request);

        // 5. Amount / limits validation
        if ($amountMinor <= 0
            || ($method->min_amount && $amountMinor < (int) round($method->min_amount * 100))
            || ($method->max_amount && $amountMinor > (int) round($method->max_amount * 100))) {
            $this->record($tenant, $method, $verifier, $request, 'amount_rejected');
            return response()->noContent();
        }

        // 7. M7: atomic credit with row locking
        try {
            DB::transaction(function () use ($tenant, $method, $verifier, $request, $clientRef, $amountMinor, $currency) {
                // inserting the event locks idempotency (M6)
                PaymentWebhookEvent::create([
                    'tenant_id' => $tenant->id,
                    'payment_method_id' => $method->id,
                    'provider_event_id' => $verifier->extractEventId($request),
                    'status' => 'processed',
                    'payload' => $this->sanitized($request), // N3: no signature/secret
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
        } catch (UniqueConstraintViolationException) {
            return response()->noContent(); // M6: concurrent duplicate delivery
        }

        return response()->noContent();
    }

    // N3: never store/log raw content containing signatures or secrets
    private function sanitized(Request $request): array
    {
        $data = $request->json()->all();
        unset($data['sign'], $data['signature'], $data['hash'], $data['secret'], $data['md5sig']);
        return $data;
    }

    // Audit row for rejected events. Failure audits never claim the M6 idempotency
    // slot: the stored id is suffixed so a later valid delivery can still be credited.
    private function record(Tenant $tenant, TenantPaymentMethod $method, AbstractWebhookVerifier $verifier, Request $request, string $status): void
    {
        try {
            PaymentWebhookEvent::create([
                'tenant_id' => $tenant->id,
                'payment_method_id' => $method->id,
                'provider_event_id' => ($verifier->extractEventId($request) ?: uniqid('', true)) . '#' . $status . '-' . bin2hex(random_bytes(4)),
                'status' => $status,
                'payload' => $this->sanitized($request),
                'processed_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            // audit row could not be written (never blocks the response): ignore
        }
    }
}
