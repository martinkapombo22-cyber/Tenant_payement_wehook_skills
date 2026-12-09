---
name: tenant-payment-webhook-isolation
description: Load this skill when configuring multi-tenant payment gateways (webhooks, API keys, secrets), isolating tenants in a SMM SaaS panel, verifying payment webhooks (HMAC, anti-replay, idempotency), or setting up no-code payment providers (CinetPay, iKeePay, Cryptomus, PayPal, Flutterwave, Paystack, Binance Pay, Mobile Money, Manual). Also covers SMM provider directory, encrypted key storage, masked secrets (si****ex), and commercial rules per payment method. Framework: Laravel / PHP 8.2 / PostgreSQL.
---

# Tenant Payment Webhook Isolation — SaaS Multi-Tenant No-Code Payment Orchestrator

This skill implements a **true white-label SaaS principle**: each tenant only pastes its own API keys for a chosen payment method. The system does everything else: webhook generation, signature verification, crediting, isolation, and security. No code is ever written by the tenant.

## Golden Rules (never violate)

1. **Total tenant isolation.** Every payment method, key, webhook, transaction, and balance belongs to exactly one `tenant_id`. No query, job, or webhook may ever read or credit across tenants.
2. **Secrets are never re-exposed.** Keys are stored encrypted and only ever displayed masked (`si****ex`). Never return a secret in plain text in any HTML, JSON, log, or error message.
3. **The tenant only pastes keys.** All the rest (webhook URL, callback, verification, crediting, retries) is generated and managed automatically by the system.
4. **Every webhook is hostile until proven authentic.** Verify HMAC signature, anti-replay (< 5 min), and idempotency (`provider_event_id`) before touching a balance.
5. **Credit only inside a DB transaction.** All balance mutations use `DB::transaction()` with row locks.

## Strict enforcement (mandatory)

`ENFORCEMENT.md` is the non-negotiable MUST/NEVER contract. Any code that violates a MUST or commits a NEVER must be fixed before delivery. Use its PR review grid on every pull request.

## Token efficiency (mandatory)

`TOKEN_EFFICIENCY.md` defines how to load and use this skill with minimal token consumption: lazy loading via this routing table, one file per task, rule codes (M4, N7) instead of quoted paragraphs, never dumping file contents back to the user. Follow it in every conversation.

## Routing to support files

Read ONLY the file that matches the task (never load all files):

| Task | File |
|---|---|
| Strict MUST/NEVER contract + PR review grid (read FIRST when writing code) | ENFORCEMENT.md |
| Minimal token consumption rules | TOKEN_EFFICIENCY.md |
| Tenant isolation, security, sessions, secret storage | 01_SECURITY_AND_ISOLATION.md |
| Adding/configuring a payment gateway (no-code, per-provider key instructions) | 02_GATEWAY_CATALOG.md |
| Webhook pipeline: signature, anti-replay, idempotency, crediting | 03_WEBHOOK_VERIFICATION.md |
| Commercial rules per method (bonus, fees, limits, min spent) | 04_COMMERCIAL_RULES.md |
| Database schema, casts, migrations (PostgreSQL) | 05_DATABASE_SCHEMA.md |
| Routes, endpoints, controller contracts | 06_API_ENDPOINTS.md |
| SMM provider directory, auto-discovery, 1-click auto-provisioning | 07_PROVIDERS_DIRECTORY.md |
| Final acceptance checklist | 08_ACCEPTANCE_CHECKLIST.md |
| Reference implementations: PHP/Laravel, Python/FastAPI, Node/Express | examples/ |

## Per-provider key guides

Detailed "which keys to paste" instructions for each payment provider live in `providers/`. When a tenant selects a gateway, show only that provider's guide. Never ask the tenant for more fields than the provider guide lists.

## Environment assumptions

- Laravel 10/11, PHP 8.2, PostgreSQL (reference). The rules and pipeline are language-agnostic: see `examples/` for Python and Node ports.
- Route pattern: `/panel/{tenant}/...` (admin side) and `https://{tenant_domain}/api/payments/{gateway}/webhook` (callback side)
- Each tenant has its own custom domain; webhook URLs are generated from the tenant's domain, never from a global domain.
