<?php
// examples/webhooks/AbstractWebhookVerifier.php — base verifier; concrete verifiers live in verifiers/
namespace App\Payments;

use App\Models\Tenant;
use App\Payments\Verifiers\VerifierFactory;
use Illuminate\Http\Request;

abstract class AbstractWebhookVerifier
{
    abstract public function signatureValid(Request $request, array $credentials): bool;
    abstract public function extractEventId(Request $request): string;
    abstract public function extractEventTime(Request $request): ?\Carbon\Carbon;
    abstract public function extractDeposit(Request $request): array; // [client_ref, amount_minor, currency]

    /** @var array<string, mixed> Tenant credentials (decrypted), injected via using().
     *  Needed by verifiers whose deposit data must be re-fetched server-side (BTCPay, CoinGate). */
    protected array $credentials = [];

    /** Inject the tenant's decrypted credentials. Call after VerifierFactory::for(): ->using($credentials). */
    public function using(array $credentials): static
    {
        $this->credentials = $credentials;
        return $this;
    }

    public const MAX_AGE_SECONDS = 300; // M5: anti-replay < 5 minutes

    /**
     * Whether the event represents a SUCCESSFUL payment (event type / status check).
     * Default: true. Override per gateway so failed/pending events are never credited.
     */
    public function isSuccessful(Request $request): bool
    {
        return true;
    }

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

    /** Resolve the concrete verifier for a gateway slug (see VerifierFactory). */
    public static function for(string $gateway): static
    {
        return VerifierFactory::for($gateway);
    }
}
