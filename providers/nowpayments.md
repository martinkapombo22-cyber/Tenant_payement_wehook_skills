# NowPayments (crypto multi-devises, no-KYC)

## Clés à coller (2)
| Champ | Où le trouver |
|---|---|
| `api_key` | NowPayments → Account → API Keys → créer une clé (envoie l'en-tête `x-api-key`) |
| `ipn_secret` | Account → IPN callback secret → définir si vide (sert à signer les notifications) |

## Webhook (IPN)
- URL générée automatiquement: `https://{tenant_domain}/api/payments/nowpayments/webhook`
- Dans Settings → IPN callback URL, coller cette URL.

## Vérification appliquée par le système
1. **Signature NowPayments:** `x-nowpayments-sig` = `HMAC-SHA512( sorted_json_keys(payload), ipn_secret )` en hexadécimal. Le JSON doit être re-sérialisé avec les clés triées (exception documentée: le calcul utilise le JSON trié, pas le brut).
2. Idempotence sur `payment_id`.
3. Statuts crédités: `finished` (plein) et `confirmed` (partiel si policy acceptée); montant = `price_amount` / `actually_paid` selon la politique du tenant; devise vérifiée.
4. Crédit en transaction DB avec verrou.

## Particularités
- Badge no-KYC. Volatilité crypto: plafonner avec `max_amount` et privilégier le crédit sur `finished`.
- Confirmation serveur-à-serveur possible via `GET /v1/payment/{id}` avec `x-api-key` en cas de doute.
