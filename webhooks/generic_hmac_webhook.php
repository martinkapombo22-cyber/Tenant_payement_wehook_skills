<?php
// webhooks/generic_hmac_webhook.php — configurable HMAC webhook endpoint (standalone PHP).
// For any documented HMAC gateway not listed above.
// Credentials: signature_scheme (hmac_sha256_hex|hmac_sha256_base64|hmac_sha512_hex),
//              signature_header, secret.
// Contract: M4, M5, M6, M8, N10 (unknown scheme -> always reject).

declare(strict_types=1);
require_once __DIR__ . '/common.php';

function handle_generic_hmac(WebhookRequest $req, PDO $db, array $tenant, array $method): int
{
    $c        = $method['credentials'];
    $scheme   = (string) ($c['signature_scheme'] ?? '');
    $header   = (string) ($c['signature_header'] ?? 'X-Signature');
    $provided = $req->header($header);

    $secrets = secret_candidates($c, 'secret'); // M10
    if ($scheme === '' || $secrets === [] || $provided === '') { // N10
        record_event($db, $tenant, $method, '', 'invalid_signature');
        return 204;
    }

    $ok = false;
    foreach ($secrets as $secret) { // M10: active key or '_previous' key mid-rotation
        $ok = match ($scheme) {
            'hmac_sha256_hex'    => hash_equals(hash_hmac('sha256', $req->rawBody, $secret), $provided), // M4
            'hmac_sha256_base64' => hash_equals(base64_encode(hash_hmac('sha256', $req->rawBody, $secret, true)), $provided),
            'hmac_sha512_hex'    => hash_equals(hash_hmac('sha512', $req->rawBody, $secret), $provided),
            default              => false, // N10
        };
        if ($ok) {
            break;
        }
    }
    if (!$ok) {
        record_event($db, $tenant, $method, '', 'invalid_signature');
        return 204;
    }

    $p   = $req->json();
    $pd  = $p !== [] ? $p : $req->post;
    $ts  = isset($pd['timestamp']) ? (int) $pd['timestamp'] : null;
    if ($ts !== null && abs(time() - $ts) > WEBHOOK_MAX_AGE_SECONDS) { // M5
        record_event($db, $tenant, $method, (string) ($pd['event_id'] ?? ''), 'replay', $pd);
        return 204;
    }

    $eventId     = (string) ($pd['event_id'] ?? $pd['transaction_id'] ?? $pd['id'] ?? '');
    $clientRef   = (string) ($pd['order_id'] ?? $pd['client_ref'] ?? '');
    $amountMinor = (int) round(((float) ($pd['amount'] ?? 0)) * 100);
    $currency    = strtoupper((string) ($pd['currency'] ?? 'USD'));

    process_deposit($db, $tenant, $method, $eventId, $ts, $clientRef, $amountMinor, $currency, $pd);
    return 204;
}

if (!defined('WEBHOOK_TESTING')) {
    // Hardening: webhooks are POST-only; anything else is dropped without info (M8)
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        exit;
    }
    $req = WebhookRequest::capture();
    if (request_rejected($req) !== null) {
        respond(204); // hardening: oversized body (DoS guard), silent
    }
    [$tenant, $method] = bootstrap(db(), $req, 'generic_hmac');
    if ($tenant === null || $method === null) {
        respond(204); // M8: silent, no tenant/method info leak
    }
    try {
        respond(handle_generic_hmac($req, db(), $tenant, $method));
    } catch (Throwable) {
        respond(204); // M8/N9: never leak internals or stack traces
    }
}
