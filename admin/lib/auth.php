<?php
require_once dirname(__DIR__, 2) . '/api/security_helper.php';

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') == '443');
    session_set_cookie_params([
        'httponly' => true,
        'secure'   => $isHttps,
        'samesite' => 'Lax',
    ]);
    session_start();
}

const ADMIN_IDLE_TIMEOUT = 1800; // 30 minutes

function admin_root(): string {
    return dirname(__DIR__, 2);
}

function admin_config(): array {
    $p = admin_root() . '/config/admin.php';
    return file_exists($p) ? require $p : ['username' => 'admin', 'password_hash' => ''];
}

function admin_is_default_password(): bool {
    $cfg = admin_config();
    return !empty($cfg['password_hash']) && password_verify('Hayatt@2026', $cfg['password_hash']);
}

function admin_validate_password(string $pass): ?string {
    if (strlen($pass) < 10) return 'Password must be at least 10 characters long.';
    if (!preg_match('/[A-Z]/', $pass)) return 'Password must include at least one uppercase letter.';
    if (!preg_match('/[a-z]/', $pass)) return 'Password must include at least one lowercase letter.';
    if (!preg_match('/[0-9]/', $pass)) return 'Password must include at least one number.';
    if (!preg_match('/[^A-Za-z0-9]/', $pass)) return 'Password must include at least one symbol (e.g. @ # ! $).';
    return null;
}

function admin_is_logged_in(): bool {
    if (empty($_SESSION['hayatt_admin_user'])) return false;
    $last = (int)($_SESSION['hayatt_last_activity'] ?? 0);
    if ($last > 0 && (time() - $last) > ADMIN_IDLE_TIMEOUT) {
        $user = $_SESSION['hayatt_admin_user'];
        $_SESSION = [];
        session_destroy();
        hayatt_log_security('session_timeout', 'Idle timeout after 30 minutes.', 'info', $user);
        return false;
    }
    $_SESSION['hayatt_last_activity'] = time();
    return true;
}

function admin_require_login(): void {
    if (!admin_is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function admin_csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf_token'];
}

function admin_verify_csrf(): bool {
    $sent = (string)($_POST['csrf_token'] ?? '');
    return $sent !== '' && hash_equals(admin_csrf_token(), $sent);
}

function e($s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function admin_flash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function admin_get_flash(): ?array {
    if (empty($_SESSION['flash'])) return null;
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}

function admin_default_pw_banner(): string {
    if (!admin_is_default_password()) return '';
    return '<div class="flash flash-error">Security Warning: You are still using the temporary default password. Please <a href="settings.php" style="text-decoration:underline;color:inherit;">change it now in Settings</a>.</div>';
}

function admin_load_enquiries(): array {
    $file = admin_root() . '/storage/submissions.jsonl';
    if (!file_exists($file)) return [];
    $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $items = [];
    foreach ($lines as $i => $line) {
        $row = json_decode($line, true);
        if (is_array($row)) {
            if (empty($row['id'])) $row['id'] = 'row-' . $i;
            if (empty($row['status'])) $row['status'] = 'new';
            $items[] = $row;
        }
    }
    usort($items, fn($a, $b) => strcmp($b['timestamp'] ?? '', $a['timestamp'] ?? ''));
    return $items;
}

function admin_save_enquiries(array $items): void {
    $dir = hayatt_ensure_storage();
    $out = '';
    foreach ($items as $it) {
        $out .= json_encode($it, JSON_UNESCAPED_UNICODE) . PHP_EOL;
    }
    file_put_contents($dir . '/submissions.jsonl', $out, LOCK_EX);
}

function admin_load_blogs(): array {
    $file = admin_root() . '/storage/blogs.json';
    if (!file_exists($file)) return [];
    $data = json_decode(file_get_contents($file), true);
    return is_array($data) ? $data : [];
}

function admin_save_blogs(array $blogs): void {
    usort($blogs, fn($a, $b) => strcmp($b['date'] ?? '', $a['date'] ?? ''));
    $dir = hayatt_ensure_storage();
    file_put_contents($dir . '/blogs.json', json_encode(array_values($blogs), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
}

function admin_load_security_logs(): array {
    $file = admin_root() . '/storage/security.jsonl';
    if (!file_exists($file)) return [];
    $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $items = [];
    foreach ($lines as $line) {
        $row = json_decode($line, true);
        if (is_array($row)) $items[] = $row;
    }
    usort($items, fn($a, $b) => strcmp($b['timestamp'] ?? '', $a['timestamp'] ?? ''));
    return $items;
}

function hayatt_sanitize_blog_html(string $html): string {
    $allowed = '<h2><h3><h4><h5><p><br><ul><ol><li><strong><b><em><i><a><blockquote><table><thead><tbody><tr><th><td><img>';
    $clean = strip_tags($html, $allowed);
    // Remove inline event handlers (on*="...") and javascript:/vbscript:/data: URIs
    $clean = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean);
    $clean = preg_replace('/(href|src)\s*=\s*(["\'])\s*(?:javascript|vbscript|data):[^"\']*\2/i', '$1="#"', $clean);
    return trim($clean);
}
