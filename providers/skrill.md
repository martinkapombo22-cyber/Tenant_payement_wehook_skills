# Skrill (international, portefeuille)

## Clés à coller (2)
| Champ | Où le trouver |
|---|---|
| `merchant_email` | Email du compte marchand Skrill utilisé pour recevoir les paiements |
| `secret_word` | Skrill → Settings → Developer Settings → « Secret word » (MD5 des callbacks) |

## Webhook (IPN)
- URL générée automatiquement: `https://{tenant_domain}/api/payments/skrill/webhook`
- À coller dans Settings → Developer Settings → « URL for Skrill's HTTP post notification service ».

## Vérification appliquée par le système
1. **Signature Skrill:** MD5 fourni dans le champ `md5sig` du POST: le système recalcule la concaténation des champs documentés (merchant_email, secret_word, amount, currency, transaction_id...) dans l'ordre requis et compare au `md5sig`.
2. Anti-rejeu < 5 min sur `timestamp` du POST.
3. Idempotence sur `transaction_id`.
4. Crédit uniquement sur `status = 2` (traité), montant/devise vérifiés, en transaction DB.

## Particularités
- Skrill transmet ses notifications en POST form-encoded, pas en JSON: le vérificateur lit les champs du formulaire au lieu du corps JSON.
- Frais côté payeur élevés: activer `extra_fee_percent` et `min_total_spent`.
