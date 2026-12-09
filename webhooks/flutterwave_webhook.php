<?php
// webhooks/flutterwave_webhook.php — Flutterwave webhook endpoint (standalone PHP).
// Contract: M4 (verif-hash = SHA256(secret_hash)), M5, M6, M8.

declare(strict_types=1);
require_once __DIR__ . '/common.php';

function handle_flutterwave(WebhookRequest $req, PDO $db, array $tenant, array $method): int
{
    $secretHash = (string) ($method['credentials']['secret_hash'] ?? '');
    if ($secretHash === '') {
        record_event($db, $tenant, $method, '', 'invalid_signature');
        return 204;
    }
    $expected = hash('sha256', $secretHash); // M4
    if (!hash_equals($expected, $req->header('Verif-Hash'))) {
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
    $req = WebhookRequest::capture();
    [$tenant, $method] = bootstrap(db(), $req, 'flutterwave');
    if ($tenant === null || $method === null) {
        respond(204); // M8: silent, no tenant/method info leak
    }
    respond(handle_flutterwave($req, db(), $tenant, $method));
}
