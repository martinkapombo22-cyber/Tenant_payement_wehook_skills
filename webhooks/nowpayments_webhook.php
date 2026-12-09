<?php
// webhooks/nowpayments_webhook.php — NowPayments IPN webhook endpoint (standalone PHP).
// Contract: M4 (documented exception: HMAC-SHA512 over sorted JSON), M6, M8.

declare(strict_types=1);
require_once __DIR__ . '/common.php';

function handle_nowpayments(WebhookRequest $req, PDO $db, array $tenant, array $method): int
{
    $secret = (string) ($method['credentials']['ipn_secret'] ?? '');
    if ($secret === '') {
        record_event($db, $tenant, $method, '', 'invalid_signature');
        return 204;
    }
    $p = $req->json();
    $expected = hash_hmac('sha512', sorted_json_string($p), $secret); // M4 (sorted JSON)
    if (!hash_equals($expected, $req->header('X-Nowpayments-Sig'))) {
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
    $req = WebhookRequest::capture();
    [$tenant, $method] = bootstrap(db(), $req, 'nowpayments');
    if ($tenant === null || $method === null) {
        respond(204); // M8: silent, no tenant/method info leak
    }
    respond(handle_nowpayments($req, db(), $tenant, $method));
}
