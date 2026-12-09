# Paystack

## Clés à coller (2)
| Champ | Où le trouver |
|---|---|
| `public_key` | Dashboard Paystack → Settings → API Keys → Public key (`pk_...`) |
| `secret_key` | même page → Secret key (`sk_...`) |

## Webhook
- URL générée automatiquement: `https://{tenant_domain}/api/payments/paystack/webhook`
- Dans Paystack → Settings → API Keys & Webhooks → Webhooks, coller cette URL; activer « Charge success ».

## Vérification appliquée par le système
1. **Signature Paystack:** `x-paystack-signature` = `HMAC-SHA512(raw body, secret_key)`; comparaison en temps constant sur le corps brut.
2. Idempotence sur `data.id` de l'événement Paystack (Paystack rejoue les webhooks; l'unicité `(tenant_id, provider_event_id)` absorbe les doublons).
3. Crédit uniquement sur `event = "charge.success"` avec montant/devise vérifiés, en `DB::transaction`.

## Particularités
- Anti-rejeu: Paystack rejoue les notifications; l'anti-rejeu strict ne s'applique qu'aux événements du même `provider_event_id` — le premier reçu dans les 5 minutes gagne, les suivants sont ignorés comme doublons.
