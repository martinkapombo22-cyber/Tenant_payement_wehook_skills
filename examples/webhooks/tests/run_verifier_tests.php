<?php
// examples/webhooks/tests/run_verifier_tests.php — executable suite for the Laravel verifier classes.
// Self-contained: no Composer, no Laravel installation. Illuminate\Http\Request, the Http facade
// and Carbon are replaced by minimal test doubles, so every verifier class runs on plain PHP 8.2+.
// CI runs this file after the syntax lint (see .github/workflows/webhooks-tests.yml).
// Usage: php examples/webhooks/tests/run_verifier_tests.php   (exit code 0 = all pass)

declare(strict_types=1);

namespace Illuminate\Http {
    final class JsonBag
    {
        public function __construct(private readonly array $data) {}
        public function all(): array { return $this->data; }
    }

    final class Request
    {
        public function __construct(
            private readonly string $content,
            private readonly array  $headers,
            private readonly array  $form = [],
        ) {}

        public function getContent(): string { return $this->content; }

        public function header($name, $default = null): ?string
        {
            foreach ($this->headers as $k => $v) {
                if (strcasecmp((string) $k, (string) $name) === 0) {
                    return (string) $v;
                }
            }
            return $default;
        }

        /** Dot notation is supported, like Laravel's json() helper. */
        public function json($key = null, $default = null): mixed
        {
            $data = json_decode($this->content, true);
            $data = is_array($data) ? $data : [];
            if ($key === null) {
                return new JsonBag($data);
            }
            $cur = $data;
            foreach (explode('.', (string) $key) as $seg) {
                if (!is_array($cur) || !array_key_exists($seg, $cur)) {
                    return $default;
                }
                $cur = $cur[$seg];
            }
            return $cur;
        }

        public function input($key, $default = null): mixed
        {
            return array_key_exists($key, $this->form) ? $this->form[$key] : $this->json($key, $default);
        }

        public function has($key): bool
        {
            if (array_key_exists($key, $this->form)) {
                return true;
            }
            return $this->json($key) !== null;
        }

        public function all(): array
        {
            return $this->form !== [] ? $this->form : $this->json()->all();
        }
    }
}

namespace Illuminate\Support\Facades {
    final class FakeResponse
    {
        public function __construct(private readonly array $json, private readonly string $body) {}

        public function json($key = null, $default = null): mixed
        {
            if ($key === null) {
                return $this->json;
            }
            $cur = $this->json;
            foreach (explode('.', (string) $key) as $seg) {
                if (!is_array($cur) || !array_key_exists($seg, $cur)) {
                    return $default;
                }
                $cur = $cur[$seg];
            }
            return $cur;
        }

        public function body(): string { return $this->body; }
    }

    final class Http
    {
        /** Queue the next response the facade will return (test double). */
        public static function queue(array $json = [], string $body = ''): void
        {
            $GLOBALS['HTTP_QUEUE'][] = new FakeResponse($json, $body);
        }

        public static function asForm(): self { return new self(); }
        public static function withToken($token): self { return new self(); }
        public static function withHeaders($headers): self { return new self(); }
        public function withBasicAuth($user, $pass): self { return $this; }

        public function post($url, $data = []): FakeResponse { return self::shift(); }
        public function get($url, $params = []): FakeResponse { return self::shift(); }

        private static function shift(): FakeResponse
        {
            if (empty($GLOBALS['HTTP_QUEUE'])) {
                return new FakeResponse([], '{}');
            }
            return array_shift($GLOBALS['HTTP_QUEUE']);
        }
    }
}

namespace Carbon {
    final class Carbon
    {
        public function __construct(private readonly int $ts) {}

        public static function now(): self { return new self(time()); }

        public static function parse($t): self
        {
            $ts = is_numeric($t) ? (int) $t : strtotime((string) $t);
            if ($ts === false) {
                throw new \InvalidArgumentException('unparseable: ' . (string) $t);
            }
            return new self((int) $ts);
        }

        public static function createFromTimestampUTC($ts): self { return new self((int) $ts); }

        public static function createFromFormat($format, $time, $tz = null): self
        {
            $d = \DateTimeImmutable::createFromFormat((string) $format, (string) $time);
            if ($d === false) {
                throw new \InvalidArgumentException('unparseable: ' . (string) $time);
            }
            return new self($d->getTimestamp());
        }

        public function diffInSeconds($other = null): int
        {
            $o = $other instanceof self ? $other : self::now();
            return abs($this->ts - $o->ts);
        }

        public function subDays($days): self { return new self($this->ts - 86400 * (int) $days); }

        public function format($format): string { return gmdate((string) $format, $this->ts); }
    }
}

namespace App\Models {
    final class Tenant
    {
        public function __construct(public readonly string $id = 't1') {}
    }

    final class PaymentWebhookEvent
    {
        public static bool $exists = false;

        public static function where(...$args): self { return new self(); }
        public function exists(): bool { return self::$exists; }
    }
}

namespace {
    use App\Payments\AbstractWebhookVerifier;
    use App\Payments\Verifiers\VerifierFactory;
    use Illuminate\Http\Request;
    use Illuminate\Support\Facades\Http;

    function now(): Carbon\Carbon { return Carbon\Carbon::now(); }

    require_once __DIR__ . '/../AbstractWebhookVerifier.php';
    require_once __DIR__ . '/../verifiers/VerifierFactory.php';
    foreach (glob(__DIR__ . '/../verifiers/*Verifier.php') ?: [] as $file) {
        require_once $file;
    }

    $GLOBALS['HTTP_QUEUE'] = [];
    $passed = 0;
    $failures = 0;

    function check(bool $cond, string $label): void
    {
        global $passed, $failures;
        if ($cond) { $passed++; echo "PASS  {$label}\n"; }
        else { $failures++; echo "FAIL  {$label}\n"; }
    }

    function now_iso(): string { return gmdate('Y-m-d\TH:i:s\Z'); }

    function jsonReq(array $payload, array $headers = []): Request
    {
        return new Request((string) json_encode($payload), $headers);
    }

    function formReq(array $fields, array $headers = []): Request
    {
        return new Request((string) http_build_query($fields), $headers, $fields);
    }

    function deepSorted(array $a): array
    {
        ksort($a, SORT_STRING);
        foreach ($a as $k => $v) {
            if (is_array($v)) { $a[$k] = deepSorted($v); }
        }
        return $a;
    }

    function sortedJson(array $a): string
    {
        return (string) json_encode(deepSorted($a), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    const T = 'client-123';

    // Same credential values as the standalone webhook suite (webhooks/tests/run_tests.php).
    const CRED = [
        'stripe'            => ['webhook_secret' => 'whsec_test_123'],
        'paypal'            => ['client_id' => 'cid', 'client_secret' => 'csecret', 'webhook_id' => 'WH-1', 'mode' => 'live'],
        'cryptomus'         => ['api_secret' => 'cSecret'],
        'binance_pay'       => ['api_secret' => 'bSecret'],
        'coinbase'          => ['shared_secret' => 'ccSecret'],
        'nowpayments'       => ['ipn_secret' => 'npSecret'],
        'cinetpay'          => ['api_key' => 'ck', 'site_id' => 'site1'],
        'ikeepay'           => ['api_secret' => 'ikSecret'],
        'geniuspay'         => ['api_secret' => 'gpSecret'],
        'skrill'            => ['secret_word' => 'skWord'],
        'perfectmoney'      => ['account_id' => 'PMID', 'passphrase' => 'pmPass'],
        'flutterwave'       => ['secret_hash' => 'fwHash'],
        'paystack'          => ['secret_key' => 'pkSecret'],
        'mpesa_daraja'      => ['callback_token' => 'darajaToken'],
        'generic_hmac'      => ['secret' => 'genSecret', 'signature_scheme' => 'hmac_sha256_hex', 'signature_header' => 'X-Signature'],
        'btcpay'            => ['webhook_secret' => 'btSecret', 'api_key' => 'btKey', 'server_url' => 'https://btcpay.test'],
        'bitpay'            => ['api_token' => 'bpToken'],
        'coingate'          => ['api_token' => 'cgToken', 'callback_token' => 'cg-tok'],
        'coinpayments'      => ['client_id' => 'cp-client-1', 'client_secret' => 'cpSecret', 'webhook_url' => 'https://shop.test/api/payments/coinpayments/webhook'],
    ];

    // ---- Stripe (M4, M5, M6) ----
    $v = VerifierFactory::for('stripe');
    $ts = (string) time();
    $stripeBody = ['id' => 'evt_1', 'type' => 'checkout.session.completed',
        'data' => ['object' => ['amount_total' => 2500, 'currency' => 'usd', 'client_reference_id' => T]]];
    $raw = (string) json_encode($stripeBody);
    $sig = hash_hmac('sha256', $ts . '.' . $raw, 'whsec_test_123');
    $r = new Request($raw, ['Stripe-Signature' => "t={$ts},v1={$sig}"]);
    check($v->signatureValid($r, CRED['stripe']), 'stripe: signatureValid valid (M4)');
    check(!$v->signatureValid(new Request($raw, ['Stripe-Signature' => "t={$ts},v1=deadbeef"]), CRED['stripe']), 'stripe: signatureValid invalid');
    check($v->isSuccessful($r), 'stripe: isSuccessful completed');
    check(!$v->isSuccessful(jsonReq(['type' => 'charge.refunded'])), 'stripe: refunded event never credited');
    check($v->extractEventId($r) === 'evt_1', 'stripe: extractEventId');
    [$ref, $amt, $cur] = $v->extractDeposit($r);
    check($ref === T && $amt === 2500 && $cur === 'usd', 'stripe: extractDeposit');
    check(!$v->isReplay($r), 'stripe: fresh event not replay (M5)');
    $oldTs = (string) (time() - 600);
    $sigOld = hash_hmac('sha256', $oldTs . '.' . $raw, 'whsec_test_123');
    $rOld = new Request($raw, ['Stripe-Signature' => "t={$oldTs},v1={$sigOld}"]);
    check($v->isReplay($rOld), 'stripe: stale event flagged replay (M5)');
    check($v->isDuplicate(new App\Models\Tenant(), $r) === false, 'stripe: isDuplicate query runs (M6)');
    App\Models\PaymentWebhookEvent::$exists = true;
    check($v->isDuplicate(new App\Models\Tenant(), $r) === true, 'stripe: isDuplicate detects existing event (M6)');
    App\Models\PaymentWebhookEvent::$exists = false;

    // ---- PayPal (N4: API-verified) ----
    $v = VerifierFactory::for('paypal');
    $r = jsonReq(['id' => 'WH-EVT-1', 'event_type' => 'PAYMENT.CAPTURE.COMPLETED',
        'resource' => ['amount' => ['value' => '25.00', 'currency_code' => 'USD'], 'custom_id' => T]],
        ['PAYPAL-TRANSMISSION-ID' => 'TID1', 'PAYPAL-TRANSMISSION-TIME' => now_iso(),
         'PAYPAL-CERT-URL' => 'https://cert.example', 'PAYPAL-AUTH-ALGO' => 'SHA256withRSA',
         'PAYPAL-TRANSMISSION-SIG' => 'SIG']);
    Http::queue(['access_token' => 'tok']);
    Http::queue(['verification_status' => 'VERIFIED']);
    check($v->signatureValid($r, CRED['paypal']), 'paypal: API VERIFIED accepted (N4)');
    Http::queue(['access_token' => 'tok']);
    Http::queue(['verification_status' => 'DENIED']);
    check(!$v->signatureValid($r, CRED['paypal']), 'paypal: API DENIED rejected (N4)');
    check($v->isSuccessful($r), 'paypal: isSuccessful completed');
    [$ref, $amt, $cur] = $v->extractDeposit($r);
    check($ref === T && $amt === 2500 && $cur === 'USD', 'paypal: extractDeposit');

    // ---- Cryptomus (M4: binary md5 digest) ----
    $v = VerifierFactory::for('cryptomus');
    $raw = (string) json_encode(['uuid' => 'cp-1', 'order_id' => T, 'status' => 'paid', 'amount' => '25.00', 'currency' => 'USD']);
    $r = new Request($raw, ['sign' => base64_encode(md5($raw . 'cSecret', true))]);
    check($v->signatureValid($r, CRED['cryptomus']), 'cryptomus: binary-md5 signature valid (M4)');
    check(!$v->signatureValid(new Request($raw, ['sign' => 'nope']), CRED['cryptomus']), 'cryptomus: invalid rejected');
    check($v->isSuccessful($r), 'cryptomus: paid accepted');
    check(!$v->isSuccessful(jsonReq(['status' => 'pending'])), 'cryptomus: pending rejected');
    [$ref, $amt, $cur] = $v->extractDeposit($r);
    check($ref === T && $amt === 2500, 'cryptomus: extractDeposit');

    // ---- Binance Pay (M4/M5 in milliseconds) ----
    $v = VerifierFactory::for('binance_pay');
    $ms = (string) (time() * 1000);
    $raw = (string) json_encode(['id' => 'bin-1', 'bizType' => 'PAY', 'data' => (string) json_encode(
        ['bizStatus' => 'PAY_SUCCESS', 'payAmount' => '25.00', 'currency' => 'USDT', 'merchantTradeNo' => T])]);
    $r = new Request($raw, ['BinancePay-Timestamp' => $ms, 'BinancePay-Signature' => strtoupper(hash_hmac('sha512', $ms . "\n" . $raw, 'bSecret'))]);
    check($v->signatureValid($r, CRED['binance_pay']), 'binance_pay: HMAC-SHA512 valid (ms timestamp)');
    check(!$v->signatureValid(new Request($raw, ['BinancePay-Timestamp' => $ms, 'BinancePay-Signature' => 'NOPE']), CRED['binance_pay']), 'binance_pay: invalid rejected');
    $oldMs = (string) ((time() - 600) * 1000);
    $rOld = new Request($raw, ['BinancePay-Timestamp' => $oldMs, 'BinancePay-Signature' => strtoupper(hash_hmac('sha512', $oldMs . "\n" . $raw, 'bSecret'))]);
    check(!$v->signatureValid($rOld, CRED['binance_pay']), 'binance_pay: stale ms timestamp rejected (M5)');
    check($v->isSuccessful($r), 'binance_pay: PAY_SUCCESS only');
    [$ref, $amt, $cur] = $v->extractDeposit($r);
    check($ref === T && $amt === 2500 && $cur === 'USDT', 'binance_pay: extractDeposit (inner JSON string)');

    // ---- Coinbase Commerce ----
    $v = VerifierFactory::for('coinbase');
    $raw = (string) json_encode(['event' => ['id' => 'cc-1', 'type' => 'charge:confirmed',
        'data' => ['id' => 'charge-1', 'metadata' => ['client_ref' => T], 'pricing' => ['local' => ['amount' => '25.00', 'currency' => 'USD']]]]]);
    $r = new Request($raw, ['X-CC-Webhook-Signature' => hash_hmac('sha256', $raw, 'ccSecret')]);
    check($v->signatureValid($r, CRED['coinbase']), 'coinbase: HMAC-SHA256 valid');
    check(!$v->signatureValid(new Request($raw, ['X-CC-Webhook-Signature' => 'bad']), CRED['coinbase']), 'coinbase: invalid rejected');
    check($v->isSuccessful($r), 'coinbase: charge:confirmed accepted');
    check(!$v->isSuccessful(jsonReq(['event' => ['type' => 'charge:created']])), 'coinbase: charge:created rejected');

    // ---- NowPayments (sorted JSON exception) ----
    $v = VerifierFactory::for('nowpayments');
    $p = ['payment_id' => 9001, 'payment_status' => 'finished', 'order_id' => T, 'price_amount' => '25.00', 'price_currency' => 'USD'];
    $raw = (string) json_encode($p);
    $r = new Request($raw, ['x-nowpayments-sig' => hash_hmac('sha512', sortedJson($p), 'npSecret')]);
    check($v->signatureValid($r, CRED['nowpayments']), 'nowpayments: sorted-JSON HMAC valid (M4)');
    check(!$v->signatureValid(new Request($raw, ['x-nowpayments-sig' => 'bogus']), CRED['nowpayments']), 'nowpayments: invalid rejected');
    check($v->isSuccessful($r), 'nowpayments: finished accepted');
    check(!$v->isSuccessful(jsonReq(['payment_status' => 'sending'])), 'nowpayments: sending rejected');

    // ---- CinetPay (N4: server-side check API) ----
    $v = VerifierFactory::for('cinetpay');
    $r = jsonReq(['type' => 'PAYMENT', 'data' => ['token' => 'cp-token-1', 'amount' => '25.00', 'currency' => 'XOF', 'custom_field' => T]]);
    Http::queue(['code' => '00', 'data' => ['status' => 'ACCEPTED']]);
    check($v->signatureValid($r, CRED['cinetpay']), 'cinetpay: check API ACCEPTED (N4)');
    Http::queue(['code' => '666', 'data' => ['status' => 'REFUSED']]);
    check(!$v->signatureValid($r, CRED['cinetpay']), 'cinetpay: check API REFUSED rejected (N4)');

    // ---- iKeePay / GeniusPay ----
    foreach (['ikeepay' => 'ikSecret', 'geniuspay' => 'gpSecret'] as $gw => $sec) {
        $v = VerifierFactory::for($gw);
        $raw = (string) json_encode(['transaction_id' => $gw . '-1', 'order_id' => T, 'amount' => '25.00', 'currency' => 'USD', 'status' => 'success', 'created_at' => time()]);
        $r = new Request($raw, ['X-Signature' => hash_hmac('sha256', $raw, $sec)]);
        check($v->signatureValid($r, CRED[$gw]), "{$gw}: HMAC-SHA256 valid");
        check(!$v->signatureValid(new Request($raw, ['X-Signature' => 'nope']), CRED[$gw]), "{$gw}: invalid rejected");
        check($v->isSuccessful($r), "{$gw}: success status accepted");
        check(!$v->isSuccessful(jsonReq(['status' => 'failed'])), "{$gw}: failed status rejected");
    }

    // ---- Skrill (documented legacy md5sig) ----
    $v = VerifierFactory::for('skrill');
    $f = ['merchant_id' => '12345', 'transaction_id' => 'tr-1', 'mb_transaction_id' => 'mb-1',
        'amount' => '25.00', 'amount2' => '25.00', 'currency' => 'USD', 'status' => '2',
        'user_id' => T, 'transaction_date' => now_iso()];
    $f['md5sig'] = strtoupper(md5(implode(':', [$f['merchant_id'], $f['transaction_id'], $f['mb_transaction_id'],
        $f['amount'], $f['amount2'], $f['currency'], $f['status']]) . ':skWord'));
    $r = formReq($f);
    check($v->signatureValid($r, CRED['skrill']), 'skrill: md5sig valid (documented legacy)');
    $bad = $f;
    $bad['md5sig'] = 'DEADBEEFDEADBEEFDEADBEEFDEADBEEF';
    check(!$v->signatureValid(formReq($bad), CRED['skrill']), 'skrill: invalid md5sig rejected');
    [$ref, $amt, $cur] = $v->extractDeposit($r);
    check($ref === T && $amt === 2500, 'skrill: extractDeposit');

    // ---- Perfect Money (N10: server-side batch confirmation) ----
    $v = VerifierFactory::for('perfectmoney');
    $r = formReq(['PAYMENT_BATCH_NUM' => 'pm-batch-1', 'PAYMENT_ID' => T, 'PAYMENT_AMOUNT' => '25.00', 'PAYMENT_UNITS' => 'USD', 'TIMESTAMPGMT' => (string) time()]);
    Http::queue([], '<history><batch>pm-batch-1</batch></history>');
    check($v->signatureValid($r, CRED['perfectmoney']), 'perfectmoney: batch confirmed server-side (N10)');
    Http::queue([], '<history></history>');
    check(!$v->signatureValid($r, CRED['perfectmoney']), 'perfectmoney: unknown batch rejected');
    [$ref, $amt, $cur] = $v->extractDeposit($r);
    check($ref === T && $amt === 2500, 'perfectmoney: extractDeposit');

    // ---- Flutterwave ----
    $v = VerifierFactory::for('flutterwave');
    $r = jsonReq(['event' => 'charge.completed', 'data' => ['id' => 777, 'tx_ref' => T, 'amount' => '25.00', 'currency' => 'NGN', 'status' => 'successful', 'created_at' => now_iso()]],
        ['verif-hash' => hash('sha256', 'fwHash')]);
    check($v->signatureValid($r, CRED['flutterwave']), 'flutterwave: verif-hash valid');
    check(!$v->signatureValid(jsonReq([], ['verif-hash' => 'wrong']), CRED['flutterwave']), 'flutterwave: invalid hash rejected');
    check($v->isSuccessful($r), 'flutterwave: charge.completed successful');
    check(!$v->isSuccessful(jsonReq(['event' => 'charge.completed', 'data' => ['status' => 'failed']])), 'flutterwave: failed status rejected');

    // ---- Paystack ----
    $v = VerifierFactory::for('paystack');
    $raw = (string) json_encode(['event' => 'charge.success', 'data' => ['id' => 555, 'reference' => T, 'amount' => 2500, 'currency' => 'NGN', 'paid_at' => now_iso()]]);
    $r = new Request($raw, ['x-paystack-signature' => hash_hmac('sha512', $raw, 'pkSecret')]);
    check($v->signatureValid($r, CRED['paystack']), 'paystack: HMAC-SHA512 valid');
    check(!$v->signatureValid(new Request($raw, ['x-paystack-signature' => 'zzz']), CRED['paystack']), 'paystack: invalid rejected');
    [$ref, $amt, $cur] = $v->extractDeposit($r);
    check($ref === T && $amt === 2500, 'paystack: extractDeposit (minor units)');

    // ---- M-Pesa Daraja ----
    $v = VerifierFactory::for('mpesa_daraja');
    $r = jsonReq(['Body' => ['stkCallback' => ['CheckoutRequestID' => 'ws_CO_1', 'ResultCode' => 0,
        'CallbackMetadata' => ['Item' => [['Name' => 'Amount', 'Value' => 25], ['Name' => 'PhoneNumber', 'Value' => T]]]]]],
        ['Authorization' => 'Basic ' . base64_encode('darajaToken:')]);
    check($v->signatureValid($r, CRED['mpesa_daraja']), 'mpesa_daraja: Basic token valid');
    check(!$v->signatureValid($r, ['callback_token' => 'wrong']), 'mpesa_daraja: wrong token rejected');
    check(!$v->signatureValid(jsonReq(['Body' => ['stkCallback' => ['ResultCode' => 0]]], ['Authorization' => 'Basic ' . base64_encode('other:')]), CRED['mpesa_daraja']), 'mpesa_daraja: foreign token rejected');
    check($v->isSuccessful($r), 'mpesa_daraja: ResultCode 0');
    check(!$v->isSuccessful(jsonReq(['Body' => ['stkCallback' => ['ResultCode' => 1032]]])), 'mpesa_daraja: non-zero ResultCode rejected');
    check($v->extractEventId($r) === 'ws_CO_1', 'mpesa_daraja: extractEventId');
    [$ref, $amt, $cur] = $v->extractDeposit($r);
    check($ref === T && $amt === 2500 && $cur === 'KES', 'mpesa_daraja: extractDeposit');

    // ---- Generic HMAC (scheme-driven, N10 on unknown) ----
    $v = VerifierFactory::for('generic_hmac');
    $raw = (string) json_encode(['event_id' => 'gen-1', 'order_id' => T, 'amount' => '25.00', 'currency' => 'USD', 'timestamp' => time()]);
    $r = new Request($raw, ['X-Signature' => hash_hmac('sha256', $raw, 'genSecret')]);
    check($v->signatureValid($r, CRED['generic_hmac']), 'generic_hmac: hmac_sha256_hex valid');
    $c64 = CRED['generic_hmac'];
    $c64['signature_scheme'] = 'hmac_sha256_base64';
    check($v->signatureValid(new Request($raw, ['X-Signature' => base64_encode(hash_hmac('sha256', $raw, 'genSecret', true))]), $c64), 'generic_hmac: hmac_sha256_base64 valid');
    $cUnknown = CRED['generic_hmac'];
    $cUnknown['signature_scheme'] = 'weird_scheme';
    check(!$v->signatureValid($r, $cUnknown), 'generic_hmac: unknown scheme always rejected (N10)');
    check(!$v->signatureValid(new Request($raw, ['X-Signature' => 'nope']), CRED['generic_hmac']), 'generic_hmac: invalid rejected');

    // ---- BTCPay Server (M4 + N4 Greenfield re-fetch, fail closed) ----
    $v = VerifierFactory::for('btcpay');
    $raw = (string) json_encode(['type' => 'InvoiceSettled', 'timestamp' => time(), 'storeId' => 'st1', 'invoiceId' => 'inv-1', 'metadata' => ['orderId' => T]]);
    $r = new Request($raw, ['BTCPay-Sig' => 'sha256=' . hash_hmac('sha256', $raw, 'btSecret')]);
    check($v->signatureValid($r, CRED['btcpay']), 'btcpay: sha256= HMAC valid');
    check(!$v->signatureValid(new Request($raw, ['BTCPay-Sig' => 'sha256=bad']), CRED['btcpay']), 'btcpay: invalid rejected');
    check($v->isSuccessful($r), 'btcpay: InvoiceSettled only');
    check(!$v->isSuccessful(jsonReq(['type' => 'InvoiceReceivedPayment'])), 'btcpay: non-settled event rejected');
    check($v->extractDeposit($r) === ['', 0, 'USD'], 'btcpay: no credentials -> fail closed (N10)');
    Http::queue(['status' => 'Settled', 'amount' => '25.00', 'currency' => 'USD', 'metadata' => ['orderId' => T]]);
    $v->using(CRED['btcpay']);
    [$ref, $amt, $cur] = $v->extractDeposit($r);
    check($ref === T && $amt === 2500 && $cur === 'USD', 'btcpay: Greenfield re-fetch deposit (N4)');
    Http::queue(['status' => 'Expired']);
    $v2 = VerifierFactory::for('btcpay')->using(CRED['btcpay']);
    check($v2->extractDeposit($r) === ['', 0, 'USD'], 'btcpay: non-Settled invoice -> fail closed');

    // ---- BitPay (whitespace-stripped body) ----
    $v = VerifierFactory::for('bitpay');
    $raw = (string) json_encode(['id' => 'bitpay-inv-1', 'price' => '25.00', 'currency' => 'USD', 'status' => 'confirmed', 'orderID' => T, 'posData' => T]);
    $r = new Request($raw, ['x-signature' => base64_encode(hash_hmac('sha256', (string) preg_replace('/\s+/', '', $raw), 'bpToken', true))]);
    check($v->signatureValid($r, CRED['bitpay']), 'bitpay: stripped-body HMAC valid');
    check(!$v->signatureValid(new Request($raw, ['x-signature' => 'bm9wZQ==']), CRED['bitpay']), 'bitpay: invalid rejected');
    check($v->isSuccessful($r), 'bitpay: confirmed accepted');
    check(!$v->isSuccessful(jsonReq(['status' => 'paid'])), 'bitpay: paid alone rejected (waits for confirmation)');

    // ---- CoinGate (N4: order re-fetch, per-order token) ----
    $v = VerifierFactory::for('coingate');
    $r = formReq(['id' => 'cg-1', 'token' => 'cg-tok', 'status' => 'paid']);
    Http::queue(['id' => 'cg-1', 'status' => 'paid', 'price_amount' => '25.00', 'price_currency' => 'USD', 'order_id' => T]);
    check($v->signatureValid($r, CRED['coingate']), 'coingate: re-fetched order paid (N4)');
    Http::queue(['id' => 'cg-1', 'status' => 'canceled']);
    check(!$v->signatureValid($r, CRED['coingate']), 'coingate: re-fetched canceled rejected');
    check(!$v->signatureValid(formReq(['id' => 'cg-1', 'token' => 'WRONG', 'status' => 'paid']), CRED['coingate']), 'coingate: callback token mismatch rejected');
    Http::queue(['id' => 'cg-1', 'status' => 'paid', 'price_amount' => '25.00', 'price_currency' => 'USD', 'order_id' => T]);
    $v->using(CRED['coingate']);
    [$ref, $amt, $cur] = $v->extractDeposit($r);
    check($ref === T && $amt === 2500, 'coingate: extractDeposit via re-fetch');

    // ---- CoinPayments (canonical HMAC + M5 window) ----
    $v = VerifierFactory::for('coinpayments');
    $raw = (string) json_encode(['type' => 'InvoiceCompleted', 'invoiceId' => 'cp-inv-1', 'customId' => T, 'amount' => '25.00', 'currency' => 'USD']);
    $cpTs = gmdate('Y-m-d\TH:i:s');
    $canonical = "\u{FEFF}" . 'POST' . CRED['coinpayments']['webhook_url'] . 'cp-client-1' . $cpTs . $raw;
    $r = new Request($raw, ['X-CoinPayments-Client' => 'cp-client-1', 'X-CoinPayments-Timestamp' => $cpTs,
        'X-CoinPayments-Signature' => base64_encode(hash_hmac('sha256', $canonical, 'cpSecret', true))]);
    check($v->signatureValid($r, CRED['coinpayments']), 'coinpayments: canonical HMAC valid');
    check(!$v->signatureValid(new Request($raw, ['X-CoinPayments-Client' => 'cp-client-1', 'X-CoinPayments-Timestamp' => $cpTs, 'X-CoinPayments-Signature' => 'bad==']), CRED['coinpayments']), 'coinpayments: invalid rejected');
    check($v->isSuccessful($r), 'coinpayments: InvoiceCompleted accepted');
    check(!$v->isSuccessful(jsonReq(['type' => 'InvoiceCreated'])), 'coinpayments: InvoiceCreated rejected');
    check(!$v->isReplay($r), 'coinpayments: fresh timestamp not replay');
    $cpOld = gmdate('Y-m-d\TH:i:s', time() - 600);
    $oldCanonical = "\u{FEFF}" . 'POST' . CRED['coinpayments']['webhook_url'] . 'cp-client-1' . $cpOld . $raw;
    $rOld = new Request($raw, ['X-CoinPayments-Client' => 'cp-client-1', 'X-CoinPayments-Timestamp' => $cpOld,
        'X-CoinPayments-Signature' => base64_encode(hash_hmac('sha256', $oldCanonical, 'cpSecret', true))]);
    check($v->isReplay($rOld), 'coinpayments: stale timestamp flagged replay (M5)');

    // ---- Manual methods: never verified, never auto-credited ----
    $manual = new App\Payments\Verifiers\MobileMoneyManualVerifier();
    check($manual->signatureValid(jsonReq([]), []) === false, 'manual: signatureValid always false');
    check($manual->isSuccessful(jsonReq([])) === false, 'manual: isSuccessful always false');

    // ---- Factory ----
    foreach (array_keys(CRED) as $gw) {
        check(VerifierFactory::for($gw) instanceof AbstractWebhookVerifier, "factory: '{$gw}' resolves");
    }
    try {
        VerifierFactory::for('manual');
        check(false, 'factory: manual throws InvalidArgumentException');
    } catch (InvalidArgumentException) {
        check(true, 'factory: manual throws InvalidArgumentException');
    }
    check(count(VerifierFactory::supported()) === 19, 'factory: 19 supported gateways');

    echo "\n{$passed} passed, {$failures} failed\n";
    exit($failures === 0 ? 0 : 1);
}
