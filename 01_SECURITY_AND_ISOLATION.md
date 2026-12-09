# 01 — Security & Tenant Isolation

## A. Isolation model (hard rules)

- **Single-tenant scope everywhere:** every Eloquent query on payment/provider tables MUST be scoped by `tenant_id`. Use global scopes, or an explicit `where('tenant_id', $tenant->id)` in every query. Never use `Model::all()` on tenant-scoped tables.
- **Route binding:** `/panel/{tenant}/...` resolves the tenant from the authenticated user's membership. A user of tenant A can never resolve tenant B's resources (404, not 403, to avoid tenant enumeration).
- **Webhook resolution by domain:** incoming `https://{tenant_domain}/api/payments/{gateway}/webhook` resolves the tenant from the host header, then the gateway from the slug, both scoped together. A webhook signed for tenant A must never validate against tenant B's secret.
- **Per-tenant secrets:** each tenant's `credentials` array is encrypted with the app key AND logically bound to `tenant_id`. Never share a provider secret between tenants.
- **Jobs/queues:** every queued job carries `tenant_id` and re-resolves the tenant before executing. Never rely on a global "current tenant" inside a worker.

## B. Secret storage & masking

- Store secrets with Laravel casts:
  - `tenant_payment_methods`: `'credentials' => 'encrypted:array'`
  - `tenant_providers`: `'api_key' => 'encrypted'`
- **Never render a stored secret.** In edit forms, display `Str::mask($value, '*', 2, -2)` (e.g. `si*************************************ex`) so the tenant confirms a key is configured without seeing it.
- Never put a secret in `<input value="...">`, logs, error messages, session data, or client-facing JSON.
- **Update rule:** if a submitted secret field is empty or contains `*`, keep the existing encrypted value instead of overwriting it with mask characters.

```php
// Zero-exposure key rotation
foreach ($request->credentials as $key => $value) {
    if ($value === '' || Str::contains($value, '*')) {
        continue; // keep existing encrypted value
    }
    $method->credentials[$key] = $value;
}
$method->save();
```

## C. Zero-Exposure Key Rotation (`Change key`)

- A minimal modal accepts only the new key; the old key is never fetched or sent to the client.
- After saving, immediately run a health check (balance test for providers, signature self-test for payment gateways) and update `status` (`active` / `invalid_key`) + `last_error_message`.

## D. Webhook-side security (summary, full pipeline in 03_WEBHOOK_VERIFICATION.md)

1. HMAC signature verification with the tenant's own secret.
2. Anti-replay: reject events older than 5 minutes.
3. Idempotency: unique `provider_event_id` per tenant; duplicates return 200 without re-crediting.
4. IP allowlist where the provider documents one (optional, never the only control).
5. Domain ownership verification: uploaded verification file or meta tag for providers that require it.

## E. Sessions & admin-side hygiene

- Admin panel sessions: HTTPS-only, `SameSite=Lax`, short idle timeout.
- All destructive actions (remove method, delete provider) require re-authentication or a confirmation token.
- Every create/update/toggle/delete shows a stackable Toast; errors never embed secrets or stack traces.
