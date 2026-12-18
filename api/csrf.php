<?php
declare(strict_types=1);

require_once __DIR__ . '/security.php';

apply_security_headers(true);

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    json_response(405, ['ok' => false, 'error' => 'Method not allowed.']);
}

$token = get_csrf_token();
json_response(200, ['ok' => true, 'csrfToken' => $token]);
