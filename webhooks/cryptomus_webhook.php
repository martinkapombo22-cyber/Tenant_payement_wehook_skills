<?php
// webhooks/cryptomus_webhook.php — Cryptomus webhook endpoint (standalone PHP).
// Contract: M4 (sign = base64(md5(rawBody + api_secret))), M6, M8.

declare(strict_types=1);
require_once __DIR__ . '/common.php';

function handle_cryptomus(WebhookRequest $req, PDO $db, array $tenant, array $method): int
{
    $secret = (string) ($method['credentials']['api_secret'] ?? '');
    if ($secret === '') {
        record_event($db, $tenant, $method, '', 'invalid_signature');
        return 204;
    }
    $expected = base64_encode(md5($req->rawBody . $secret, true)); // M4
    if (!hash_equals($expected, $req->header('Sign'))) {
        record_event($db, $tenant, $method, '', 'invalid_signature');
        return 204;
    }

    $p = $req->json();
    if (($p['status'] ?? '') !== 'paid') {
        return 204;
    }
    $eventId     = (string) ($p['uuid'] ?? '');
    $clientRef   = (string) ($p['order_id'] ?? '');
    $amountMinor = (int) round(((float) ($p['amount'] ?? 0)) * 100);
    $currency    = strtoupper((string) ($p['currency'] ?? 'USD'));

    process_deposit($db, $tenant, $method, $eventId, null, $clientRef, $amountMinor, $currency, $p);
    return 204;
}

if (!defined('WEBHOOK_TESTING')) {
    $req = WebhookRequest::capture();
    [$tenant, $method] = bootstrap(db(), $req, 'cryptomus');
    if ($tenant === null || $method === null) {
        respond(204); // M8: silent, no tenant/method info leak
    }
    respond(handle_cryptomus($req, db(), $tenant, $method));
}
