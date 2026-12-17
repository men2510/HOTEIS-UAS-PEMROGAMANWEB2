<?php
require 'helpers.php';
require_perm('dashboard.view');
$title = 'Dashboard';
$q = fn($sql) => db()->query($sql)->fetchColumn();
include 'header.php';
?>
<div class="grid">
  <?php if (can('rooms.view')): ?>
  <div class="card"><div class="muted">Total Kamar</div><div class="stat"><?= $q('SELECT COUNT(*) FROM rooms') ?></div></div>
  <div class="card"><div class="muted">Kamar Tersedia</div><div class="stat"><?= $q("SELECT COUNT(*) FROM rooms WHERE status='tersedia'") ?></div></div>
  <?php endif; if (can('guests.view')): ?>
  <div class="card"><div class="muted">Total Tamu</div><div class="stat"><?= $q('SELECT COUNT(*) FROM guests') ?></div></div>
  <?php endif; if (can('reservations.view')): ?>
  <div class="card"><div class="muted">Reservasi Aktif</div><div class="stat"><?= $q("SELECT COUNT(*) FROM reservations WHERE status IN ('booked','checkin')") ?></div></div>
  <div class="card"><div class="muted">Pendapatan (checkout)</div><div class="stat" style="font-size:20px"><?= rupiah($q("SELECT COALESCE(SUM(total_price),0) FROM reservations WHERE status='checkout'")) ?></div></div>
  <?php endif; ?>
</div>
<div class="card"><h3>Hak akses Anda (<?= e(current_user()['role_name']) ?>)</h3>
<?php foreach (perms() as $p) echo '<span class="badge">' . e($p) . '</span> '; ?></div>
<?php include 'footer.php'; ?>
