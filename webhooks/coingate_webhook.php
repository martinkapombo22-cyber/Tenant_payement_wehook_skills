<?php
// webhooks/coingate_webhook.php — CoinGate callback endpoint (standalone PHP).
// Contract: N4 (the callback body is never trusted: the order is re-fetched server-side
// via GET https://api.coingate.com/v2/orders/{id} and only status "paid" credits;
// the per-order callback token is compared in constant time when configured), M6, M8.
// Official docs: https://developer.coingate.com/reference/api-callbacks

declare(strict_types=1);
require_once __DIR__ . '/common.php';

function handle_coingate(WebhookRequest $req, PDO $db, array $tenant, array $method): int
{
    $c  = $method['credentials'];
    $pl = $req->post ?: $req->json();
    $id = (string) ($pl['id'] ?? '');
    if ($id === '' || empty($c['api_token'])) {
        record_event($db, $tenant, $method, $id, 'invalid_signature', $pl);
        return 204;
    }

    // Defense-in-depth: per-order callback token (official recommendation), when configured.
    $expectedToken = (string) ($c['callback_token'] ?? '');
    if ($expectedToken !== '' && !hash_equals($expectedToken, (string) ($pl['token'] ?? ''))) {
        record_event($db, $tenant, $method, $id, 'invalid_signature', $pl);
        return 204;
    }

    // N4: re-fetch the order; only the fetched status/amount is trusted.
    $res   = gateway_http_get('https://api.coingate.com/v2/orders/' . rawurlencode($id), ['token' => (string) $c['api_token']]);
    $order = json_decode((string) ($res['body'] ?? ''), true);
    if ((int) ($res['status'] ?? 0) !== 200 || !is_array($order) || ($order['status'] ?? '') !== 'paid') {
        record_event($db, $tenant, $method, $id, 'invalid_signature', $pl);
        return 204;
    }

    $eventId     = (string) ($order['id'] ?? $id);
    $clientRef   = (string) ($order['order_id'] ?? '');
    $amountMinor = (int) round(((float) ($order['price_amount'] ?? 0)) * 100);
    $currency    = strtoupper((string) ($order['price_currency'] ?? 'USD'));

    process_deposit($db, $tenant, $method, $eventId, null, $clientRef, $amountMinor, $currency, $order);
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
    [$tenant, $method] = bootstrap(db(), $req, 'coingate');
    if ($tenant === null || $method === null) {
        respond(204); // M8: silent, no tenant/method info leak
    }
    try {
        respond(handle_coingate($req, db(), $tenant, $method));
    } catch (Throwable) {
        respond(204); // M8/N9: never leak internals or stack traces
    }
}
