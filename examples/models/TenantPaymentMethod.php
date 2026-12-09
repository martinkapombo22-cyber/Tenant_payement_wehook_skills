<?php
// examples/models/TenantPaymentMethod.php — models with encrypted casts (M2) and scopes (M1)

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantPaymentMethod extends Model
{
    protected $keyType = 'uuid';
    public $incrementing = false;

    protected $casts = [
        'credentials' => 'encrypted:array', // M2: secrets encrypted at rest
        'bonus_percent' => 'decimal:2',
        'extra_fee_percent' => 'decimal:2',
        'min_total_spent' => 'decimal:2',
        'min_amount' => 'decimal:2',
        'max_amount' => 'decimal:2',
        'no_kyc_required' => 'boolean',
        'is_active' => 'boolean',
    ];

    protected $hidden = ['credentials']; // never serialized as-is

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    // M1: mandatory scope — every access goes through it
    public function scopeForTenant($query, string $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }

    // M3: display masking — the raw value is NEVER returned
    public function maskedCredentials(): array
    {
        $out = [];
        foreach ($this->credentials ?? [] as $k => $v) {
            $out[$k] = \Illuminate\Support\Str::mask((string) $v, '*', 2, -2); // si****ex
        }
        return $out;
    }

    // N7: update without overwriting an existing secret with an empty/masked value
    public function mergeCredentials(array $submitted): void
    {
        $credentials = $this->credentials ?? [];
        foreach ($submitted as $k => $v) {
            if ($v === '' || str_contains((string) $v, '*')) {
                continue; // keep the existing encrypted value
            }
            $credentials[$k] = $v;
        }
        $this->credentials = $credentials;
    }
}

class TenantProvider extends Model
{
    protected $keyType = 'uuid';
    public $incrementing = false;

    protected $casts = [
        'api_key' => 'encrypted', // M2
        'balance' => 'decimal:2',
    ];

    protected $hidden = ['api_key'];

    public function scopeForTenant($query, string $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }
}
