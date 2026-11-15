<?php
// Shared security helpers: sessions, CSRF, RBAC checks, audit log.
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

const ROLE_LABELS = [
    'admin'   => 'Administrator',
    'dean'    => 'Dean / Department Head',
    'faculty' => 'Faculty / Instructor',
    'student' => 'Student',
];
// Set BASE_URL to '' when the site is served from the web root,
// or e.g. '/grading-system' when it lives in a sub-folder.
const BASE_URL = '/grading_management';
const ROLE_HOME = [
    'admin'   => BASE_URL . '/admin/',
    'dean'    => BASE_URL . '/dean/',
    'faculty' => BASE_URL . '/faculty/',
    'student' => BASE_URL . '/student/',
];

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400); die('Invalid or expired form. Go back and try again.');
    }
}

function flash(string $msg, string $type = 'ok'): void { $_SESSION['flash'][] = [$msg, $type]; }
function pull_flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

function audit(PDO $pdo, string $action, string $details = ''): void {
    $pdo->prepare("INSERT INTO audit_logs (user_id, action, details, ip) VALUES (?,?,?,?)")
        ->execute([$_SESSION['user_id'] ?? null, $action, $details, $_SERVER['REMOTE_ADDR'] ?? '']);
}

// Must be signed in AND still active in the database (deactivation takes effect immediately).
function require_login(): void {
    global $pdo;
    if (empty($_SESSION['user_id'])) { header('Location: ' . BASE_URL . '/index.php'); exit; }
    $st = $pdo->prepare("SELECT role, is_active FROM users WHERE id = ?");
    $st->execute([$_SESSION['user_id']]);
    $u = $st->fetch();
    if (!$u || !$u['is_active']) { session_destroy(); header('Location: ' . BASE_URL . '/index.php'); exit; }
    $_SESSION['role'] = $u['role'];
}

// Gate a page to one or more roles.
function require_role(string ...$roles): void {
    require_login();
    if (!in_array($_SESSION['role'], $roles, true)) {
        http_response_code(403);
        $home = ROLE_HOME[$_SESSION['role']] ?? (BASE_URL . '/index.php');
        die('<div style="font-family:sans-serif;max-width:420px;margin:15vh auto;text-align:center">
             <h1>403 &ndash; Access denied</h1><p>Your role is not allowed to open this page.</p>
             <a href="' . e($home) . '">Go to my dashboard</a></div>');
    }
}