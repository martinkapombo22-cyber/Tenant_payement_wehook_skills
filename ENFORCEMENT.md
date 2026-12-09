# ENFORCEMENT.md — Contrat strict (MUST / NEVER)

Contrat non négociable pour toute implémentation, tout agent IA ou tout développeur utilisant ce Skill. Chaque règle est **vérifiable en CI** (grep/AST fourni à titre indicatif).

## MUST

| # | Règle | Contrôle CI suggéré |
|---|---|---|
| M1 | Toute requête sur une table tenant-scoped (`tenant_payment_methods`, `tenant_providers`, `payment_webhook_events`, `wallet*`) filtre par `tenant_id`. | Rejeter toute requête Eloquent sur ces modèles sans `tenant_id` ni global scope. |
| M2 | Les secrets sont stockés via casts `encrypted:array` / `encrypted`. | Inspecter les casts des modèles. |
| M3 | Toute valeur secrète affichée passe par `Str::mask($v, '*', 2, -2)`. | grep `credentials` dans les vues/JSON : jamais de valeur brute. |
| M4 | La signature webhook est vérifiée sur le **corps brut** avec `hash_equals`. | Rejeter tout `json_decode` avant calcul de signature. |
| M5 | Anti-rejeu : tout événement de plus de 5 minutes est rejeté. | Test unitaire avec horodatage ancien. |
| M6 | Idempotence : contrainte unique `(tenant_id, provider_event_id)` + doublons ignorés. | Test double appel du même webhook → un seul crédit. |
| M7 | Tout crédit de solde est dans `DB::transaction` avec `lockForUpdate` sur la ligne de solde. | Test de concurrence (deux webhooks simultanés). |
| M8 | Toute réponse de webhook invalide est `200/204` sans corps informatif. | Test signature invalide → 204, aucun echo. |
| M9 | Bonus et frais suivent l'ordre de calcul de `04_COMMERCIAL_RULES.md` (`total_due` et `credited` calculés depuis `gross`). | Tests unitaires `DepositCreditService`. |
| M10 | La rotation de clé ne ré-expose jamais l'ancienne clé: la modale reçoit uniquement la nouvelle valeur. | grep tout `value=` d'un champ secret existant. |

## NEVER

| # | Règle |
|---|---|
| N1 | NEVER `Model::all()` sur une table tenant-scoped. |
| N2 | NEVER stocker un secret en clair (colonne texte brute, config, .env par tenant). |
| N3 | NEVER logger un payload brut de webhook (signature/secret inclus). Toujours sanitiser. |
| N4 | NEVER faire confiance au montant ou au statut du seul payload du webhook sans vérification (signature +, le cas échéant, confirmation serveur-à-serveur, ex: CinetPay, PayPal). |
| N5 | NEVER créditer hors transaction, ni incrémenter un solde sans verrou. |
| N6 | NEVER exiger du tenant plus de champs que ceux listés dans `providers/{gateway}.md`. |
| N7 | NEVER écraser un secret existant par un champ vide ou masqué (`*`). |
| N8 | NEVER partager un secret ou une clé entre deux tenants. |
| N9 | NEVER retourner un secret en clair dans une API, un Toast, une erreur ou une trace. |
| N10 | NEVER valider un moyen de paiement en mode automatique sans secret de signature documenté (sinon: mode manuel obligatoire). |

## Grille de revue de pull request

- [ ] Aucune violation MUST/NEVER ci-dessus.
- [ ] `08_ACCEPTANCE_CHECKLIST.md` repassé.
- [ ] Nouvelle passerelle ? Le guide `providers/{gateway}.md` existe et liste exactement les clés collées par le tenant.
- [ ] Tests ajoutés : signature valide/invalide, rejeu, doublon, concurrence de crédit.
