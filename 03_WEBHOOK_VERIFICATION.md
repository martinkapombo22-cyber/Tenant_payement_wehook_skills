# 03 — Webhook Verification Pipeline

Every automatic deposit on `https://{tenant_domain}/api/payments/{gateway}/webhook` passes this pipeline in order. Any failure = HTTP 200 with internal failure log (never leak details to the caller) and no crediting.

## Pipeline (in order)

1. **Tenant & method resolution:** resolve tenant by domain, method by gateway slug + `tenant_id`. Unknown pair → drop.
2. **Signature verification (HMAC):**
   - Compute HMAC over the raw body (never parsed-then-re-serialized) with the tenant's stored secret.
   - Compare with `hash_equals()` (constant time). Provider-specific schemes (headers, query params) are in `providers/`.
3. **Anti-replay:** event timestamp/`created_at` from provider must be younger than 5 minutes. Reject otherwise.
4. **Idempotency:** unique constraint on `(tenant_id, provider_event_id)` in `payment_webhook_events`. If the event was already processed, return 200 and do nothing.
5. **Validation of amount & currency:** amount > 0, currency matches the method's configured currency; check `min_amount`/`max_amount`.
6. **Commercial rules:** apply `extra_fee_percent` (charged to client) and `bonus_percent` (credited on top), skip the method if the client's lifetime spent < `min_total_spent` (webhooks bypass `min_total_spent`, that rule gates the deposit page only).
7. **Crediting inside `DB::transaction()`:**
   - Insert webhook event row (locks idempotency first).
   - Lock the client's balance row (`lockForUpdate()`).
   - Insert `wallet_transactions` row with computed net amount.
   - Increment balance.
   - Commit.

## Laravel skeleton

```php
public function handle(Request $request, string $gateway)
{
    $tenant = Tenant::whereDomain($request->host())->firstOrFail();
    $method = TenantPaymentMethod::where('tenant_id', $tenant->id)
        ->where('gateway', $gateway)->where('is_active', true)->firstOrFail();

    $verifier = WebhookVerifier::for($gateway); // see providers/*.md

    if (! $verifier->signatureValid($request, $method->credentials)) {
        WebhookEvent::create(['tenant_id' => $tenant->id, 'gateway' => $gateway,
            'status' => 'invalid_signature', 'payload' => $this->sanitized($request)]);
        return response()->noContent(); // 200, silently drop
    }

    if ($verifier->isReplay($request) || $verifier->isDuplicate($tenant, $request)) {
        return response()->noContent();
    }

    DB::transaction(function () use ($verifier, $tenant, $method, $request) {
        $verifier->recordAndCredit($tenant, $method, $request);
    });

    return response()->noContent();
}
```

## Rules

- Never log raw payloads containing signatures or secrets; store a sanitized payload.
- Amounts are stored as integer minor units (cents) to avoid float errors.
- Manual methods skip steps 2-5: an admin validates the deposit manually in a `DB::transaction` with an audit trail.
- All crediting paths share one `DepositCreditService` so bonus/fee logic is applied consistently.
