<?php
// webhooks/coinbase_commerce_webhook.php — Coinbase Commerce webhook endpoint (standalone PHP).
// Contract: M4 (X-CC-Webhook-Signature = HMAC-SHA256 hex over raw body), M6, M8.

declare(strict_types=1);
require_once __DIR__ . '/common.php';

function handle_coinbase_commerce(WebhookRequest $req, PDO $db, array $tenant, array $method): int
{
    $secret = (string) ($method['credentials']['shared_secret'] ?? '');
    if ($secret === '') {
        record_event($db, $tenant, $method, '', 'invalid_signature');
        return 204;
    }
    $expected = hash_hmac('sha256', $req->rawBody, $secret); // M4
    if (!hash_equals($expected, $req->header('X-CC-Webhook-Signature'))) {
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
    $req = WebhookRequest::capture();
    [$tenant, $method] = bootstrap(db(), $req, 'coinbase_commerce');
    if ($tenant === null || $method === null) {
        respond(204); // M8: silent, no tenant/method info leak
    }
    respond(handle_coinbase_commerce($req, db(), $tenant, $method));
}
