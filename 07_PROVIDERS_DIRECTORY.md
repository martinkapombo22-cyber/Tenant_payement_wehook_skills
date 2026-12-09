# 07 — SMM Providers Directory, Auto-Discovery & 1-Click Auto-Provisioning

## A. Centralized directory (`provider_directory`)

- Global PostgreSQL table of SMM provider domains (schema in 05). Search modal ("Sélectionner le fournisseur") autocompletes on `domain` with favicon; sponsored entries (`is_sponsored = true`) pinned at top.
- **Auto-Discovery:** if the owner types a domain not yet in the directory, the server probes `https://{domain}/api/v2` with `action=balance` / `action=services`; if it answers in standard SMM format, register it (`status` per result) and open the connection step.

## B. Internal vs external detection

**Internal (`is_internal_tenant = true`):**
- Badge « Top Fournisseur / Vérifié sur la plateforme ». Benefits: direct execution without external HTTP latency, automatic description sync.
- **1-Click Auto-Provisioning (`POST /panel/{tenant}/providers/{directory}/auto-connect`):**
  1. In a single atomic `DB::transaction`: create (if absent) a customer account for the requesting owner on the provider tenant, generate a dedicated API key, store its SHA-256 hash on the provider side, and store the key encrypted (`api_key` cast `encrypted`) on the requesting tenant.
  2. No external HTTP call, no copy-paste, no key ever displayed.
- Alternative: manual paste of an existing API key.

**External (`is_internal_tenant = false`):**
- Strategic warning screen before key entry:
  - Dépôt direct impossible depuis le cabinet admin
  - Synchronisation API standard (polling classique, pas de push interne)
  - Absence de synchronisation automatique des descriptions

## C. Health check & monitoring

- Periodic balance check (`action=balance`): updates `balance` and health status.
- On auth error / blocked account: set `status = 'invalid_key'` and `last_error_message` (ex: « Clé API incorrecte ou utilisateur désactivé » / « Clé API invalide »), shown in red under the provider name.
- Low-balance alert notifications (tenant-configurable threshold).

## D. Connected-providers table actions

- `Change key`: zero-exposure rotation modal (see 01 §C).
- `Notifications`: balance alerts.
- `Delete`: removes provider row and encrypted key.
