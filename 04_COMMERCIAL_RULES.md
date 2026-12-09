# 04 — Commercial Rules per Payment Method

Each edit sheet (`/payments/systems/{id}`) exposes **5 controls**. All are per-tenant, per-method.

| # | Control | Column | Behavior |
|---|---|---|---|
| 1 | `Description` | `description` (text/HTML) | Shown to the client on the deposit page: Mobile Money numbers, transfer instructions, mandatory reference, etc. |
| 2 | `Payment bonus` | `bonus_percent` (decimal 5,2) | Extra percentage credited to the client's balance on a validated deposit (e.g. `+5 %`). Applied by `DepositCreditService` inside the crediting transaction. |
| 3 | `Extra Fee` | `extra_fee_percent` (decimal 5,2) | Percentage charged on top to the client to cover gateway commissions (e.g. `+2 %`). Client pays `amount * (1 + fee)`; balance is credited on the net received. |
| 4 | `Minimum total payment` | `min_total_spent` (decimal) | Hides/locks this method on the deposit page until the client's lifetime orders on the panel reach this cumulative amount. Primary anti-fraud for PayPal/cards on fresh accounts. Evaluation is per tenant: only that tenant's orders count. |
| 5 | `Payment limits` | `min_amount`, `max_amount` | Per-transaction deposit bounds. Enforced on the deposit form and re-checked on webhook. |

Plus the red **`Remove method`** action: deletes the row and its encrypted credentials.

## Computation order (single source of truth)

```
gross      = client-submitted amount
must obey: min_amount <= gross <= max_amount (else method locked)
total_due  = gross * (1 + extra_fee_percent / 100)
credited   = gross * (1 + bonus_percent / 100)   // on validated deposit
```

- `credited` is what lands in the wallet; `total_due` is what the client pays.
- Bonus and fee never alter each other; both are computed from `gross`.
- All values computed inside the crediting transaction and stored on the `wallet_transactions` row for auditability.
