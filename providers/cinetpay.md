# CinetPay

## Clés à coller (3)
| Champ | Où le trouver |
|---|---|
| `site_id` | Espace marchand CinetPay → Mon compte / Intégration → « Site ID » (identifiant numérique de votre site marchand) |
| `api_key` | Espace marchand → Intégration → « API Key » |
| `secret_key` | Espace marchand → Intégration → « Secret Key » (clé de vérification des notifications) |

## Webhook
- URL à copier dans CinetPay (générée automatiquement): `https://{tenant_domain}/api/payments/cinetpay/webhook`
- CinetPay appelle cette URL en POST (JSON) avec le token de paiement; le système interroge ensuite l'API CinetPay (`/v2/payment/check`) avec `api_key` + `site_id` pour confirmer le montant et le statut.

## Vérification appliquée par le système
1. Résolution tenant par domaine, puis méthode par slug `cinetpay`.
2. Contrôle anti-rejeu (< 5 min) et idempotence sur l'identifiant `payment_token`.
3. Confirmation serveur-à-serveur auprès de CinetPay (jamais confiance au payload seul): statut `accepted`, montant, devise comparés à la transaction locale.
4. Crédit en `DB::transaction` avec bonus/frais.

## Particularités
- Monnaies: XOF, XAF, CDF, USD, GNF... vérifier que la devise configurée correspond au compte marchand.
- Sandbox disponible (UGX/TEST) via un compte de test; le mode est détecté automatiquement selon les clés.
