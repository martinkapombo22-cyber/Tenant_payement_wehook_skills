<?php
// webhooks/nowpayments_webhook.php — NowPayments IPN webhook endpoint (standalone PHP).
// Contract: M4 (documented exception: HMAC-SHA512 over sorted JSON), M6, M8.

declare(strict_types=1);
require_once __DIR__ . '/common.php';

function handle_nowpayments(WebhookRequest $req, PDO $db, array $tenant, array $method): int
{
    $secrets = secret_candidates($method['credentials'], 'ipn_secret'); // M10
    if ($secrets === []) {
        record_event($db, $tenant, $method, '', 'invalid_signature');
        return 204;
    }
    $p = $req->json();
    $sorted = sorted_json_string($p);
    $valid = false; // M10: accept the active key or the '_previous' key mid-rotation
    foreach ($secrets as $secret) {
        if (hash_equals(hash_hmac('sha512', $sorted, $secret), $req->header('X-Nowpayments-Sig'))) { // M4 (sorted JSON)
            $valid = true;
            break;
        }
    }
    if (!$valid) {
        record_event($db, $tenant, $method, '', 'invalid_signature');
        return 204;
    }

    if (($p['payment_status'] ?? '') !== 'finished') {
        return 204;
    }
    $eventId     = 'np-' . (string) ($p['payment_id'] ?? '');
    $clientRef   = (string) ($p['order_id'] ?? '');
    $amountMinor = (int) round(((float) ($p['price_amount'] ?? 0)) * 100);
    $currency    = strtoupper((string) ($p['price_currency'] ?? 'USD'));

    process_deposit($db, $tenant, $method, $eventId, null, $clientRef, $amountMinor, $currency, $p);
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
    [$tenant, $method] = bootstrap(db(), $req, 'nowpayments');
    if ($tenant === null || $method === null) {
        respond(204); // M8: silent, no tenant/method info leak
    }
    try {
        respond(handle_nowpayments($req, db(), $tenant, $method));
    } catch (Throwable) {
        respond(204); // M8/N9: never leak internals or stack traces
    }
}
