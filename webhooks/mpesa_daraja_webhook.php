<?php
// webhooks/mpesa_daraja_webhook.php — M-Pesa Daraja STK Push callback endpoint (standalone PHP).
// Contract: optional Basic token auth (Daraja sends no HMAC), CheckoutRequestID match, M6, M8.

declare(strict_types=1);
require_once __DIR__ . '/common.php';

function handle_mpesa_daraja(WebhookRequest $req, PDO $db, array $tenant, array $method): int
{
    $tokens = secret_candidates($method['credentials'], 'callback_token'); // M10
    if ($tokens !== []) {
        $auth  = $req->header('Authorization');
        $valid = false;
        foreach ($tokens as $token) { // M10: active token or '_previous' token mid-rotation
            if (hash_equals('Basic ' . base64_encode($token . ':'), $auth)) {
                $valid = true;
                break;
            }
        }
        if (!$valid) {
            record_event($db, $tenant, $method, '', 'invalid_signature');
            return 204;
        }
    }

    $p  = $req->json();
    $cb = $p['Body']['stkCallback'] ?? $p['Body']['StkCallback'] ?? null;
    if (!is_array($cb)) {
        return 204;
    }
    if (((int) ($cb['ResultCode'] ?? -1)) !== 0) { // 0 = success only
        return 204;
    }

    $amount = 0.0;
    $phone  = '';
    foreach ($cb['CallbackMetadata']['Item'] ?? [] as $item) {
        if (($item['Name'] ?? '') === 'Amount')      { $amount = (float) $item['Value']; }
        if (($item['Name'] ?? '') === 'PhoneNumber') { $phone  = (string) $item['Value']; }
    }

    $eventId   = (string) ($cb['CheckoutRequestID'] ?? $cb['CheckoutRequestId'] ?? '');
    $clientRef = $phone; // tenant-local client reference (M2: the client's MSISDN)

    process_deposit($db, $tenant, $method, $eventId, null, $clientRef, (int) round($amount * 100), 'KES', $p);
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
    [$tenant, $method] = bootstrap(db(), $req, 'mpesa_daraja');
    if ($tenant === null || $method === null) {
        respond(204); // M8: silent, no tenant/method info leak
    }
    try {
        respond(handle_mpesa_daraja($req, db(), $tenant, $method));
    } catch (Throwable) {
        respond(204); // M8/N9: never leak internals or stack traces
    }
}
