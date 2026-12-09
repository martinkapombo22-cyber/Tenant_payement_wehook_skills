<?php
// webhooks/paypal_webhook.php — PayPal webhook endpoint (standalone PHP).
// Contract: N4 (no local HMAC: verify via the official API), M5, M6, M8.

declare(strict_types=1);
require_once __DIR__ . '/common.php';

function handle_paypal(WebhookRequest $req, PDO $db, array $tenant, array $method): int
{
    $c       = $method['credentials'];
    $baseUrl = (($c['mode'] ?? 'live') === 'sandbox')
        ? 'https://api-m.sandbox.paypal.com'
        : 'https://api-m.paypal.com';

    $p       = $req->json();
    $eventId = (string) ($p['id'] ?? '');
    if ($eventId === '' || $req->header('Paypal-Transmission-Id') === '') {
        record_event($db, $tenant, $method, $eventId, 'invalid_signature');
        return 204;
    }

    // N4: server-to-server verification with PayPal
    $auth  = gateway_http_post($baseUrl . '/v1/oauth2/token', [
        'basic' => (string) ($c['client_id'] ?? '') . ':' . (string) ($c['client_secret'] ?? ''),
        'form'  => ['grant_type' => 'client_credentials'],
    ]);
    $token = (string) (json_decode($auth['body'], true)['access_token'] ?? '');
    if ($token === '') {
        record_event($db, $tenant, $method, $eventId, 'invalid_signature');
        return 204;
    }

    $verify = gateway_http_post($baseUrl . '/v1/notifications/verify-webhook-signature', [
        'headers' => ['Authorization: Bearer ' . $token, 'Content-Type: application/json'],
        'json'    => [
            'auth_algo'         => $req->header('Paypal-Auth-Algo'),
            'cert_url'          => $req->header('Paypal-Cert-Url'),
            'transmission_id'   => $req->header('Paypal-Transmission-Id'),
            'transmission_sig'  => $req->header('Paypal-Transmission-Sig'),
            'transmission_time' => $req->header('Paypal-Transmission-Time'),
            'webhook_id'        => (string) ($c['webhook_id'] ?? ''),
            'webhook_event'     => $p,
        ],
    ]);
    if ((json_decode($verify['body'], true)['verification_status'] ?? '') !== 'VERIFIED') {
        record_event($db, $tenant, $method, $eventId, 'invalid_signature');
        return 204;
    }

    $ts = strtotime($req->header('Paypal-Transmission-Time')) ?: null; // M5
    if ($ts !== null && abs(time() - $ts) > WEBHOOK_MAX_AGE_SECONDS) {
        record_event($db, $tenant, $method, $eventId, 'replay', $p);
        return 204;
    }

    if (($p['event_type'] ?? '') !== 'PAYMENT.CAPTURE.COMPLETED') {
        return 204;
    }
    $r           = $p['resource'] ?? [];
    $amountMinor = (int) round(((float) ($r['amount']['value'] ?? 0)) * 100);
    $currency    = strtoupper((string) ($r['amount']['currency_code'] ?? 'USD'));
    $clientRef   = (string) ($r['custom_id'] ?? $r['invoice_id'] ?? '');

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
    [$tenant, $method] = bootstrap(db(), $req, 'paypal');
    if ($tenant === null || $method === null) {
        respond(204); // M8: silent, no tenant/method info leak
    }
    try {
        respond(handle_paypal($req, db(), $tenant, $method));
    } catch (Throwable) {
        respond(204); // M8/N9: never leak internals or stack traces
    }
}
