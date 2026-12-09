# 06 — API Endpoints & Controller Contracts

## Tenant admin side (`/panel/{tenant}/...`, auth + tenant-scoped)

| Method | Route | Purpose |
|---|---|---|
| GET | `/panel/{tenant}/payments/systems` | List active methods |
| GET | `/panel/{tenant}/payments/systems/create` | Gateway catalog (search) |
| POST | `/panel/{tenant}/payments/systems` | Create method (credentials encrypted on save) |
| GET | `/panel/{tenant}/payments/systems/{id}` | Edit sheet (masked secrets only) |
| PUT/PATCH | `/panel/{tenant}/payments/systems/{id}` | Update; masked/empty secret fields preserved |
| DELETE | `/panel/{tenant}/payments/systems/{id}` | Remove method |
| PATCH | `/panel/{tenant}/payments/systems/{id}/toggle` | AJAX ON/OFF |
| PATCH | `/panel/{tenant}/payments/systems/order` | Update `sort_order` from drag & drop |

## Webhook side (public, no session, domain-resolved)

| Method | Route | Purpose |
|---|---|---|
| POST | `/api/payments/{gateway}/webhook` | Automatic deposit callback; full pipeline in 03 |
| GET | `/api/payments/{gateway}/verify/{file}` | Domain verification file download |

Webhook contract:

- Always return `200`/`204` for received-and-dropped events (prevent provider retry storms), except transport-level errors.
- Never redirect, never render HTML, never echo payload contents.
- Log to `payment_webhook_events` with a sanitized payload.

## Providers side (`/panel/{tenant}/providers`)

| Method | Route | Purpose |
|---|---|---|
| GET | `/panel/{tenant}/providers` | Connected providers table (balance, health, actions) |
| POST | `/panel/{tenant}/providers` | Connect provider (key stored encrypted) |
| POST | `/panel/{tenant}/providers/{directory}/auto-connect` | 1-click internal auto-provisioning (see 07) |
| PATCH | `/panel/{tenant}/providers/{id}/key` | Zero-exposure key rotation |
| DELETE | `/panel/{tenant}/providers/{id}` | Delete provider |

## Controller rules

- Every controller action begins by resolving `tenant` from route + authenticated user membership; abort 404 on mismatch.
- FormRequests validate only the fields listed in the provider guide; unknown credential keys are discarded.
- Responses for edit sheets return masked credentials (`Str::mask`), never raw.
- All mutating actions return JSON consumed by stackable Toasts.
