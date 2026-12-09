# CoinGate (crypto)

## Keys to paste (1-2)
| Field | Where to find it |
|---|---|
| `api_token` | CoinGate → Account → API apps → create an app → Auth token |
| `callback_token` (optional) | Per-order token returned when the order is created (defense-in-depth compare) |

## Webhook
- Generated automatically: `https://{tenant_domain}/api/payments/coingate/webhook`
- Paste it as the order's callback URL when creating orders.

## Verification applied by the system
1. **No local HMAC (N4):** the callback body is never trusted — the order is re-fetched via `GET https://api.coingate.com/v2/orders/{id}` with the API token; only `status = paid` credits, with the fetched amount.
2. Optional per-order callback token compared in constant time when configured.
3. Idempotency on `provider_event_id` (the CoinGate order id).
4. Credit inside a `DB::transaction`.

## Specifics
- Official docs: https://developer.coingate.com/reference/api-callbacks
- Recommended by CoinGate: also allowlist their callback IPs at the network layer.
