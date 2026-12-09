# Mobile Money RDC (Orange, Airtel, Vodacom M-PESA, Afrimoney)

Deux voies, au choix du tenant :

## Voie 1 — Manuel (recommandé pour démarrer)
Voir `manual.md`. Le tenant affiche ses numéros dans `description`:
- **Orange Money RDC:** `+243 8XX XXX XXX` (compte marchand ou personnel)
- **Airtel Money:** `+243 9XX XXX XXX`
- **Vodacom M-PESA:** numéro + code marchand
- **Afrimoney (Africell):** `+243 2XX XXX XXX`
- Référence obligatoire suggérée: le tenant demande au client d'indiquer son identifiant de dépôt dans la raison du transfert.

## Voie 2 — Agrégateur automatisé
Passer par CinetPay, iKeePay, Flutterwave ou GeniusPay (guides dédiés) qui exposent les Mobile Money RDC en API. Le tenant colle alors uniquement les clés de l'agrégateur; l'agrégateur gère les opérateurs.

## Règles recommandées
- `min_amount` modéré (ex: 1 USD / 1 000 CDF) pour éviter les micro-dépôts non rentables.
- `bonus_percent` sur Mobile Money pour encourager la méthode locale à faible frais.
- Devise: CDF ou USD selon le compte du tenant; toujours vérifier la devise du webhook entrant.
