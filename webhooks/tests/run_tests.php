<?php
// webhooks/tests/run_tests.php — full test suite for the standalone webhook endpoints.
// Runs on an in-memory SQLite database, no external services (gateway HTTP calls are stubbed).
// Usage: php webhooks/tests/run_tests.php   (exit code 0 = all pass)

declare(strict_types=1);
define('WEBHOOK_TESTING', true);

// ---- HTTP stub for gateway_http_post (must be defined BEFORE common.php is loaded) ----
$GLOBALS['HTTP_QUEUE'] = [];
function queue_http(string $body, int $status = 200): void
{
    $GLOBALS['HTTP_QUEUE'][] = ['status' => $status, 'body' => $body];
}
function gateway_http_post(string $url, array $opts = []): array
{
    return array_shift($GLOBALS['HTTP_QUEUE']) ?? ['status' => 200, 'body' => '{}'];
}
function gateway_http_get(string $url, array $opts = []): array
{
    return array_shift($GLOBALS['HTTP_QUEUE']) ?? ['status' => 200, 'body' => '{}'];
}

require_once __DIR__ . '/../common.php';
foreach (glob(__DIR__ . '/../*_webhook.php') ?: [] as $file) {
    require_once $file;
}

// ---- In-memory database ----
$pdo = new PDO('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
foreach ([
    'CREATE TABLE tenants (id TEXT PRIMARY KEY, domain TEXT UNIQUE NOT NULL)',
    'CREATE TABLE tenant_payment_methods (id TEXT PRIMARY KEY, tenant_id TEXT NOT NULL, gateway TEXT NOT NULL,
        credentials TEXT NOT NULL, bonus_percent REAL NOT NULL DEFAULT 0, min_amount REAL, max_amount REAL,
        is_active INTEGER NOT NULL DEFAULT 1, UNIQUE(tenant_id, gateway))',
    'CREATE TABLE wallets (id TEXT PRIMARY KEY, tenant_id TEXT NOT NULL, client_ref TEXT NOT NULL,
        balance_minor INTEGER NOT NULL DEFAULT 0)',
    'CREATE TABLE payment_webhook_events (id TEXT PRIMARY KEY, tenant_id TEXT NOT NULL,
        payment_method_id TEXT NOT NULL, provider_event_id TEXT NOT NULL, status TEXT NOT NULL,
        payload TEXT, processed_at TEXT, UNIQUE(tenant_id, provider_event_id))',
    'CREATE TABLE wallet_transactions (id TEXT PRIMARY KEY, tenant_id TEXT NOT NULL, wallet_id TEXT NOT NULL,
        payment_method_id TEXT NOT NULL, gross_minor INTEGER, bonus_minor INTEGER, credited_minor INTEGER, currency TEXT)',
] as $sql) {
    $pdo->exec($sql);
}

const TENANT_ID = 't1';
const HOST      = 'shop.test';
const SECRET   = [
    'stripe'            => ['webhook_secret' => 'whsec_test_123'],
    'paypal'            => ['client_id' => 'cid', 'client_secret' => 'csecret', 'webhook_id' => 'WH-1', 'mode' => 'live'],
    'cryptomus'         => ['api_secret' => 'cSecret'],
    'binancepay'        => ['api_secret' => 'bSecret'],
    'coinbase_commerce' => ['shared_secret' => 'ccSecret'],
    'nowpayments'       => ['ipn_secret' => 'npSecret'],
    'cinetpay'          => ['api_key' => 'ck', 'site_id' => 'site1'],
    'ibeepay'           => ['api_secret' => 'ikSecret'],
    'geniuspay'         => ['api_secret' => 'gpSecret'],
    'skrill'            => ['secret_word' => 'skWord'],
    'perfectmoney'      => ['account_id' => 'PMID', 'passphrase' => 'pmPass'],
    'flutterwave'       => ['secret_hash' => 'fwHash'],
    'paystack'          => ['secret_key' => 'pkSecret'],
    'mpesa_daraja'      => ['callback_token' => 'darajaToken'],
    'generic_hmac'      => ['secret' => 'genSecret', 'signature_scheme' => 'hmac_sha256_hex', 'signature_header' => 'X-Signature'],
    'btcpay'            => ['webhook_secret' => 'btSecret', 'api_key' => 'btKey', 'server_url' => 'https://btcpay.test'],
    'bitpay'            => ['api_token' => 'bpToken'],
    'coingate'          => ['api_token' => 'cgToken'],
    'coinpayments'      => ['client_id' => 'cp-client-1', 'client_secret' => 'cpSecret', 'webhook_url' => 'https://shop.test/api/payments/coinpayments/webhook'],
];

$pdo->prepare('INSERT INTO tenants (id, domain) VALUES (?, ?)')->execute([TENANT_ID, HOST]);
$methods = [];
foreach (SECRET as $gw => $creds) {
    $mid = 'm_' . $gw;
    $pdo->prepare('INSERT INTO tenant_payment_methods (id, tenant_id, gateway, credentials, bonus_percent, is_active) VALUES (?,?,?,?,?,1)')
        ->execute([$mid, TENANT_ID, $gw, (string) json_encode($creds), 5.0]);
    $methods[$gw] = ['id' => $mid, 'tenant_id' => TENANT_ID, 'gateway' => $gw, 'credentials' => $creds,
                     'bonus_percent' => 5.0, 'min_amount' => null, 'max_amount' => null, 'is_active' => 1];
}
$pdo->prepare('INSERT INTO wallets (id, tenant_id, client_ref, balance_minor) VALUES (?,?,?,?)')
    ->execute(['w1', TENANT_ID, 'client-123', 100000]);

$tenant = ['id' => TENANT_ID, 'domain' => HOST];

// ---- Assertions ----
$passed = 0;
$failures = 0;
function check(bool $cond, string $label): void
{
    global $passed, $failures;
    if ($cond) { $passed++; echo "PASS  {$label}\n"; }
    else       { $failures++; echo "FAIL  {$label}\n"; }
}
function balance(): int
{
    global $pdo;
    return (int) $pdo->query("SELECT balance_minor FROM wallets WHERE client_ref = 'client-123'")->fetchColumn();
}
function reset_balance(): void
{
    global $pdo;
    $pdo->exec("UPDATE wallets SET balance_minor = 100000");
}
function event_count(string $gateway, string $status): int
{
    global $pdo;
    $st = $pdo->prepare('SELECT COUNT(*) FROM payment_webhook_events e
        JOIN tenant_payment_methods m ON e.payment_method_id = m.id
        WHERE m.gateway = ? AND e.status = ?');
    $st->execute([$gateway, $status]);
    return (int) $st->fetchColumn();
}

// ---- Request builders (valid + invalid + replay per gateway) ----
function now_iso(): string { return gmdate('Y-m-d\TH:i:s\Z'); }

function stripe_body(string $clientRef = 'client-123', string $id = 'evt_stripe_1'): array
{
    return ['id' => $id, 'type' => 'checkout.session.completed',
            'data' => ['object' => ['amount_total' => 2500, 'currency' => 'usd', 'client_reference_id' => $clientRef]]];
}
function stripe_req(?int $ts = null, string $sig = '', array $body = []): WebhookRequest
{
    $ts = $ts ?? time();
    $raw = json_encode($body ?: stripe_body());
    $sig = $sig !== '' ? $sig : hash_hmac('sha256', $ts . '.' . $raw, 'whsec_test_123');
    return new WebhookRequest($raw, ['stripe-signature' => "t={$ts},v1={$sig}"], HOST);
}

function paypal_body(): array
{
    return ['id' => 'WH-EVT-1', 'event_type' => 'PAYMENT.CAPTURE.COMPLETED',
            'resource' => ['amount' => ['value' => '25.00', 'currency_code' => 'USD'], 'custom_id' => 'client-123']];
}
function paypal_headers(): array
{
    return ['paypal-transmission-id' => 'TID1', 'paypal-transmission-time' => now_iso(),
            'paypal-cert-url' => 'https://cert.example', 'paypal-auth-algo' => 'SHA256withRSA',
            'paypal-transmission-sig' => 'SIG'];
}

function mpesa_body(): array
{
    return ['Body' => ['stkCallback' => ['CheckoutRequestID' => 'ws_CO_1', 'ResultCode' => 0,
        'CallbackMetadata' => ['Item' => [['Name' => 'Amount', 'Value' => 25],
                                           ['Name' => 'PhoneNumber', 'Value' => 'client-123']]]]]];
}

$specs = [
    'stripe' => [
        'valid'   => fn() => stripe_req(),
        'invalid' => fn() => stripe_req(null, 'deadbeefdeadbeefdeadbeefdeadbeefdeadbeefdeadbeefdeadbeefdeadbeef'),
        'replay'  => fn() => stripe_req(time() - 600),
    ],
    'paypal' => [
        'valid'   => function () { queue_http('{"access_token":"tok","token_type":"Bearer"}'); queue_http('{"verification_status":"VERIFIED"}');
            return new WebhookRequest((string) json_encode(paypal_body()), paypal_headers(), HOST); },
        'invalid' => function () { queue_http('{"access_token":"tok","token_type":"Bearer"}'); queue_http('{"verification_status":"DENIED"}');
            return new WebhookRequest((string) json_encode(paypal_body()), paypal_headers(), HOST); },
    ],
    'cryptomus' => [
        'valid'   => function () { $raw = (string) json_encode(['uuid' => 'cp-evt-1', 'order_id' => 'client-123', 'status' => 'paid', 'amount' => '25.00', 'currency' => 'USD']);
            return new WebhookRequest($raw, ['sign' => base64_encode(md5($raw . 'cSecret', true))], HOST); },
        'invalid' => function () { $raw = (string) json_encode(['uuid' => 'cp-evt-1', 'order_id' => 'client-123', 'status' => 'paid', 'amount' => '25.00', 'currency' => 'USD']);
            return new WebhookRequest($raw, ['sign' => base64_encode(md5($raw . 'WRONG', true))], HOST); },
    ],
    'binancepay' => [
        'valid'   => function () { $ms = (string) (time() * 1000);
            $raw = (string) json_encode(['id' => 'bin-evt-1', 'bizType' => 'PAY', 'data' => (string) json_encode(
                ['bizId' => 'B1', 'bizStatus' => 'PAY_SUCCESS', 'payAmount' => '25.00', 'currency' => 'USDT', 'merchantTradeNo' => 'client-123'])]);
            $sig = strtoupper(hash_hmac('sha512', $ms . "\n" . $raw, 'bSecret'));
            return new WebhookRequest($raw, ['binancepay-timestamp' => $ms, 'binancepay-signature' => $sig], HOST); },
        'invalid' => function () { $ms = (string) (time() * 1000);
            $raw = (string) json_encode(['id' => 'bin-evt-1', 'bizType' => 'PAY', 'data' => (string) json_encode(
                ['bizId' => 'B1', 'bizStatus' => 'PAY_SUCCESS', 'payAmount' => '25.00', 'currency' => 'USDT', 'merchantTradeNo' => 'client-123'])]);
            return new WebhookRequest($raw, ['binancepay-timestamp' => $ms, 'binancepay-signature' => 'NOPE'], HOST); },
        'replay'  => function () { $ms = (string) ((time() - 600) * 1000);
            $raw = (string) json_encode(['id' => 'bin-evt-1', 'bizType' => 'PAY', 'data' => (string) json_encode(
                ['bizId' => 'B1', 'bizStatus' => 'PAY_SUCCESS', 'payAmount' => '25.00', 'currency' => 'USDT', 'merchantTradeNo' => 'client-123'])]);
            $sig = strtoupper(hash_hmac('sha512', $ms . "\n" . $raw, 'bSecret'));
            return new WebhookRequest($raw, ['binancepay-timestamp' => $ms, 'binancepay-signature' => $sig], HOST); },
    ],
    'coinbase_commerce' => [
        'valid'   => function () { $raw = (string) json_encode(['event' => ['id' => 'cc-evt-1', 'type' => 'charge:confirmed',
            'data' => ['id' => 'charge-1', 'metadata' => ['client_ref' => 'client-123'], 'pricing' => ['local' => ['amount' => '25.00', 'currency' => 'USD']]]]]);
            return new WebhookRequest($raw, ['x-cc-webhook-signature' => hash_hmac('sha256', $raw, 'ccSecret')], HOST); },
        'invalid' => function () { $raw = (string) json_encode(['event' => ['id' => 'cc-evt-1', 'type' => 'charge:confirmed',
            'data' => ['id' => 'charge-1', 'metadata' => ['client_ref' => 'client-123'], 'pricing' => ['local' => ['amount' => '25.00', 'currency' => 'USD']]]]]);
            return new WebhookRequest($raw, ['x-cc-webhook-signature' => 'badbadbad'], HOST); },
    ],
    'nowpayments' => [
        'valid'   => function () { $p = ['payment_id' => 9001, 'payment_status' => 'finished', 'order_id' => 'client-123', 'price_amount' => '25.00', 'price_currency' => 'USD'];
            $raw = (string) json_encode($p);
            return new WebhookRequest($raw, ['x-nowpayments-sig' => hash_hmac('sha512', sorted_json_string($p), 'npSecret')], HOST); },
        'invalid' => function () { $p = ['payment_id' => 9001, 'payment_status' => 'finished', 'order_id' => 'client-123', 'price_amount' => '25.00', 'price_currency' => 'USD'];
            return new WebhookRequest((string) json_encode($p), ['x-nowpayments-sig' => 'bogus'], HOST); },
    ],
    'cinetpay' => [
        'valid'   => function () { queue_http('{"code":"00","data":{"status":"ACCEPTED"}}');
            $raw = (string) json_encode(['type' => 'PAYMENT', 'data' => ['token' => 'cp-token-1', 'amount' => '25.00', 'currency' => 'XOF', 'custom_field' => 'client-123']]);
            return new WebhookRequest($raw, ['content-type' => 'application/json'], HOST); },
        'invalid' => function () { queue_http('{"code":"666","data":{"status":"REFUSED"}}');
            $raw = (string) json_encode(['type' => 'PAYMENT', 'data' => ['token' => 'cp-token-1', 'amount' => '25.00', 'currency' => 'XOF', 'custom_field' => 'client-123']]);
            return new WebhookRequest($raw, ['content-type' => 'application/json'], HOST); },
    ],
    'ibeepay' => [
        'valid'   => function () { $raw = (string) json_encode(['transaction_id' => 'ik-evt-1', 'order_id' => 'client-123', 'amount' => '25.00', 'currency' => 'USD', 'status' => 'success', 'created_at' => time()]);
            return new WebhookRequest($raw, ['x-signature' => hash_hmac('sha256', $raw, 'ikSecret')], HOST); },
        'invalid' => function () { $raw = (string) json_encode(['transaction_id' => 'ik-evt-1', 'order_id' => 'client-123', 'amount' => '25.00', 'currency' => 'USD', 'status' => 'success', 'created_at' => time()]);
            return new WebhookRequest($raw, ['x-signature' => 'nope'], HOST); },
    ],
    'geniuspay' => [
        'valid'   => function () { $raw = (string) json_encode(['transaction_id' => 'gp-evt-1', 'order_id' => 'client-123', 'amount' => '25.00', 'currency' => 'USD', 'status' => 'success', 'created_at' => time()]);
            return new WebhookRequest($raw, ['x-signature' => hash_hmac('sha256', $raw, 'gpSecret')], HOST); },
        'invalid' => function () { $raw = (string) json_encode(['transaction_id' => 'gp-evt-1', 'order_id' => 'client-123', 'amount' => '25.00', 'currency' => 'USD', 'status' => 'success', 'created_at' => time()]);
            return new WebhookRequest($raw, ['x-signature' => 'nope'], HOST); },
    ],
    'skrill' => [
        'valid'   => function () { $f = ['merchant_id' => '12345', 'transaction_id' => 'tr-1', 'mb_transaction_id' => 'mb-1', 'amount' => '25.00', 'amount2' => '25.00', 'currency' => 'USD', 'status' => '2', 'user_id' => 'client-123'];
            $f['md5sig'] = strtoupper(md5(implode(':', [$f['merchant_id'], $f['transaction_id'], $f['mb_transaction_id'], $f['amount'], $f['amount2'], $f['currency'], $f['status']]) . ':skWord'));
            return new WebhookRequest(http_build_query($f), ['content-type' => 'application/x-www-form-urlencoded'], HOST, $f); },
        'invalid' => function () { $f = ['merchant_id' => '12345', 'transaction_id' => 'tr-1', 'mb_transaction_id' => 'mb-1', 'amount' => '25.00', 'amount2' => '25.00', 'currency' => 'USD', 'status' => '2', 'user_id' => 'client-123'];
            $f['md5sig'] = 'DEADBEEFDEADBEEFDEADBEEFDEADBEEF';
            return new WebhookRequest(http_build_query($f), ['content-type' => 'application/x-www-form-urlencoded'], HOST, $f); },
    ],
    'perfectmoney' => [
        'valid'   => function () { queue_http('<history><batch>pm-batch-1</batch></history>');
            $f = ['PAYMENT_BATCH_NUM' => 'pm-batch-1', 'PAYMENT_ID' => 'client-123', 'PAYMENT_AMOUNT' => '25.00', 'PAYMENT_UNITS' => 'USD', 'TIMESTAMPGMT' => (string) time()];
            return new WebhookRequest(http_build_query($f), ['content-type' => 'application/x-www-form-urlencoded'], HOST, $f); },
        'invalid' => function () { queue_http('<history></history>');
            $f = ['PAYMENT_BATCH_NUM' => 'pm-batch-1', 'PAYMENT_ID' => 'client-123', 'PAYMENT_AMOUNT' => '25.00', 'PAYMENT_UNITS' => 'USD', 'TIMESTAMPGMT' => (string) time()];
            return new WebhookRequest(http_build_query($f), ['content-type' => 'application/x-www-form-urlencoded'], HOST, $f); },
    ],
    'flutterwave' => [
        'valid'   => function () { $raw = (string) json_encode(['event' => 'charge.completed', 'data' => ['id' => 777, 'tx_ref' => 'client-123', 'amount' => '25.00', 'currency' => 'NGN', 'status' => 'successful', 'created_at' => now_iso()]]);
            return new WebhookRequest($raw, ['verif-hash' => hash('sha256', 'fwHash')], HOST); },
        'invalid' => function () { $raw = (string) json_encode(['event' => 'charge.completed', 'data' => ['id' => 777, 'tx_ref' => 'client-123', 'amount' => '25.00', 'currency' => 'NGN', 'status' => 'successful', 'created_at' => now_iso()]]);
            return new WebhookRequest($raw, ['verif-hash' => 'wrong'], HOST); },
    ],
    'paystack' => [
        'valid'   => function () { $raw = (string) json_encode(['event' => 'charge.success', 'data' => ['id' => 555, 'reference' => 'client-123', 'amount' => 2500, 'currency' => 'NGN', 'paid_at' => now_iso()]]);
            return new WebhookRequest($raw, ['x-paystack-signature' => hash_hmac('sha512', $raw, 'pkSecret')], HOST); },
        'invalid' => function () { $raw = (string) json_encode(['event' => 'charge.success', 'data' => ['id' => 555, 'reference' => 'client-123', 'amount' => 2500, 'currency' => 'NGN', 'paid_at' => now_iso()]]);
            return new WebhookRequest($raw, ['x-paystack-signature' => 'zzz'], HOST); },
    ],
    'mpesa_daraja' => [
        'valid'   => function () { return new WebhookRequest((string) json_encode(mpesa_body()), ['authorization' => 'Basic ' . base64_encode('darajaToken:')], HOST); },
        'invalid' => function () { return new WebhookRequest((string) json_encode(mpesa_body()), ['authorization' => 'Basic ' . base64_encode('wrong:')], HOST); },
    ],
    'generic_hmac' => [
        'valid'   => function () { $raw = (string) json_encode(['event_id' => 'gen-evt-1', 'order_id' => 'client-123', 'amount' => '25.00', 'currency' => 'USD', 'timestamp' => time()]);
            return new WebhookRequest($raw, ['x-signature' => hash_hmac('sha256', $raw, 'genSecret')], HOST); },
        'invalid' => function () { $raw = (string) json_encode(['event_id' => 'gen-evt-1', 'order_id' => 'client-123', 'amount' => '25.00', 'currency' => 'USD', 'timestamp' => time()]);
            return new WebhookRequest($raw, ['x-signature' => 'invalid'], HOST); },
        'replay'  => function () { $raw = (string) json_encode(['event_id' => 'gen-evt-1', 'order_id' => 'client-123', 'amount' => '25.00', 'currency' => 'USD', 'timestamp' => time() - 600]);
            return new WebhookRequest($raw, ['x-signature' => hash_hmac('sha256', $raw, 'genSecret')], HOST); },
    ],
    'btcpay' => [
        'valid'   => function () { queue_http((string) json_encode(['status' => 'Settled', 'amount' => '25.00', 'currency' => 'USD', 'metadata' => ['orderId' => 'client-123']]));
            $raw = (string) json_encode(['deliveryId' => 'd1', 'type' => 'InvoiceSettled', 'timestamp' => time(), 'storeId' => 'st1', 'invoiceId' => 'btcpay-inv-1', 'metadata' => ['orderId' => 'client-123']]);
            return new WebhookRequest($raw, ['btcpay-sig' => 'sha256=' . hash_hmac('sha256', $raw, 'btSecret')], HOST); },
        'invalid' => function () { $raw = (string) json_encode(['deliveryId' => 'd1', 'type' => 'InvoiceSettled', 'timestamp' => time(), 'storeId' => 'st1', 'invoiceId' => 'btcpay-inv-1', 'metadata' => ['orderId' => 'client-123']]);
            return new WebhookRequest($raw, ['btcpay-sig' => 'sha000=deadbeef'], HOST); },
        'replay'  => function () { queue_http((string) json_encode(['status' => 'Settled', 'amount' => '25.00', 'currency' => 'USD', 'metadata' => ['orderId' => 'client-123']]));
            $raw = (string) json_encode(['deliveryId' => 'd2', 'type' => 'InvoiceSettled', 'timestamp' => time() - 600, 'storeId' => 'st1', 'invoiceId' => 'btcpay-inv-2', 'metadata' => ['orderId' => 'client-123']]);
            return new WebhookRequest($raw, ['btcpay-sig' => 'sha256=' . hash_hmac('sha256', $raw, 'btSecret')], HOST); },
    ],
    'bitpay' => [
        'valid'   => function () { $raw = (string) json_encode(['id' => 'bitpay-inv-1', 'price' => '25.00', 'currency' => 'USD', 'status' => 'confirmed', 'orderID' => 'client-123', 'posData' => 'client-123']);
            return new WebhookRequest($raw, ['x-signature' => base64_encode(hash_hmac('sha256', preg_replace('/\s+/', '', $raw), 'bpToken', true))], HOST); },
        'invalid' => function () { $raw = (string) json_encode(['id' => 'bitpay-inv-1', 'price' => '25.00', 'currency' => 'USD', 'status' => 'confirmed', 'orderID' => 'client-123', 'posData' => 'client-123']);
            return new WebhookRequest($raw, ['x-signature' => 'bm9wZQ=='], HOST); },
    ],
    'coingate' => [
        'valid'   => function () { queue_http((string) json_encode(['id' => 'cg-1', 'status' => 'paid', 'price_amount' => '25.00', 'price_currency' => 'USD', 'order_id' => 'client-123']));
            $f = ['id' => 'cg-1', 'token' => 'cg-tok', 'status' => 'paid'];
            return new WebhookRequest(http_build_query($f), ['content-type' => 'application/x-www-form-urlencoded'], HOST, $f); },
        'invalid' => function () { queue_http((string) json_encode(['id' => 'cg-1', 'status' => 'canceled']));
            $f = ['id' => 'cg-1', 'token' => 'cg-tok', 'status' => 'canceled'];
            return new WebhookRequest(http_build_query($f), ['content-type' => 'application/x-www-form-urlencoded'], HOST, $f); },
    ],
    'coinpayments' => [
        'valid'   => function () { $raw = (string) json_encode(['type' => 'InvoiceCompleted', 'invoiceId' => 'cp-inv-1', 'customId' => 'client-123', 'amount' => '25.00', 'currency' => 'USD']);
            $ts = gmdate('Y-m-d\TH:i:s');
            $sig = base64_encode(hash_hmac('sha256', "\u{FEFF}" . 'POST' . 'https://shop.test/api/payments/coinpayments/webhook' . 'cp-client-1' . $ts . $raw, 'cpSecret', true));
            return new WebhookRequest($raw, ['x-coinpayments-client' => 'cp-client-1', 'x-coinpayments-timestamp' => $ts, 'x-coinpayments-signature' => $sig], HOST); },
        'invalid' => function () { $raw = (string) json_encode(['type' => 'InvoiceCompleted', 'invoiceId' => 'cp-inv-1', 'customId' => 'client-123', 'amount' => '25.00', 'currency' => 'USD']);
            return new WebhookRequest($raw, ['x-coinpayments-client' => 'cp-client-1', 'x-coinpayments-timestamp' => gmdate('Y-m-d\TH:i:s'), 'x-coinpayments-signature' => 'bad=='], HOST); },
        'replay'  => function () { $raw = (string) json_encode(['type' => 'InvoiceCompleted', 'invoiceId' => 'cp-inv-2', 'customId' => 'client-123', 'amount' => '25.00', 'currency' => 'USD']);
            $ts = gmdate('Y-m-d\TH:i:s', time() - 600);
            $sig = base64_encode(hash_hmac('sha256', "\u{FEFF}" . 'POST' . 'https://shop.test/api/payments/coinpayments/webhook' . 'cp-client-1' . $ts . $raw, 'cpSecret', true));
            return new WebhookRequest($raw, ['x-coinpayments-client' => 'cp-client-1', 'x-coinpayments-timestamp' => $ts, 'x-coinpayments-signature' => $sig], HOST); },
    ],
];

$handlers = [
    'stripe' => 'handle_stripe', 'paypal' => 'handle_paypal', 'cryptomus' => 'handle_cryptomus',
    'binancepay' => 'handle_binancepay', 'coinbase_commerce' => 'handle_coinbase_commerce',
    'nowpayments' => 'handle_nowpayments', 'cinetpay' => 'handle_cinetpay', 'ibeepay' => 'handle_ibeepay',
    'geniuspay' => 'handle_geniuspay', 'skrill' => 'handle_skrill', 'perfectmoney' => 'handle_perfectmoney',
    'flutterwave' => 'handle_flutterwave', 'paystack' => 'handle_paystack',
    'mpesa_daraja' => 'handle_mpesa_daraja', 'generic_hmac' => 'handle_generic_hmac',
    'btcpay' => 'handle_btcpay', 'bitpay' => 'handle_bitpay',
    'coingate' => 'handle_coingate', 'coinpayments' => 'handle_coinpayments',
];

foreach ($specs as $gw => $spec) {
    $fn = $handlers[$gw];
    $method = $methods[$gw];

    // 1. invalid signature -> no credit
    reset_balance();
    $req = ($spec['invalid'])();
    check($fn($req, $pdo, $tenant, $method) === 204, "{$gw}: invalid -> 204 (M8)");
    check(balance() === 100000, "{$gw}: invalid signature -> no credit (M4)");
    check(event_count($gw, 'invalid_signature') >= 1, "{$gw}: invalid signature recorded");

    // 2. replay -> no credit
    if (isset($spec['replay'])) {
        $req = ($spec['replay'])();
        check($fn($req, $pdo, $tenant, $method) === 204, "{$gw}: replay -> 204");
        check(balance() === 100000, "{$gw}: replay rejected (M5)");
        check(event_count($gw, 'replay') >= 1, "{$gw}: replay recorded");
    }

    // 3. valid -> credited 2500 * 1.05 = 2625
    $req = ($spec['valid'])();
    check($fn($req, $pdo, $tenant, $method) === 204, "{$gw}: valid -> 204");
    check(balance() === 102625, "{$gw}: credited 2625 (2500 + 5% bonus) (M7, M9)");
    check(event_count($gw, 'processed') === 1, "{$gw}: one processed event");

    // 4. duplicate -> idempotent
    $req = ($spec['valid'])();
    check($fn($req, $pdo, $tenant, $method) === 204, "{$gw}: duplicate -> 204");
    check(balance() === 102625, "{$gw}: duplicate not credited twice (M6)");
    check(event_count($gw, 'processed') === 1, "{$gw}: still one processed event");
}

// ---- Cross-cutting checks ----
reset_balance();

// unknown tenant host: bootstrap resolves nothing (M1)
[$t, $m] = bootstrap($pdo, new WebhookRequest('{}', [], 'evil.example'), 'stripe');
check($t === null && $m === null, 'bootstrap: unknown domain -> no tenant (M1)');

// unknown wallet client -> rejected, no credit (M2)
$req = stripe_req(null, '', stripe_body('client-999', 'evt_stripe_2'));
check(handle_stripe($req, $pdo, $tenant, $methods['stripe']) === 204, 'unknown wallet -> 204');
check(balance() === 100000, 'unknown wallet -> no credit');
check(event_count('stripe', 'client_not_found') >= 1, 'unknown wallet recorded');

// amount below min limit -> rejected
$method = $methods['stripe'];
$method['min_amount'] = 50.0; // 5000 minor > 2500
$req = stripe_req(null, '', stripe_body('client-123', 'evt_stripe_3'));
handle_stripe($req, $pdo, $tenant, $method);
check(balance() === 100000, 'below min limit -> no credit');

// ---- Security hardening ----
// oversized body rejected before parsing (DoS guard)
$bigReq = new WebhookRequest(str_repeat('x', WEBHOOK_MAX_BODY_BYTES + 1), [], HOST);
check(request_rejected($bigReq) === 'body_too_large', 'hardening: oversized body rejected');
check(request_rejected(new WebhookRequest('{}', [], HOST)) === null, 'hardening: normal body accepted');

// Host-header spoofing: whitelist configured (M1)
putenv('WEBHOOK_TRUSTED_HOSTS=' . HOST . ',other.test');
[$t2, $m2] = bootstrap($pdo, new WebhookRequest('{}', [], 'spoofed.example'), 'stripe');
check($t2 === null && $m2 === null, 'hardening: host outside whitelist -> rejected (M1)');
[$t3, $m3] = bootstrap($pdo, new WebhookRequest('{}', [], HOST), 'stripe');
check($t3 !== null && $m3 !== null, 'hardening: whitelisted host accepted');
putenv('WEBHOOK_TRUSTED_HOSTS=');
check(host_allowed('anything.example') === true, 'hardening: no whitelist -> default allow');


// ---- M10: zero-downtime secret rotation ----
reset_balance();
$rotMethod = $methods['cryptomus'];
$rotMethod['credentials']['api_secret'] = 'newSecret';
$rotMethod['credentials']['api_secret_previous'] = 'cSecret'; // old key kept mid-rotation
$rotRaw  = (string) json_encode(['uuid' => 'cp-rot-1', 'order_id' => 'client-123', 'status' => 'paid', 'amount' => '25.00', 'currency' => 'USD']);
$rotReq  = new WebhookRequest($rotRaw, ['sign' => base64_encode(md5($rotRaw . 'cSecret', true))], HOST);
check(handle_cryptomus($rotReq, $pdo, $tenant, $rotMethod) === 204, 'rotation: previous secret accepted mid-rotation (M10)');
check(balance() === 102625, 'rotation: previous secret credits normally');

reset_balance();
$rotRaw2 = (string) json_encode(['uuid' => 'cp-rot-2', 'order_id' => 'client-123', 'status' => 'paid', 'amount' => '25.00', 'currency' => 'USD']);
$rotReq2 = new WebhookRequest($rotRaw2, ['sign' => base64_encode(md5($rotRaw2 . 'newSecret', true))], HOST);
check(handle_cryptomus($rotReq2, $pdo, $tenant, $rotMethod) === 204, 'rotation: active secret accepted (M10)');
check(balance() === 102625, 'rotation: active secret credits normally');

reset_balance();
$rotRaw3 = (string) json_encode(['uuid' => 'cp-rot-3', 'order_id' => 'client-123', 'status' => 'paid', 'amount' => '25.00', 'currency' => 'USD']);
$rotReq3 = new WebhookRequest($rotRaw3, ['sign' => base64_encode(md5($rotRaw3 . 'unknown', true))], HOST);
check(handle_cryptomus($rotReq3, $pdo, $tenant, $rotMethod) === 204, 'rotation: unknown secret rejected');
check(balance() === 100000, 'rotation: unknown secret -> no credit (M4)');

// stripe: rotation via webhook_secret_previous
reset_balance();
$rotStripe = $methods['stripe'];
$rotStripe['credentials']['webhook_secret'] = 'whsec_new';
$rotStripe['credentials']['webhook_secret_previous'] = 'whsec_test_123';
$rotTs   = (string) time();
$rotRaw4 = (string) json_encode(stripe_body('client-123', 'evt_stripe_rot_1'));
$rotSig4 = hash_hmac('sha256', $rotTs . '.' . $rotRaw4, 'whsec_test_123'); // signed with the OLD key
$rotReq4 = new WebhookRequest($rotRaw4, ['stripe-signature' => "t={$rotTs},v1={$rotSig4}"], HOST);
check(handle_stripe($rotReq4, $pdo, $tenant, $rotStripe) === 204, 'rotation: stripe previous key accepted (M10)');
check(balance() === 102625, 'rotation: stripe previous key credits normally');

echo "\n{$passed} passed, {$failures} failed\n";
exit($failures === 0 ? 0 : 1);
