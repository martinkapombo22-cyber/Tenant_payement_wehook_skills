<?php
// examples/migrations/2024_01_01_000001_create_tenant_payment_tables.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Passerelles de paiement par tenant (no-code)
        Schema::create('tenant_payment_methods', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('gateway', 50);
            $table->string('display_name', 100);
            $table->string('icon', 255)->nullable();
            $table->jsonb('credentials');              // cast 'encrypted:array'
            $table->text('description')->nullable();
            $table->decimal('bonus_percent', 5, 2)->default(0);
            $table->decimal('extra_fee_percent', 5, 2)->default(0);
            $table->decimal('min_total_spent', 15, 2)->nullable();
            $table->decimal('min_amount', 15, 2)->nullable();
            $table->decimal('max_amount', 15, 2)->nullable();
            $table->boolean('no_kyc_required')->default(false);
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->string('status', 20)->default('active'); // active|invalid_key|unreachable
            $table->text('last_error_message')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'gateway']);  // M8: un tenant = une config par passerelle
            $table->index('tenant_id');
        });

        // Idempotence + audit des webhooks (M6)
        Schema::create('payment_webhook_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('payment_method_id');
            $table->string('provider_event_id', 191);
            $table->string('status', 30); // processed|invalid_signature|replay|duplicate|amount_rejected
            $table->jsonb('payload');                      // payload SANITISE (N3)
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'provider_event_id']); // M6
            $table->index(['tenant_id', 'payment_method_id']);
        });

        // Fournisseurs SMM connectés par tenant
        Schema::create('tenant_providers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('directory_id');
            $table->text('api_key');                       // cast 'encrypted'
            $table->decimal('balance', 15, 2)->nullable();
            $table->string('status', 20)->default('active');
            $table->text('last_error_message')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'directory_id']);
        });

        // Annuaire global des fournisseurs SMM
        Schema::create('provider_directory', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('domain', 191)->unique();
            $table->string('api_url', 255);
            $table->string('favicon_url', 255)->nullable();
            $table->boolean('is_internal_tenant')->default(false);
            $table->uuid('internal_tenant_id')->nullable();
            $table->boolean('is_sponsored')->default(false);
            $table->string('status', 20)->default('unverified');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_webhook_events');
        Schema::dropIfExists('tenant_payment_methods');
        Schema::dropIfExists('tenant_providers');
        Schema::dropIfExists('provider_directory');
    }
};
