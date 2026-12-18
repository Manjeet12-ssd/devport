<?php
declare(strict_types=1);

$config = require __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';

apply_security_headers(true);
// Override no-store so browsers revalidate via ETag and reuse cached JSON when unchanged
header('Cache-Control: no-cache, must-revalidate');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    json_response(405, ['ok' => false, 'error' => 'Method not allowed.']);
}

try {
    $conn = get_db($config);
    $settings = get_public_frontend_settings($conn, $config);
    $skills = get_public_skills($conn);
    $projects = get_public_projects($conn);
    $conn->close();

    $payload = [
        'ok' => true,
        'settings' => $settings,
        'skills' => $skills,
        'projects' => $projects,
    ];

    $encoded = (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $etag = '"' . md5($encoded) . '"';
    header('ETag: ' . $etag);

    $clientEtag = trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? ''));
    if ($clientEtag === $etag) {
        http_response_code(304);
        exit;
    }

    http_response_code(200);
    echo $encoded;
    exit;
} catch (Throwable $e) {
    json_response(200, [
        'ok' => true,
        'settings' => get_default_frontend_settings($config),
        'fallback' => true,
    ]);
}
