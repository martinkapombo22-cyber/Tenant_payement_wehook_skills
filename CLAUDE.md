# CLAUDE.md — Claude Code

This repository is a **portable Skill**: a multi-tenant no-code payment orchestrator with hardened tenant isolation, for white-label SaaS (Laravel / PHP 8.2 / PostgreSQL, Python/FastAPI and Node/Express ports included).

## Loading the skill

- Entry point: **`SKILL.md`** (golden rules + routing table).
- Claude Code install: copy this folder into `~/.claude/skills/tenant-payment-webhook-isolation/` or the project's `.claude/skills/`.
- Claude Code loads the skill via the frontmatter (name + description) and reads the support files on demand.

## Rules to enforce strictly in all generated code

1. **Isolation**: every query on `tenant_payment_methods`, `tenant_providers`, `payment_webhook_events`, wallets is scoped `where('tenant_id', ...)`. Cross-tenant = 404.
2. **Secrets**: encrypted casts (`encrypted:array` / `encrypted`). Display only `Str::mask($v, '*', 2, -2)`. Never a secret inside an `<input value>`, a log, a JSON response or an error.
3. **Webhooks**: HMAC over the raw body (constant-time compare), anti-replay < 5 min, unique `(tenant_id, provider_event_id)` idempotency, credit inside a DB transaction + row lock. Return 200/204 even on validation failure (never echo).
4. **No-code**: the tenant form only asks for the fields listed in `providers/{gateway}.md`. Generated webhook: `https://{tenant_domain}/api/payments/{gateway}/webhook`.
5. **Commercial rules**: single computation order defined in `04_COMMERCIAL_RULES.md` (gross → total_due with fee → credited with bonus).

## Token efficiency

Follow `TOKEN_EFFICIENCY.md`: load `SKILL.md` alone at start, open one support file per task via the routing table, cite M/N codes instead of copying paragraphs, never dump a skill file's content into a reply.

## Reference files

- Strict contract: `ENFORCEMENT.md` (MUST/NEVER, CI-checkable)
- Reference code: `examples/` (PHP/Laravel, Python/FastAPI, Node/Express)
- Gateway guides: `providers/` (CinetPay, iKeePay, GeniusPay, Cryptomus, Binance Pay, Coinbase Commerce, NowPayments, Stripe, PayPal, Skrill, Perfect Money, Flutterwave, Paystack, M-Pesa Daraja, Mobile Money DRC, Manual, generic HMAC)

Before delivering, run through `08_ACCEPTANCE_CHECKLIST.md`.
