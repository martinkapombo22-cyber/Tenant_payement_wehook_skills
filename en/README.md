# Tenant Payment Webhook Isolation — Universal AI Skill (English)

> **Multi-tenant no-code payment orchestrator with hardened tenant isolation** for white-label SaaS (SMM panels, merchant accounts, marketplaces).
> Laravel / PHP 8.2 / PostgreSQL (+ Python/FastAPI and Node/Express ports). Works with **Vibe, Claude Code, Codex, Cursor, Windsurf** and any agent supporting the `SKILL.md` format.
> **Token-efficient**: lazy loading, ~1 KB for a direct answer, one file per task.

**White-label SaaS principle:** the tenant (panel owner) only **pastes their own API keys** for the chosen payment method. The system does everything else: generates the webhook `https://{tenant_domain}/api/payments/{gateway}/webhook`, verifies signatures, isolates, credits, and applies commercial rules. **Zero code written by the tenant.**

## What it guarantees

- 🔒 **Hard tenant isolation**: every key, webhook, transaction and balance belongs to exactly one `tenant_id`; no cross-tenant access.
- 🧩 **Real no-code**: gateway catalog with per-provider guides; the tenant pastes only the listed keys.
- 🛡️ **Strict webhook security**: HMAC over the raw body, anti-replay < 5 min, idempotency `(tenant_id, provider_event_id)`, transactional crediting with row locks.
- 👻 **Secrets never re-exposed**: encrypted storage, masked display `si****ex`, zero-exposure key rotation.
- 💼 **5 commercial rules per method**: description, bonus, extra fee, minimum lifetime spent, min/max limits.

## Gateways covered (16)

Manual · CinetPay · iKeePay · GeniusPay · Cryptomus · Binance Pay · Coinbase Commerce · NowPayments · Stripe · PayPal · Skrill · Perfect Money · Flutterwave · Paystack · M-Pesa Daraja (Kenya) · Mobile Money RDC (Orange, Airtel, M-PESA, Afrimoney) · plus a generic HMAC template for any documented gateway.

Each guide lists: the **exact keys to paste**, **where to find them**, the **webhook URL to register**, and the **verification scheme** the system applies.

## Install per AI agent

```bash
# Vibe: copy this repo into your Vibe Skills space, or reference SKILL.md in the project system prompt.
# Claude Code: clone into .claude/skills/ (project) or ~/.claude/skills/ (global)
git clone https://github.com/martinkapombo22-cyber/Tenant_payement_wehook_skills.git .claude/skills/tenant-payment-webhook-isolation
# Codex / any AGENTS.md-compatible agent: AGENTS.md at the root loads automatically
git clone https://github.com/martinkapombo22-cyber/Tenant_payement_wehook_skills.git ./tenant-payment-webhook-isolation
# Cursor / Windsurf: reference SKILL.md + ENFORCEMENT.md as project rules, or clone into .cursor/rules/
```
Any other LLM: feed `SKILL.md` alone; its routing table points to the right file per task.

## Use it in your SaaS

1. Model the database with `05_DATABASE_SCHEMA.md` + `examples/` (your language).
2. Implement the webhook pipeline with `03_WEBHOOK_VERIFICATION.md` + the example for your stack.
3. Add a gateway: write `providers/{gateway}.md` (or use the generic HMAC guide), keys only.
4. Lock quality: `ENFORCEMENT.md` as PR review grid + tests listed in `examples/README.md`.
5. Validate with `08_ACCEPTANCE_CHECKLIST.md`.

## Golden rules

1. **Total isolation**: every query, webhook and transaction scoped by `tenant_id`.
2. **No plaintext secrets**: encrypted storage, masked display `si****ex`.
3. **The tenant only pastes keys**; everything else is automatic.
4. **Every webhook is hostile** until proven authentic (HMAC + anti-replay + idempotency).
5. **Credit only inside a DB transaction** with row locks.

## Languages

- English: this folder (`en/`) and the core files (SKILL.md, ENFORCEMENT.md, TOKEN_EFFICIENCY.md, 01–08).
- Français: `README.md`, `providers/*.md`, `AGENTS.md`, `CLAUDE.md`, `CONTRIBUTING.md`.
