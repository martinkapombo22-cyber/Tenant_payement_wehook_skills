# 08 — Acceptance Checklist

Security & isolation:
- [ ] A panel owner can never see a stored provider API key or payment secret in plain text (systematic `si****ex` masking, nothing in the DOM).
- [ ] Every tenant-scoped query filters by `tenant_id`; cross-tenant access returns 404.
- [ ] Webhooks resolve tenant by domain; a secret from tenant A never validates tenant B's event.
- [ ] Updating with an empty or `*`-masked secret field keeps the existing encrypted value.

Webhook pipeline:
- [ ] Every automatic deposit verifies the HMAC signature over the raw body.
- [ ] Events older than 5 minutes are rejected (anti-replay).
- [ ] `(tenant_id, provider_event_id)` uniqueness guarantees idempotency; duplicates return 200 without re-crediting.
- [ ] `bonus_percent` and `extra_fee_percent` are applied by the single `DepositCreditService`, inside a `DB::transaction` with `lockForUpdate()`.
- [ ] Amounts are integer minor units internally; `min_amount`/`max_amount` re-checked on webhook.

Providers:
- [ ] 1-click auto-provisioning between two internal panels runs with no external HTTP call and creates credentials in one atomic transaction.
- [ ] Health check sets `invalid_key` + red `last_error_message` on auth failures; key rotation never re-exposes the old key.

UX:
- [ ] No-code flow: catalog → paste keys listed in the provider guide → auto-generated webhook URL with copy-in-1-click → optional domain verification (file/meta tag) → health test.
- [ ] Toggle ON/OFF, drag & drop `sort_order`, 5 commercial rules, and `Remove method` all operational.
- [ ] Every create/update/activate/delete shows a stackable Toast.
