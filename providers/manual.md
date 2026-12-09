# Manual Payment (no automated gateway)

**Use cases:** Orange Money, Airtel Money, Vodacom M-PESA, Afrimoney, bank transfer, any external payment link where the administrator validates by hand.

**Keys to paste: none.** The tenant only configures display fields.

## What the tenant fills in
1. **Display name** (e.g. "Mobile Money DRC Payment") + icon.
2. **Description** (`description` field): numbers to reach, accepted operators, required transaction reference, transfer instructions. This is the only client-facing content on the deposit page.

## How it works
- The client submits a deposit request with their proof (reference/screenshot, per configuration).
- The tenant admin manually approves or rejects it, **inside a `DB::transaction`** with an audit trail (`processed_by`, `processed_at`).
- No webhook, no signature. Commercial rules (`bonus_percent`, `extra_fee_percent`, `min_amount`, `max_amount`) apply at validation.
