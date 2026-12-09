<?php
// webhooks/binancepay_webhook.php — Binance Pay webhook endpoint (standalone PHP).
// Contract: M4 (uppercase HMAC-SHA512 over "{ts}\n{rawBody}"), M5, M6, M8.

declare(strict_types=1);
require_once __DIR__ . '/common.php';

function handle_binancepay(WebhookRequest $req, PDO $db, array $tenant, array $method): int
{
    $secrets = secret_candidates($method['credentials'], 'api_secret'); // M10
    $ts     = $req->header('Binancepay-Timestamp');
    $sig    = $req->header('Binancepay-Signature');
    if ($secrets === [] || $ts === '' || $sig === '') {
        record_event($db, $tenant, $method, '', 'invalid_signature');
        return 204;
    }
    if (abs(time() - intdiv((int) $ts, 1000)) > WEBHOOK_MAX_AGE_SECONDS) { // M5 (ts in ms)
        record_event($db, $tenant, $method, '', 'replay');
        return 204;
    }
    $valid = false; // M10: accept the active key or the '_previous' key mid-rotation
    foreach ($secrets as $secret) {
        if (hash_equals(strtoupper(hash_hmac('sha512', $ts . "\n" . $req->rawBody, $secret)), $sig)) { // M4
            $valid = true;
            break;
        }
    }
    if (!$valid) {
        record_event($db, $tenant, $method, '', 'invalid_signature');
        return 204;
    }

    $p = $req->json();
    if (($p['bizType'] ?? '') !== 'PAY') {
        return 204;
    }
    $inner = $p['data'] ?? [];
    if (is_string($inner)) {
        $decoded = json_decode($inner, true);
        $inner = is_array($decoded) ? $decoded : [];
    }
    if (($inner['bizStatus'] ?? '') !== 'PAY_SUCCESS') {
        return 204;
    }

    $eventId     = (string) ($p['id'] ?? '');
    $clientRef   = (string) ($inner['merchantTradeNo'] ?? $inner['bizId'] ?? '');
    $amountMinor = (int) round(((float) ($inner['payAmount'] ?? 0)) * 100);
    $currency    = (string) ($inner['currency'] ?? 'USDT');

    process_deposit($db, $tenant, $method, $eventId, intdiv((int) $ts, 1000), $clientRef, $amountMinor, $currency, $p);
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
    [$tenant, $method] = bootstrap(db(), $req, 'binancepay');
    if ($tenant === null || $method === null) {
        respond(204); // M8: silent, no tenant/method info leak
    }
    try {
        respond(handle_binancepay($req, db(), $tenant, $method));
    } catch (Throwable) {
        respond(204); // M8/N9: never leak internals or stack traces
    }
}
