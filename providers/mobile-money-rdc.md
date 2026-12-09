# Mobile Money DRC (Orange, Airtel, Vodacom M-PESA, Afrimoney)

Two paths, at the tenant's choice:

## Path 1 — Manual (recommended to start)
See `manual.md`. The tenant displays their numbers in `description`:
- **Orange Money DRC:** `+243 8XX XXX XXX` (merchant or personal account)
- **Airtel Money:** `+243 9XX XXX XXX`
- **Vodacom M-PESA:** number + merchant code
- **Afrimoney (Africell):** `+243 2XX XXX XXX`
- Suggested mandatory reference: ask the client to quote their deposit reference in the transfer reason.

## Path 2 — Automated aggregator
Go through CinetPay, iKeePay, Flutterwave or GeniusPay (dedicated guides), which expose DRC Mobile Money via API. The tenant then pastes only the aggregator's keys; the aggregator handles the operators.

## Recommended settings
- A moderate `min_amount` (e.g. 1 USD / 1,000 CDF) to avoid unprofitable micro-deposits.
- A `bonus_percent` on Mobile Money to promote the low-fee local method.
- Currency: CDF or USD per the tenant's account; always check the incoming webhook's currency.
