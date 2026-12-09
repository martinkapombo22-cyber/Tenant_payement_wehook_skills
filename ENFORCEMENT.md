# ENFORCEMENT.md — Strict contract (MUST / NEVER)

Non-negotiable contract for any implementation, any AI agent or any developer using this Skill. Every rule is **CI-checkable** (grep/AST given as a hint).

## MUST

| # | Rule | Suggested CI check |
|---|---|---|
| M1 | Every query on a tenant-scoped table (`tenant_payment_methods`, `tenant_providers`, `payment_webhook_events`, `wallet*`) filters by `tenant_id`. | Reject any Eloquent query on these models without `tenant_id` or a global scope. |
| M2 | Secrets are stored via `encrypted:array` / `encrypted` casts. | Inspect model casts. |
| M3 | Any displayed secret value goes through `Str::mask($v, '*', 2, -2)`. | Grep `credentials` in views/JSON: never a raw value. |
| M4 | The webhook signature is verified against the **raw body** with `hash_equals`. | Reject any `json_decode` before signature computation. |
| M5 | Anti-replay: any event older than 5 minutes is rejected. | Unit test with an old timestamp. |
| M6 | Idempotency: unique constraint `(tenant_id, provider_event_id)` + duplicates ignored. | Test: calling the same webhook twice -> exactly one credit. |
| M7 | Every balance credit runs inside `DB::transaction` with `lockForUpdate` on the balance row. | Concurrency test (two simultaneous webhooks). |
| M8 | Any invalid webhook response is `200/204` without an informative body. | Test: invalid signature -> 204, no echo. |
| M9 | Bonus and fees follow the calculation order of `04_COMMERCIAL_RULES.md` (`total_due` and `credited` computed from `gross`). | `DepositCreditService` unit tests. |
| M10 | Key rotation never re-exposes the old key: the modal only receives the new value. | Grep any `value=` of an existing secret field. |

## NEVER

| # | Rule |
|---|---|
| N1 | NEVER `Model::all()` on a tenant-scoped table. |
| N2 | NEVER store a secret in plain text (raw text column, config, per-tenant .env). |
| N3 | NEVER log a raw webhook payload (signature/secret included). Always sanitize. |
| N4 | NEVER trust the amount or status from the webhook payload alone (signature +, where applicable, server-to-server confirmation, e.g. CinetPay, PayPal). |
| N5 | NEVER credit outside a transaction, nor increment a balance without a lock. |
| N6 | NEVER require more fields from the tenant than those listed in `providers/{gateway}.md`. |
| N7 | NEVER overwrite an existing secret with an empty or masked (`*`) field. |
| N8 | NEVER share a secret or key between two tenants. |
| N9 | NEVER return a secret in plain text in an API, a toast, an error or a stack trace. |
| N10 | NEVER validate a payment method in automatic mode without a documented signature secret (otherwise: manual mode is mandatory). |

## Pull request review grid

- [ ] No MUST/NEVER violation above.
- [ ] `08_ACCEPTANCE_CHECKLIST.md` re-run.
- [ ] New gateway? The `providers/{gateway}.md` guide exists and lists exactly the keys pasted by the tenant.
- [ ] Tests added: valid/invalid signature, replay, duplicate, credit concurrency.
