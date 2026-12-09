<?php
// webhooks/cinetpay_webhook.php — CinetPay webhook endpoint (standalone PHP).
// Contract: N4 (no local HMAC: server-side /v2/payment/check), M6, M8.

declare(strict_types=1);
require_once __DIR__ . '/common.php';

function handle_cinetpay(WebhookRequest $req, PDO $db, array $tenant, array $method): int
{
    $c = $method['credentials'];
    $p = $req->json();
    if (($p['type'] ?? '') !== 'PAYMENT') {
        return 204;
    }
    $token = (string) ($p['data']['token'] ?? '');
    if ($token === '') {
        record_event($db, $tenant, $method, '', 'invalid_signature');
        return 204;
    }

    // N4: confirm server-to-server
    $resp = gateway_http_post('https://api-checkout.cinetpay.com/v2/payment/check', [
        'form' => [
            'apikey'  => (string) ($c['api_key'] ?? ''),
            'site_id' => (string) ($c['site_id'] ?? ''),
            'token'   => $token,
        ],
    ]);
    $r = json_decode($resp['body'], true) ?: [];
    if ((string) ($r['code'] ?? '') !== '00' || (($r['data']['status'] ?? '') !== 'ACCEPTED')) {
        record_event($db, $tenant, $method, $token, 'invalid_signature', $p);
        return 204;
    }

    $d           = $p['data'] ?? [];
    $clientRef   = (string) ($d['custom_field'] ?? '');
    $amountMinor = (int) round(((float) ($d['amount'] ?? 0)) * 100);
    $currency    = (string) ($d['currency'] ?? 'XOF');

    process_deposit($db, $tenant, $method, $token, null, $clientRef, $amountMinor, $currency, $p);
    return 204;
}

if (!defined('WEBHOOK_TESTING')) {
    $req = WebhookRequest::capture();
    [$tenant, $method] = bootstrap(db(), $req, 'cinetpay');
    if ($tenant === null || $method === null) {
        respond(204); // M8: silent, no tenant/method info leak
    }
    respond(handle_cinetpay($req, db(), $tenant, $method));
}
