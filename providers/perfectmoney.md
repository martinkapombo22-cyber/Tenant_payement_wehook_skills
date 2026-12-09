# Perfect Money (international, e-currency)

## Keys to paste (3)
| Field | Where to find it |
|---|---|
| `payee_account` | The tenant's Perfect Money account ID (e.g. `U1234567`) |
| `member_id` | Perfect Money → member account login (for the API) |
| `api_password` | Perfect Money → Settings → API → enable "API: allow" and set the API password |

## Webhook
Perfect Money **does not send signed webhooks**. The system therefore uses **API-verified semi-automatic** mode:
1. The client pays to `payee_account` quoting their deposit reference.
2. The client submits the transaction reference (Batch number) on the deposit page.
3. The system **verifies the transaction via the official API** (`verifycsv.asp` / `history.asp` with `member_id` + `api_password`): payee account, amount, currency, matching batch.
4. Credit only if the API verification confirms; otherwise reject + notify the administrator.

## Rules applied
- Idempotency on the batch number (`provider_event_id`).
- Anti-fraud: exact amount required, unique batch, payee account = `payee_account`.
- Credit inside a DB transaction with a lock.

## Specifics
- Per `ENFORCEMENT.md` N10: no signing secret → this mode is **allowed only because confirmation is made by an authenticated API request to Perfect Money** (equivalent of the CinetPay/PayPal server-side verification).
- No-KYC badge. Enable `min_amount` to avoid micro-deposits.
