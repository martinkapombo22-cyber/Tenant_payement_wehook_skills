<?php
// webhooks/coinpayments_webhook.php — CoinPayments client webhook endpoint (standalone PHP).
// Contract: M4 (X-CoinPayments-Signature = base64(HMAC-SHA256(canonical, client_secret)) with
// canonical = BOM + "POST" + registered URL + X-CoinPayments-Client + X-CoinPayments-Timestamp + raw body),
// M5 (UTC ISO-8601 timestamp without zone suffix, 5-minute window), M6, M8.
// Official docs: https://docs.coinpayments.net/api/webhooks/authenticating-requests/

declare(strict_types=1);
require_once __DIR__ . '/common.php';

function handle_coinpayments(WebhookRequest $req, PDO $db, array $tenant, array $method): int
{
    $c        = $method['credentials'];
    $clientId = (string) ($c['client_id'] ?? '');
    $url      = (string) ($c['webhook_url'] ?? '');
    $secrets  = secret_candidates($c, 'client_secret'); // M10
    $hClient = $req->header('x-coinpayments-client');
    $hTs     = $req->header('x-coinpayments-timestamp');
    $hSig    = $req->header('x-coinpayments-signature');
    if ($clientId === '' || $secrets === [] || $url === '' || $hClient === '' || $hTs === '' || $hSig === '') {
        record_event($db, $tenant, $method, '', 'invalid_signature');
        return 204;
    }
    // The signed canonical string pins the integration that owns this webhook.
    if (!hash_equals($clientId, $hClient)) {
        record_event($db, $tenant, $method, '', 'invalid_signature');
        return 204;
    }

    // M4: canonical message per docs — BOM, method, REGISTERED url, client, timestamp, RAW body.
    $canonical = "\u{FEFF}" . 'POST' . $url . $hClient . $hTs . $req->rawBody;
    $valid = false;
    foreach ($secrets as $secret) { // M10: active secret or '_previous' secret mid-rotation
        if (hash_equals(base64_encode(hash_hmac('sha256', $canonical, $secret, true)), $hSig)) {
            $valid = true;
            break;
        }
    }
    if (!$valid) {
        record_event($db, $tenant, $method, '', 'invalid_signature');
        return 204;
    }

    // M5: the timestamp is UTC ISO-8601 without a zone suffix; unparseable or stale -> reject.
    try {
        $ts = (new DateTimeImmutable($hTs, new DateTimeZone('UTC')))->getTimestamp();
    } catch (Exception) {
        record_event($db, $tenant, $method, '', 'invalid_signature');
        return 204;
    }

    $p = $req->json();
    // Docs: subscribe in camelCase, receive PascalCase — compare case-insensitively.
    if (strcasecmp((string) ($p['type'] ?? ''), 'InvoiceCompleted') !== 0) {
        return 204; // credit only on invoiceCompleted (funds in the merchant balance)
    }

    // Payload field names follow the CoinPayments payload reference (see the integration's
    // dashboard); the HMAC scheme above is fully documented and always enforced first.
    $eventId     = (string) ($p['invoiceId'] ?? $p['id'] ?? '');
    $clientRef   = (string) ($p['customId'] ?? $p['orderId'] ?? '');
    $amountMinor = (int) round(((float) ($p['amount'] ?? $p['invoiceAmount'] ?? 0)) * 100);
    $currency    = strtoupper((string) ($p['currency'] ?? $p['invoiceCurrency'] ?? 'USD'));

    process_deposit($db, $tenant, $method, $eventId, $ts, $clientRef, $amountMinor, $currency, $p);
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
    [$tenant, $method] = bootstrap(db(), $req, 'coinpayments');
    if ($tenant === null || $method === null) {
        respond(204); // M8: silent, no tenant/method info leak
    }
    try {
        respond(handle_coinpayments($req, db(), $tenant, $method));
    } catch (Throwable) {
        respond(204); // M8/N9: never leak internals or stack traces
    }
}
