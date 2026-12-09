# 05 — Database Schema (PostgreSQL, Laravel migrations)

## tenant_payment_methods

| Column | Type | Notes |
|---|---|---|
| id | uuid pk | |
| tenant_id | uuid fk, index | with unique `(tenant_id, gateway)` |
| gateway | varchar(50) | `manual`, `cinetpay`, `cryptomus`, `paypal`, ... |
| display_name | varchar(100) | shown to clients |
| icon | varchar(255) nullable | |
| credentials | jsonb | cast `encrypted:array` |
| description | text nullable | client-facing instructions |
| bonus_percent | decimal(5,2) default 0 | |
| extra_fee_percent | decimal(5,2) default 0 | |
| min_total_spent | decimal(15,2) nullable | |
| min_amount / max_amount | decimal(15,2) nullable | |
| no_kyc_required | boolean default false | |
| is_active | boolean default true | toggle |
| sort_order | integer default 0 | drag & drop |
| status | varchar(20) default 'active' | `active`, `invalid_key`, `unreachable` |
| last_error_message | text nullable | shown in red under the method |
| timestamps | | |

## payment_webhook_events (idempotency + audit)

| Column | Type | Notes |
|---|---|---|
| id | uuid pk | |
| tenant_id | uuid fk | **unique (tenant_id, provider_event_id)** |
| payment_method_id | uuid fk | |
| provider_event_id | varchar(191) | provider's transaction/event id |
| status | varchar(30) | `processed`, `invalid_signature`, `replay`, `duplicate`, `amount_rejected` |
| payload | jsonb | sanitized (no secrets/signatures) |
| processed_at | timestamp nullable | |

## tenant_providers (SMM providers, see 07)

| Column | Type | Notes |
|---|---|---|
| id | uuid pk | |
| tenant_id | uuid fk | |
| directory_id | uuid fk → provider_directory | |
| api_key | text | cast `encrypted` |
| balance | decimal(15,2) nullable | last known |
| status | varchar(20) | `active`, `invalid_key`, `unreachable` |
| last_error_message | text nullable | |
| timestamps | | |

## provider_directory (global)

| Column | Type | Notes |
|---|---|---|
| id | uuid pk | |
| domain | varchar(191) unique | `growfollows.com` |
| api_url | varchar(255) | `https://{domain}/api/v2` |
| favicon_url | varchar(255) nullable | |
| is_internal_tenant | boolean default false | internal panel |
| internal_tenant_id | uuid nullable | set when internal |
| is_sponsored | boolean default false | sponsored listing on top |
| status | varchar(20) | `active`, `unverified` |
| timestamps | | |

## Migration essentials

```php
Schema::create('payment_webhook_events', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->uuid('tenant_id');
    $table->uuid('payment_method_id');
    $table->string('provider_event_id', 191);
    $table->string('status', 30);
    $table->jsonb('payload');
    $table->timestamp('processed_at')->nullable();
    $table->timestamps();
    $table->unique(['tenant_id', 'provider_event_id']);
    $table->index(['tenant_id', 'payment_method_id']);
});
```

- Wallet/balance columns use `decimal(15,2)`; internal math uses integer minor units.
- Every tenant-scoped table indexes `tenant_id`.
