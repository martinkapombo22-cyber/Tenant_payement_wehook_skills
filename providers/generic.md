# Passerelle générique HMAC (toute autre passerelle)

Pour ajouter une passerelle non listée, le système exige au minimum:

| Champ | Rôle |
|---|---|
| `merchant_id` (optionnel) | identifiant marchand si la passerelle en utilise un |
| `api_key` / `client_id` | identifiant public |
| `api_secret` / `client_secret` | secret utilisé pour la signature |
| `webhook_secret` (optionnel) | secret dédié à la signature des webhooks, si distinct |
| `signature_scheme` | sélection: `hmac_sha256_hex`, `hmac_sha256_base64`, `hmac_sha512_hex`, `raw_md5_body` (selon doc fournisseur) |
| `signature_header` | nom de l'en-tête portant la signature (ex: `X-Signature`, `verif-hash`, `sign`) |

## Pipeline appliqué
Le pipeline standard de `03_WEBHOOK_VERIFICATION.md` s'applique tel quel:
1. HMAC sur le corps brut selon `signature_scheme`, comparaison en temps constant avec l'en-tête `signature_header`.
2. Anti-rejeu < 5 min.
3. Idempotence sur `provider_event_id` (champ `id` / `transaction_id` du payload, configurable).
4. Crédit en `DB::transaction`.

## Checklist avant validation du catalogue
- [ ] La passerelle publie une documentation webhook avec un secret de signature.
- [ ] Le statut « payé » de l'événement est identifiable sans ambiguïté (champ + valeur).
- [ ] Le montant et la devise sont présents dans le payload du webhook.
- [ ] Un identifiant unique de transaction est présent (idempotence).
- Si un de ces points manque, la passerelle doit être proposée en mode **manuel**.
