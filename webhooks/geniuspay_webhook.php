<?php
// webhooks/geniuspay_webhook.php — GeniusPay webhook endpoint (standalone PHP).
// Contract: M4 (X-Signature = HMAC-SHA256 hex over raw body), M5, M6, M8.

declare(strict_types=1);
require_once __DIR__ . '/common.php';

function handle_geniuspay(WebhookRequest $req, PDO $db, array $tenant, array $method): int
{
    $secrets = secret_candidates($method['credentials'], 'api_secret'); // M10
    if ($secrets === []) {
        record_event($db, $tenant, $method, '', 'invalid_signature');
        return 204;
    }
    $valid = false; // M10: accept the active key or the '_previous' key mid-rotation
    foreach ($secrets as $secret) {
        if (hash_equals(hash_hmac('sha256', $req->rawBody, $secret), $req->header('X-Signature'))) { // M4
            $valid = true;
            break;
        }
    }
    if (!$valid) {
        record_event($db, $tenant, $method, '', 'invalid_signature');
        return 204;
    }

    $p = $req->json();
    if (array_key_exists('status', $p) && !in_array((string) $p['status'], ['success', 'completed', 'paid'], true)) {
        return 204;
    }
    $ts = isset($p['created_at']) ? (int) $p['created_at'] : null;
    if ($ts !== null && abs(time() - $ts) > WEBHOOK_MAX_AGE_SECONDS) { // M5
        record_event($db, $tenant, $method, (string) ($p['transaction_id'] ?? ''), 'replay', $p);
        return 204;
    }

    $eventId     = (string) ($p['transaction_id'] ?? $p['id'] ?? '');
    $clientRef   = (string) ($p['order_id'] ?? $p['reference'] ?? '');
    $amountMinor = (int) round(((float) ($p['amount'] ?? 0)) * 100);
    $currency    = strtoupper((string) ($p['currency'] ?? 'USD'));

    process_deposit($db, $tenant, $method, $eventId, $ts, $clientRef, $amountMinor, $currency, $p);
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
    [$tenant, $method] = bootstrap(db(), $req, 'geniuspay');
    if ($tenant === null || $method === null) {
        respond(204); // M8: silent, no tenant/method info leak
    }
    try {
        respond(handle_geniuspay($req, db(), $tenant, $method));
    } catch (Throwable) {
        respond(204); // M8/N9: never leak internals or stack traces
    }
}
