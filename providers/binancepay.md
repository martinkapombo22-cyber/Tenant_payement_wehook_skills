# Binance Pay

## Clés à coller (2)
| Champ | Où le trouver |
|---|---|
| `api_key` | Binance Pay → Developer → Merchant/API → « API Key » |
| `api_secret` | Binance Pay → Developer → « API Secret » (affiché une seule fois à la création) |

## Webhook
- URL générée automatiquement: `https://{tenant_domain}/api/payments/binancepay/webhook`
- Binance Pay transmet les notifications de paiement sur l'URL configurée dans Developer → Webhook.

## Vérification appliquée par le système
1. **Signature Binance Pay:** `HMAC-SHA512(payload, api_secret)` en majuscules hexadécimales, comparée à l'en-tête `BinancePay-Signature` (avec contrôle du timestamp `BinancePay-Timestamp`, tolérance < 5 min).
2. Idempotence sur le `bizStatus` external/prepayId de l'événement.
3. Crédit uniquement sur statut `PAID`/`SUCCESS` confirmé, en `DB::transaction`.

## Particularités
- Badge no-KYC pour le payeur (paiement crypto côté client).
- Les clés doivent avoir la permission « Payment » uniquement; ne jamais activer les permissions de retrait sur cette clé API.
