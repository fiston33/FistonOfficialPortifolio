<?php
declare(strict_types=1);

$CFG = require __DIR__ . '/../config.php';
if ($d = getenv('PORTAL_DB_DRIVER')) { $CFG['db_driver'] = $d; }   // handy for local testing
date_default_timezone_set($CFG['timezone'] ?? 'UTC');

ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }

const EMOJIS = ['❤️', '👍', '🔥', '😂', '👏'];

function cfg(string $k) { global $CFG; return $CFG[$k] ?? null; }

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    if (cfg('db_driver') === 'sqlite') {
        $path = cfg('sqlite_path');
        if (!is_dir(dirname($path))) mkdir(dirname($path), 0775, true);
        $pdo = new PDO('sqlite:' . $path);
        $pdo->exec('PRAGMA foreign_keys = ON');
    } else {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', cfg('db_host'), cfg('db_name'));
        $pdo = new PDO($dsn, cfg('db_user'), cfg('db_pass'));
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement {
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function now(): string { return date('Y-m-d H:i:s'); }
function installed(): bool { return is_file(__DIR__ . '/../data/installed.lock'); }

function me(): ?array {
    static $u = false;
    if ($u !== false) return $u;
    $u = null;
    if (!empty($_SESSION['uid'])) {
        $u = q('SELECT id, name, email, phone, role FROM users WHERE id = ?', [$_SESSION['uid']])->fetch() ?: null;
        if ($u) q('UPDATE users SET last_seen = ? WHERE id = ?', [now(), $u['id']]);
    }
    return $u;
}
function is_admin(): bool { return (me()['role'] ?? '') === 'admin'; }

function require_login(): void {
    if (!me()) { header('Location: login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? 'index.php')); exit; }
}
function require_admin(): void {
    require_login();
    if (!is_admin()) { http_response_code(403); exit('Admins only.'); }
}

function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf() . '">'; }
function check_csrf(): void {
    $t = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
    if (!is_string($t) || !hash_equals(csrf(), $t)) {
        http_response_code(419);
        exit('Your session expired. Please go back, refresh and try again.');
    }
}

function json_out($data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function safe_url(?string $u): string { return preg_match('~^https?://~i', (string)$u) ? (string)$u : ''; }
function initials(string $name): string {
    $p = preg_split('/\s+/', trim($name)) ?: [''];
    return strtoupper(mb_substr($p[0], 0, 1) . (isset($p[1]) ? mb_substr($p[1], 0, 1) : ''));
}
function ago(string $dt): string {
    $s = time() - strtotime($dt);
    if ($s < 60) return 'just now';
    if ($s < 3600) return floor($s / 60) . 'm ago';
    if ($s < 86400) return floor($s / 3600) . 'h ago';
    if ($s < 604800) return floor($s / 86400) . 'd ago';
    return date('j M Y', strtotime($dt));
}
function flash(?string $msg = null): ?string {
    if ($msg !== null) { $_SESSION['flash'] = $msg; return null; }
    $m = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $m;
}

/** Reaction counts for a set of post ids: [post_id => [emoji => n]] and the viewer's own reaction. */
function reactions_for(array $ids): array {
    if (!$ids) return [[], []];
    $in = implode(',', array_fill(0, count($ids), '?'));
    $counts = [];
    foreach (q("SELECT post_id, emoji, COUNT(*) n FROM reactions WHERE post_id IN ($in) GROUP BY post_id, emoji", $ids) as $r) {
        $counts[$r['post_id']][$r['emoji']] = (int)$r['n'];
    }
    $mine = [];
    if ($u = me()) {
        foreach (q("SELECT post_id, emoji FROM reactions WHERE user_id = ? AND post_id IN ($in)", array_merge([$u['id']], $ids)) as $r) {
            $mine[$r['post_id']] = $r['emoji'];
        }
    }
    return [$counts, $mine];
}

// Send visitors to the installer until setup is done
$script = basename($_SERVER['SCRIPT_NAME'] ?? '');
if (!installed() && $script !== 'install.php' && PHP_SAPI !== 'cli') {
    if ($script === 'api.php') json_out(['error' => 'not_installed'], 503);
    header('Location: install.php'); exit;
}
