<?php
// webhooks/stripe_webhook.php — Stripe webhook endpoint (standalone PHP, no framework).
// Contract: M4 (HMAC over raw body), M5 (anti-replay), M6 (idempotency), M8 (silent 204).

declare(strict_types=1);
require_once __DIR__ . '/common.php';

function handle_stripe(WebhookRequest $req, PDO $db, array $tenant, array $method): int
{
    $secret = (string) ($method['credentials']['webhook_secret'] ?? '');

    [$ts, $sig] = [null, ''];
    foreach (explode(',', $req->header('Stripe-Signature')) as $part) {
        $kv = explode('=', trim($part), 2);
        if (count($kv) === 2) {
            if ($kv[0] === 't')  { $ts  = $kv[1]; }
            if ($kv[0] === 'v1') { $sig = $kv[1]; }
        }
    }
    if ($ts === null || $sig === '' || $secret === '') {
        record_event($db, $tenant, $method, '', 'invalid_signature');
        return 204;
    }
    if (abs(time() - (int) $ts) > WEBHOOK_MAX_AGE_SECONDS) { // M5
        record_event($db, $tenant, $method, '', 'replay');
        return 204;
    }
    $expected = hash_hmac('sha256', $ts . '.' . $req->rawBody, $secret); // M4
    if (!hash_equals($expected, $sig)) {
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
    $req = WebhookRequest::capture();
    [$tenant, $method] = bootstrap(db(), $req, 'stripe');
    if ($tenant === null || $method === null) {
        respond(204); // M8: silent, no tenant/method info leak
    }
    respond(handle_stripe($req, db(), $tenant, $method));
}
