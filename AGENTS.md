# AGENTS.md — Contrat agent (Codex, Cursor, Windsurf, tout agent compatible)

Ce dépôt est un **Skill** d'orchestrateur de paiements multi-tenant no-code avec isolation blindée, pour tout SaaS SMM white-label (Laravel / PHP 8.2 / PostgreSQL, ports Python et Node inclus).

## Instruction obligatoire pour l'agent

1. **Charge d'abord `SKILL.md`** : il contient les 5 règles d'or et la table de routage vers les fichiers de support.
2. **Avant tout code touchant aux paiements, webhooks, clés ou soldes**, lis `01_SECURITY_AND_ISOLATION.md` et `03_WEBHOOK_VERIFICATION.md`.
3. **Pour configurer une passerelle**, lis uniquement `providers/{passerelle}.md` : n'exige jamais du tenant plus de champs que le guide.
4. **Toute décision d'implémentation DOIT respecter `ENFORCEMENT.md`** (règles MUST/NEVER, vérifiables en CI). Si un code viole une règle MUST, corrige-le avant de livrer.
5. **Économise les tokens** : suis `TOKEN_EFFICIENCY.md` (chargement paresseux via la table de routage, un fichier par tâche, citer les codes M/N au lieu de recopier les paragraphes, ne jamais recopier le contenu d'un fichier dans une réponse).

## Périmètre

- `SKILL.md` : point d'entrée (règles d'or + routage)
- `01..08_*.md` : isolation, catalogue, pipeline webhook, règles commerciales, BDD, API, annuaire SMM, checklist
- `ENFORCEMENT.md` : contrat strict MUST/NEVER
- `TOKEN_EFFICIENCY.md` : consommation de tokens IA minimale
- `examples/` : implémentations de référence (PHP/Laravel, Python/FastAPI, Node/Express), chaque règle M/N annotée dans le code
- `providers/` : guides no-code par moyen de paiement (clés à coller uniquement)

## Rappel des 5 règles d'or

1. Isolation totale par `tenant_id` (aucune requête, job ou webhook cross-tenant).
2. Secrets chiffrés, jamais ré-exposés (masquage `si****ex`).
3. Le tenant ne colle que ses clés; le système fait tout le reste.
4. Tout webhook est hostile jusqu'à preuve d'authenticité: HMAC + anti-rejeu (< 5 min) + idempotence.
5. Crédit uniquement en transaction DB avec verrouillage de ligne.
