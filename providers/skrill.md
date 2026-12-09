# Skrill (international, wallet)

## Keys to paste (2)
| Field | Where to find it |
|---|---|
| `merchant_email` | The Skrill merchant account email used to receive payments |
| `secret_word` | Skrill → Settings → Developer Settings → "Secret word" (MD5 of callbacks) |

## Webhook (IPN)
- Generated automatically: `https://{tenant_domain}/api/payments/skrill/webhook`
- Paste it in Settings → Developer Settings → "URL for Skrill's HTTP post notification service".

## Verification applied by the system
1. **Skrill signature:** the MD5 comes in the POST's `md5sig` field: the system recomputes the concatenation of the documented fields (merchant_email, secret_word, amount, currency, transaction_id...) in the required order and compares it with `md5sig`.
2. Anti-replay < 5 min on the POST `timestamp`.
3. Idempotency on `transaction_id`.
4. Credit only on `status = 2` (processed), amount/currency checked, inside a DB transaction.

## Specifics
- Skrill sends notifications as form-encoded POST, not JSON: the verifier reads the form fields instead of the JSON body.
- High payer-side fees: enable `extra_fee_percent` and `min_total_spent`.
