# Manual Payment (sans passerelle automatisée)

**Cas d'usage :** Orange Money, Airtel Money, Vodacom M-PESA, Afrimoney, virement bancaire, tout lien de paiement externe où l'administrateur valide à la main.

**Clés à coller : aucune.** Le tenant ne configure que des champs d'affichage.

## Ce que le tenant remplit
1. **Nom affiché** (ex: « Paiement Mobile Money RDC ») + icône.
2. **Description** (champ `description`) : numéros à joindre, opérateurs acceptés, référence de transaction à exiger, instructions de transfert. C'est le seul contenu visible du client sur la page de dépôt.

## Fonctionnement
- Le client soumet une demande de dépôt avec sa preuve (référence/ capture selon configuration).
- L'admin du tenant valide ou rejette manuellement, **dans une `DB::transaction`** avec piste d'audit (`processed_by`, `processed_at`).
- Aucun webhook, aucune signature. Les règles commerciales (`bonus_percent`, `extra_fee_percent`, `min_amount`, `max_amount`) s'appliquent à la validation.
