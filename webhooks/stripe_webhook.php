<?php
// webhooks/stripe_webhook.php — Stripe webhook endpoint (standalone PHP, no framework).
// Contract: M4 (HMAC over raw body), M5 (anti-replay), M6 (idempotency), M8 (silent 204).

declare(strict_types=1);
require_once __DIR__ . '/common.php';

function handle_stripe(WebhookRequest $req, PDO $db, array $tenant, array $method): int
{
    $secrets = secret_candidates($method['credentials'], 'webhook_secret'); // M10

    [$ts, $sig] = [null, ''];
    foreach (explode(',', $req->header('Stripe-Signature')) as $part) {
        $kv = explode('=', trim($part), 2);
        if (count($kv) === 2) {
            if ($kv[0] === 't')  { $ts  = $kv[1]; }
            if ($kv[0] === 'v1') { $sig = $kv[1]; }
        }
    }
    if ($ts === null || $sig === '' || $secrets === []) {
        record_event($db, $tenant, $method, '', 'invalid_signature');
        return 204;
    }
    if (abs(time() - (int) $ts) > WEBHOOK_MAX_AGE_SECONDS) { // M5
        record_event($db, $tenant, $method, '', 'replay');
        return 204;
    }
    $valid = false; // M10: accept the active key or the '_previous' key mid-rotation
    foreach ($secrets as $secret) {
        if (hash_equals(hash_hmac('sha256', $ts . '.' . $req->rawBody, $secret), $sig)) { // M4
            $valid = true;
            break;
        }
    }
    if (!$valid) {
        record_event($db, $tenant, $method, '', 'invalid_signature');
        return 204;
    }

    $p    = $req->json();
    $type = (string) ($p['type'] ?? '');
    if ($type !== 'checkout.session.completed' && $type !== 'payment_intent.succeeded') {
        return 204;
    }

    $d           = $p['data']['object'] ?? [];
    $eventId     = (string) ($p['id'] ?? '');
    $amountMinor = (int) ($d['amount_total'] ?? $d['amount'] ?? 0);
    $currency    = strtoupper((string) ($d['currency'] ?? 'USD'));
    $clientRef   = (string) ($d['client_reference_id'] ?? $d['metadata']['client_ref'] ?? '');

    process_deposit($db, $tenant, $method, $eventId, (int) $ts, $clientRef, $amountMinor, $currency, $p);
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
    [$tenant, $method] = bootstrap(db(), $req, 'stripe');
    if ($tenant === null || $method === null) {
        respond(204); // M8: silent, no tenant/method info leak
    }
    try {
        respond(handle_stripe($req, db(), $tenant, $method));
    } catch (Throwable) {
        respond(204); // M8/N9: never leak internals or stack traces
    }
}
