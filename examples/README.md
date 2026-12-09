# examples/ — Reference implementations (multi-language)

Reference code compliant with `ENFORCEMENT.md` (each M/N rule is annotated in the code). The pipeline is identical in all three languages: tenant resolution by domain -> raw-body HMAC -> anti-replay -> idempotency -> transactional locked credit. Adapt namespaces/ORM to your project.

| File | Stack | Rules covered |
|---|---|---|
| `migrations/create_tenant_payment_tables.php` | Laravel / PostgreSQL | M1, M2, M6, N8 |
| `models/TenantPaymentMethod.php` | Laravel (encrypted casts, `si****ex` masking, merge without overwrite) | M2, M3, N7, N9 |
| `webhooks/AbstractWebhookVerifier.php` | Laravel (base verifier + factory entry point) | M4, M5, M6 |
| `webhooks/verifiers/*.php` | Laravel (one verifier per gateway, 15 gateways) | M4, M5, M6, N4, N10 |
| `services/PaymentWebhookController.php` | Laravel (full pipeline) | M1, M6, M7, M8, N3 |
| `services/DepositCreditService.php` | Laravel (credit + bonus/fees) | M7, M9 |
| `python/webhook_pipeline.py` | FastAPI + SQLAlchemy | M1, M4, M5, M6, M7, M8, N3, N9 |
| `node/webhookPipeline.js` | Express + Prisma | M1, M4, M5, M6, M7, M8, N3, N9 |

## Mandatory tests before production (all stacks)

- invalid signature -> 204 without credit
- replayed event (> 5 min) -> 204 without credit
- same `provider_event_id` sent twice -> exactly one credit (idempotency)
- 2 simultaneous webhooks on the same wallet -> correct balances (row lock)
- 5% bonus + 2% fee -> `credited = gross x 1.05`, `total_due = gross x 1.02`
- secret never present in a response, a log or an error (N9)

See `ENFORCEMENT.md` for the full PR review grid and `08_ACCEPTANCE_CHECKLIST.md` for functional validation.
