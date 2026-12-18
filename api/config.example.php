<?php
declare(strict_types=1);

/**
 * DevPort Contact Backend Configuration Template (MySQLi)
 *
 * Copy this file to `api/config.php` and update the values below.
 * Generate a strong admin password hash with:
 *   php -r "echo password_hash('YourStrongPassword', PASSWORD_DEFAULT);"
 */
return [
    // Replace with your generated password_hash() output
    'admin_password_hash' => 'REPLACE_WITH_PASSWORD_HASH',

    // MySQL / MariaDB connection settings
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'username' => 'root',
        'password' => '',
        'database' => 'devport_db',
        'charset' => 'utf8mb4',
    ],

    // Rate limiting: max submissions per IP within the time window (seconds)
    'rate_limit_max' => 5,
    'rate_limit_window' => 600,

    // Allowed project focus values (must match frontend options)
    'allowed_project_types' => [
        'Full-Stack Web Application',
        'Frontend UI (React / Vue / JS)',
        'Backend & API (PHP / Laravel / Node.js)',
        'Database Design (MySQL / PostgreSQL)',
        'Maintenance & Bug Fixes',
    ],

    // Optional email notification via PHP mail() (requires SMTP setup in php.ini)
    'enable_mail' => false,
    'admin_email' => 'you@example.com',
    'mail_from' => 'noreply@example.com',

    // Allowed origins for cross-origin protection (empty allows same-host requests)
    'allowed_hosts' => [
        'localhost',
        '127.0.0.1',
    ],
];
