# GeniusPay

## Clés à coller (2)
| Champ | Où le trouver |
|---|---|
| `merchant_id` | Espace marchand GeniusPay → API / Paramètres → « Merchant ID » |
| `api_key` | Espace marchand → API → « API Key » |

## Webhook
- URL générée automatiquement: `https://{tenant_domain}/api/payments/geniuspay/webhook`
- À enregistrer dans GeniusPay → Webhooks, événement de paiement complété.

## Vérification appliquée par le système
1. HMAC sur le corps brut avec la clé partagée fournie dans l'espace marchand (si GeniusPay expose un secret de webhook séparé, il est demandé en 3e champ optionnel `webhook_secret`; sinon l'`api_key` est utilisée).
2. Anti-rejeu (< 5 min) + idempotence sur la référence de transaction.
3. Crédit en `DB::transaction`.

## Particularités
- Passerelle locale/agrégatrice (Afrique centrale); devises selon compte marchand.
- Domaine de vérification: fichier ou meta tag si exigé par le portail.
