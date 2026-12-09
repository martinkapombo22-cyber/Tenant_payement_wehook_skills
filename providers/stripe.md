# Stripe (international, cartes + wallets)

## Clés à coller (3)
| Champ | Où le trouver |
|---|---|
| `publishable_key` | Dashboard Stripe → Developers → API keys → Publishable key (`pk_live_...` / `pk_test_...`) |
| `secret_key` | même page → Secret key (`sk_live_...` / `sk_test_...`) |
| `webhook_secret` | Developers → Webhooks → endpoint ajouté → « Signing secret » (`whsec_...`) |

## Webhook
- URL générée automatiquement: `https://{tenant_domain}/api/payments/stripe/webhook`
- Dans Developers → Webhooks → Add endpoint, coller cette URL et souscrire à `checkout.session.completed` (et `charge.refunded` si remboursements).

## Vérification appliquée par le système
1. **Signature Stripe:** en-tête `Stripe-Signature: t={timestamp},v1={hmac}`. `signed = timestamp + '.' + raw_body`, `expected = HMAC-SHA256(signed, webhook_secret)`; comparaison en temps constant. Rejeter si le timestamp dépasse 5 minutes (tolérance standard Stripe).
2. Idempotence sur `event.id` (Stripe rejoue ses événements).
3. Crédit uniquement sur `checkout.session.completed` avec `payment_status = 'paid'`; montant = `amount_total` (unités mineures, aucune conversion), devise comparée à la méthode.
4. Crédit en transaction DB avec verrou de ligne.

## Particularités
- Mode test détecté automatiquement (`_test_` dans les clés).
- Toujours activer `min_total_spent` (règle 4) et `extra_fee_percent` couvrant les commissions + risques de litige cartes.
