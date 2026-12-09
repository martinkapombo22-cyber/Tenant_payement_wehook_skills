<?php
// examples/services/DepositCreditService.php — ordre de calcul unique (M7, M9)

namespace App\Payments;

use App\Models\Tenant;
use App\Models\TenantPaymentMethod;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;

class DepositCreditService
{
    /**
     * À appeler UNIQUEMENT depuis une DB::transaction existante (M7).
     * Ordre de calcul (04_COMMERCIAL_RULES.md):
     *   total_due  = gross * (1 + extra_fee_percent / 100)  // ce que paie le client
     *   credited   = gross * (1 + bonus_percent / 100)      // ce qui est crédité
     */
    public function credit(Tenant $tenant, TenantPaymentMethod $method, string $clientRef, int $amountMinor, string $currency): WalletTransaction
    {
        if (! DB::transactionLevel()) {
            throw new \LogicException('DepositCreditService::credit doit être appelé dans une DB::transaction'); // M7
        }

        $wallet = Wallet::where('tenant_id', $tenant->id)
            ->where('client_ref', $clientRef)
            ->lockForUpdate() // M7: verrouillage de la ligne de solde
            ->firstOrFail();

        $bonus = (int) round($amountMinor * ((float) $method->bonus_percent / 100)); // M9
        $credited = $amountMinor + $bonus;

        $tx = WalletTransaction::create([
            'tenant_id' => $tenant->id,
            'wallet_id' => $wallet->id,
            'payment_method_id' => $method->id,
            'type' => 'deposit',
            'gross_minor' => $amountMinor,
            'bonus_minor' => $bonus,
            'credited_minor' => $credited,
            'currency' => $currency,
        ]);

        $wallet->increment('balance_minor', $credited);

        return $tx;
    }
}
