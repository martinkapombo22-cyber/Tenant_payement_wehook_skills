<?php
// webhooks/skrill_webhook.php — Skrill status webhook endpoint (standalone PHP).
// Contract: M4 (documented legacy exception: md5sig over concatenated fields), M6, M8.

declare(strict_types=1);
require_once __DIR__ . '/common.php';

function handle_skrill(WebhookRequest $req, PDO $db, array $tenant, array $method): int
{
    $secrets = secret_candidates($method['credentials'], 'secret_word'); // M10
    $f      = $req->post; // Skrill posts form-encoded
    if ($secrets === [] || ((string) ($f['status'] ?? '')) !== '2') { // 2 = processed
        return 204;
    }
    $joined = implode(':', [
        (string) ($f['merchant_id'] ?? ''),
        (string) ($f['transaction_id'] ?? ''),
        (string) ($f['mb_transaction_id'] ?? ''),
        (string) ($f['amount'] ?? ''),
        (string) ($f['amount2'] ?? ''),
        (string) ($f['currency'] ?? ''),
        (string) ($f['status'] ?? ''),
    ]) . ':';
    $valid = false;
    foreach ($secrets as $secret) { // M10: active word or '_previous' word mid-rotation
        if (hash_equals(strtoupper(md5($joined . $secret)), (string) ($f['md5sig'] ?? ''))) { // M4 (legacy documented scheme)
            $valid = true;
            break;
        }
    }
    if (!$valid) {
        record_event($db, $tenant, $method, (string) ($f['mb_transaction_id'] ?? ''), 'invalid_signature', $f);
        return 204;
    }

    $eventId     = (string) ($f['mb_transaction_id'] ?? '');
    $clientRef   = (string) ($f['user_id'] ?? '');
    $amountMinor = (int) round(((float) ($f['amount'] ?? 0)) * 100);
    $currency    = (string) ($f['currency'] ?? 'USD');

    process_deposit($db, $tenant, $method, $eventId, null, $clientRef, $amountMinor, $currency, $f);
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
    [$tenant, $method] = bootstrap(db(), $req, 'skrill');
    if ($tenant === null || $method === null) {
        respond(204); // M8: silent, no tenant/method info leak
    }
    try {
        respond(handle_skrill($req, db(), $tenant, $method));
    } catch (Throwable) {
        respond(204); // M8/N9: never leak internals or stack traces
    }
}
