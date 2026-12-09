# Changelog

All notable changes to this skill are documented here. Format based on Keep a Changelog; versioning follows SemVer.

## [1.3.0] - 2026-12-09

### Added
- Zero-downtime secret rotation (M10): every HMAC-style gateway accepts the active key plus an optional `<key>_previous` credential during rotation (e.g. `api_secret_previous`); once the gateway delivers only with the new key, remove the previous entry. Covered: Stripe, Cryptomus, Binance Pay, Coinbase Commerce, NowPayments, iKeePay, GeniusPay, Flutterwave, Paystack, generic HMAC, BTCPay, BitPay, CoinPayments, Skrill, M-Pesa Daraja. PayPal, CinetPay, Perfect Money and CoinGate verify server-side and are out of scope.
- `webhooks/tests/run_tests.php`: rotation coverage (previous key accepted, active key accepted, unknown key rejected, Stripe rotation).
- `examples/webhooks/tests/run_verifier_tests.php`: executable CI suite for all 19 Laravel verifier classes — no Composer or Laravel needed (Illuminate Request/Http facade and Carbon are replaced by test doubles). Verifies signatureValid valid/invalid per gateway, isSuccessful status rules, extractors, anti-replay windows, BTCPay/CoinGate fail-closed re-fetch, and the VerifierFactory map.
- CI now runs the Laravel verifier suite after the standalone webhook suite.
- `VERSION` file; README badges for the current version and the Mistral AI Registry publication.

### Changed
- `webhooks/common.php`: new `secret_candidates()` helper (active + `_previous` keys, empty values skipped so the fallback never weakens the check).

## [1.2.0] - 2026-12-09

### Added
- 4 crypto gateways with officially documented webhook verification (no invented schemes):
  - BTCPay Server: `BTCPay-Sig: sha256=HMAC-SHA256(webhook_secret, rawBody)` + Greenfield invoice re-fetch (N4) — docs.btcpayserver.org
  - BitPay: `x-signature` = base64 HMAC-SHA256 over the whitespace-stripped body — developer.bitpay.com
  - CoinGate: server-side order re-fetch `GET /v2/orders/{id}`, only status `paid` credits (N4) — developer.coingate.com
  - CoinPayments: canonical HMAC-SHA256 (BOM + POST + registered URL + client + timestamp + raw body), 5-minute window — docs.coinpayments.net
- Standalone endpoints `webhooks/{btcpay,bitpay,coingate,coinpayments}_webhook.php`, Laravel verifier classes, provider guides, catalog rows, and full test coverage (19 gateways tested end-to-end).
- `gateway_http_get()` in the shared pipeline for server-side re-fetches (N4).
- `AbstractWebhookVerifier::using()` credential injection for verifiers that re-fetch deposit data server-side; they fail closed without credentials.
- `token` added to the sanitized payload fields (never stored in webhook event audits).
- README: commercial use & redistribution section + trademark notice.

### Changed
- LICENSE: additional usage condition translated to English (keep SKILL.md and ENFORCEMENT.md intact).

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
