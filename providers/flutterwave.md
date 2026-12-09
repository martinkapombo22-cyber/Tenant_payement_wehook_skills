# Flutterwave

## Clés à coller (4)
| Champ | Où le trouver |
|---|---|
| `public_key` | Dashboard Flutterwave → Settings → API → Public key (`FLWPUBK-...`) |
| `secret_key` | même page → Secret key (`FLWSECK-...`) |
| `encryption_key` | même page → Encryption key |
| `secret_hash` | Settings → Webhooks → « Secret hash » (à définir si vide) — utilisé pour signer les webhooks |

## Webhook
- URL générée automatiquement: `https://{tenant_domain}/api/payments/flutterwave/webhook`
- Dans Settings → Webhooks, coller cette URL et définir le même `secret_hash`.

## Vérification appliquée par le système
1. **Signature Flutterwave:** `verif-hash` = `SHA256(secret_hash)` envoyé par Flutterwave dans l'en-tête `verif-hash`; le système recalcule et compare en temps constant.
2. Anti-rejeu (< 5 min) sur l'horodatage de l'événement.
3. Idempotence sur `data.id` de la transaction Flutterwave.
4. Crédit uniquement sur `event = "charge.completed"` avec `status = "successful"` et devise/montant vérifiés, en `DB::transaction`.

## Particularités
- Supporte Mobile Money multi-pays (dont RDC selon disponibilité) et cartes; combine bien avec les règles `min_amount`/`max_amount`.
