# M-Pesa Daraja (Kenya, Safaricom) — STK Push

## Clés à coller (5)
| Champ | Où le trouver |
|---|---|
| `consumer_key` | Safaricom Daraja portal (developer.safaricom.co.ke) → My Apps → app → Consumer Key |
| `consumer_secret` | même page → Consumer Secret |
| `short_code` | Till/Paybill du tenant (ex: `174379` en sandbox) |
| `passkey` | Daraja → Lipa Na M-Pesa → Passkey (ou fourni avec le shortcode de production) |
| `callback_password` (optionnel) | identifiant/mot de passe Basic Auth exigé sur l'URL de callback si configuré |

## Webhook (callback)
- URL générée automatiquement: `https://{tenant_domain}/api/payments/mpesa/webhook`
- Passée en `CallbackURL` lors de la création du STK Push (le client reçoit la pop-up de paiement sur son téléphone).

## Vérification appliquée par le système
1. **Authentification du callback:** Basic Auth (callback_password) si configuré; sinon validation par correspondance `MerchantRequestID`/`CheckoutRequestID` avec une demande STK Push en attente côté système.
2. Crédit uniquement sur `ResultCode = 0`; tout autre code = échec affiché au client.
3. Idempotence sur `CheckoutRequestID`.
4. Montant = `Amount` du callback, devise KES, comparé au montant de la demande STK d'origine (jamais crédité plus que demandé).
5. Crédit en transaction DB avec verrou.

## Particularités
- Accès OAuth: le système obtient un token via `consumer_key`/`consumer_secret` (`GET /oauth/v1/generate?grant_type=client_credentials`), jamais stocké en clair.
- Expiration STK: ~60 s; le client doit confirmer sur son téléphone.
- Pour la RDC, utiliser Vodacom M-PESA via un agrégateur (voir `mobile-money-rdc.md`), pas Daraja.
