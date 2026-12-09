<?php
// webhooks/bitpay_webhook.php — BitPay webhook endpoint (standalone PHP).
// Contract: M4 (x-signature = base64(HMAC-SHA256(body with ALL whitespace removed, api_token))),
// M6, M8. Credit only on invoice status "confirmed" (paid AND confirmed on-chain).
// Official docs: https://developer.bitpay.com/reference/hmac-verification

declare(strict_types=1);
require_once __DIR__ . '/common.php';

function handle_bitpay(WebhookRequest $req, PDO $db, array $tenant, array $method): int
{
    $token = (string) ($method['credentials']['api_token'] ?? '');
    if ($token === '') {
        record_event($db, $tenant, $method, '', 'invalid_signature');
        return 204;
    }

    // M4: BitPay signs the JSON body with ALL whitespace removed; compare in constant time.
    $stripped = (string) preg_replace('/\s+/', '', $req->rawBody);
    $expected = base64_encode(hash_hmac('sha256', $stripped, $token, true));
    if (!hash_equals($expected, $req->header('x-signature'))) {
        record_event($db, $tenant, $method, '', 'invalid_signature');
        return 204;
    }

    $p = $req->json();
    if (($p['status'] ?? '') !== 'confirmed') {
        return 204; // "paid" alone is NOT credited: wait for on-chain confirmation
    }
    $eventId     = (string) ($p['id'] ?? '');
    $clientRef   = (string) ($p['orderID'] ?? $p['posData'] ?? '');
    $amountMinor = (int) round(((float) ($p['price'] ?? 0)) * 100);
    $currency    = strtoupper((string) ($p['currency'] ?? 'USD'));

    process_deposit($db, $tenant, $method, $eventId, null, $clientRef, $amountMinor, $currency, $p);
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
    [$tenant, $method] = bootstrap(db(), $req, 'bitpay');
    if ($tenant === null || $method === null) {
        respond(204); // M8: silent, no tenant/method info leak
    }
    try {
        respond(handle_bitpay($req, db(), $tenant, $method));
    } catch (Throwable) {
        respond(204); // M8/N9: never leak internals or stack traces
    }
}
