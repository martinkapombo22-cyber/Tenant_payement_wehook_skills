# Tenant Payment Webhook Isolation — Skill IA universel

> **Orchestrateur de paiements multi-tenant no-code avec isolation blindée** pour SaaS SMM white-label.
> Laravel / PHP 8.2 / PostgreSQL. Compatible **Vibe Code, Claude Code, Codex, Cursor, Windsurf** et tout agent supportant le format `SKILL.md`.

**Principe SaaS white-label :** le tenant (propriétaire de panneau) ne fait que **coller ses clés API 🔑** du moyen de paiement choisi. Le système fait tout le reste : génération du webhook `https://{tenant_domain}/api/payments/{gateway}/webhook`, vérification de signature, isolation, créditation, règles commerciales. **Zéro code écrit par le tenant.**

## Pourquoi ce Skill

Conçu pour tout développeur construisant un **SaaS white-label multi-tenant** (panneaux SMM, comptes marchands, marketplaces). Il garantit :

- 🔒 **Isolation blindée** : chaque clé, webhook, transaction et solde appartient à un seul `tenant_id` ; aucun accès cross-tenant.
- 🧩 **No-code réel** : catalogues de passerelles avec guides par fournisseur ; le tenant colle uniquement les clés listées.
- 🛡️ **Sécurité webhook stricte** : HMAC sur corps brut, anti-rejeu < 5 min, idempotence `(tenant_id, provider_event_id)`, crédit transactionnel avec verrou.
- 👻 **Secrets jamais ré-exposés** : stockage chiffré (`encrypted:array`), affichage masqué `si****ex`, rotation de clé zero-exposure.
- 💼 **5 règles commerciales par méthode** : description, bonus, frais, montant cumulé minimum, limites min/max.

## Structure du dépôt

| Fichier | Contenu |
|---|---|
| `SKILL.md` | Point d'entrée : 5 règles d'or + table de routage |
| `AGENTS.md` | Contrat agent (Codex, Cursor, Windsurf, générique) |
| `CLAUDE.md` | Instructions Claude Code |
| `ENFORCEMENT.md` | Contrat strict MUST/NEVER, vérifiable en CI + grille de revue de PR |
| `01_SECURITY_AND_ISOLATION.md` | Isolation, chiffrement, masquage, rotation zero-exposure |
| `02_GATEWAY_CATALOG.md` | Catalogue no-code des passerelles + guide 4 étapes |
| `03_WEBHOOK_VERIFICATION.md` | Pipeline webhook complet (signature, rejeu, idempotence, crédit) |
| `04_COMMERCIAL_RULES.md` | Les 5 règles commerciales + ordre de calcul unique |
| `05_DATABASE_SCHEMA.md` | Schéma PostgreSQL complet (migrations Laravel) |
| `06_API_ENDPOINTS.md` | Routes et contrats contrôleurs |
| `07_PROVIDERS_DIRECTORY.md` | Annuaire fournisseurs SMM, auto-discovery, auto-provisioning 1-clic |
| `08_ACCEPTANCE_CHECKLIST.md` | Critères d'acceptation |
| `examples/` | Implémentation Laravel de référence annotée (migrations, modèles, verifier, contrôleur, service de crédit) |
| `providers/` | **Guides no-code par moyen de paiement** : clés à coller, où les trouver, schéma de signature |

## Passerelles couvertes (`providers/`)

Manual (Mobile Money/virement/lien externe) · CinetPay · iKeePay · GeniusPay · Cryptomus · Binance Pay · PayPal · Flutterwave · Paystack · Mobile Money RDC (Orange, Airtel, M-PESA, Afrimoney) · Générique HMAC (toute autre passerelle documentée).

Chaque guide précise : les **exactes clés que le tenant colle**, **où les trouver** chez le fournisseur, l'**URL webhook** à déclarer, et le **schéma de vérification** appliqué par le système.

## Installation par agent IA

### Vibe (Vibe Code)
Copiez le dossier du dépôt dans votre espace de Skills Vibe, ou référencez `SKILL.md` dans le prompt système du projet. Le skill se charge automatiquement quand la tâche concerne paiements multi-tenant, webhooks, isolation SaaS ou configuration de passerelles.

### Claude Code
```bash
# projet
git clone https://github.com/martinkapombo22-cyber/Tenant_payement_wehook_skills.git .claude/skills/tenant-payment-webhook-isolation
# ou global
git clone https://github.com/martinkapombo22-cyber/Tenant_payement_wehook_skills.git ~/.claude/skills/tenant-payment-webhook-isolation
```
`CLAUDE.md` (racine) est chargé automatiquement s'il est à la racine de votre projet ; sinon copiez son contenu dans votre `CLAUDE.md`.

### Codex (OpenAI) / tout agent AGENTS-compatible
Le dépôt contient `AGENTS.md` à sa racine : clonez-le à la racine de votre projet ou dans le dossier d'instructions de l'agent.
```bash
git clone https://github.com/martinkapombo22-cyber/Tenant_payement_wehook_skills.git ./tenant-payment-webhook-isolation
```

### Cursor / Windsurf
Ajoutez le dépôt comme règle de projet (Cursor: Settings → Rules → référencez `SKILL.md` + `ENFORCEMENT.md`), ou clonez-le dans `.cursor/rules/` / le dossier de règles de Windsurf.

### Tout autre agent / LLM
Donnez simplement `SKILL.md` en entrée : sa table de routage indique les fichiers à lire selon la tâche. Les règles sont autoportantes en Markdown pur, sans dépendance.

## Comment l'utiliser dans votre SaaS

1. **Modélisez la BDD** avec `05_DATABASE_SCHEMA.md` + `examples/migrations/`.
2. **Implémentez le pipeline webhook** avec `03_WEBHOOK_VERIFICATION.md` + `examples/services/`.
3. **Ajoutez une passerelle** : créez un guide `providers/{gateway}.md` (ou utilisez le générique HMAC), collez-y uniquement les clés requises.
4. **Verrouillez la qualité** : `ENFORCEMENT.md` en revue de PR + tests listés dans `examples/README.md`.
5. **Validez** avec `08_ACCEPTANCE_CHECKLIST.md`.

## Règles d'or (résumé)

1. **Isolation totale** : chaque requête, webhook et transaction est scopée par `tenant_id`.
2. **Jamais de secret en clair** : stockage chiffré, affichage masqué `si****ex`.
3. **Le tenant ne colle que ses clés** ; tout le reste est automatique.
4. **Tout webhook est hostile** jusqu'à preuve d'authenticité (HMAC + anti-rejeu + idempotence).
5. **Crédit uniquement en `DB::transaction`** avec verrouillage de ligne.

## Licence

Fourni tel quel pour vos projets SaaS. Conservez les règles d'or et `ENFORCEMENT.md` dans toute redistribution.
