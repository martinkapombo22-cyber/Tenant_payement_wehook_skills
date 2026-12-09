# AGENTS.md — Agent contract (Codex, Cursor, Windsurf, any compatible agent)

This repository is a **Skill**: a multi-tenant no-code payment orchestrator with hardened tenant isolation, for any white-label SaaS (Laravel / PHP 8.2 / PostgreSQL, Python and Node ports included).

## Mandatory instructions for the agent

1. **Load `SKILL.md` first**: it holds the 5 golden rules and the routing table to the support files.
2. **Before any code touching payments, webhooks, keys or balances**, read `01_SECURITY_AND_ISOLATION.md` and `03_WEBHOOK_VERIFICATION.md`.
3. **To configure a gateway**, read only `providers/{gateway}.md`: never ask the tenant for more fields than the guide lists.
4. **Every implementation decision MUST comply with `ENFORCEMENT.md`** (MUST/NEVER rules, CI-checkable). If code violates a MUST, fix it before delivery.
5. **Save tokens**: follow `TOKEN_EFFICIENCY.md` (lazy loading via the routing table, one file per task, cite M/N codes instead of copying paragraphs, never dump a file's content into a reply).

## Scope

- `SKILL.md`: entry point (golden rules + routing)
- `01..08_*.md`: isolation, catalog, webhook pipeline, commercial rules, database, API, SMM directory, checklist
- `ENFORCEMENT.md`: strict MUST/NEVER contract
- `TOKEN_EFFICIENCY.md`: minimal AI token consumption
- `examples/`: reference implementations (PHP/Laravel, Python/FastAPI, Node/Express), every M/N rule annotated in the code
- `providers/`: no-code guides per payment method (keys to paste only)

## The 5 golden rules, restated

1. Total isolation by `tenant_id` (no cross-tenant query, job or webhook).
2. Secrets encrypted, never re-exposed (`si****ex` masking).
3. The tenant only pastes keys; the system does the rest.
4. Every webhook is hostile until proven authentic: HMAC + anti-replay (< 5 min) + idempotency.
5. Credit only inside a DB transaction with row locks.
