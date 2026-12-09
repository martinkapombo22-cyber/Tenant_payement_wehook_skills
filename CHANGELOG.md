# Changelog

All notable changes to this skill are documented here. Format based on Keep a Changelog; versioning follows SemVer.

## [1.1.0] - 2026-12-09

### Added
- `webhooks/`: standalone per-gateway webhook endpoints (`{gateway}_webhook.php`) for all 15 automated payment methods, framework-free PHP 8.2+ with a shared pipeline (`common.php`): tenant resolution by domain, gateway-exact signature verification, anti-replay, idempotency, transactional locked crediting, silent 204 responses.
- `webhooks/tests/run_tests.php`: full test suite (valid/invalid signature, replay, duplicate idempotency, bonus crediting, unknown wallet, min limit) on in-memory SQLite, with stubbed gateway HTTP calls.
- CI workflow `.github/workflows/webhooks-tests.yml`: PHP 8.2 syntax lint + test suite on every push and pull request.
- PHP verifier classes for all gateways in `examples/webhooks/verifiers/` (Laravel reference port).

### Changed
- Repository language fully unified to English (ENFORCEMENT.md, TOKEN_EFFICIENCY.md, examples/, index docs).

## [1.0.0] - 2026-12-09

### Added
- SKILL.md entry point: 5 golden rules + lazy routing table.
- ENFORCEMENT.md strict MUST/NEVER contract (M1-M10, N1-N10), CI-checkable + PR review grid.
- TOKEN_EFFICIENCY.md: minimal AI token consumption rules and per-task budgets.
- Support docs 01-08: isolation, gateway catalog, webhook pipeline, commercial rules, PostgreSQL schema, API endpoints, SMM provider directory, acceptance checklist.
- 17 no-code gateway guides (providers/): Manual, CinetPay, iKeePay, GeniusPay, Cryptomus, Binance Pay, Coinbase Commerce, NowPayments, Stripe, PayPal, Skrill, Perfect Money, Flutterwave, Paystack, M-Pesa Daraja, Mobile Money DRC, generic HMAC.
- Reference implementations (examples/): PHP/Laravel, Python/FastAPI, Node/Express, every rule annotated in code.
- Agent contracts: AGENTS.md (Codex, Cursor, Windsurf), CLAUDE.md (Claude Code).
- CI workflow (.github/workflows/skill-lint.yml): required files, frontmatter, agent-contract checks.
- LICENSE (MIT), CONTRIBUTING.md, README.md (per-agent install, large-scale usage, license options).

### Notes
- Published to the Mistral AI Registry (workspace-shared) as tenant-payment-webhook-isolation.
