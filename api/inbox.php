<?php
declare(strict_types=1);

$config = require __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';

start_secure_session();

$allowedTabs = ['messages', 'frontend', 'projects', 'skills', 'backend', 'security'];
$activeTab = (string) ($_GET['tab'] ?? 'messages');
if (!in_array($activeTab, $allowedTabs, true)) {
    $activeTab = 'messages';
}

$filterStatus = (string) ($_GET['filter'] ?? 'all');
if (!in_array($filterStatus, ['all', 'unread', 'read'], true)) {
    $filterStatus = 'all';
}
$searchQuery = sanitize_single_line((string) ($_GET['q'] ?? ''), 100);

$loginError = '';
$actionNotice = '';
$actionError = '';
$dbError = '';

// Handle CSV Export before sending HTML headers
if (
    ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
    && ($_POST['action'] ?? '') === 'export_csv'
    && !empty($_SESSION['devport_admin'])
) {
    if (verify_csrf_token((string) ($_POST['csrf_token'] ?? ''))) {
        try {
            $conn = get_db($config);
            $rows = $conn->query(
                'SELECT `id`, `name`, `email`, `project_type`, `message`, `is_read`, `created_at`
                 FROM `messages` ORDER BY `id` DESC'
            )->fetch_all(MYSQLI_ASSOC);
            $conn->close();

            ini_set('display_errors', '0');
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="devport-messages-' . gmdate('Y-m-d') . '.csv"');
            header('X-Content-Type-Options: nosniff');

            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Name', 'Email', 'Project Focus', 'Message', 'Status', 'Created At (UTC)']);
            foreach ($rows as $row) {
                fputcsv($out, [
                    (string) $row['id'],
                    sanitize_csv_cell((string) $row['name']),
                    sanitize_csv_cell((string) $row['email']),
                    sanitize_csv_cell((string) $row['project_type']),
                    sanitize_csv_cell((string) $row['message']),
                    ((int) $row['is_read'] === 1) ? 'Read' : 'Unread',
                    (string) $row['created_at'],
                ]);
            }
            fclose($out);
            exit;
        } catch (Throwable $e) {
            $actionError = 'Unable to export CSV right now.';
        }
    }
}

apply_security_headers(false);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'login') {
        $csrf = (string) ($_POST['csrf_token'] ?? '');
        $password = (string) ($_POST['password'] ?? '');

        if (!verify_csrf_token($csrf)) {
            $loginError = 'Invalid security token. Please reload and try again.';
        } else {
            try {
                $conn = get_db($config);
                $effectiveHash = get_effective_admin_password_hash($conn, $config);
                $conn->close();

                if ($effectiveHash !== '' && password_verify($password, $effectiveHash)) {
                    session_regenerate_id(true);
                    $_SESSION['devport_admin'] = true;
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    header('Location: inbox.php');
                    exit;
                }
                $loginError = 'Incorrect password.';
            } catch (Throwable $e) {
                if (password_verify($password, (string) $config['admin_password_hash'])) {
                    session_regenerate_id(true);
                    $_SESSION['devport_admin'] = true;
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    header('Location: inbox.php');
                    exit;
                }
                $loginError = 'Database unavailable and fallback password did not match.';
            }
        }
    } elseif ($action === 'logout' && !empty($_SESSION['devport_admin'])) {
        if (verify_csrf_token((string) ($_POST['csrf_token'] ?? ''))) {
            $_SESSION = [];
            session_destroy();
        }
        header('Location: inbox.php');
        exit;
    } elseif (!empty($_SESSION['devport_admin'])) {
        if (!verify_csrf_token((string) ($_POST['csrf_token'] ?? ''))) {
            $actionError = 'Invalid security token. Please try again.';
        } else {
            try {
                $conn = get_db($config);
                $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

                if ($action === 'mark_read' && $id) {
                    $stmt = $conn->prepare('UPDATE `messages` SET `is_read` = 1 WHERE `id` = ?');
                    $stmt->bind_param('i', $id);
                    $stmt->execute();
                    $stmt->close();
                    $actionNotice = 'Message marked as read.';
                } elseif ($action === 'mark_unread' && $id) {
                    $stmt = $conn->prepare('UPDATE `messages` SET `is_read` = 0 WHERE `id` = ?');
                    $stmt->bind_param('i', $id);
                    $stmt->execute();
                    $stmt->close();
                    $actionNotice = 'Message marked as unread.';
                } elseif ($action === 'mark_all_read') {
                    $conn->query('UPDATE `messages` SET `is_read` = 1 WHERE `is_read` = 0');
                    $actionNotice = 'All messages marked as read.';
                } elseif ($action === 'delete' && $id) {
                    $stmt = $conn->prepare('DELETE FROM `messages` WHERE `id` = ?');
                    $stmt->bind_param('i', $id);
                    $stmt->execute();
                    $stmt->close();
                    $actionNotice = 'Message deleted.';
                } elseif ($action === 'save_frontend') {
                    $activeTab = 'frontend';
                    $defaults = get_default_frontend_settings($config);

                    $email = sanitize_single_line((string) ($_POST['email'] ?? ''), 150);
                    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $actionError = 'Please enter a valid public contact email.';
                    } else {
                        $frontend = [
                            'brand' => sanitize_single_line((string) ($_POST['brand'] ?? $defaults['brand']), 40) ?: $defaults['brand'],
                            'name' => sanitize_single_line((string) ($_POST['name'] ?? $defaults['name']), 80) ?: $defaults['name'],
                            'role' => sanitize_single_line((string) ($_POST['role'] ?? $defaults['role']), 100) ?: $defaults['role'],
                            'tagline' => sanitize_single_line((string) ($_POST['tagline'] ?? $defaults['tagline']), 280) ?: $defaults['tagline'],
                            'location' => sanitize_single_line((string) ($_POST['location'] ?? $defaults['location']), 120) ?: $defaults['location'],
                            'availability' => sanitize_single_line((string) ($_POST['availability'] ?? $defaults['availability']), 120) ?: $defaults['availability'],
                            'yearsExperience' => sanitize_single_line((string) ($_POST['yearsExperience'] ?? $defaults['yearsExperience']), 20) ?: $defaults['yearsExperience'],
                            'projectsDelivered' => sanitize_single_line((string) ($_POST['projectsDelivered'] ?? $defaults['projectsDelivered']), 20) ?: $defaults['projectsDelivered'],
                            'email' => $email,
                            'github' => sanitize_http_url((string) ($_POST['github'] ?? ''), $defaults['github']),
                            'linkedin' => sanitize_http_url((string) ($_POST['linkedin'] ?? ''), $defaults['linkedin']),
                            'defaultTheme' => (($_POST['defaultTheme'] ?? 'dark') === 'light') ? 'light' : 'dark',
                            'showParticles' => isset($_POST['showParticles']),
                            'showHeroStats' => isset($_POST['showHeroStats']),
                            'contactEnabled' => isset($_POST['contactEnabled']),
                        ];

                        save_site_setting(
                            $conn,
                            'frontend_settings',
                            (string) json_encode($frontend, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                        );
                        $actionNotice = 'Frontend portfolio settings saved. Refresh your portfolio to view updates.';
                    }
                } elseif ($action === 'reset_frontend') {
                    $activeTab = 'frontend';
                    $stmt = $conn->prepare('DELETE FROM `site_settings` WHERE `setting_key` = ?');
                    $key = 'frontend_settings';
                    $stmt->bind_param('s', $key);
                    $stmt->execute();
                    $stmt->close();
                    $actionNotice = 'Frontend settings reset to defaults.';
                } elseif ($action === 'save_backend') {
                    $activeTab = 'backend';
                    $adminEmail = sanitize_single_line((string) ($_POST['admin_email'] ?? ''), 150);
                    $mailFrom = sanitize_single_line((string) ($_POST['mail_from'] ?? ''), 150);
                    $rateMax = max(1, min(100, (int) ($_POST['rate_limit_max'] ?? 5)));
                    $rateWindow = max(60, min(86400, (int) ($_POST['rate_limit_window'] ?? 600)));

                    if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL) || !filter_var($mailFrom, FILTER_VALIDATE_EMAIL)) {
                        $actionError = 'Please provide valid Admin and Sender email addresses.';
                    } else {
                        $backend = [
                            'enable_mail' => isset($_POST['enable_mail']),
                            'admin_email' => $adminEmail,
                            'mail_from' => $mailFrom,
                            'rate_limit_max' => $rateMax,
                            'rate_limit_window' => $rateWindow,
                        ];
                        save_site_setting(
                            $conn,
                            'backend_settings',
                            (string) json_encode($backend, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                        );
                        $actionNotice = 'Backend & mail settings updated.';
                    }
                } elseif ($action === 'change_password') {
                    $activeTab = 'security';
                    $currentPw = (string) ($_POST['current_password'] ?? '');
                    $newPw = (string) ($_POST['new_password'] ?? '');
                    $confirmPw = (string) ($_POST['confirm_password'] ?? '');
                    $effectiveHash = get_effective_admin_password_hash($conn, $config);

                    if (!password_verify($currentPw, $effectiveHash)) {
                        $actionError = 'Current password is incorrect.';
                    } elseif (strlen($newPw) < 8) {
                        $actionError = 'New password must be at least 8 characters.';
                    } elseif (!hash_equals($newPw, $confirmPw)) {
                        $actionError = 'New password and confirmation do not match.';
                    } else {
                        $newHash = password_hash($newPw, PASSWORD_DEFAULT);
                        save_site_setting($conn, 'admin_password_hash', $newHash);
                        session_regenerate_id(true);
                        $actionNotice = 'Admin password updated successfully.';
                    }
                } elseif ($action === 'add_skill') {
                    $activeTab = 'skills';
                    $sName = sanitize_single_line((string) ($_POST['skill_name'] ?? ''), 60);
                    $sCategory = (string) ($_POST['skill_category'] ?? 'frontend');
                    $sLevel = sanitize_single_line((string) ($_POST['skill_level'] ?? 'Core'), 32) ?: 'Core';
                    $sSummary = sanitize_single_line((string) ($_POST['skill_summary'] ?? ''), 255);
                    $sColor = trim((string) ($_POST['skill_color'] ?? '#818cf8'));

                    if (!in_array($sCategory, ['frontend', 'backend', 'database'], true)) {
                        $sCategory = 'frontend';
                    }
                    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $sColor)) {
                        $sColor = '#818cf8';
                    }
                    if ($sName === '' || $sSummary === '') {
                        $actionError = 'Please provide both skill name and summary.';
                    } else {
                        $maxOrder = (int) $conn->query('SELECT COALESCE(MAX(`sort_order`), 0) FROM `skills`')->fetch_row()[0];
                        $order = $maxOrder + 1;
                        $now = gmdate('Y-m-d H:i:s');
                        $stmt = $conn->prepare(
                            'INSERT INTO `skills` (`name`, `category`, `level`, `summary`, `color`, `sort_order`, `updated_at`)
                             VALUES (?, ?, ?, ?, ?, ?, ?)'
                        );
                        $stmt->bind_param('sssssis', $sName, $sCategory, $sLevel, $sSummary, $sColor, $order, $now);
                        $stmt->execute();
                        $stmt->close();
                        $actionNotice = 'Skill "' . $sName . '" added to database.';
                    }
                } elseif ($action === 'delete_skill' && $id) {
                    $activeTab = 'skills';
                    $stmt = $conn->prepare('DELETE FROM `skills` WHERE `id` = ?');
                    $stmt->bind_param('i', $id);
                    $stmt->execute();
                    $stmt->close();
                    $actionNotice = 'Skill deleted.';
                } elseif ($action === 'add_project') {
                    $activeTab = 'projects';
                    $pTitle = sanitize_single_line((string) ($_POST['project_title'] ?? ''), 120);
                    $pCategory = (string) ($_POST['project_category'] ?? 'react-node');
                    $pImage = sanitize_single_line((string) ($_POST['project_image'] ?? './images/project-taskpulse.jpg'), 255);
                    $pDesc = sanitize_multiline((string) ($_POST['project_description'] ?? ''), 1500);
                    $pArch = sanitize_multiline((string) ($_POST['project_architecture'] ?? ''), 1500);
                    $pStackRaw = sanitize_single_line((string) ($_POST['project_stack'] ?? ''), 400);
                    $pHighlightsRaw = sanitize_single_line((string) ($_POST['project_highlights'] ?? ''), 500);
                    $pRepo = sanitize_http_url((string) ($_POST['project_repo'] ?? ''), (string) ($frontendSettings['github'] ?? 'https://github.com/Manjeet12-ssd'));

                    if (!in_array($pCategory, ['react-node', 'php-laravel', 'vue-ajax'], true)) {
                        $pCategory = 'react-node';
                    }
                    if ($pImage === '' || (strpos($pImage, './images/') !== 0 && !filter_var($pImage, FILTER_VALIDATE_URL))) {
                        $pImage = './images/project-taskpulse.jpg';
                    }
                    if ($pTitle === '' || $pDesc === '') {
                        $actionError = 'Please provide both project title and description.';
                    } else {
                        $baseSlug = trim((string) preg_replace('/[^a-z0-9-]+/', '-', strtolower($pTitle)), '-');
                        if ($baseSlug === '') {
                            $baseSlug = 'project';
                        }
                        $slug = substr($baseSlug, 0, 64) . '-' . substr(bin2hex(random_bytes(3)), 0, 6);

                        $stackArr = array_values(array_filter(array_map('trim', explode(',', $pStackRaw))));
                        if ($stackArr === []) {
                            $stackArr = ['React', 'PHP', 'MySQL'];
                        }
                        $highlightsArr = array_values(array_filter(array_map('trim', explode(',', $pHighlightsRaw))));
                        if ($highlightsArr === []) {
                            $highlightsArr = ['Responsive full-stack architecture', 'Clean API integration'];
                        }

                        $stackJson = (string) json_encode($stackArr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        $highlightsJson = (string) json_encode($highlightsArr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        $pAlt = $pTitle . ' preview';
                        if ($pArch === '') {
                            $pArch = $pDesc;
                        }

                        $maxOrder = (int) $conn->query('SELECT COALESCE(MAX(`sort_order`), 0) FROM `projects`')->fetch_row()[0];
                        $order = $maxOrder + 1;
                        $now = gmdate('Y-m-d H:i:s');

                        $stmt = $conn->prepare(
                            'INSERT INTO `projects` (`slug`, `title`, `category`, `image`, `image_alt`, `description`, `architecture`, `stack_json`, `highlights_json`, `repo_url`, `sort_order`, `updated_at`)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                        );
                        $stmt->bind_param(
                            'ssssssssssis',
                            $slug,
                            $pTitle,
                            $pCategory,
                            $pImage,
                            $pAlt,
                            $pDesc,
                            $pArch,
                            $stackJson,
                            $highlightsJson,
                            $pRepo,
                            $order,
                            $now
                        );
                        $stmt->execute();
                        $stmt->close();
                        $actionNotice = 'Project "' . $pTitle . '" saved to database.';
                    }
                } elseif ($action === 'delete_project' && $id) {
                    $activeTab = 'projects';
                    $stmt = $conn->prepare('DELETE FROM `projects` WHERE `id` = ?');
                    $stmt->bind_param('i', $id);
                    $stmt->execute();
                    $stmt->close();
                    $actionNotice = 'Project deleted.';
                }

                $conn->close();
            } catch (Throwable $e) {
                $dbError = 'Unable to connect to MySQL. Please verify MySQL is running in XAMPP.';
            }
        }
    }
}

$isAuthenticated = !empty($_SESSION['devport_admin']);
$csrfToken = get_csrf_token();
$messages = [];
$dbSkills = [];
$dbProjects = [];
$stats = ['total' => 0, 'unread' => 0, 'read' => 0];
$frontendSettings = get_default_frontend_settings($config);
$backendSettings = [
    'enable_mail' => !empty($config['enable_mail']),
    'admin_email' => (string) ($config['admin_email'] ?? ''),
    'mail_from' => (string) ($config['mail_from'] ?? ''),
    'rate_limit_max' => (int) ($config['rate_limit_max'] ?? 5),
    'rate_limit_window' => (int) ($config['rate_limit_window'] ?? 600),
];

if ($isAuthenticated) {
    try {
        $conn = get_db($config);
        $frontendSettings = get_public_frontend_settings($conn, $config);
        $backendSettings = get_runtime_backend_settings($conn, $config);
        $dbSkills = get_public_skills($conn);
        $dbProjects = $conn->query('SELECT `id`, `slug`, `title`, `category`, `image`, `description`, `repo_url` FROM `projects` ORDER BY `sort_order` ASC, `id` ASC')->fetch_all(MYSQLI_ASSOC);

        $countRow = $conn->query(
            'SELECT COUNT(*) AS total,
                    SUM(CASE WHEN `is_read` = 0 THEN 1 ELSE 0 END) AS unread,
                    SUM(CASE WHEN `is_read` = 1 THEN 1 ELSE 0 END) AS read_count
             FROM `messages`'
        )->fetch_assoc();

        $stats = [
            'total' => (int) ($countRow['total'] ?? 0),
            'unread' => (int) ($countRow['unread'] ?? 0),
            'read' => (int) ($countRow['read_count'] ?? 0),
        ];

        $whereClauses = [];
        $params = [];
        $types = '';

        if ($filterStatus === 'unread') {
            $whereClauses[] = '`is_read` = 0';
        } elseif ($filterStatus === 'read') {
            $whereClauses[] = '`is_read` = 1';
        }

        if ($searchQuery !== '') {
            $whereClauses[] = '(`name` LIKE ? OR `email` LIKE ? OR `project_type` LIKE ? OR `message` LIKE ?)';
            $like = '%' . $searchQuery . '%';
            $params = [$like, $like, $like, $like];
            $types = 'ssss';
        }

        $sql = 'SELECT `id`, `name`, `email`, `project_type`, `message`, `is_read`, `created_at` FROM `messages`';
        if ($whereClauses !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $whereClauses);
        }
        $sql .= ' ORDER BY `id` DESC';

        if ($params !== []) {
            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $res = $stmt->get_result();
            $messages = $res->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
        } else {
            $res = $conn->query($sql);
            $messages = $res->fetch_all(MYSQLI_ASSOC);
            $res->free();
        }

        $conn->close();
    } catch (Throwable $e) {
        $dbError = 'Unable to connect to MySQL. Please verify MySQL is running in XAMPP.';
    }
}
?>
<!doctype html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>DevPort — Admin Panel</title>
  <link rel="icon" type="image/svg+xml" href="../public/favicon.svg">
  <style>
    :root {
      --bg: #070b14;
      --bg-elevated: #0d1424;
      --bg-card: rgba(15, 23, 42, 0.84);
      --border: rgba(148, 163, 184, 0.16);
      --border-strong: rgba(129, 140, 248, 0.42);
      --text: #f1f5f9;
      --text-muted: #94a3b8;
      --accent: #818cf8;
      --accent-solid: #6366f1;
      --accent-secondary: #2dd4bf;
      --accent-soft: rgba(129, 140, 248, 0.14);
      --danger: #f87171;
      --danger-soft: rgba(239, 68, 68, 0.14);
      --success-soft: rgba(45, 212, 191, 0.14);
      --nav-bg: rgba(7, 11, 20, 0.84);
      --shadow: 0 20px 45px -20px rgba(2, 6, 23, 0.78);
      --ease: 0.35s cubic-bezier(0.22, 1, 0.36, 1);
    }
    [data-theme="light"] {
      --bg: #f6f7fb;
      --bg-elevated: #ffffff;
      --bg-card: rgba(255, 255, 255, 0.94);
      --border: rgba(15, 23, 42, 0.1);
      --border-strong: rgba(79, 70, 229, 0.38);
      --text: #0f172a;
      --text-muted: #475569;
      --accent: #4f46e5;
      --accent-solid: #4f46e5;
      --accent-secondary: #0d9488;
      --accent-soft: rgba(79, 70, 229, 0.1);
      --danger: #dc2626;
      --danger-soft: rgba(220, 38, 38, 0.1);
      --success-soft: rgba(13, 148, 136, 0.12);
      --nav-bg: rgba(246, 247, 251, 0.88);
      --shadow: 0 18px 36px -18px rgba(15, 23, 42, 0.14);
    }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
      background:
        radial-gradient(600px circle at 10% 0%, rgba(99, 102, 241, 0.14), transparent 60%),
        radial-gradient(500px circle at 92% 10%, rgba(45, 212, 191, 0.1), transparent 60%),
        var(--bg);
      color: var(--text);
      min-height: 100vh;
      line-height: 1.55;
      transition: background-color var(--ease), color var(--ease);
    }
    a { color: inherit; text-decoration: none; }
    .topbar {
      position: sticky;
      top: 0;
      z-index: 30;
      backdrop-filter: blur(14px);
      background: var(--nav-bg);
      border-bottom: 1px solid var(--border);
      transition: background-color var(--ease), border-color var(--ease);
    }
    .topbar-inner {
      max-width: 1120px;
      margin: 0 auto;
      padding: 0 1.25rem;
      height: 68px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 1rem;
    }
    .brand {
      display: inline-flex;
      align-items: center;
      gap: 0.6rem;
      font-weight: 800;
      font-size: 1.15rem;
      letter-spacing: -0.02em;
    }
    .brand-tag {
      font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
      font-size: 0.72rem;
      padding: 0.16rem 0.5rem;
      border-radius: 6px;
      background: var(--accent-soft);
      border: 1px solid var(--border-strong);
      color: var(--accent);
    }
    .topbar-actions { display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap; }
    .container {
      max-width: 1120px;
      margin: 0 auto;
      padding: 1.75rem 1.25rem 3rem;
    }
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 1rem;
      margin-bottom: 1.5rem;
    }
    .card {
      background: var(--bg-card);
      border: 1px solid var(--border);
      border-radius: 16px;
      padding: 1.25rem 1.35rem;
      box-shadow: var(--shadow);
      transition: background-color var(--ease), border-color var(--ease), transform 0.2s ease;
    }
    .stat-label { font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.06em; color: var(--text-muted); }
    .stat-value { font-size: 1.65rem; font-weight: 800; margin-top: 0.25rem; }
    .stat-accent { color: var(--accent-secondary); }
    .tabs {
      display: flex;
      flex-wrap: wrap;
      gap: 0.55rem;
      margin-bottom: 1.5rem;
      border-bottom: 1px solid var(--border);
      padding-bottom: 0.9rem;
    }
    .tab-link {
      display: inline-flex;
      align-items: center;
      gap: 0.45rem;
      padding: 0.55rem 1rem;
      border-radius: 10px;
      border: 1px solid var(--border);
      background: var(--bg-card);
      color: var(--text-muted);
      font-size: 0.9rem;
      font-weight: 600;
      transition: all 0.2s ease;
    }
    .tab-link:hover { color: var(--text); border-color: var(--border-strong); }
    .tab-link.active {
      background: linear-gradient(135deg, var(--accent-solid), #7c3aed);
      border-color: var(--accent-solid);
      color: #ffffff;
    }
    .toolbar {
      display: flex;
      flex-wrap: wrap;
      justify-content: space-between;
      align-items: center;
      gap: 0.85rem;
      margin-bottom: 1.25rem;
    }
    .filter-group { display: flex; flex-wrap: wrap; gap: 0.45rem; align-items: center; }
    .pill {
      padding: 0.42rem 0.85rem;
      border-radius: 999px;
      border: 1px solid var(--border);
      background: var(--bg-card);
      color: var(--text-muted);
      font-size: 0.84rem;
      font-weight: 600;
    }
    .pill.active {
      background: var(--accent-soft);
      border-color: var(--border-strong);
      color: var(--accent);
    }
    .search-form { display: flex; gap: 0.5rem; flex-wrap: wrap; }
    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.4rem;
      padding: 0.56rem 1rem;
      border-radius: 10px;
      border: 1px solid var(--border);
      background: var(--bg-elevated);
      color: var(--text);
      font-weight: 600;
      cursor: pointer;
      font-size: 0.86rem;
      transition: border-color 0.2s ease, transform 0.15s ease, background-color var(--ease);
    }
    .btn:hover { border-color: var(--border-strong); transform: translateY(-1px); }
    .btn-primary {
      background: linear-gradient(135deg, var(--accent-solid), #7c3aed);
      border-color: transparent;
      color: #ffffff;
    }
    .btn-danger {
      background: var(--danger-soft);
      border-color: rgba(239, 68, 68, 0.35);
      color: var(--danger);
    }
    .btn-sm { padding: 0.42rem 0.78rem; font-size: 0.82rem; }
    .field-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 1rem;
    }
    .field { display: grid; gap: 0.38rem; margin-bottom: 0.9rem; }
    .field label { font-size: 0.85rem; font-weight: 600; color: var(--text-muted); }
    input[type="text"],
    input[type="email"],
    input[type="url"],
    input[type="number"],
    input[type="password"],
    select,
    textarea {
      width: 100%;
      padding: 0.68rem 0.85rem;
      border-radius: 10px;
      border: 1px solid var(--border);
      background: var(--bg);
      color: var(--text);
      font-size: 0.92rem;
      font-family: inherit;
      outline: none;
      transition: border-color 0.2s ease, background-color var(--ease), color var(--ease);
    }
    input:focus, select:focus, textarea:focus { border-color: var(--accent); }
    .toggle-row {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 0.85rem;
      margin: 0.5rem 0 1.25rem;
    }
    .toggle-card {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 0.75rem;
      padding: 0.85rem 1rem;
      border-radius: 12px;
      border: 1px solid var(--border);
      background: var(--bg);
      cursor: pointer;
    }
    .toggle-card input[type="checkbox"] {
      width: 18px;
      height: 18px;
      accent-color: var(--accent-solid);
      cursor: pointer;
    }
    .alert {
      padding: 0.85rem 1rem;
      border-radius: 12px;
      margin-bottom: 1.15rem;
      font-size: 0.9rem;
      font-weight: 500;
    }
    .alert-success {
      background: var(--success-soft);
      border: 1px solid rgba(45, 212, 191, 0.35);
      color: var(--accent-secondary);
    }
    .alert-error {
      background: var(--danger-soft);
      border: 1px solid rgba(239, 68, 68, 0.35);
      color: var(--danger);
    }
    .msg-card { margin-bottom: 1rem; }
    .msg-card.unread { border-color: var(--border-strong); }
    .msg-head {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 0.75rem;
      flex-wrap: wrap;
    }
    .badge {
      display: inline-block;
      font-size: 0.74rem;
      padding: 0.18rem 0.55rem;
      border-radius: 999px;
      background: var(--accent-soft);
      color: var(--accent);
      font-weight: 600;
      margin-left: 0.35rem;
    }
    .badge-new { background: var(--success-soft); color: var(--accent-secondary); }
    pre.msg-body {
      white-space: pre-wrap;
      font-family: inherit;
      margin: 0.85rem 0 0;
      color: var(--text);
      background: var(--bg);
      padding: 0.9rem;
      border-radius: 10px;
      border: 1px solid var(--border);
    }
    .msg-actions {
      display: flex;
      gap: 0.55rem;
      justify-content: flex-end;
      flex-wrap: wrap;
      margin-top: 0.85rem;
    }
    .login-box { max-width: 440px; margin: 3.5rem auto; }
    form.inline { display: inline; }
    .muted { color: var(--text-muted); font-size: 0.88rem; }
    @media (max-width: 860px) {
      .stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
      .field-grid, .toggle-row { grid-template-columns: 1fr; }
    }
    @media (max-width: 540px) {
      .stats-grid { grid-template-columns: 1fr; }
      .topbar-inner { height: auto; padding: 0.75rem 1rem; }
    }
  </style>
</head>
<body>
  <header class="topbar">
    <div class="topbar-inner">
      <a href="inbox.php" class="brand">
        <svg width="30" height="30" viewBox="0 0 64 64" fill="none" aria-hidden="true">
          <defs>
            <linearGradient id="adm-bg" x1="6" y1="6" x2="58" y2="58" gradientUnits="userSpaceOnUse">
              <stop offset="0%" stop-color="#6366f1"/>
              <stop offset="100%" stop-color="#2dd4bf"/>
            </linearGradient>
          </defs>
          <rect x="2" y="2" width="60" height="60" rx="16" fill="url(#adm-bg)"/>
          <rect x="5" y="5" width="54" height="54" rx="13" fill="#070b14"/>
          <path d="M23 23L14 32L23 41" stroke="#f1f5f9" stroke-width="4.2" stroke-linecap="round" stroke-linejoin="round"/>
          <path d="M41 23L50 32L41 41" stroke="#f1f5f9" stroke-width="4.2" stroke-linecap="round" stroke-linejoin="round"/>
          <path d="M35.5 20L28.5 44" stroke="#2dd4bf" stroke-width="4.2" stroke-linecap="round"/>
        </svg>
        <span>DevPort</span>
        <span class="brand-tag">Admin</span>
      </a>

      <div class="topbar-actions">
        <button type="button" id="themeToggle" class="btn btn-sm">Toggle Theme</button>
        <a href="../dist/" class="btn btn-sm">View Site</a>
        <?php if ($isAuthenticated): ?>
          <form method="post" class="inline">
            <input type="hidden" name="action" value="logout">
            <input type="hidden" name="csrf_token" value="<?= escape_html($csrfToken) ?>">
            <button type="submit" class="btn btn-sm btn-danger">Sign Out</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <main class="container">
    <?php if (!$isAuthenticated): ?>
      <section class="card login-box">
        <h1 style="margin:0 0 0.35rem;font-size:1.5rem;">Admin Panel Sign In</h1>
        <p class="muted" style="margin:0 0 1.25rem;">
          Manage contact messages, live portfolio settings, and security options.
        </p>
        <form method="post">
          <input type="hidden" name="action" value="login">
          <input type="hidden" name="csrf_token" value="<?= escape_html($csrfToken) ?>">
          <div class="field">
            <label for="password">Admin Password</label>
            <input id="password" name="password" type="password" required autocomplete="current-password" placeholder="Enter admin password">
          </div>
          <?php if ($loginError !== ''): ?>
            <div class="alert alert-error"><?= escape_html($loginError) ?></div>
          <?php endif; ?>
          <button type="submit" class="btn btn-primary" style="width:100%;">Unlock Admin Panel</button>
        </form>
      </section>
    <?php else: ?>
      <?php if ($dbError !== ''): ?>
        <div class="alert alert-error"><?= escape_html($dbError) ?></div>
      <?php endif; ?>
      <?php if ($actionError !== ''): ?>
        <div class="alert alert-error"><?= escape_html($actionError) ?></div>
      <?php endif; ?>
      <?php if ($actionNotice !== ''): ?>
        <div class="alert alert-success"><?= escape_html($actionNotice) ?></div>
      <?php endif; ?>

      <section class="stats-grid">
        <div class="card">
          <div class="stat-label">Total Messages</div>
          <div class="stat-value"><?= $stats['total'] ?></div>
        </div>
        <div class="card">
          <div class="stat-label">Unread</div>
          <div class="stat-value stat-accent"><?= $stats['unread'] ?></div>
        </div>
        <div class="card">
          <div class="stat-label">Read</div>
          <div class="stat-value"><?= $stats['read'] ?></div>
        </div>
        <div class="card">
          <div class="stat-label">Mail &amp; Form</div>
          <div class="stat-value" style="font-size:1.05rem;margin-top:0.55rem;">
            Mail: <?= !empty($backendSettings['enable_mail']) ? 'On' : 'Off' ?> ·
            Form: <?= !empty($frontendSettings['contactEnabled']) ? 'On' : 'Paused' ?>
          </div>
        </div>
      </section>

      <nav class="tabs" aria-label="Admin sections">
        <a href="inbox.php?tab=messages" class="tab-link <?= $activeTab === 'messages' ? 'active' : '' ?>">
          Messages Inbox (<?= $stats['unread'] ?>)
        </a>
        <a href="inbox.php?tab=frontend" class="tab-link <?= $activeTab === 'frontend' ? 'active' : '' ?>">
          Frontend Settings
        </a>
        <a href="inbox.php?tab=projects" class="tab-link <?= $activeTab === 'projects' ? 'active' : '' ?>">
          Projects (<?= count($dbProjects) ?>)
        </a>
        <a href="inbox.php?tab=skills" class="tab-link <?= $activeTab === 'skills' ? 'active' : '' ?>">
          Skills (<?= count($dbSkills) ?>)
        </a>
        <a href="inbox.php?tab=backend" class="tab-link <?= $activeTab === 'backend' ? 'active' : '' ?>">
          Backend &amp; Mail
        </a>
        <a href="inbox.php?tab=security" class="tab-link <?= $activeTab === 'security' ? 'active' : '' ?>">
          Security
        </a>
      </nav>

      <?php if ($activeTab === 'messages'): ?>
        <div class="toolbar">
          <div class="filter-group">
            <a href="inbox.php?tab=messages&amp;filter=all<?= $searchQuery !== '' ? '&amp;q=' . urlencode($searchQuery) : '' ?>" class="pill <?= $filterStatus === 'all' ? 'active' : '' ?>">All (<?= $stats['total'] ?>)</a>
            <a href="inbox.php?tab=messages&amp;filter=unread<?= $searchQuery !== '' ? '&amp;q=' . urlencode($searchQuery) : '' ?>" class="pill <?= $filterStatus === 'unread' ? 'active' : '' ?>">Unread (<?= $stats['unread'] ?>)</a>
            <a href="inbox.php?tab=messages&amp;filter=read<?= $searchQuery !== '' ? '&amp;q=' . urlencode($searchQuery) : '' ?>" class="pill <?= $filterStatus === 'read' ? 'active' : '' ?>">Read (<?= $stats['read'] ?>)</a>
          </div>

          <form method="get" class="search-form">
            <input type="hidden" name="tab" value="messages">
            <input type="hidden" name="filter" value="<?= escape_html($filterStatus) ?>">
            <input type="text" name="q" value="<?= escape_html($searchQuery) ?>" placeholder="Search messages..." style="width:220px;">
            <button type="submit" class="btn btn-sm">Search</button>
            <?php if ($searchQuery !== ''): ?>
              <a href="inbox.php?tab=messages&amp;filter=<?= escape_html($filterStatus) ?>" class="btn btn-sm">Clear</a>
            <?php endif; ?>
          </form>

          <div class="filter-group">
            <?php if ($stats['unread'] > 0): ?>
              <form method="post" class="inline">
                <input type="hidden" name="action" value="mark_all_read">
                <input type="hidden" name="csrf_token" value="<?= escape_html($csrfToken) ?>">
                <button type="submit" class="btn btn-sm">Mark All Read</button>
              </form>
            <?php endif; ?>
            <?php if ($stats['total'] > 0): ?>
              <form method="post" class="inline">
                <input type="hidden" name="action" value="export_csv">
                <input type="hidden" name="csrf_token" value="<?= escape_html($csrfToken) ?>">
                <button type="submit" class="btn btn-sm btn-primary">Export CSV</button>
              </form>
            <?php endif; ?>
          </div>
        </div>

        <?php if ($messages === []): ?>
          <div class="card">
            <div class="muted">No messages match the current view.</div>
          </div>
        <?php else: ?>
          <?php foreach ($messages as $item): ?>
            <article class="card msg-card <?= (int) $item['is_read'] === 0 ? 'unread' : '' ?>">
              <div class="msg-head">
                <div>
                  <strong><?= escape_html((string) $item['name']) ?></strong>
                  <span class="muted"> &lt;<a href="mailto:<?= escape_html((string) $item['email']) ?>" style="text-decoration:underline;"><?= escape_html((string) $item['email']) ?></a>&gt;</span>
                  <span class="badge"><?= escape_html((string) $item['project_type']) ?></span>
                  <?php if ((int) $item['is_read'] === 0): ?>
                    <span class="badge badge-new">New</span>
                  <?php endif; ?>
                </div>
                <div class="muted"><?= escape_html((string) $item['created_at']) ?> UTC</div>
              </div>

              <pre class="msg-body"><?= escape_html((string) $item['message']) ?></pre>

              <div class="msg-actions">
                <a href="mailto:<?= escape_html((string) $item['email']) ?>?subject=<?= urlencode('Re: ' . (string) $item['project_type']) ?>" class="btn btn-sm">Reply by Email</a>
                <?php if ((int) $item['is_read'] === 0): ?>
                  <form method="post" class="inline">
                    <input type="hidden" name="action" value="mark_read">
                    <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                    <input type="hidden" name="csrf_token" value="<?= escape_html($csrfToken) ?>">
                    <button type="submit" class="btn btn-sm btn-primary">Mark Read</button>
                  </form>
                <?php else: ?>
                  <form method="post" class="inline">
                    <input type="hidden" name="action" value="mark_unread">
                    <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                    <input type="hidden" name="csrf_token" value="<?= escape_html($csrfToken) ?>">
                    <button type="submit" class="btn btn-sm">Mark Unread</button>
                  </form>
                <?php endif; ?>
                <form method="post" class="inline" onsubmit="return confirm('Delete this message permanently?');">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                  <input type="hidden" name="csrf_token" value="<?= escape_html($csrfToken) ?>">
                  <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                </form>
              </div>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>

      <?php elseif ($activeTab === 'frontend'): ?>
        <section class="card">
          <h2 style="margin:0 0 0.35rem;">Frontend Portfolio Settings</h2>
          <p class="muted" style="margin:0 0 1.25rem;">
            Changes saved here are stored in MySQL (<code>site_settings</code>) and loaded live by the React frontend via <code>api/settings.php</code>.
          </p>

          <form method="post">
            <input type="hidden" name="action" value="save_frontend">
            <input type="hidden" name="csrf_token" value="<?= escape_html($csrfToken) ?>">

            <div class="field-grid">
              <div class="field">
                <label for="fe-brand">Brand Name</label>
                <input id="fe-brand" name="brand" type="text" required value="<?= escape_html((string) $frontendSettings['brand']) ?>">
              </div>
              <div class="field">
                <label for="fe-name">Developer Name</label>
                <input id="fe-name" name="name" type="text" required value="<?= escape_html((string) $frontendSettings['name']) ?>">
              </div>
              <div class="field">
                <label for="fe-role">Role / Headline</label>
                <input id="fe-role" name="role" type="text" required value="<?= escape_html((string) $frontendSettings['role']) ?>">
              </div>
              <div class="field">
                <label for="fe-email">Public Contact Email</label>
                <input id="fe-email" name="email" type="email" required value="<?= escape_html((string) $frontendSettings['email']) ?>">
              </div>
              <div class="field">
                <label for="fe-location">Location Label</label>
                <input id="fe-location" name="location" type="text" value="<?= escape_html((string) $frontendSettings['location']) ?>">
              </div>
              <div class="field">
                <label for="fe-availability">Availability Status Pill</label>
                <input id="fe-availability" name="availability" type="text" value="<?= escape_html((string) $frontendSettings['availability']) ?>">
              </div>
              <div class="field">
                <label for="fe-years">Years Experience</label>
                <input id="fe-years" name="yearsExperience" type="text" value="<?= escape_html((string) $frontendSettings['yearsExperience']) ?>">
              </div>
              <div class="field">
                <label for="fe-projects">Projects Shipped</label>
                <input id="fe-projects" name="projectsDelivered" type="text" value="<?= escape_html((string) $frontendSettings['projectsDelivered']) ?>">
              </div>
              <div class="field">
                <label for="fe-github">GitHub URL</label>
                <input id="fe-github" name="github" type="url" value="<?= escape_html((string) $frontendSettings['github']) ?>">
              </div>
              <div class="field">
                <label for="fe-linkedin">LinkedIn URL</label>
                <input id="fe-linkedin" name="linkedin" type="url" value="<?= escape_html((string) $frontendSettings['linkedin']) ?>">
              </div>
            </div>

            <div class="field">
              <label for="fe-tagline">Hero Tagline</label>
              <textarea id="fe-tagline" name="tagline" rows="3"><?= escape_html((string) $frontendSettings['tagline']) ?></textarea>
            </div>

            <div class="field" style="max-width:260px;">
              <label for="fe-theme">Default Site Theme</label>
              <select id="fe-theme" name="defaultTheme">
                <option value="dark" <?= $frontendSettings['defaultTheme'] === 'dark' ? 'selected' : '' ?>>Dark Mode</option>
                <option value="light" <?= $frontendSettings['defaultTheme'] === 'light' ? 'selected' : '' ?>>Light Mode</option>
              </select>
            </div>

            <div class="toggle-row">
              <label class="toggle-card">
                <span><strong>Particle Background</strong><br><span class="muted">Interactive canvas network behind pages</span></span>
                <input type="checkbox" name="showParticles" <?= !empty($frontendSettings['showParticles']) ? 'checked' : '' ?>>
              </label>
              <label class="toggle-card">
                <span><strong>Hero Stats Row</strong><br><span class="muted">Display experience &amp; project counters</span></span>
                <input type="checkbox" name="showHeroStats" <?= !empty($frontendSettings['showHeroStats']) ? 'checked' : '' ?>>
              </label>
              <label class="toggle-card">
                <span><strong>Contact Form Enabled</strong><br><span class="muted">Allow visitors to submit new inquiries</span></span>
                <input type="checkbox" name="contactEnabled" <?= !empty($frontendSettings['contactEnabled']) ? 'checked' : '' ?>>
              </label>
            </div>

            <div style="display:flex;gap:0.75rem;flex-wrap:wrap;">
              <button type="submit" class="btn btn-primary">Save Frontend Settings</button>
              <button type="submit" formaction="inbox.php?tab=frontend" name="action" value="reset_frontend" class="btn" onclick="return confirm('Reset all frontend settings to defaults?');">Reset Defaults</button>
            </div>
          </form>
        </section>

      <?php elseif ($activeTab === 'projects'): ?>
        <div class="field-grid" style="align-items:start;">
          <section class="card">
            <h2 style="margin:0 0 0.35rem;">Add New Project</h2>
            <p class="muted" style="margin:0 0 1rem;">Saved to MySQL (<code>projects</code>) and displayed live in React.</p>
            <form method="post">
              <input type="hidden" name="action" value="add_project">
              <input type="hidden" name="csrf_token" value="<?= escape_html($csrfToken) ?>">
              <div class="field">
                <label for="pr-title">Project Title</label>
                <input id="pr-title" name="project_title" type="text" required placeholder="Inventory API Portal">
              </div>
              <div class="field">
                <label for="pr-cat">Stack Category</label>
                <select id="pr-cat" name="project_category">
                  <option value="react-node">React / Node.js</option>
                  <option value="php-laravel">PHP / Laravel</option>
                  <option value="vue-ajax">Vue / jQuery &amp; AJAX</option>
                </select>
              </div>
              <div class="field">
                <label for="pr-img">Preview Image Path / URL</label>
                <input id="pr-img" name="project_image" type="text" value="./images/project-taskpulse.jpg">
              </div>
              <div class="field">
                <label for="pr-stack">Tech Stack (comma separated)</label>
                <input id="pr-stack" name="project_stack" type="text" placeholder="React, Node.js, Express.js, MySQL">
              </div>
              <div class="field">
                <label for="pr-high">Key Highlights (comma separated)</label>
                <input id="pr-high" name="project_highlights" type="text" placeholder="JWT Auth, REST API, Fast Search">
              </div>
              <div class="field">
                <label for="pr-repo">Repository URL</label>
                <input id="pr-repo" name="project_repo" type="url" value="<?= escape_html((string) $frontendSettings['github']) ?>">
              </div>
              <div class="field">
                <label for="pr-desc">Description</label>
                <textarea id="pr-desc" name="project_description" rows="2" required placeholder="Short summary shown on the project card..."></textarea>
              </div>
              <div class="field">
                <label for="pr-arch">Architecture Notes</label>
                <textarea id="pr-arch" name="project_architecture" rows="2" placeholder="Details shown on the Case Study page..."></textarea>
              </div>
              <button type="submit" class="btn btn-primary">Add Project</button>
            </form>
          </section>

          <section style="display:grid;gap:0.9rem;">
            <?php foreach ($dbProjects as $proj): ?>
              <article class="card">
                <div class="msg-head">
                  <div>
                    <strong><?= escape_html((string) $proj['title']) ?></strong>
                    <span class="badge"><?= escape_html((string) $proj['category']) ?></span>
                  </div>
                  <form method="post" class="inline" onsubmit="return confirm('Delete this project?');">
                    <input type="hidden" name="action" value="delete_project">
                    <input type="hidden" name="id" value="<?= (int) $proj['id'] ?>">
                    <input type="hidden" name="csrf_token" value="<?= escape_html($csrfToken) ?>">
                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                  </form>
                </div>
                <p class="muted" style="margin:0.5rem 0 0;"><?= escape_html((string) $proj['description']) ?></p>
              </article>
            <?php endforeach; ?>
          </section>
        </div>

      <?php elseif ($activeTab === 'skills'): ?>
        <div class="field-grid" style="align-items:start;">
          <section class="card">
            <h2 style="margin:0 0 0.35rem;">Add New Skill</h2>
            <p class="muted" style="margin:0 0 1rem;">Saved to MySQL (<code>skills</code>) and synced to React.</p>
            <form method="post">
              <input type="hidden" name="action" value="add_skill">
              <input type="hidden" name="csrf_token" value="<?= escape_html($csrfToken) ?>">
              <div class="field">
                <label for="sk-name">Skill Name</label>
                <input id="sk-name" name="skill_name" type="text" required placeholder="TypeScript">
              </div>
              <div class="field">
                <label for="sk-cat">Category</label>
                <select id="sk-cat" name="skill_category">
                  <option value="frontend">Frontend</option>
                  <option value="backend">Backend &amp; APIs</option>
                  <option value="database">Databases &amp; Tools</option>
                </select>
              </div>
              <div class="field">
                <label for="sk-lvl">Badge Level</label>
                <input id="sk-lvl" name="skill_level" type="text" value="Core" placeholder="Core / Primary / Proficient">
              </div>
              <div class="field">
                <label for="sk-col">Accent Hex Color</label>
                <input id="sk-col" name="skill_color" type="text" value="#818cf8" placeholder="#818cf8">
              </div>
              <div class="field">
                <label for="sk-sum">Summary</label>
                <textarea id="sk-sum" name="skill_summary" rows="2" required placeholder="How you use this technology..."></textarea>
              </div>
              <button type="submit" class="btn btn-primary">Add Skill</button>
            </form>
          </section>

          <section style="display:grid;gap:0.75rem;">
            <?php foreach ($dbSkills as $sk): ?>
              <article class="card" style="padding:1rem 1.15rem;">
                <div class="msg-head">
                  <div>
                    <span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:<?= escape_html((string) $sk['color']) ?>;margin-right:6px;"></span>
                    <strong><?= escape_html((string) $sk['name']) ?></strong>
                    <span class="badge"><?= escape_html((string) $sk['category']) ?> · <?= escape_html((string) $sk['level']) ?></span>
                  </div>
                  <form method="post" class="inline" onsubmit="return confirm('Delete this skill?');">
                    <input type="hidden" name="action" value="delete_skill">
                    <input type="hidden" name="id" value="<?= (int) $sk['id'] ?>">
                    <input type="hidden" name="csrf_token" value="<?= escape_html($csrfToken) ?>">
                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                  </form>
                </div>
                <p class="muted" style="margin:0.45rem 0 0;"><?= escape_html((string) $sk['summary']) ?></p>
              </article>
            <?php endforeach; ?>
          </section>
        </div>

      <?php elseif ($activeTab === 'backend'): ?>
        <section class="card">
          <h2 style="margin:0 0 0.35rem;">Backend, Mail &amp; Rate Limiting</h2>
          <p class="muted" style="margin:0 0 1.25rem;">
            Control PHP <code>mail()</code> notifications and anti-spam rate limiting stored in MySQL.
          </p>

          <form method="post">
            <input type="hidden" name="action" value="save_backend">
            <input type="hidden" name="csrf_token" value="<?= escape_html($csrfToken) ?>">

            <div class="toggle-row" style="grid-template-columns:1fr;">
              <label class="toggle-card">
                <span><strong>Enable Email Notifications</strong><br><span class="muted">Trigger PHP mail() alongside MySQL storage when a message arrives</span></span>
                <input type="checkbox" name="enable_mail" <?= !empty($backendSettings['enable_mail']) ? 'checked' : '' ?>>
              </label>
            </div>

            <div class="field-grid">
              <div class="field">
                <label for="be-admin-email">Admin Notification Email</label>
                <input id="be-admin-email" name="admin_email" type="email" required value="<?= escape_html((string) $backendSettings['admin_email']) ?>">
              </div>
              <div class="field">
                <label for="be-mail-from">Mail From Address</label>
                <input id="be-mail-from" name="mail_from" type="email" required value="<?= escape_html((string) $backendSettings['mail_from']) ?>">
              </div>
              <div class="field">
                <label for="be-rate-max">Rate Limit (Max Submissions per IP)</label>
                <input id="be-rate-max" name="rate_limit_max" type="number" min="1" max="100" required value="<?= (int) $backendSettings['rate_limit_max'] ?>">
              </div>
              <div class="field">
                <label for="be-rate-win">Rate Limit Window (Seconds)</label>
                <input id="be-rate-win" name="rate_limit_window" type="number" min="60" max="86400" required value="<?= (int) $backendSettings['rate_limit_window'] ?>">
              </div>
            </div>

            <button type="submit" class="btn btn-primary">Save Backend Settings</button>
          </form>
        </section>

      <?php elseif ($activeTab === 'security'): ?>
        <div class="field-grid">
          <section class="card">
            <h2 style="margin:0 0 0.35rem;">Change Admin Password</h2>
            <p class="muted" style="margin:0 0 1.25rem;">
              Updates the bcrypt hash stored in <code>site_settings</code> immediately.
            </p>
            <form method="post">
              <input type="hidden" name="action" value="change_password">
              <input type="hidden" name="csrf_token" value="<?= escape_html($csrfToken) ?>">
              <div class="field">
                <label for="sec-cur">Current Password</label>
                <input id="sec-cur" name="current_password" type="password" required autocomplete="current-password">
              </div>
              <div class="field">
                <label for="sec-new">New Password (min 8 chars)</label>
                <input id="sec-new" name="new_password" type="password" minlength="8" required autocomplete="new-password">
              </div>
              <div class="field">
                <label for="sec-con">Confirm New Password</label>
                <input id="sec-con" name="confirm_password" type="password" minlength="8" required autocomplete="new-password">
              </div>
              <button type="submit" class="btn btn-primary">Update Password</button>
            </form>
          </section>

          <section class="card">
            <h2 style="margin:0 0 0.35rem;">Active Security Protections</h2>
            <p class="muted" style="margin:0 0 1rem;">Built-in hardening enabled across DevPort APIs:</p>
            <ul class="muted" style="padding-left:1.2rem;margin:0;display:grid;gap:0.55rem;">
              <li>MySQLi prepared statements for all queries</li>
              <li>Cryptographic CSRF tokens (`hash_equals`) on every POST action</li>
              <li>Strict `HttpOnly` + `SameSite=Lax` session cookies</li>
              <li>Per-IP rate limiting + hidden honeypot field against bots</li>
              <li>URL scheme validation (`http`/`https` only) &amp; XSS HTML escaping</li>
              <li>CSV formula-injection neutralization on exports</li>
            </ul>
          </section>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </main>

  <script>
    (function () {
      var saved = localStorage.getItem('devport-admin-theme');
      if (saved === 'light' || saved === 'dark') {
        document.documentElement.setAttribute('data-theme', saved);
      }
      var btn = document.getElementById('themeToggle');
      if (btn) {
        btn.addEventListener('click', function () {
          var current = document.documentElement.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
          var next = current === 'dark' ? 'light' : 'dark';
          document.documentElement.setAttribute('data-theme', next);
          localStorage.setItem('devport-admin-theme', next);
        });
      }
    })();
  </script>
</body>
</html>
