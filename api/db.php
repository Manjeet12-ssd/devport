<?php
declare(strict_types=1);

/**
 * Returns a hardened MySQLi connection, initializes tables, and seeds defaults if empty.
 */
function get_db(array $config): mysqli
{
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $db = $config['db'] ?? [];
    $host = (string) ($db['host'] ?? '127.0.0.1');
    $port = (int) ($db['port'] ?? 3306);
    $username = (string) ($db['username'] ?? 'root');
    $password = (string) ($db['password'] ?? '');
    $charset = (string) ($db['charset'] ?? 'utf8mb4');
    $rawDatabase = (string) ($db['database'] ?? 'devport_db');

    $database = preg_replace('/[^a-zA-Z0-9_]/', '', $rawDatabase);
    if ($database === '' || $database === null) {
        throw new RuntimeException('Invalid database name configured.');
    }

    $conn = new mysqli($host, $username, $password, '', $port);
    $conn->set_charset($charset);

    $conn->query(
        "CREATE DATABASE IF NOT EXISTS `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
    );
    $conn->select_db($database);

    $conn->query(
        'CREATE TABLE IF NOT EXISTS `messages` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `name` VARCHAR(100) NOT NULL,
            `email` VARCHAR(150) NOT NULL,
            `project_type` VARCHAR(80) NOT NULL,
            `message` TEXT NOT NULL,
            `ip_hash` CHAR(64) NOT NULL,
            `user_agent` VARCHAR(200) NOT NULL,
            `is_read` TINYINT(1) NOT NULL DEFAULT 0,
            `created_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            INDEX `idx_messages_created_at` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $conn->query(
        'CREATE TABLE IF NOT EXISTS `rate_limits` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `ip_hash` CHAR(64) NOT NULL,
            `created_at` INT UNSIGNED NOT NULL,
            PRIMARY KEY (`id`),
            INDEX `idx_rate_ip_time` (`ip_hash`, `created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $conn->query(
        'CREATE TABLE IF NOT EXISTS `site_settings` (
            `setting_key` VARCHAR(64) NOT NULL,
            `setting_value` TEXT NOT NULL,
            `updated_at` DATETIME NOT NULL,
            PRIMARY KEY (`setting_key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $conn->query(
        'CREATE TABLE IF NOT EXISTS `skills` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `name` VARCHAR(60) NOT NULL,
            `category` VARCHAR(32) NOT NULL,
            `level` VARCHAR(32) NOT NULL,
            `summary` VARCHAR(255) NOT NULL,
            `color` VARCHAR(20) NOT NULL DEFAULT \'#818cf8\',
            `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
            `updated_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            INDEX `idx_skills_sort` (`sort_order`, `id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $conn->query(
        'CREATE TABLE IF NOT EXISTS `projects` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `slug` VARCHAR(80) NOT NULL,
            `title` VARCHAR(120) NOT NULL,
            `category` VARCHAR(40) NOT NULL,
            `image` VARCHAR(255) NOT NULL,
            `image_alt` VARCHAR(200) NOT NULL,
            `description` TEXT NOT NULL,
            `architecture` TEXT NOT NULL,
            `stack_json` TEXT NOT NULL,
            `highlights_json` TEXT NOT NULL,
            `repo_url` VARCHAR(255) NOT NULL,
            `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
            `updated_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_projects_slug` (`slug`),
            INDEX `idx_projects_sort` (`sort_order`, `id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    seed_initial_database_data($conn, $config);

    return $conn;
}

function get_default_frontend_settings(array $config): array
{
    return [
        'brand' => 'DevPort',
        'name' => 'Manjeet Singh',
        'role' => 'Full-Stack Web Developer',
        'tagline' => 'Building reliable, responsive web applications across modern JavaScript frameworks, PHP/Laravel backends, and relational databases.',
        'location' => 'India · Available for Remote & Freelance',
        'availability' => 'Open to full-time roles & freelance projects',
        'yearsExperience' => '3+',
        'projectsDelivered' => '20+',
        'email' => (string) ($config['admin_email'] ?? 'manjeetsingh2632@gmail.com'),
        'github' => 'https://github.com/Manjeet12-ssd',
        'linkedin' => 'https://www.linkedin.com/in/manjeet-singh-3590471ba/',
        'defaultTheme' => 'dark',
        'showParticles' => true,
        'showHeroStats' => true,
        'contactEnabled' => true,
    ];
}

function get_default_skills(): array
{
    return [
        ['HTML5', 'frontend', 'Core', 'Semantic markup, accessibility, and SEO-friendly document structure.', '#e34f26'],
        ['CSS3', 'frontend', 'Core', 'Responsive Flexbox/Grid layouts, animations, and custom design systems.', '#264de4'],
        ['JavaScript', 'frontend', 'Core', 'Modern ES6+, async/await, DOM manipulation, and modular client logic.', '#f7df1e'],
        ['React', 'frontend', 'Primary', 'Reusable components, hooks, state management, and fast SPA interfaces.', '#61dafb'],
        ['Vue.js', 'frontend', 'Proficient', 'Reactive components, directives, and clean progressive web interfaces.', '#42b883'],
        ['jQuery', 'frontend', 'Proficient', 'Rapid DOM scripting, event handling, and maintaining legacy web UIs.', '#0769ad'],
        ['AJAX', 'frontend', 'Core', 'Asynchronous data fetching, live form submissions, and partial updates.', '#38bdf8'],
        ['PHP', 'backend', 'Core', 'Server-side scripting, OOP architecture, sessions, and form processing.', '#777bb4'],
        ['Laravel', 'backend', 'Primary', 'MVC apps, Eloquent ORM, Blade templates, auth, and RESTful APIs.', '#ff2d20'],
        ['Node.js', 'backend', 'Primary', 'Non-blocking JavaScript runtime for scalable backend services.', '#339933'],
        ['Express.js', 'backend', 'Primary', 'Lightweight REST APIs, middleware pipelines, and route architecture.', '#94a3b8'],
        ['MySQL', 'database', 'Core', 'Relational schema design, joins, indexing, and query optimization.', '#4479a1'],
        ['PostgreSQL', 'database', 'Proficient', 'Advanced SQL queries, constraints, transactions, and data integrity.', '#336791'],
        ['Git & REST APIs', 'database', 'Workflow', 'Version control, JSON APIs, authentication, and deployment workflows.', '#f05032'],
    ];
}

function get_default_projects(): array
{
    return [
        [
            'slug' => 'clinic-portal',
            'title' => 'CareFlow Clinic Management',
            'category' => 'php-laravel',
            'image' => './images/project-careflow.jpg',
            'imageAlt' => 'CareFlow clinic appointment and patient queue dashboard preview',
            'description' => 'A full-featured appointment, patient record, and billing portal built with Laravel Blade, AJAX live search, and a normalized MySQL database.',
            'architecture' => 'Built on Laravel MVC with Blade server-rendered views, jQuery/AJAX live patient lookup, role-based middleware, and a normalized MySQL schema for appointments and billing.',
            'stack' => ['PHP', 'Laravel', 'MySQL', 'jQuery', 'AJAX', 'CSS3'],
            'highlights' => ['Role-based access control', 'Instant AJAX patient lookup', 'Automated invoice PDFs'],
            'repoUrl' => 'https://github.com/Manjeet12-ssd',
        ],
        [
            'slug' => 'taskpulse-saas',
            'title' => 'TaskPulse Team Workspace',
            'category' => 'react-node',
            'image' => './images/project-taskpulse.jpg',
            'imageAlt' => 'TaskPulse SaaS kanban board interface preview',
            'description' => 'A collaborative project tracker with clean status boards, RESTful Express APIs, JWT authentication, and PostgreSQL persistence.',
            'architecture' => 'Decoupled React SPA communicating with a Node.js + Express.js REST API, secured with JWT authentication and backed by relational PostgreSQL tables and transactions.',
            'stack' => ['React', 'Node.js', 'Express.js', 'PostgreSQL', 'JavaScript'],
            'highlights' => ['Modular React hooks UI', 'Express REST API layer', 'PostgreSQL relational schema'],
            'repoUrl' => 'https://github.com/Manjeet12-ssd',
        ],
        [
            'slug' => 'shopvue-store',
            'title' => 'ShopVue Inventory & Storefront',
            'category' => 'vue-ajax',
            'image' => './images/project-shopvue.jpg',
            'imageAlt' => 'ShopVue e-commerce storefront and inventory analytics preview',
            'description' => 'Responsive e-commerce catalog and admin dashboard featuring dynamic cart state in Vue.js, Express endpoints, and MySQL inventory tracking.',
            'architecture' => 'Reactive Vue.js storefront paired with Express.js REST endpoints and MySQL stock-level triggers for fast product filtering and real-time inventory updates.',
            'stack' => ['Vue.js', 'HTML5', 'CSS3', 'Node.js', 'Express.js', 'MySQL'],
            'highlights' => ['Reactive cart & filters', 'Fast checkout validation', 'Stock level alerts'],
            'repoUrl' => 'https://github.com/Manjeet12-ssd',
        ],
        [
            'slug' => 'quickdesk-cms',
            'title' => 'QuickDesk Support & CMS',
            'category' => 'vue-ajax',
            'image' => './images/project-quickdesk.jpg',
            'imageAlt' => 'QuickDesk support ticket and CMS admin dashboard preview',
            'description' => 'Lightweight support ticketing and content dashboard using vanilla JavaScript, jQuery, AJAX polling, and a clean PHP/MySQL backend.',
            'architecture' => 'Classic fast-loading PHP backend with prepared MySQL queries, paired with jQuery and AJAX polling for zero-reload support ticket updates.',
            'stack' => ['HTML5', 'CSS3', 'JavaScript', 'jQuery', 'AJAX', 'PHP', 'MySQL'],
            'highlights' => ['Zero-reload ticket updates', 'Clean responsive admin UI', 'Secure prepared queries'],
            'repoUrl' => 'https://github.com/Manjeet12-ssd',
        ],
    ];
}

function seed_initial_database_data(mysqli $conn, array $config): void
{
    $now = gmdate('Y-m-d H:i:s');

    // Seed site_settings defaults without overwriting existing admin edits
    $frontendJson = (string) json_encode(get_default_frontend_settings($config), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $backendDefaults = [
        'enable_mail' => !empty($config['enable_mail']),
        'admin_email' => (string) ($config['admin_email'] ?? 'manjeetsingh2632@gmail.com'),
        'mail_from' => (string) ($config['mail_from'] ?? 'manjeetsingh2632@gmail.com'),
        'rate_limit_max' => (int) ($config['rate_limit_max'] ?? 5),
        'rate_limit_window' => (int) ($config['rate_limit_window'] ?? 600),
    ];
    $backendJson = (string) json_encode($backendDefaults, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    $seedStmt = $conn->prepare(
        'INSERT IGNORE INTO `site_settings` (`setting_key`, `setting_value`, `updated_at`) VALUES (?, ?, ?)'
    );
    foreach ([['frontend_settings', $frontendJson], ['backend_settings', $backendJson]] as [$k, $v]) {
        $seedStmt->bind_param('sss', $k, $v, $now);
        $seedStmt->execute();
    }
    $seedStmt->close();

    // Seed skills if table is empty
    $skillCount = (int) $conn->query('SELECT COUNT(*) FROM `skills`')->fetch_row()[0];
    if ($skillCount === 0) {
        $stmt = $conn->prepare(
            'INSERT INTO `skills` (`name`, `category`, `level`, `summary`, `color`, `sort_order`, `updated_at`)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        foreach (get_default_skills() as $idx => $s) {
            $order = $idx + 1;
            $stmt->bind_param('sssssis', $s[0], $s[1], $s[2], $s[3], $s[4], $order, $now);
            $stmt->execute();
        }
        $stmt->close();
    }

    // Seed projects if table is empty
    $projectCount = (int) $conn->query('SELECT COUNT(*) FROM `projects`')->fetch_row()[0];
    if ($projectCount === 0) {
        $stmt = $conn->prepare(
            'INSERT INTO `projects` (`slug`, `title`, `category`, `image`, `image_alt`, `description`, `architecture`, `stack_json`, `highlights_json`, `repo_url`, `sort_order`, `updated_at`)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach (get_default_projects() as $idx => $p) {
            $order = $idx + 1;
            $stackJson = (string) json_encode($p['stack'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $highlightsJson = (string) json_encode($p['highlights'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $stmt->bind_param(
                'ssssssssssis',
                $p['slug'],
                $p['title'],
                $p['category'],
                $p['image'],
                $p['imageAlt'],
                $p['description'],
                $p['architecture'],
                $stackJson,
                $highlightsJson,
                $p['repoUrl'],
                $order,
                $now
            );
            $stmt->execute();
        }
        $stmt->close();
    }
}

function load_all_site_settings(mysqli $conn): array
{
    $rows = $conn->query('SELECT `setting_key`, `setting_value` FROM `site_settings`')->fetch_all(MYSQLI_ASSOC);
    $map = [];
    foreach ($rows as $row) {
        $map[(string) $row['setting_key']] = (string) $row['setting_value'];
    }
    return $map;
}

function save_site_setting(mysqli $conn, string $key, string $value): void
{
    $now = gmdate('Y-m-d H:i:s');
    $stmt = $conn->prepare(
        'INSERT INTO `site_settings` (`setting_key`, `setting_value`, `updated_at`)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`), `updated_at` = VALUES(`updated_at`)'
    );
    $stmt->bind_param('sss', $key, $value, $now);
    $stmt->execute();
    $stmt->close();
}

function get_public_frontend_settings(mysqli $conn, array $config): array
{
    $defaults = get_default_frontend_settings($config);
    $stored = load_all_site_settings($conn);

    if (!empty($stored['frontend_settings'])) {
        $decoded = json_decode($stored['frontend_settings'], true);
        if (is_array($decoded)) {
            return array_merge($defaults, $decoded);
        }
    }

    return $defaults;
}

function get_public_skills(mysqli $conn): array
{
    $rows = $conn->query(
        'SELECT `id`, `name`, `category`, `level`, `summary`, `color`
         FROM `skills` ORDER BY `sort_order` ASC, `id` ASC'
    )->fetch_all(MYSQLI_ASSOC);

    return array_map(static function (array $row): array {
        return [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
            'category' => (string) $row['category'],
            'level' => (string) $row['level'],
            'summary' => (string) $row['summary'],
            'color' => (string) $row['color'],
        ];
    }, $rows);
}

function get_public_projects(mysqli $conn): array
{
    $rows = $conn->query(
        'SELECT `slug`, `title`, `category`, `image`, `image_alt`, `description`, `architecture`, `stack_json`, `highlights_json`, `repo_url`
         FROM `projects` ORDER BY `sort_order` ASC, `id` ASC'
    )->fetch_all(MYSQLI_ASSOC);

    return array_map(static function (array $row): array {
        $stack = json_decode((string) $row['stack_json'], true);
        $highlights = json_decode((string) $row['highlights_json'], true);
        $slug = (string) $row['slug'];
        return [
            'id' => $slug,
            'title' => (string) $row['title'],
            'category' => (string) $row['category'],
            'image' => (string) $row['image'],
            'imageAlt' => (string) $row['image_alt'],
            'description' => (string) $row['description'],
            'architecture' => (string) $row['architecture'],
            'stack' => is_array($stack) ? array_values($stack) : [],
            'highlights' => is_array($highlights) ? array_values($highlights) : [],
            'demoUrl' => '/projects/' . $slug,
            'repoUrl' => (string) $row['repo_url'],
        ];
    }, $rows);
}

function get_runtime_backend_settings(mysqli $conn, array $config): array
{
    $defaults = [
        'enable_mail' => !empty($config['enable_mail']),
        'admin_email' => (string) ($config['admin_email'] ?? 'manjeetsingh2632@gmail.com'),
        'mail_from' => (string) ($config['mail_from'] ?? 'manjeetsingh2632@gmail.com'),
        'rate_limit_max' => (int) ($config['rate_limit_max'] ?? 5),
        'rate_limit_window' => (int) ($config['rate_limit_window'] ?? 600),
    ];

    $stored = load_all_site_settings($conn);
    if (!empty($stored['backend_settings'])) {
        $decoded = json_decode($stored['backend_settings'], true);
        if (is_array($decoded)) {
            return array_merge($defaults, $decoded);
        }
    }

    return $defaults;
}

function get_effective_admin_password_hash(mysqli $conn, array $config): string
{
    $stored = load_all_site_settings($conn);
    if (!empty($stored['admin_password_hash'])) {
        return $stored['admin_password_hash'];
    }
    return (string) ($config['admin_password_hash'] ?? '');
}
