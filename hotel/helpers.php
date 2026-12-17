<?php
session_start();
require_once __DIR__ . '/config.php';

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function redirect(string $url): never { header("Location: $url"); exit; }
function rupiah($n): string { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }
function flash(string $msg, string $type = 'ok'): void { $_SESSION['flash'] = ['m' => $msg, 't' => $type]; }

/* ---------- CSRF ---------- */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419); exit('Token CSRF tidak valid.');
    }
}

/* ---------- Auth ---------- */
function current_user(): ?array {
    static $user = false;
    if ($user !== false) return $user;
    if (empty($_SESSION['uid'])) return $user = null;
    $st = db()->prepare('SELECT u.*, r.name AS role_name FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?');
    $st->execute([$_SESSION['uid']]);
    return $user = ($st->fetch() ?: null);
}
function require_login(): void { if (!current_user()) redirect('login.php'); }

/* ---------- RBAC ---------- */
// Permission selalu dibaca dari database pada tiap request,
// sehingga perubahan hak akses oleh Admin langsung berlaku.
function perms(): array {
    static $p = null;
    if ($p !== null) return $p;
    $u = current_user();
    if (!$u) return $p = [];
    $st = db()->prepare('SELECT p.code FROM role_permissions rp JOIN permissions p ON p.id = rp.permission_id WHERE rp.role_id = ?');
    $st->execute([$u['role_id']]);
    return $p = $st->fetchAll(PDO::FETCH_COLUMN);
}
function can(string $code): bool { return in_array($code, perms(), true); }
function require_perm(string $code): void {
    require_login();
    if (!can($code)) {
        http_response_code(403);
        $title = 'Akses Ditolak';
        include __DIR__ . '/header.php';
        echo '<div class="card"><h2>403 - Akses Ditolak</h2><p>Role <b>' . e(current_user()['role_name']) .
             '</b> tidak memiliki izin <code>' . e($code) . '</code>.</p><a class="btn" href="index.php">Kembali</a></div>';
        include __DIR__ . '/footer.php';
        exit;
    }
}
