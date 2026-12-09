# CLAUDE.md — Claude Code

Ce dépôt est un **Skill portable** : orchestrateur de paiements multi-tenant no-code avec isolation blindée, pour SaaS SMM white-label (Laravel / PHP 8.2 / PostgreSQL).

## Chargement du Skill

- Point d'entrée : **`SKILL.md`** (règles d'or + table de routage).
- Installation Claude Code : copier ce dossier dans `~/.claude/skills/tenant-payment-webhook-isolation/` ou dans `.claude/skills/` du projet.
- Claude Code charge le skill via le frontmatter (name + description) et lit les fichiers de support à la demande.

## Règles à appliquer strictement dans tout code généré

1. **Isolation** : chaque requête sur `tenant_payment_methods`, `tenant_providers`, `payment_webhook_events`, wallets est scopée `where('tenant_id', ...)`. Cross-tenant = 404.
2. **Secrets** : casts `'credentials' => 'encrypted:array'` et `'api_key' => 'encrypted'`. Affichage uniquement `Str::mask($v, '*', 2, -2)`. Jamais de secret dans un `<input value>`, un log, une réponse JSON ou une erreur.
3. **Webhooks** : HMAC sur le corps brut (`hash_equals`), anti-rejeu < 5 min, idempotence `(tenant_id, provider_event_id)` unique, crédit dans `DB::transaction` + `lockForUpdate`. Retour 200/204 même en cas d'échec de validation (jamais d'echo).
4. **No-code** : le formulaire du tenant ne demande que les champs listés dans `providers/{gateway}.md`. Webhook généré: `https://{tenant_domain}/api/payments/{gateway}/webhook`.
5. **Règles commerciales** : ordre de calcul unique défini dans `04_COMMERCIAL_RULES.md` (gross → total_due avec frais → credited avec bonus).

## Fichiers de référence

- Contrat strict : `ENFORCEMENT.md` (MUST/NEVER, checkable en CI)
- Code de référence : `examples/` (migrations, WebhookController, DepositCreditService, WebhookVerifier)
- Guides passerelles : `providers/` (CinetPay, iKeePay, GeniusPay, Cryptomus, Binance Pay, PayPal, Flutterwave, Paystack, Mobile Money RDC, Manual, générique HMAC)

Avant de livrer, vérifier `08_ACCEPTANCE_CHECKLIST.md`.
