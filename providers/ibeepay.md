# iKeePay

## Clés à coller (2)
| Champ | Où le trouver |
|---|---|
| `merchant_id` | Espace marchand iKeePay → Paramètres / API → « Merchant ID » |
| `api_key` | Espace marchand → API → « API Key » |

## Webhook
- URL générée automatiquement: `https://{tenant_domain}/api/payments/ibeepay/webhook`
- À coller dans le portail iKeePay → Notifications / Webhooks, événement « paiement confirmé ».

## Vérification appliquée par le système
1. Signature HMAC-SHA256 calculée sur le corps brut avec un secret dérivé de l'`api_key` (selon l'en-tête de signature documenté par iKeePay), comparée en temps constant (`hash_equals`).
2. Anti-rejeu (< 5 min) sur l'horodatage de l'événement.
3. Idempotence sur `provider_event_id` (référence de transaction iKeePay).
4. Crédit en `DB::transaction`.

## Particularités
- Badge « Ne nécessite pas de données personnelles » (no_kyc_required = true).
- Passerelle locale RDC: devise par défaut CDF/USD selon la configuration du compte marchand.
- Si iKeePay exige une vérification de domaine, utiliser le téléversement de fichier de vérification ou la balise meta fournis par la fiche.
