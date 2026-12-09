# examples/ — Implémentations de référence (multi-langage)

Code de référence conforme à `ENFORCEMENT.md` (chaque règle M/N est annotée dans le code). Le pipeline est identique dans les trois langages : résolution tenant par domaine → HMAC sur corps brut → anti-rejeu → idempotence → crédit transactionnel verrouillé. Adaptez les namespaces/ORM à votre projet.

| Fichier | Stack | Règles couvertes |
|---|---|---|
| `migrations/create_tenant_payment_tables.php` | Laravel / PostgreSQL | M1, M2, M6, N8 |
| `models/TenantPaymentMethod.php` | Laravel (casts chiffrés, `si****ex`, merge sans écrasement) | M2, M3, N7, N9 |
| `webhooks/AbstractWebhookVerifier.php` | Laravel (+ exemple Cryptomus) | M4, M5, M6 |
| `services/PaymentWebhookController.php` | Laravel (pipeline complet) | M1, M6, M7, M8, N3 |
| `services/DepositCreditService.php` | Laravel (crédit + bonus/frais) | M7, M9 |
| `python/webhook_pipeline.py` | FastAPI + SQLAlchemy | M1, M4, M5, M6, M7, M8, N3, N9 |
| `node/webhookPipeline.js` | Express + Prisma | M1, M4, M5, M6, M7, M8, N3, N9 |

## Tests obligatoires avant mise en production (toutes stacks)

- signature invalide → 204 sans crédit
- événement rejoué (> 5 min) → 204 sans crédit
- même `provider_event_id` envoyé 2× → 1 seul crédit (idempotence)
- 2 webhooks simultanés sur le même wallet → soldes corrects (verrou)
- bonus 5 % + frais 2 % → `credited = gross × 1.05`, `total_due = gross × 1.02`
- secret jamais présent dans une réponse, un log ou une erreur (N9)

Voir `ENFORCEMENT.md` pour la grille de revue de PR complète et `08_ACCEPTANCE_CHECKLIST.md` pour la validation fonctionnelle.
