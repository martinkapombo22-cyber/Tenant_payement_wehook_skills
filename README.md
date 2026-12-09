# Tenant Payment Webhook Isolation — Skill

Skill universel et portable d'**orchestrateur de paiements multi-tenant no-code** avec **isolation blindée des tenants** pour panneaux SMM SaaS white-label (Laravel / PHP 8.2 / PostgreSQL).

**Principe SaaS white-label :** le tenant ne fait que coller ses clés API du moyen de paiement choisi. Le système fait tout le reste: génération du webhook, vérification de signature, isolation, créditation, règles commerciales.

## Contenu

- `SKILL.md` — point d'entrée du skill (règles d'or + routage)
- `01_SECURITY_AND_ISOLATION.md` — isolation tenant, stockage chiffré, masquage `si****ex`, rotation de clé zero-exposure
- `02_GATEWAY_CATALOG.md` — catalogue no-code des passerelles
- `03_WEBHOOK_VERIFICATION.md` — pipeline HMAC / anti-rejeu (< 5 min) / idempotence / crédit transactionnel
- `04_COMMERCIAL_RULES.md` — les 5 règles (description, bonus, frais, min total payé, limites)
- `05_DATABASE_SCHEMA.md` — schéma PostgreSQL complet (migrations Laravel)
- `06_API_ENDPOINTS.md` — routes et contrats contrôleurs
- `07_PROVIDERS_DIRECTORY.md` — annuaire fournisseurs SMM, auto-discovery, auto-provisioning 1-clic
- `08_ACCEPTANCE_CHECKLIST.md` — critères d'acceptation
- `providers/` — guide de configuration no-code par moyen de paiement (clés à coller, où les trouver, schéma de signature): Manual, CinetPay, iKeePay, GeniusPay, Cryptomus, Binance Pay, PayPal, Flutterwave, Paystack, Mobile Money RDC, générique HMAC

## Utilisation dans n'importe quelle IA

Ce skill suit le format universel `SKILL.md` (frontmatter YAML + Markdown) utilisé par les agents IA (Vibe, Claude, Cursor, etc.):

1. Copiez le dossier de ce dépôt dans le répertoire de skills de votre agent (ex: `~/.claude/skills/`, `skills/` d'un projet, ou tout système supportant le format SKILL.md).
2. L'agent charge automatiquement le skill quand la description correspond à la tâche (paiements multi-tenant, webhooks, isolation SaaS, configuration de passerelles).
3. Les fichiers de support sont lus à la demande via la table de routage du `SKILL.md`.

## Règles d'or (résumé)

1. Isolation totale: chaque requête, webhook et transaction est scopée par `tenant_id`.
2. Jamais de secret en clair: stockage chiffré, affichage masqué `si****ex`.
3. Le tenant ne colle que ses clés; tout le reste est automatique.
4. Tout webhook est hostile jusqu'à preuve d'authenticité (HMAC + anti-rejeu + idempotence).
5. Crédit uniquement en `DB::transaction` avec verrouillage de ligne.
