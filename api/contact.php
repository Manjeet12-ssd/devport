<?php
declare(strict_types=1);

$config = require __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';

apply_security_headers(true);

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    json_response(405, ['ok' => false, 'error' => 'Method not allowed.']);
}

if (!verify_same_origin($config)) {
    json_response(403, ['ok' => false, 'error' => 'Request origin is not allowed.']);
}

$rawBody = file_get_contents('php://input', false, null, 0, 16385);
if ($rawBody === false || strlen($rawBody) > 16384) {
    json_response(413, ['ok' => false, 'error' => 'Request payload is too large.']);
}

$data = json_decode($rawBody, true);
if (!is_array($data)) {
    json_response(400, ['ok' => false, 'error' => 'Invalid JSON payload.']);
}

$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($data['csrfToken'] ?? null);
if (!verify_csrf_token(is_string($csrfToken) ? $csrfToken : null)) {
    json_response(403, ['ok' => false, 'error' => 'Security token expired. Please refresh and try again.']);
}

// Honeypot check: bots often populate hidden "website" fields
$honeypot = trim((string) ($data['website'] ?? ''));
if ($honeypot !== '') {
    json_response(200, [
        'ok' => true,
        'message' => 'Thanks for reaching out! Your message has been received.',
    ]);
}

$name = sanitize_single_line((string) ($data['name'] ?? ''), 100);
$emailRaw = sanitize_single_line((string) ($data['email'] ?? ''), 150);
$projectType = sanitize_single_line((string) ($data['projectType'] ?? ''), 80);
$message = sanitize_multiline((string) ($data['message'] ?? ''), 3000);

$errors = [];
if (mb_strlen($name, 'UTF-8') < 2) {
    $errors['name'] = 'Please enter your name (at least 2 characters).';
}

if (!filter_var($emailRaw, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Please enter a valid email address.';
}

$allowedTypes = $config['allowed_project_types'] ?? [];
if (!in_array($projectType, $allowedTypes, true)) {
    $errors['projectType'] = 'Please choose a valid project focus.';
}

if (mb_strlen($message, 'UTF-8') < 10) {
    $errors['message'] = 'Please share at least 10 characters about your project.';
}

if ($errors !== []) {
    json_response(422, [
        'ok' => false,
        'error' => 'Please fix the highlighted form fields.',
        'errors' => $errors,
    ]);
}

$conn = null;
try {
    $conn = get_db($config);
    $frontendSettings = get_public_frontend_settings($conn, $config);
    if (empty($frontendSettings['contactEnabled'])) {
        $conn->close();
        json_response(403, [
            'ok' => false,
            'error' => 'The contact form is temporarily paused. Please reach out directly by email.',
        ]);
    }

    $runtimeBackend = get_runtime_backend_settings($conn, $config);
    $ipHash = get_client_ip_hash();

    $allowed = check_and_record_rate_limit(
        $conn,
        $ipHash,
        (int) ($runtimeBackend['rate_limit_max'] ?? 5),
        (int) ($runtimeBackend['rate_limit_window'] ?? 600)
    );

    if (!$allowed) {
        $conn->close();
        json_response(429, [
            'ok' => false,
            'error' => 'Too many submissions from your connection. Please wait a few minutes before trying again.',
        ]);
    }

    $userAgent = sanitize_single_line((string) ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown'), 200);
    $createdAt = gmdate('Y-m-d H:i:s');

    $stmt = $conn->prepare(
        'INSERT INTO `messages` (`name`, `email`, `project_type`, `message`, `ip_hash`, `user_agent`, `is_read`, `created_at`)
         VALUES (?, ?, ?, ?, ?, ?, 0, ?)'
    );
    $stmt->bind_param(
        'sssssss',
        $name,
        $emailRaw,
        $projectType,
        $message,
        $ipHash,
        $userAgent,
        $createdAt
    );
    $stmt->execute();

    $messageId = (int) $conn->insert_id;
    $stmt->close();
    $conn->close();
    $conn = null;

    $mailSent = null;
    if (!empty($runtimeBackend['enable_mail']) && filter_var($runtimeBackend['admin_email'] ?? '', FILTER_VALIDATE_EMAIL)) {
        $safeSubject = 'DevPort Inquiry: ' . str_replace(["\r", "\n"], '', $projectType);
        $safeReplyTo = str_replace(["\r", "\n"], '', $emailRaw);
        $safeFrom = str_replace(["\r", "\n"], '', (string) ($runtimeBackend['mail_from'] ?? 'no-reply@devport.dev'));
        $body = "New contact form submission (#{$messageId})\n\n"
            . "Name: {$name}\n"
            . "Email: {$emailRaw}\n"
            . "Project Focus: {$projectType}\n"
            . "Submitted: {$createdAt} UTC\n\n"
            . "Message:\n{$message}\n";

        $headers = "From: DevPort <{$safeFrom}>\r\n"
            . "Reply-To: {$safeReplyTo}\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n";

        $mailSent = @mail((string) $runtimeBackend['admin_email'], $safeSubject, $body, $headers);
    }

    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    $replyMessage = 'Message saved to MySQL! Thanks for reaching out — I will get back to you soon.';
    if ($mailSent === false) {
        $replyMessage = 'Message saved to MySQL, but PHP mail() could not dispatch the email.';
    }

    json_response(201, [
        'ok' => true,
        'id' => $messageId,
        'mailSent' => $mailSent,
        'csrfToken' => $_SESSION['csrf_token'],
        'message' => $replyMessage,
    ]);
} catch (Throwable $e) {
    if ($conn instanceof mysqli) {
        @$conn->close();
    }
    json_response(500, [
        'ok' => false,
        'error' => 'Unable to process your message right now. Please ensure MySQL is running in XAMPP.',
    ]);
}
