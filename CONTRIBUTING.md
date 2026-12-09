# CONTRIBUTING.md — Contributing to the skill

Thanks for contributing! This skill is used by developers across stacks and AI agents: every contribution must stay true to the principle and the format.

## Rules before contributing

1. **The tenant only pastes keys**: no contribution may require more from the tenant than the keys listed in the guide.
2. **`ENFORCEMENT.md` is non-negotiable**: every new gateway and code example must respect the MUST rules and avoid the NEVER ones.
3. **Token efficiency**: see `TOKEN_EFFICIENCY.md`. Target sizes: gateway guide ≤ 1.5 KB, support file ≤ 3.5 KB, code example ≤ 4 KB.

## Adding a new gateway

1. Create `providers/{gateway}.md` following the existing structure: keys to paste (table), where to find them, webhook URL, exact signature scheme, credited status, specifics.
2. Add the matching row in `providers/README.md` and `02_GATEWAY_CATALOG.md`.
3. **Without a documented signing secret**: the gateway must ship in **manual** mode, or semi-automatic with authenticated API verification (e.g. Perfect Money), per rule N10.
4. Document the `provider_event_id` field used for idempotency.

## Adding a code example (new stack)

- Reuse the identical pipeline (tenant resolution by domain → signature over the raw body → anti-replay < 5 min → idempotency → transactional crediting with locks).
- Annotate every step with its rule code (M1, M4, M5, M6, M7, M8, N3...).
- Add the row in `examples/README.md`.

## Process

1. Fork + branch `feat/{topic}`.
2. Self-review with the PR grid in `ENFORCEMENT.md`.
3. PR with a short description: what, why, which M/N rules are covered.
4. CI (`.github/workflows/skill-lint.yml`) validates the format: `SKILL.md` frontmatter, required files, target sizes, routing links.

## What we do not accept

- Plaintext secret storage or display (M2, M3, N9).
- Crediting outside a transaction (N5) or trusting a webhook payload alone (N4).
- Duplicated rules instead of references by rule code.
- Support files > 5 KB (token-efficiency loss).
