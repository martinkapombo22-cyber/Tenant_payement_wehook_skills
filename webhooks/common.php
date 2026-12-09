<?php
// webhooks/common.php — shared webhook pipeline (framework-free PHP 8.2+, PDO).
// Contract implemented: M1 tenant isolation, M4 raw-body HMAC, M5 anti-replay,
// M6 idempotency, M7 transactional locked credit, M8 silent 204, N3 sanitized payloads.

declare(strict_types=1);

const WEBHOOK_MAX_AGE_SECONDS = 300; // M5
const WEBHOOK_MAX_BODY_BYTES = 65536; // hardening: reject oversized webhook bodies

// Hardening (production only; skipped under WEBHOOK_TESTING): never display errors,
// a stack trace must never reach the caller (M8/N9).
if (!defined('WEBHOOK_TESTING')) {
    ini_set('display_errors', '0');
    error_reporting(E_ALL);
}

if (!function_exists('db')) {
    /** Lazily opens the application database. Configure via env:
     *  WEBHOOK_DB_DSN  e.g. "pgsql:host=localhost;port=5432;dbname=app"
     *  WEBHOOK_DB_USER / WEBHOOK_DB_PASS */
    function db(): PDO {
        static $pdo = null;
        if ($pdo instanceof PDO) {
            return $pdo;
        }
        $dsn = getenv('WEBHOOK_DB_DSN');
        if ($dsn === false || $dsn === '') {
            throw new RuntimeException('WEBHOOK_DB_DSN env var required, e.g. "pgsql:host=localhost;port=5432;dbname=app"');
        }
        $pdo = new PDO($dsn, getenv('WEBHOOK_DB_USER') ?: null, getenv('WEBHOOK_DB_PASS') ?: null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        return $pdo;
    }
}

if (!function_exists('gateway_http_post')) {
    /** Server-to-server POST for gateways without a local HMAC (N4: CinetPay, PayPal, Perfect Money).
     *  Returns ['status' => int, 'body' => string]. Tests override this before including common.php. */
    function gateway_http_post(string $url, array $opts = []): array {
        $headers = $opts['headers'] ?? [];
        if (!empty($opts['basic'])) {
            $headers[] = 'Authorization: Basic ' . base64_encode((string) $opts['basic']);
        }
        $payload = '';
        if (isset($opts['json'])) {
            $payload = json_encode($opts['json']);
            $headers[] = 'Content-Type: application/json';
        } elseif (isset($opts['form'])) {
            $payload = http_build_query($opts['form']);
            $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
        ]);
        $body   = (string) curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        return ['status' => $status, 'body' => $body];
    }
}

if (!function_exists('gateway_http_get')) {
    /** Server-to-server GET for gateways verified by re-fetch (N4: BTCPay Greenfield, CoinGate).
     *  Returns ['status' => int, 'body' => string]. Tests override this before including common.php. */
    function gateway_http_get(string $url, array $opts = []): array {
        $headers = $opts['headers'] ?? [];
        if (!empty($opts['token'])) {
            $headers[] = 'Authorization: Token ' . (string) $opts['token'];
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
        ]);
        $body   = (string) curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        return ['status' => $status, 'body' => $body];
    }
}

/** Immutable webhook request wrapper: raw body + lowercased headers + form fields. */
final class WebhookRequest
{
    public function __construct(
        public readonly string $rawBody,
        public readonly array  $headers,   // lowercased header names
        public readonly string $host,      // tenant domain (M1)
        public readonly array  $post = [], // parsed form fields, when urlencoded
    ) {}

    public static function capture(): self
    {
        $raw     = file_get_contents('php://input') ?: '';
        $headers = [];
        foreach ($_SERVER as $k => $v) {
            if (str_starts_with((string) $k, 'HTTP_')) {
                $headers[strtolower(str_replace('_', '-', substr((string) $k, 5)))] = (string) $v;
            }
        }
        $post = [];
        $type = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
        if (str_contains($type, 'application/x-www-form-urlencoded')) {
            parse_str($raw, $post);
        }
        return new self($raw, $headers, (string) ($_SERVER['HTTP_HOST'] ?? ''), $post);
    }

    public function header(string $name): string
    {
        return (string) ($this->headers[strtolower($name)] ?? '');
    }

    public function json(): array
    {
        $data = json_decode($this->rawBody, true);
        return is_array($data) ? $data : [];
    }

    public function field(string $name, mixed $default = null): mixed
    {
        return $this->post[$name] ?? $default;
    }
}

function deep_ksort(array $data): array
{
    ksort($data, SORT_STRING);
    foreach ($data as $k => $v) {
        if (is_array($v)) {
            $data[$k] = deep_ksort($v);
        }
    }
    return $data;
}

/** Canonical sorted-JSON string (documented exception: NowPayments signs sorted JSON). */
function sorted_json_string(array $data): string
{
    // Matches JSON.stringify: no escaped slashes, no escaped unicode (NowPayments scheme)
    return (string) json_encode(deep_ksort($data), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}

function resolve_tenant(PDO $db, string $host): ?array
{
    $st = $db->prepare('SELECT * FROM tenants WHERE domain = ?');
    $st->execute([$host]);
    $row = $st->fetch();
    return $row ?: null;
}

function resolve_method(PDO $db, string $tenantId, string $gateway): ?array
{
    $st = $db->prepare('SELECT * FROM tenant_payment_methods WHERE tenant_id = ? AND gateway = ? AND is_active = 1');
    $st->execute([$tenantId, $gateway]);
    $row = $st->fetch();
    if (!$row) {
        return null;
    }
    $row['credentials'] = json_decode((string) ($row['credentials'] ?? '{}'), true) ?: [];
    return $row;
}

/** Hardening: oversize bodies are rejected before any parsing (DoS guard). */
function request_rejected(WebhookRequest $req): ?string
{
    if (strlen($req->rawBody) > WEBHOOK_MAX_BODY_BYTES) {
        return 'body_too_large';
    }
    return null;
}

/**
 * Hardening against Host-header spoofing (M1). Optional whitelist via env:
 * WEBHOOK_TRUSTED_HOSTS="tenant1.example,tenant2.example"
 * When unset, any domain that resolves to a tenant is accepted — the reverse
 * proxy must then be the authoritative source of the Host header.
 */
function host_allowed(string $host): bool
{
    $list = getenv('WEBHOOK_TRUSTED_HOSTS');
    if ($list === false || trim($list) === '') {
        return true;
    }
    $allowed = array_map('trim', explode(',', strtolower($list)));
    return in_array(strtolower($host), $allowed, true);
}

/** M1: tenant resolution by domain, then the tenant's own method row. */
function bootstrap(PDO $db, WebhookRequest $req, string $gateway): array
{
    if (!host_allowed($req->host)) { // hardening: Host-header spoofing guard
        return [null, null];
    }
    $tenant = resolve_tenant($db, $req->host);
    if ($tenant === null) {
        return [null, null];
    }
    $method = resolve_method($db, (string) $tenant['id'], $gateway);
    if ($method === null) {
        return [null, null];
    }
    return [$tenant, $method];
}

/** N3: strip anything that could carry a signature/secret before storage. */
function sanitize_payload(array $payload): array
{
    foreach (['sign', 'signature', 'hash', 'secret', 'md5sig', 'x_signature', 'token'] as $k) {
        unset($payload[$k]);
    }
    return $payload;
}


/**
 * M10: zero-downtime secret rotation. Returns the active secrets plus any
 * '<key>_previous' fallback kept during a rotation, in verification order.
 * Tenants rotate by pasting the new key into the active field and moving the
 * old one to '<key>_previous' (e.g. 'api_secret_previous'); once gateways
 * deliver only with the new key, the previous entry is removed.
 * Empty values are skipped so the fallback never weakens the check.
 *
 * @return list<string>
 */
function secret_candidates(array $credentials, string ...$keys): array
{
    $out = [];
    foreach ($keys as $key) {
        $active = (string) ($credentials[$key] ?? '');
        if ($active !== '') {
            $out[] = $active;
        }
        $previous = (string) ($credentials[$key . '_previous'] ?? '');
        if ($previous !== '') {
            $out[] = $previous;
        }
    }
    return $out;
}

function record_event(PDO $db, array $tenant, array $method, string $eventId, string $status, array $payload = []): void
{
    try {
        $st = $db->prepare(
            'INSERT INTO payment_webhook_events (id, tenant_id, payment_method_id, provider_event_id, status, payload, processed_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        // M6: the unique (tenant_id, provider_event_id) slot belongs to 'processed' rows ONLY.
        // Failure audits get a distinct id so a later legitimate delivery of the same
        // event can still be credited instead of being swallowed as a duplicate.
        $eid = $eventId !== '' ? $eventId : bin2hex(random_bytes(8));
        if ($status !== 'processed') {
            $eid .= '#' . $status . '-' . bin2hex(random_bytes(4));
        }
        $st->execute([
            bin2hex(random_bytes(16)),
            (string) $tenant['id'],
            (string) $method['id'],
            $eid,
            $status,
            (string) json_encode(sanitize_payload($payload)),
            gmdate('Y-m-d H:i:s'),
        ]);
    } catch (PDOException) {
        // audit row for an already-recorded failure signature: ignore
    }
}

/** Full deposit pipeline. Returns 'credited' | 'duplicate' | 'replay' | 'rejected'. */
function process_deposit(PDO $db, array $tenant, array $method, string $eventId, ?int $eventTs,
                         string $clientRef, int $amountMinor, string $currency, array $payload): string
{
    // M5: anti-replay
    if ($eventTs !== null && abs(time() - $eventTs) > WEBHOOK_MAX_AGE_SECONDS) {
        record_event($db, $tenant, $method, $eventId, 'replay', $payload);
        return 'replay';
    }
    if ($eventId === '' || $clientRef === '' || $amountMinor <= 0) {
        record_event($db, $tenant, $method, $eventId, 'rejected', $payload);
        return 'rejected';
    }

    // amount limits (per-method commercial rule)
    $min = $method['min_amount'] !== null ? (int) round(((float) $method['min_amount']) * 100) : 0;
    $max = $method['max_amount'] !== null ? (int) round(((float) $method['max_amount']) * 100) : 0;
    if (($min > 0 && $amountMinor < $min) || ($max > 0 && $amountMinor > $max)) {
        record_event($db, $tenant, $method, $eventId, 'amount_rejected', $payload);
        return 'rejected';
    }

    try {
        $db->beginTransaction();

        $lock = $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql' ? ' FOR UPDATE' : '';
        $st = $db->prepare('SELECT * FROM wallets WHERE tenant_id = ? AND client_ref = ?' . $lock);
        $st->execute([(string) $tenant['id'], $clientRef]);
        $wallet = $st->fetch();
        if (!$wallet) {
            $db->rollBack();
            record_event($db, $tenant, $method, $eventId, 'client_not_found', $payload);
            return 'rejected';
        }

        try {
            $ins = $db->prepare(
                'INSERT INTO payment_webhook_events (id, tenant_id, payment_method_id, provider_event_id, status, payload, processed_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([
                bin2hex(random_bytes(16)),
                (string) $tenant['id'],
                (string) $method['id'],
                $eventId,
                'processed',
                (string) json_encode(sanitize_payload($payload)),
                gmdate('Y-m-d H:i:s'),
            ]);
        } catch (PDOException) {
            // M6: unique (tenant_id, provider_event_id) violated -> already processed
            $db->rollBack();
            return 'duplicate';
        }

        $bonus    = (int) round($amountMinor * (((float) $method['bonus_percent']) / 100)); // M9
        $credited = $amountMinor + $bonus;

        $db->prepare(
            'INSERT INTO wallet_transactions (id, tenant_id, wallet_id, payment_method_id, gross_minor, bonus_minor, credited_minor, currency)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            bin2hex(random_bytes(16)),
            (string) $tenant['id'],
            (string) $wallet['id'],
            (string) $method['id'],
            $amountMinor,
            $bonus,
            $credited,
            $currency,
        ]);

        $db->prepare('UPDATE wallets SET balance_minor = balance_minor + ? WHERE id = ?')
            ->execute([$credited, (string) $wallet['id']]);

        $db->commit();
        return 'credited';
    } catch (PDOException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }
}

/** M8: always answer 200/204 with no informative body. */
function respond(int $code): void
{
    if (!defined('WEBHOOK_TESTING')) {
        header('X-Content-Type-Options: nosniff'); // hardening
        http_response_code($code);
        exit;
    }
    throw new LogicException('respond() must not be called in test mode');
}
