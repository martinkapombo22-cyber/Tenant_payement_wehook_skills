# Cryptomus (crypto, no-KYC)

## Clés à coller (3)
| Champ | Où le trouver |
|---|---|
| `merchant_id` | Cryptomus → Profile → Developer settings → « Merchant ID » (UUID) |
| `payment_api_key` | Cryptomus → Developer settings → API → « Payment API key » (créer la clé si absente) |
| `webhook_secret` | Cryptomus → Developer settings → Webhooks → « Webhook secret key » |

## Webhook
- URL générée automatiquement: `https://{tenant_domain}/api/payments/cryptomus/webhook`
- Dans Cryptomus → Webhooks, coller cette URL et choisir les événements `payment.paid` (et `payment.confirmed` selon vos réglages de confirmation).

## Vérification appliquée par le système
1. **Signature Cryptomus:** `sign = base64( md5( body + webhook_secret, hex ) )` calculée sur le **corps brut exact** de la requête, comparée à l'en-tête `sign` en temps constant. Toujours vérifier sur le brut, jamais sur un JSON réencodé.
2. Anti-rejeu (< 5 min) sur l'horodatage de l'événement.
3. Idempotence sur `provider_event_id` (uuid du paiement Cryptomus).
4. Le montant réel est celui renvoyé dans le webhook; le système crédite le montant demandé converti selon le rate du paiement (jamais la valeur crypto brute).
5. Crédit en `DB::transaction`.

## Particularités
- Badge « Ne nécessite pas de données personnelles » (no_kyc_required = true).
- Attention à la volatilité: utiliser `max_amount` pour plafonner les dépôts, et exiger un niveau de confirmations suffisant via les réglages Cryptomus.
