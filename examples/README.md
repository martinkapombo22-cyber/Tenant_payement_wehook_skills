# examples/ — Implémentation Laravel de référence

Code de référence conforme à `ENFORCEMENT.md` (chaque règle M/N est annotée dans le code). Adaptez les namespaces à votre projet.

| Fichier | Contenu | Règles couvertes |
|---|---|---|
| `migrations/create_tenant_payment_tables.php` | Tables `tenant_payment_methods`, `payment_webhook_events`, `tenant_providers`, `provider_directory` avec contraintes d'unicité | M1, M2, M6, N8 |
| `models/TenantPaymentMethod.php` | Casts chiffrés, `maskedCredentials()` (`si****ex`), `mergeCredentials()` sans écrasement | M2, M3, N7, N9 |
| `webhooks/AbstractWebhookVerifier.php` | Vérificateur abstrait (signature sur corps brut, anti-rejeu 5 min, doublons) + exemple Cryptomus | M4, M5, M6 |
| `services/PaymentWebhookController.php` | Pipeline webhook complet, tenant résolu par domaine, 204 silencieux, payload sanitizé | M1, M6, M7, M8, N3 |
| `services/DepositCreditService.php` | Crédit transactionnel avec `lockForUpdate`, ordre de calcul bonus/frais | M7, M9 |

## Tests obligatoires avant mise en production

```bash
# signature invalide -> 204 sans crédit
# événement rejoué (> 5 min) -> 204 sans crédit
# même provider_event_id envoyé 2x -> 1 seul crédit (idempotence)
# 2 webhooks simultanés sur le même wallet -> soldes corrects (verrou)
# bonus 5% + fee 2% -> credited = gross * 1.05, total_due = gross * 1.02
```

Voir `ENFORCEMENT.md` pour la grille de revue de PR complète et `08_ACCEPTANCE_CHECKLIST.md` pour la validation fonctionnelle.
