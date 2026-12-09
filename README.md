# Tenant Payment Webhook Isolation — Universal AI Skill

![CI](https://github.com/martinkapombo22-cyber/Tenant_payement_wehook_skills/actions/workflows/webhooks-tests.yml/badge.svg)
![Lint](https://github.com/martinkapombo22-cyber/Tenant_payement_wehook_skills/actions/workflows/skill-lint.yml/badge.svg)
![License](https://img.shields.io/badge/license-MIT-green)
![Gateways](https://img.shields.io/badge/payment%20gateways-19%20automated-blue)
![PHP](https://img.shields.io/badge/PHP-8.2%2B-777bb4)
![Version](https://img.shields.io/badge/version-1.3.0-9c6ade)
![Registry](https://img.shields.io/badge/published%20on-Mistral%20AI%20Registry-FF7000)

### 🌐 Live showcase

**[▶ Preview the showcase instantly, no setup](https://raw.githack.com/martinkapombo22-cyber/Tenant_payement_wehook_skills/main/docs/index.html)** — the HTML page renders directly in the browser straight from this repository.
Prefer your own permanent URL? Enable **GitHub Pages** (Settings → Pages → Deploy from a branch → `main` / `/docs` → Save) and the page goes live at `https://martinkapombo22-cyber.github.io/Tenant_payement_wehook_skills/`. The page itself is [`docs/index.html`](docs/index.html).

### What buyers get in one purchase

- **19 automated payment gateways** ready to plug in (cards, PayPal, 8 crypto gateways, African mobile money), each with its officially documented verification scheme and full test coverage.
- **Production-grade security by default**: hardened isolation, HMAC over raw body, anti-replay, idempotency, transactional crediting, silent failure handling — verified by CI on every push.
- **No-code for your end customers**: tenants paste keys, everything else is generated.
- **Language-agnostic**: Laravel/PHP reference plus Python and Node ports.
- **Zero lock-in**: MIT license, resale and sublicensing allowed, documented source links per gateway.

> **Multi-tenant no-code payment orchestrator with hardened tenant isolation** for white-label SaaS (SMM panels, merchant accounts, marketplaces).
> Laravel / PHP 8.2 / PostgreSQL (+ Python/FastAPI and Node/Express ports). Works with **Vibe, Claude Code, Codex, Cursor, Windsurf** and any agent supporting the `SKILL.md` format.
> **Token-efficient**: lazy loading, ~1 KB for a direct answer, one file per task.

**White-label SaaS principle:** the tenant (panel owner) only **pastes their own API keys** for the chosen payment method. The system does everything else: generates the webhook `https://{tenant_domain}/api/payments/{gateway}/webhook`, verifies signatures, isolates, credits, and applies commercial rules. **Zero code written by the tenant.**

Also published to the Mistral AI Registry (workspace-shared) so Vibe agents can use it natively.

## Why this skill

Built for any developer shipping a **multi-tenant white-label SaaS**, in any language. It guarantees:

- 🔒 **Hard tenant isolation**: every key, webhook, transaction and balance belongs to exactly one `tenant_id`; no cross-tenant access.
- 🧩 **Real no-code**: gateway catalog with per-provider guides; the tenant pastes only the listed keys.
- 🛡️ **Strict webhook security**: HMAC over the raw body, anti-replay < 5 min, idempotency `(tenant_id, provider_event_id)`, transactional crediting with row locks.
- 👻 **Secrets never re-exposed**: encrypted storage (`encrypted:array`), masked display `si****ex`, zero-exposure key rotation.
- 🔁 **Zero-downtime key rotation**: every key accepts an optional `<key>_previous` fallback credential during rotation (M10) — rotate without losing a single webhook.
- 💼 **5 commercial rules per method**: description, bonus, extra fee, minimum lifetime spent, min/max limits.
- ⚡ **Low AI token consumption**: see `TOKEN_EFFICIENCY.md` (lazy routing, per-task budget, anti-patterns).

## Repository structure

| File | Content |
|---|---|
| `SKILL.md` | Entry point: 5 golden rules + routing table |
| `AGENTS.md` | Agent contract (Codex, Cursor, Windsurf, generic) |
| `CLAUDE.md` | Claude Code instructions |
| `ENFORCEMENT.md` | Strict MUST/NEVER contract, CI-checkable + PR review grid |
| `TOKEN_EFFICIENCY.md` | Minimal AI token consumption rules + per-task budget |
| `01_SECURITY_AND_ISOLATION.md` | Isolation, encryption, masking, zero-exposure rotation |
| `02_GATEWAY_CATALOG.md` | No-code gateway catalog + 4-step guide |
| `03_WEBHOOK_VERIFICATION.md` | Full webhook pipeline (signature, replay, idempotency, crediting) |
| `04_COMMERCIAL_RULES.md` | The 5 commercial rules + single computation order |
| `05_DATABASE_SCHEMA.md` | Full PostgreSQL schema (Laravel migrations) |
| `06_API_ENDPOINTS.md` | Routes and controller contracts |
| `07_PROVIDERS_DIRECTORY.md` | SMM provider directory, auto-discovery, 1-click auto-provisioning |
| `08_ACCEPTANCE_CHECKLIST.md` | Acceptance criteria |
| `examples/` | Annotated reference implementations: **PHP/Laravel**, **Python/FastAPI**, **Node/Express** |
| `webhooks/` | **Standalone per-gateway webhook endpoints** (`{gateway}_webhook.php`, framework-free PHP) + full test suite run by CI |
| `providers/` | **No-code guides per payment method**: keys to paste, where to find them, signature scheme |

## Covered gateways (`providers/`)

Manual (Mobile Money/bank transfer/external links) · CinetPay · iKeePay · GeniusPay · Cryptomus · Binance Pay · Coinbase Commerce · NowPayments · BTCPay Server · BitPay · CoinGate · CoinPayments · Stripe · PayPal · Skrill · Perfect Money · Flutterwave · Paystack · M-Pesa Daraja (Kenya) · Mobile Money DRC (Orange, Airtel, M-PESA, Afrimoney) · Generic HMAC (any other documented gateway).

Each guide lists: the **exact keys the tenant pastes**, **where to find them** at the provider, the **webhook URL** to register, and the **verification scheme** the system applies.

## Install per AI agent

### Vibe
Copy this repository folder into your Vibe Skills space, or reference `SKILL.md` in the project system prompt. The skill loads automatically whenever the task involves multi-tenant payments, webhooks, SaaS isolation or gateway configuration.

### Claude Code
```bash
# project
git clone https://github.com/martinkapombo22-cyber/Tenant_payement_wehook_skills.git .claude/skills/tenant-payment-webhook-isolation
# or global
git clone https://github.com/martinkapombo22-cyber/Tenant_payement_wehook_skills.git ~/.claude/skills/tenant-payment-webhook-isolation
```

### Codex (OpenAI) / any AGENTS.md-compatible agent
`AGENTS.md` at the root loads automatically:
```bash
git clone https://github.com/martinkapombo22-cyber/Tenant_payement_wehook_skills.git ./tenant-payment-webhook-isolation
```

### Cursor / Windsurf
Reference `SKILL.md` + `ENFORCEMENT.md` as project rules (Cursor: Settings → Rules), or clone into `.cursor/rules/`.

### Any other agent / LLM
Feed `SKILL.md` alone: its routing table points to the right file per task. The rules are self-contained plain Markdown with no dependencies.

## Large-scale usage (CI, teams, automated agents)

- **Minimal system context**: inject `SKILL.md` + `ENFORCEMENT.md` (~5 KB); other files open via tool-call on demand.
- **Per gateway**: `SKILL.md` + `providers/{gateway}.md` cover the whole configuration task (~3 KB).
- **CI/review**: wire `ENFORCEMENT.md` (grep/AST rules + PR grid) to your pull requests.
- **Multi-language**: the pipeline is identical in Laravel, FastAPI and Express (see `examples/`); port it with the generic HMAC verifier (`providers/generic.md`).

## How to use it in your SaaS

1. **Model the database** with `05_DATABASE_SCHEMA.md` + `examples/` (your language).
2. **Implement the webhook pipeline** with `03_WEBHOOK_VERIFICATION.md` + the example for your stack.
3. **Add a gateway**: write `providers/{gateway}.md` (or use the generic HMAC guide), keys only.
4. **Lock quality**: `ENFORCEMENT.md` as PR review grid + tests listed in `examples/README.md`.
5. **Validate** with `08_ACCEPTANCE_CHECKLIST.md`.

## Golden rules (summary)

1. **Total isolation**: every query, webhook and transaction is scoped by `tenant_id`.
2. **No plaintext secrets**: encrypted storage, masked display `si****ex`.
3. **The tenant only pastes keys**; everything else is automatic.
4. **Every webhook is hostile** until proven authentic (HMAC + anti-replay + idempotency).
5. **Credit only inside a DB transaction** with row locks.

## License

Current: **MIT** (see `LICENSE`) — the most adoption-friendly choice: anyone can use, modify, embed and redistribute, including commercially.

Alternatives if your organization prefers:

| Option | When to choose | Effect on adoption |
|---|---|---|
| **MIT** (current) | Maximum adoption, simplest compliance | Highest |
| **Apache-2.0** | You want an explicit patent grant and a NOTICE file | High |
| **CC BY 4.0** | Docs-only distribution without code | Medium (not for code) |
| **Dual licensing** (MIT + commercial) | Free community use + paid commercial support | Requires legal setup |

Whatever you pick, keep the golden rules (`SKILL.md`) and the strict contract (`ENFORCEMENT.md`) intact in every redistribution — this is the MIT license's additional condition here.

## Support

Questions, issues and licensing inquiries: **martinkapombo22@gmail.com** or open an issue on GitHub. Every buyer gets all future versions free.

## Commercial use & redistribution

This skill is dual-usable: the MIT license grants commercial use, resale, and sublicensing
(e.g. on skill marketplaces such as agenci.io). When redistributing or reselling:

- Keep the LICENSE file and its copyright notice intact in every copy.
- Keep `SKILL.md` (golden rules) and `ENFORCEMENT.md` (strict MUST/NEVER contract) unmodified.
- You remain responsible for operating a real payment integration: test with
  micro-transactions before going live, and never credit a balance without a verified webhook.
- No warranty is provided: payment gateway names, schemes and APIs evolve — always re-check
  the linked official documentation in each `providers/*.md` guide before production use.

## Trademark notice

"PayPal", "Stripe", "Binance Pay", "Coinbase Commerce", "BTCPay", "BitPay", "CoinGate",
"CoinPayments", "Cryptomus", "NowPayments", "CinetPay", "Flutterwave", "Paystack",
"Skrill", "Perfect Money", "M-Pesa" and all other provider names are trademarks of their
respective owners. This skill is not affiliated with, endorsed by, or sponsored by any of
them. It documents only their publicly available webhook verification schemes, with source
links in each `providers/*.md` guide.
