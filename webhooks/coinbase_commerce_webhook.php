<?php
// webhooks/coinbase_commerce_webhook.php — Coinbase Commerce webhook endpoint (standalone PHP).
// Contract: M4 (X-CC-Webhook-Signature = HMAC-SHA256 hex over raw body), M6, M8.

declare(strict_types=1);
require_once __DIR__ . '/common.php';

function handle_coinbase_commerce(WebhookRequest $req, PDO $db, array $tenant, array $method): int
{
    $secrets = secret_candidates($method['credentials'], 'shared_secret'); // M10
    if ($secrets === []) {
        record_event($db, $tenant, $method, '', 'invalid_signature');
        return 204;
    }
    $valid = false; // M10: accept the active key or the '_previous' key mid-rotation
    foreach ($secrets as $secret) {
        if (hash_equals(hash_hmac('sha256', $req->rawBody, $secret), $req->header('X-CC-Webhook-Signature'))) { // M4
            $valid = true;
            break;
        }
    }
    if (!$valid) {
        record_event($db, $tenant, $method, '', 'invalid_signature');
        return 204;
    }

    $p   = $req->json();
    $e   = $p['event'] ?? $p;
    if (($e['type'] ?? '') !== 'charge:confirmed') {
        return 204;
    }
    $d           = $e['data'] ?? [];
    $eventId     = (string) ($e['id'] ?? '');
    $clientRef   = (string) ($d['metadata']['client_ref'] ?? $d['id'] ?? '');
    $amountMinor = (int) round(((float) ($d['pricing']['local']['amount'] ?? 0)) * 100);
    $currency    = strtoupper((string) ($d['pricing']['local']['currency'] ?? 'USD'));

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
    [$tenant, $method] = bootstrap(db(), $req, 'coinbase_commerce');
    if ($tenant === null || $method === null) {
        respond(204); // M8: silent, no tenant/method info leak
    }
    try {
        respond(handle_coinbase_commerce($req, db(), $tenant, $method));
    } catch (Throwable) {
        respond(204); // M8/N9: never leak internals or stack traces
    }
}
