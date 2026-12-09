<?php
// webhooks/flutterwave_webhook.php — Flutterwave webhook endpoint (standalone PHP).
// Contract: M4 (verif-hash = SHA256(secret_hash)), M5, M6, M8.

declare(strict_types=1);
require_once __DIR__ . '/common.php';

function handle_flutterwave(WebhookRequest $req, PDO $db, array $tenant, array $method): int
{
    $secretHashes = secret_candidates($method['credentials'], 'secret_hash'); // M10
    if ($secretHashes === []) {
        record_event($db, $tenant, $method, '', 'invalid_signature');
        return 204;
    }
    $valid = false; // M10: accept the active hash or the '_previous' hash mid-rotation
    foreach ($secretHashes as $secretHash) {
        if (hash_equals(hash('sha256', $secretHash), $req->header('Verif-Hash'))) { // M4
            $valid = true;
            break;
        }
    }
    if (!$valid) {
        record_event($db, $tenant, $method, '', 'invalid_signature');
        return 204;
    }

    $p = $req->json();
    if (($p['event'] ?? '') !== 'charge.completed') {
        return 204;
    }
    $d = $p['data'] ?? [];
    if (($d['status'] ?? '') !== 'successful') {
        return 204;
    }

    $ts          = isset($d['created_at']) ? (strtotime((string) $d['created_at']) ?: null) : null;
    if ($ts !== null && abs(time() - $ts) > WEBHOOK_MAX_AGE_SECONDS) { // M5
        record_event($db, $tenant, $method, 'fw-' . (string) ($d['id'] ?? ''), 'replay', $p);
        return 204;
    }
    $eventId     = 'fw-' . (string) ($d['id'] ?? '');
    $clientRef   = (string) ($d['tx_ref'] ?? '');
    $amountMinor = (int) round(((float) ($d['amount'] ?? 0)) * 100);
    $currency    = (string) ($d['currency'] ?? 'NGN');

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
    [$tenant, $method] = bootstrap(db(), $req, 'flutterwave');
    if ($tenant === null || $method === null) {
        respond(204); // M8: silent, no tenant/method info leak
    }
    try {
        respond(handle_flutterwave($req, db(), $tenant, $method));
    } catch (Throwable) {
        respond(204); // M8/N9: never leak internals or stack traces
    }
}
