<?php
// webhooks/paystack_webhook.php — Paystack webhook endpoint (standalone PHP).
// Contract: M4 (x-paystack-signature = HMAC-SHA512 hex over raw body), M5, M6, M8.

declare(strict_types=1);
require_once __DIR__ . '/common.php';

function handle_paystack(WebhookRequest $req, PDO $db, array $tenant, array $method): int
{
    $secret = (string) ($method['credentials']['secret_key'] ?? '');
    if ($secret === '') {
        record_event($db, $tenant, $method, '', 'invalid_signature');
        return 204;
    }
    $expected = hash_hmac('sha512', $req->rawBody, $secret); // M4
    if (!hash_equals($expected, $req->header('X-Paystack-Signature'))) {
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
    $req = WebhookRequest::capture();
    [$tenant, $method] = bootstrap(db(), $req, 'paystack');
    if ($tenant === null || $method === null) {
        respond(204); // M8: silent, no tenant/method info leak
    }
    respond(handle_paystack($req, db(), $tenant, $method));
}
