# PayPal

## Clés à coller (3, + mode)
| Champ | Où le trouver |
|---|---|
| `client_id` | PayPal Developer → Apps & Credentials → (Live ou Sandbox) → Client ID |
| `client_secret` | même page → Secret |
| `webhook_id` | PayPal Developer → app → Webhooks → « Webhook ID » (après avoir ajouté l'URL webhook) |
| mode | `live` ou `sandbox` (interrupteur sur la fiche) |

## Webhook
- URL générée automatiquement: `https://{tenant_domain}/api/payments/paypal/webhook`
- Dans PayPal Developer → votre app → Add webhook, coller cette URL et souscrire à l'événement **`PAYMENT.CAPTURE.COMPLETED`** (et `CHECKOUT.ORDER.APPROVED` si flux Orders).

## Vérification appliquée par le système
1. **Vérification officielle PayPal:** appel `/v1/notifications/verify-webhook-signature` avec `auth_algo`, `cert_url`, `transmission_id`, `transmission_sig`, `transmission_time`, `webhook_id` (le système utilise `client_id`/`client_secret` pour le token d'accès). Réponse `SUCCESS` obligatoire.
2. Anti-rejeu: `transmission_time` < 5 min.
3. Idempotence sur l'`id` de la ressource webhook (unique `(tenant_id, provider_event_id)`).
4. Le montant crédité est le `amount.value` du capture, devise vérifiée contre la méthode.
5. Crédit en `DB::transaction`.

## Anti-fraude recommandé
- Toujours activer `min_total_spent` (règle 4): les nouveaux comptes voient PayPal masqué jusqu'au montant cumulé configuré (protection classique contre litiges/chargebacks PayPal).
- Activer `max_amount` modéré et `extra_fee_percent` couvrant les commissions PayPal.
