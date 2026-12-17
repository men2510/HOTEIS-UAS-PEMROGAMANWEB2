<?php
$u = current_user();
$menu = [
    ['index.php',        'Dashboard',  'dashboard.view'],
    ['rooms.php',        'Kamar',      'rooms.view'],
    ['guests.php',       'Tamu',       'guests.view'],
    ['reservations.php', 'Reservasi',  'reservations.view'],
    ['users.php',        'Pengguna',   'users.view'],
    ['roles.php',        'Role & Akses (RBAC)', 'roles.manage'],
];
$here = basename($_SERVER['SCRIPT_NAME']);
?><!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Sistem Informasi Hotel') ?> | Hotel IS</title>
<style>
*{box-sizing:border-box}body{margin:0;font-family:system-ui,Segoe UI,Arial,sans-serif;background:#f3f4f6;color:#1f2937}
.side{position:fixed;inset:0 auto 0 0;width:230px;background:#1e293b;color:#cbd5e1;padding:18px 0;overflow:auto}
.side h1{font-size:18px;color:#fff;margin:0 18px 18px}
.side a{display:block;padding:10px 18px;color:#cbd5e1;text-decoration:none;font-size:14px}
.side a:hover,.side a.on{background:#334155;color:#fff}
.main{margin-left:230px;padding:22px}
.top{display:flex;justify-content:space-between;align-items:center;margin-bottom:16px}
.card{background:#fff;border-radius:10px;padding:18px;box-shadow:0 1px 3px #0001;margin-bottom:16px}
table{width:100%;border-collapse:collapse;font-size:14px}th,td{padding:9px 8px;border-bottom:1px solid #e5e7eb;text-align:left}
th{background:#f9fafb}
.btn{display:inline-block;padding:7px 13px;background:#2563eb;color:#fff;border:0;border-radius:6px;text-decoration:none;font-size:13px;cursor:pointer}
.btn.g{background:#6b7280}.btn.r{background:#dc2626}.btn.y{background:#d97706}
label{display:block;margin:10px 0 4px;font-size:13px;font-weight:600}
input,select,textarea{width:100%;padding:8px;border:1px solid #d1d5db;border-radius:6px;font-size:14px}
input[type=checkbox]{width:auto}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px}
.stat{font-size:28px;font-weight:700}.muted{color:#6b7280;font-size:13px}
.alert{padding:10px 14px;border-radius:6px;margin-bottom:14px;font-size:14px}
.alert.ok{background:#dcfce7;color:#166534}.alert.err{background:#fee2e2;color:#991b1b}
.badge{padding:2px 8px;border-radius:99px;font-size:12px;background:#e5e7eb}
form.inline{display:inline}
.perm{display:inline-block;width:49%;font-weight:400}
@media(max-width:800px){.side{position:static;width:auto}.main{margin:0}}
</style></head><body>
<?php if ($u): ?>
<div class="side"><h1>🏨 Hotel IS</h1>
<?php foreach ($menu as [$href, $label, $perm]): if (!can($perm)) continue; ?>
  <a href="<?= $href ?>" class="<?= $here === $href ? 'on' : '' ?>"><?= e($label) ?></a>
<?php endforeach; ?>
<a href="logout.php">Keluar</a></div>
<?php endif; ?>
<div class="<?= $u ? 'main' : '' ?>">
<?php if ($u): ?>
<div class="top"><h2 style="margin:0"><?= e($title ?? '') ?></h2>
<div class="muted"><?= e($u['name']) ?> &middot; <span class="badge"><?= e($u['role_name']) ?></span></div></div>
<?php endif;
if (!empty($_SESSION['flash'])) { $f = $_SESSION['flash']; unset($_SESSION['flash']);
    echo '<div class="alert ' . e($f['t']) . '">' . e($f['m']) . '</div>'; } ?>
