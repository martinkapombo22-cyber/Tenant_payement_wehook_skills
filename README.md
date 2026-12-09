# Tenant Payment Webhook Isolation — Skill IA universel

> **Orchestrateur de paiements multi-tenant no-code avec isolation blindée** pour SaaS SMM white-label.
> Laravel / PHP 8.2 / PostgreSQL (+ ports Python/FastAPI et Node/Express). Compatible **Vibe, Claude Code, Codex, Cursor, Windsurf** et tout agent supportant le format `SKILL.md`.
> **Économe en tokens** : chargement paresseux, ~1 Ko pour une réponse directe, un seul fichier par tâche.

**Principe SaaS white-label :** le tenant (propriétaire de panneau) ne fait que **coller ses clés API 🔑** du moyen de paiement choisi. Le système fait tout le reste : génération du webhook `https://{tenant_domain}/api/payments/{gateway}/webhook`, vérification de signature, isolation, créditation, règles commerciales. **Zéro code écrit par le tenant.**

## Pourquoi ce Skill

Conçu pour tout développeur construisant un **SaaS white-label multi-tenant** (panneaux SMM, comptes marchands, marketplaces), dans n'importe quel langage. Il garantit :

- 🔒 **Isolation blindée** : chaque clé, webhook, transaction et solde appartient à un seul `tenant_id` ; aucun accès cross-tenant.
- 🧩 **No-code réel** : catalogues de passerelles avec guides par fournisseur ; le tenant colle uniquement les clés listées.
- 🛡️ **Sécurité webhook stricte** : HMAC sur corps brut, anti-rejeu < 5 min, idempotence `(tenant_id, provider_event_id)`, crédit transactionnel avec verrou.
- 👻 **Secrets jamais ré-exposés** : stockage chiffré, affichage masqué `si****ex`, rotation de clé zero-exposure.
- 💼 **5 règles commerciales par méthode** : description, bonus, frais, montant cumulé minimum, limites min/max.
- ⚡ **Faible consommation de tokens IA** : voir `TOKEN_EFFICIENCY.md` (routage paresseux, budget par tâche, anti-patterns).

## Structure du dépôt

| Fichier | Contenu |
|---|---|
| `SKILL.md` | Point d'entrée : 5 règles d'or + table de routage |
| `AGENTS.md` | Contrat agent (Codex, Cursor, Windsurf, générique) |
| `CLAUDE.md` | Instructions Claude Code |
| `ENFORCEMENT.md` | Contrat strict MUST/NEVER, vérifiable en CI + grille de revue de PR |
| `TOKEN_EFFICIENCY.md` | Règles de consommation de tokens IA minimale + budget par tâche |
| `01_SECURITY_AND_ISOLATION.md` | Isolation, chiffrement, masquage, rotation zero-exposure |
| `02_GATEWAY_CATALOG.md` | Catalogue no-code des passerelles + guide 4 étapes |
| `03_WEBHOOK_VERIFICATION.md` | Pipeline webhook complet (signature, rejeu, idempotence, crédit) |
| `04_COMMERCIAL_RULES.md` | Les 5 règles commerciales + ordre de calcul unique |
| `05_DATABASE_SCHEMA.md` | Schéma PostgreSQL complet (migrations Laravel) |
| `06_API_ENDPOINTS.md` | Routes et contrats contrôleurs |
| `07_PROVIDERS_DIRECTORY.md` | Annuaire fournisseurs SMM, auto-discovery, auto-provisioning 1-clic |
| `08_ACCEPTANCE_CHECKLIST.md` | Critères d'acceptation |
| `examples/` | Implémentations de référence annotées : **PHP/Laravel**, **Python/FastAPI**, **Node/Express** |
| `providers/` | **Guides no-code par moyen de paiement** : clés à coller, où les trouver, schéma de signature |

## Passerelles couvertes (`providers/`)

Manual (Mobile Money/virement/lien externe) · CinetPay · iKeePay · GeniusPay · Cryptomus · Binance Pay · PayPal · Flutterwave · Paystack · Mobile Money RDC (Orange, Airtel, M-PESA, Afrimoney) · Générique HMAC (toute autre passerelle documentée).

Chaque guide précise : les **exactes clés que le tenant colle**, **où les trouver** chez le fournisseur, l'**URL webhook** à déclarer, et le **schéma de vérification** appliqué par le système.

## Installation par agent IA

### Vibe
Copiez le dossier du dépôt dans votre espace de Skills Vibe, ou référencez `SKILL.md` dans le prompt système du projet. Le skill se charge automatiquement quand la tâche concerne paiements multi-tenant, webhooks, isolation SaaS ou configuration de passerelles.

### Claude Code
```bash
# projet
git clone https://github.com/martinkapombo22-cyber/Tenant_payement_wehook_skills.git .claude/skills/tenant-payment-webhook-isolation
# ou global
git clone https://github.com/martinkapombo22-cyber/Tenant_payement_wehook_skills.git ~/.claude/skills/tenant-payment-webhook-isolation
```

### Codex (OpenAI) / tout agent AGENTS-compatible
`AGENTS.md` à la racine est chargé automatiquement :
```bash
git clone https://github.com/martinkapombo22-cyber/Tenant_payement_wehook_skills.git ./tenant-payment-webhook-isolation
```

### Cursor / Windsurf
Référencez `SKILL.md` + `ENFORCEMENT.md` comme règles de projet (Cursor: Settings → Rules), ou clonez dans `.cursor/rules/`.

### Tout autre agent / LLM
Donnez `SKILL.md` seul en entrée : sa table de routage indique les fichiers à lire selon la tâche. Les règles sont autoportantes en Markdown pur, sans dépendance.

## Utilisation à grande échelle (CI, équipes, agents automatisés)

- **Contexte système minimal** : injectez `SKILL.md` + `ENFORCEMENT.md` (~5 Ko) ; les autres fichiers sont ouverts par tool-call à la demande.
- **Par passerelle** : `SKILL.md` + `providers/{gateway}.md` suffisent pour toute configuration (~3 Ko).
- **CI/review** : branchez `ENFORCEMENT.md` (règles grep/AST + grille PR) sur vos pull requests.
- **Multi-langage** : le pipeline est identique en Laravel, FastAPI et Express (voir `examples/`) ; portez-le avec le vérificateur générique HMAC (`providers/generic.md`).

## Comment l'utiliser dans votre SaaS

1. **Modélisez la BDD** avec `05_DATABASE_SCHEMA.md` + `examples/` (langage de votre choix).
2. **Implémentez le pipeline webhook** avec `03_WEBHOOK_VERIFICATION.md` + l'exemple de votre langage.
3. **Ajoutez une passerelle** : guide `providers/{gateway}.md` (ou générique HMAC), clés uniquement.
4. **Verrouillez la qualité** : `ENFORCEMENT.md` en revue de PR + tests listés dans `examples/README.md`.
5. **Validez** avec `08_ACCEPTANCE_CHECKLIST.md`.

## Règles d'or (résumé)

1. **Isolation totale** : chaque requête, webhook et transaction est scopée par `tenant_id`.
2. **Jamais de secret en clair** : stockage chiffré, affichage masqué `si****ex`.
3. **Le tenant ne colle que ses clés** ; tout le reste est automatique.
4. **Tout webhook est hostile** jusqu'à preuve d'authenticité (HMAC + anti-rejeu + idempotence).
5. **Crédit uniquement en transaction DB** avec verrouillage de ligne.

## Langues / Languages

- 🇬🇧 **English**: `en/README.md` + `en/providers-quick-reference.md`, plus the English core files (SKILL.md, ENFORCEMENT.md, TOKEN_EFFICIENCY.md, 01–08, examples).
- 🇫🇷 **Français**: `README.md`, `providers/*.md`, `AGENTS.md`, `CLAUDE.md`, `CONTRIBUTING.md`.

Also published to the Mistral AI Registry (workspace-shared) so Vibe agents can use it natively.

## Licence

Current: **MIT** (see `LICENSE`) — the most adoption-friendly choice: anyone can use, modify, embed and redistribute, including commercially.

Alternatives if your organization prefers:

| Option | When to choose | Effect on adoption |
|---|---|---|
| **MIT** (current) | Maximum adoption, simplest compliance | Highest |
| **Apache-2.0** | You want an explicit patent grant and a NOTICE file | High |
| **CC BY 4.0** | Docs-only distribution without code | Medium (not for code) |
| **Dual licensing** (MIT + commercial) | You want free community use + paid commercial support | Requires legal setup |

Whatever you pick, keep the golden rules (`SKILL.md`) and the strict contract (`ENFORCEMENT.md`) intact in every redistribution — this is the MIT license's additional condition here.
