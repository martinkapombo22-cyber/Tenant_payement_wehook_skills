<?php
// webhooks/paystack_webhook.php — Paystack webhook endpoint (standalone PHP).
// Contract: M4 (x-paystack-signature = HMAC-SHA512 hex over raw body), M5, M6, M8.

declare(strict_types=1);
require_once __DIR__ . '/common.php';

function handle_paystack(WebhookRequest $req, PDO $db, array $tenant, array $method): int
{
    $secrets = secret_candidates($method['credentials'], 'secret_key'); // M10
    if ($secrets === []) {
        record_event($db, $tenant, $method, '', 'invalid_signature');
        return 204;
    }
    $valid = false; // M10: accept the active key or the '_previous' key mid-rotation
    foreach ($secrets as $secret) {
        if (hash_equals(hash_hmac('sha512', $req->rawBody, $secret), $req->header('X-Paystack-Signature'))) { // M4
            $valid = true;
            break;
        }
    }
    if (!$valid) {
        record_event($db, $tenant, $method, '', 'invalid_signature');
        return 204;
    }

    $p = $req->json();
    if (($p['event'] ?? '') !== 'charge.success') {
        return 204;
    }
    $d = $p['data'] ?? [];

    $ts          = isset($d['paid_at']) ? (strtotime((string) $d['paid_at']) ?: null) : null;
    if ($ts !== null && abs(time() - $ts) > WEBHOOK_MAX_AGE_SECONDS) { // M5
        record_event($db, $tenant, $method, 'ps-' . (string) ($d['id'] ?? ''), 'replay', $p);
        return 204;
    }
    $eventId     = 'ps-' . (string) ($d['id'] ?? '');
    $clientRef   = (string) ($d['reference'] ?? '');
    $amountMinor = (int) ($d['amount'] ?? 0); // Paystack already sends minor units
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
    [$tenant, $method] = bootstrap(db(), $req, 'paystack');
    if ($tenant === null || $method === null) {
        respond(204); // M8: silent, no tenant/method info leak
    }
    try {
        respond(handle_paystack($req, db(), $tenant, $method));
    } catch (Throwable) {
        respond(204); // M8/N9: never leak internals or stack traces
    }
}
