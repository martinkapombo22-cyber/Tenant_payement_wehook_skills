# Perfect Money (international, e-currency)

## Clés à coller (3)
| Champ | Où le trouver |
|---|---|
| `payee_account` | ID du compte Perfect Money du tenant (ex: `U1234567`) |
| `member_id` | Perfect Money → Login du compte membre (pour l'API) |
| `api_password` | Perfect Money → Settings → API → activer « API: allow » et définir le mot de passe API |

## Webhook
Perfect Money **n'envoie pas de webhook signé**. Le système utilise donc le mode **semi-automatique vérifié**:
1. Le client paie vers `payee_account` en indiquant son identifiant de dépôt.
2. Le client soumet la référence de transaction (Batch number) sur la page de dépôt.
3. Le système **vérifie la transaction via l'API officielle** (`verifycsv.asp` / `history.asp` avec `member_id` + `api_password`) pour confirmer: compte destinataire, montant, devise, batch correspondant.
4. Crédit uniquement si la vérification API confirme; sinon rejet + message à l'administrateur.

## Règles appliquées
- Idempotence sur le batch number (`provider_event_id`).
- Anti-fraude: montant exact exigé (pas d'arrondi), batch unique, compte destinataire = `payee_account`.
- Crédit en transaction DB avec verrou.

## Particularités
- Selon `ENFORCEMENT.md` N10: pas de secret de signature → ce mode est **autorisé uniquement parce que la confirmation est faite par requête API authentifiée vers Perfect Money** (équivalent de la vérification serveur-à-serveur de CinetPay/PayPal).
- Badge no-KYC. Activer `min_amount` pour éviter les micro-dépôts.
