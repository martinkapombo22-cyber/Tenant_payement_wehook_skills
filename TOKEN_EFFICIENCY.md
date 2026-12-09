# TOKEN_EFFICIENCY.md — Consommation de tokens IA minimale

Ce Skill est conçu pour être économique en tokens sur n'importe quel agent IA (Vibe, Claude Code, Codex, Cursor). Règles à respecter par l'agent ET par l'utilisateur.

## 1. Chargement paresseux (lazy loading)

- **Ne charger QUE `SKILL.md`** au départ (~1 Ko). Les 5 règles d'or suffisent pour une réponse directe.
- Les fichiers de support sont lus **uniquement à la demande** via la table de routage, jamais en entier "au cas où".
- **Un fichier par tâche** : configurer Cryptomus = lire `providers/cryptomus.md` seul (~1 Ko), PAS le catalogue ni le schéma BDD.
- Ne jamais re-lire un fichier déjà chargé dans la conversation.

## 2. Taille et densité des fichiers

| Fichier type | Taille cible | Densité |
|---|---|---|
| Guide passerelle `providers/*.md` | ≤ 1,5 Ko | Clés à coller + schéma de signature uniquement |
| Fichier de support `0X_*.md` | ≤ 3,5 Ko | Tableaux > prose |
| `ENFORCEMENT.md` | ≤ 3 Ko | Une ligne par règle, vérifiable |
| Exemples de code | ≤ 4 Ko | Pipeline minimal annoté, pas de CRUD générique |

- Tables Markdown plutôt que paragraphes (rapport information/tokens supérieur).
- Pas d'exemples dupliqués : chaque règle est définie UNE fois (source de vérité) et référencée ailleurs par son code (M1, N7...).
- Les guides passerelles ne répètent pas le pipeline : ils référencent `03_WEBHOOK_VERIFICATION.md`.

## 3. Réponses de l'agent

- Répondre à partir des règles d'or sans lecture de fichier quand la question est générale.
- Citer les codes de règles (`M4`, `N7`) au lieu de recopier les paragraphes.
- Ne JAMAIS recopier le contenu entier d'un fichier du Skill dans une réponse : pointer le fichier.
- Confirmations courtes, pas de reformulation du contenu lu.
- Regrouper les lectures nécessaires en une seule passe (ex: passerelle + pipeline ensemble quand on implémente).

## 4. Bonnes pratiques d'utilisation à grande échelle

- Dans un CI ou un agent automatisé, injecter `SKILL.md` + `ENFORCEMENT.md` seuls dans le contexte système (~5 Ko), et laisser l'agent ouvrir les autres fichiers par tool-call si nécessaire.
- Pour une passerelle spécifique, injecter directement `SKILL.md` + `providers/{gateway}.md` : 2 fichiers suffisent pour toute la tâche de configuration.
- Les checklists (`ENFORCEMENT.md`, `08_ACCEPTANCE_CHECKLIST.md`) servent de sortie compacte : une liste cochée plutôt qu'un rapport rédigé.
- Budget indicatif par tâche courante :

| Tâche | Fichiers à lire | Contexte total |
|---|---|---|
| Question générale sur le principe | `SKILL.md` | ~1 Ko |
| Configurer une passerelle | `SKILL.md` + `providers/{gateway}.md` | ~3 Ko |
| Implémenter le pipeline webhook | `SKILL.md` + `03` + `examples/` (langage utilisé) | ~8 Ko |
| Revue de PR | `SKILL.md` + `ENFORCEMENT.md` | ~5 Ko |
| Audit sécurité complet | `SKILL.md` + `01` + `03` + `08` | ~8 Ko |

## 5. Anti-patterns (à éviter)

- Charger tout le dépôt dans le contexte (40+ Ko inutiles).
- Résumer à l'agent ce que contiennent les fichiers : le routage du `SKILL.md` le fait déjà.
- Dupliquer les règles dans les prompts : référencer les codes M/N.
- Laisser l'agent réécrire le pipeline à chaque réponse : le code de référence `examples/` existe pour ça.
