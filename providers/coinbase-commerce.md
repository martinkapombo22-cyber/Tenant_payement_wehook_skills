# Coinbase Commerce (crypto, no-KYC)

## Clés à coller (2)
| Champ | Où le trouver |
|---|---|
| `api_key` | Coinbase Commerce → Settings → API keys → créer une clé « Merchant » |
| `webhook_shared_secret` | Settings → Webhooks → ajouter l'URL → « Shared secret » (affiché une fois) |

## Webhook
- URL générée automatiquement: `https://{tenant_domain}/api/payments/coinbase/webhook`
- Souscrire à l'événement `charge:resolved` (et `charge:pending` si crédits partiels configurés).

## Vérification appliquée par le système
1. **Signature Coinbase:** `X-CC-Webhook-Signature` = `HMAC-SHA256(raw body, webhook_shared_secret)` en hexadécimal; vérification en temps constant sur le corps brut.
2. Idempotence sur `event.id` du webhook.
3. Crédit sur `charge:resolved`: montant = `pricing.local.amount` (fiat convenu à la création de la charge), jamais la valeur crypto brute.
4. Crédit en transaction DB avec verrou.

## Particularités
- Badge « Ne nécessite pas de données personnelles » (no_kyc_required = true).
- `charge:pending` peut être utilisé pour un crédit partiel si la politique du tenant l'autorise; sinon, ignorer et attendre `resolved`.
