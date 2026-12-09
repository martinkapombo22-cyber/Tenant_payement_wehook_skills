<?php
// webhooks/btcpay_webhook.php — BTCPay Server webhook endpoint (standalone PHP).
// Contract: M4 (BTCPay-Sig: sha256=HMAC-SHA256(webhook_secret, rawBody), lowercase hex),
// N4 (invoice re-fetched via the Greenfield API: the payload carries no amount),
// M5 (anti-replay on the payload timestamp), M6, M8.
// Official docs: https://docs.btcpayserver.org/API/GreenField/v1/Webhooks/

declare(strict_types=1);
require_once __DIR__ . '/common.php';

function handle_btcpay(WebhookRequest $req, PDO $db, array $tenant, array $method): int
{
    $c       = $method['credentials'];
    $secrets = secret_candidates($c, 'webhook_secret'); // M10
    if ($secrets === [] || empty($c['api_key']) || empty($c['server_url'])) {
        record_event($db, $tenant, $method, '', 'invalid_signature');
        return 204;
    }

    // M4: constant-time compare over the RAW body; the header is "sha256=<hex>".
    $sig = $req->header('btcpay-sig');
    $valid = false;
    if (str_starts_with($sig, 'sha256=')) {
        foreach ($secrets as $secret) { // M10: active key or '_previous' key mid-rotation
            if (hash_equals('sha256=' . hash_hmac('sha256', $req->rawBody, $secret), $sig)) {
                $valid = true;
                break;
            }
        }
    }
    if (!$valid) {
        record_event($db, $tenant, $method, '', 'invalid_signature');
        return 204;
    }

    $p = $req->json();
    if (($p['type'] ?? '') !== 'InvoiceSettled') {
        return 204; // credit only on InvoiceSettled (the invoice is fully paid)
    }
    $invoiceId = (string) ($p['invoiceId'] ?? '');
    $storeId   = (string) ($p['storeId'] ?? '');
    if ($invoiceId === '' || $storeId === '') {
        return 204;
    }

    // N4: re-fetch the invoice server-side; only status "Settled" with the fetched amount credits.
    $res = gateway_http_get(
        rtrim((string) $c['server_url'], '/') . '/api/v1/stores/' . rawurlencode($storeId) . '/invoices/' . rawurlencode($invoiceId),
        ['headers' => ['Authorization: token ' . (string) $c['api_key']]]
    );
    $inv = json_decode((string) ($res['body'] ?? ''), true);
    if ((int) ($res['status'] ?? 0) !== 200 || !is_array($inv) || ($inv['status'] ?? '') !== 'Settled') {
        record_event($db, $tenant, $method, $invoiceId, 'invalid_signature', $p);
        return 204;
    }

    $ts          = isset($p['timestamp']) ? (int) $p['timestamp'] : null; // M5
    $clientRef   = (string) ($inv['metadata']['orderId'] ?? $p['metadata']['orderId'] ?? '');
    $amountMinor = (int) round(((float) ($inv['amount'] ?? 0)) * 100);
    $currency    = strtoupper((string) ($inv['currency'] ?? 'USD'));

    process_deposit($db, $tenant, $method, $invoiceId, $ts, $clientRef, $amountMinor, $currency, $p);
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
    [$tenant, $method] = bootstrap(db(), $req, 'btcpay');
    if ($tenant === null || $method === null) {
        respond(204); // M8: silent, no tenant/method info leak
    }
    try {
        respond(handle_btcpay($req, db(), $tenant, $method));
    } catch (Throwable) {
        respond(204); // M8/N9: never leak internals or stack traces
    }
}
