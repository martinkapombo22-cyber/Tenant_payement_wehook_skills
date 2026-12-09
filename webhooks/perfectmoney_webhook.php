<?php
// webhooks/perfectmoney_webhook.php — Perfect Money status webhook endpoint (standalone PHP).
// Contract: N10 (no trusted local signature: batch verified server-side), M6, M8.

declare(strict_types=1);
require_once __DIR__ . '/common.php';

function handle_perfectmoney(WebhookRequest $req, PDO $db, array $tenant, array $method): int
{
    $c     = $method['credentials'];
    $f     = $req->post; // Perfect Money posts form-encoded
    $batch = (string) ($f['PAYMENT_BATCH_NUM'] ?? '');
    if ($batch === '' || empty($c['account_id']) || empty($c['passphrase'])) {
        record_event($db, $tenant, $method, $batch, 'invalid_signature', $f);
        return 204;
    }

    // N10: confirm the batch against the account history API (2-day window: today's batches included)
    $start = time() - 2 * 86400;
    $hist = gateway_http_post('https://perfectmoney.is/acct/history.asp', [
        'form' => [
            'AccountID'  => (string) $c['account_id'],
            'PassPhrase' => (string) $c['passphrase'],
            'startmonth' => gmdate('m', $start), 'startday' => gmdate('d', $start), 'startyear' => gmdate('Y', $start),
            'endmonth'   => gmdate('m'), 'endday' => gmdate('d'), 'endyear' => gmdate('Y'),
        ],
    ]);
    if (!str_contains($hist['body'], '<batch>' . $batch . '</batch>')) {
        record_event($db, $tenant, $method, $batch, 'invalid_signature', $f);
        return 204;
    }

    $ts          = isset($f['TIMESTAMPGMT']) ? (int) $f['TIMESTAMPGMT'] : null;
    $eventId     = $batch;
    $clientRef   = (string) ($f['PAYMENT_ID'] ?? '');
    $amountMinor = (int) round(((float) ($f['PAYMENT_AMOUNT'] ?? 0)) * 100);
    $currency    = (string) ($f['PAYMENT_UNITS'] ?? 'USD');

    process_deposit($db, $tenant, $method, $eventId, $ts, $clientRef, $amountMinor, $currency, $f);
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
    [$tenant, $method] = bootstrap(db(), $req, 'perfectmoney');
    if ($tenant === null || $method === null) {
        respond(204); // M8: silent, no tenant/method info leak
    }
    try {
        respond(handle_perfectmoney($req, db(), $tenant, $method));
    } catch (Throwable) {
        respond(204); // M8/N9: never leak internals or stack traces
    }
}
