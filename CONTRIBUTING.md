# CONTRIBUTING.md — Contribuer au Skill

Merci de contribuer ! Ce Skill est utilisé par des développeurs sur plusieurs stacks et agents IA : toute contribution doit rester fidèle au principe et au format.

## Règles avant toute contribution

1. **Le tenant ne colle que ses clés** : aucune contribution ne peut exiger du tenant plus que les clés listées dans son guide.
2. **`ENFORCEMENT.md` est non négociable** : toute nouvelle passerelle, tout nouvel exemple de code doit respecter les règles MUST et éviter les NEVER.
3. **Efficacité de tokens** : voir `TOKEN_EFFICIENCY.md`. Taille cible: guide passerelle ≤ 1,5 Ko, fichier de support ≤ 3,5 Ko, exemple de code ≤ 4 Ko.

## Ajouter une nouvelle passerelle

1. Créez `providers/{passerelle}.md` en copiant la structure des guides existants: clés à coller (table), où les trouver, URL webhook, schéma de signature exact, statut crédité, particularités.
2. Ajoutez la ligne correspondante dans `providers/README.md` et `02_GATEWAY_CATALOG.md`.
3. **Sans secret de signature documenté**: la passerelle doit être proposée en mode **manuel**, ou en mode semi-automatique avec vérification API authentifiée (ex: Perfect Money), conformément à N10.
4. Documentez le champ `provider_event_id` utilisé pour l'idempotence.

## Ajouter un exemple de code (nouvelle stack)

- Reprenez le pipeline identique (résolution tenant par domaine → signature sur corps brut → anti-rejeu < 5 min → idempotence → crédit transactionnel verrouillé).
- Annotez chaque étape avec son code de règle (M1, M4, M5, M6, M7, M8, N3...).
- Ajoutez la ligne dans `examples/README.md`.

## Process

1. Fork + branche `feat/{sujet}`.
2. Passer la grille de revue de PR de `ENFORCEMENT.md` en auto-revue.
3. PR avec description courte: quoi, pourquoi, quelles règles M/N sont couvertes.
4. La CI (`.github/workflows/skill-lint.yml`) valide le format: frontmatter du `SKILL.md`, présence des fichiers requis, tailles cibles, liens du routage.

## Ce que nous n'acceptons pas

- Stockage ou affichage de secrets en clair (M2, M3, N9).
- Crédit hors transaction (N5) ou confiance au seul payload webhook (N4).
- Règles dupliquées au lieu de référencées par leur code.
- Fichiers de support > 5 Ko (perte d'efficacité de tokens).
