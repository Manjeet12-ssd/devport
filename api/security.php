<?php
declare(strict_types=1);

function apply_security_headers(bool $isJson = true): void
{
    ini_set('display_errors', '0');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

    if ($isJson) {
        header('Content-Type: application/json; charset=utf-8');
    } else {
        header('Content-Type: text/html; charset=utf-8');
        header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; img-src 'self' data:; form-action 'self'; frame-ancestors 'none';");
    }
}

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_name('DEVPORT_SID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

function get_csrf_token(): string
{
    start_secure_session();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token(?string $token): bool
{
    start_secure_session();
    if (empty($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function verify_same_origin(array $config): bool
{
    $serverHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $serverHostOnly = explode(':', $serverHost)[0];
    $allowedHosts = array_map('strtolower', $config['allowed_hosts'] ?? []);
    if ($serverHostOnly !== '') {
        $allowedHosts[] = $serverHostOnly;
    }

    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin !== '') {
        $originHost = strtolower((string) parse_url($origin, PHP_URL_HOST));
        return $originHost !== '' && in_array($originHost, $allowedHosts, true);
    }

    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    if ($referer !== '') {
        $refHost = strtolower((string) parse_url($referer, PHP_URL_HOST));
        return $refHost !== '' && in_array($refHost, $allowedHosts, true);
    }

    return true;
}

function get_client_ip_hash(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    return hash('sha256', $ip . '|' . php_uname('n'));
}

function check_and_record_rate_limit(mysqli $conn, string $ipHash, int $maxRequests, int $windowSeconds): bool
{
    $now = time();
    $cutoff = $now - $windowSeconds;

    $cleanup = $conn->prepare('DELETE FROM `rate_limits` WHERE `created_at` < ?');
    $cleanup->bind_param('i', $cutoff);
    $cleanup->execute();
    $cleanup->close();

    $countStmt = $conn->prepare(
        'SELECT COUNT(*) FROM `rate_limits` WHERE `ip_hash` = ? AND `created_at` >= ?'
    );
    $countStmt->bind_param('si', $ipHash, $cutoff);
    $countStmt->execute();
    $countStmt->bind_result($count);
    $countStmt->fetch();
    $countStmt->close();

    if ((int) $count >= $maxRequests) {
        return false;
    }

    $insert = $conn->prepare('INSERT INTO `rate_limits` (`ip_hash`, `created_at`) VALUES (?, ?)');
    $insert->bind_param('si', $ipHash, $now);
    $insert->execute();
    $insert->close();

    return true;
}

function sanitize_single_line(string $value, int $maxLength): string
{
    $cleaned = str_replace(["\0", "\r", "\n"], ' ', trim($value));
    $cleaned = preg_replace('/[\x00-\x1F\x7F]/u', '', $cleaned) ?? '';
    return mb_substr($cleaned, 0, $maxLength, 'UTF-8');
}

function sanitize_multiline(string $value, int $maxLength): string
{
    $cleaned = str_replace("\0", '', trim($value));
    $cleaned = str_replace(["\r\n", "\r"], "\n", $cleaned);
    $cleaned = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $cleaned) ?? '';
    return mb_substr($cleaned, 0, $maxLength, 'UTF-8');
}

function json_response(int $statusCode, array $payload): never
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function escape_html(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function sanitize_http_url(string $url, string $fallback = ''): string
{
    $trimmed = trim($url);
    if ($trimmed === '' || !filter_var($trimmed, FILTER_VALIDATE_URL)) {
        return $fallback;
    }
    $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));
    if ($scheme !== 'http' && $scheme !== 'https') {
        return $fallback;
    }
    return mb_substr($trimmed, 0, 255, 'UTF-8');
}

function sanitize_csv_cell(string $value): string
{
    if ($value !== '' && preg_match('/^[=+\-@\t\r]/', $value) === 1) {
        return "'" . $value;
    }
    return $value;
}
