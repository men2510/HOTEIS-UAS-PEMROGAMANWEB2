<?php
require 'helpers.php';
require_perm('reservations.view');
$statuses = ['booked', 'checkin', 'checkout', 'cancel'];

// Sinkronkan status kamar mengikuti status reservasi
function sync_room(int $roomId, string $resStatus): void {
    $roomStatus = $resStatus === 'checkin' ? 'terisi' : (in_array($resStatus, ['checkout', 'cancel']) ? 'tersedia' : null);
    if ($roomStatus) db()->prepare("UPDATE rooms SET status=? WHERE id=? AND status<>'perawatan'")->execute([$roomStatus, $roomId]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if ($_POST['op'] === 'save') {                      // CREATE & UPDATE
        $id = (int)($_POST['id'] ?? 0);
        require_perm($id ? 'reservations.update' : 'reservations.create');
        $guest = (int)$_POST['guest_id']; $room = (int)$_POST['room_id'];
        $in = $_POST['check_in']; $out = $_POST['check_out'];
        $status = in_array($_POST['status'], $statuses) ? $_POST['status'] : 'booked';
        $nights = (int)((strtotime($out) - strtotime($in)) / 86400);
        if ($nights < 1) { flash('Tanggal check-out harus setelah check-in.', 'err'); redirect('reservations.php?action=form&id=' . $id); }

        // Cegah double booking
        $st = db()->prepare("SELECT COUNT(*) FROM reservations WHERE room_id=? AND id<>? AND status IN ('booked','checkin') AND check_in < ? AND check_out > ?");
        $st->execute([$room, $id, $out, $in]);
        if ($st->fetchColumn() > 0 && in_array($status, ['booked', 'checkin'])) {
            flash('Kamar sudah dipesan pada rentang tanggal tersebut.', 'err'); redirect('reservations.php?action=form&id=' . $id);
        }
        $p = db()->prepare('SELECT price FROM rooms WHERE id=?'); $p->execute([$room]);
        $total = $nights * (float)$p->fetchColumn();

        if ($id) {
            db()->prepare('UPDATE reservations SET guest_id=?,room_id=?,check_in=?,check_out=?,total_price=?,status=? WHERE id=?')
                ->execute([$guest, $room, $in, $out, $total, $status, $id]);
        } else {
            db()->prepare('INSERT INTO reservations (guest_id,room_id,check_in,check_out,total_price,status,created_by) VALUES (?,?,?,?,?,?,?)')
                ->execute([$guest, $room, $in, $out, $total, $status, current_user()['id']]);
        }
        sync_room($room, $status);
        flash("Reservasi disimpan ($nights malam, " . rupiah($total) . ').');
    } elseif ($_POST['op'] === 'delete') {              // DELETE
        require_perm('reservations.delete');
        db()->prepare('DELETE FROM reservations WHERE id=?')->execute([(int)$_POST['id']]);
        flash('Reservasi dihapus.');
    }
    redirect('reservations.php');
}

$action = $_GET['action'] ?? 'list';
$title = 'Reservasi';
include 'header.php';

if ($action === 'form' && (can('reservations.create') || can('reservations.update'))):
    $row = ['id'=>0,'guest_id'=>0,'room_id'=>0,'check_in'=>date('Y-m-d'),'check_out'=>date('Y-m-d', strtotime('+1 day')),'status'=>'booked'];
    if (!empty($_GET['id'])) { $st = db()->prepare('SELECT * FROM reservations WHERE id=?'); $st->execute([(int)$_GET['id']]); $row = $st->fetch() ?: $row; }
    $guests = db()->query('SELECT id,name FROM guests ORDER BY name')->fetchAll();
    $rooms  = db()->query('SELECT id,room_number,type,price,status FROM rooms ORDER BY room_number')->fetchAll();
?>
<div class="card"><h3><?= $row['id'] ? 'Edit' : 'Buat' ?> Reservasi</h3>
<form method="post"><?= csrf_field() ?><input type="hidden" name="op" value="save"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
  <label>Tamu</label><select name="guest_id" required><?php foreach ($guests as $g) echo '<option value="' . $g['id'] . '" ' . ($g['id']==$row['guest_id']?'selected':'') . '>' . e($g['name']) . '</option>'; ?></select>
  <label>Kamar</label><select name="room_id" required><?php foreach ($rooms as $r) echo '<option value="' . $r['id'] . '" ' . ($r['id']==$row['room_id']?'selected':'') . '>' . e($r['room_number'] . ' - ' . $r['type'] . ' (' . rupiah($r['price']) . ') [' . $r['status'] . ']') . '</option>'; ?></select>
  <div class="grid"><div><label>Check-in</label><input type="date" name="check_in" value="<?= e($row['check_in']) ?>" required></div>
  <div><label>Check-out</label><input type="date" name="check_out" value="<?= e($row['check_out']) ?>" required></div></div>
  <label>Status</label><select name="status"><?php foreach ($statuses as $s) echo '<option ' . ($row['status']===$s?'selected':'') . '>' . $s . '</option>'; ?></select>
  <p class="muted">Total biaya dihitung otomatis: jumlah malam &times; harga kamar.</p>
  <p><button class="btn">Simpan</button> <a class="btn g" href="reservations.php">Batal</a></p>
</form></div>
<?php else:
    $rows = db()->query('SELECT rs.*, g.name AS guest, r.room_number FROM reservations rs
        JOIN guests g ON g.id=rs.guest_id JOIN rooms r ON r.id=rs.room_id ORDER BY rs.check_in DESC')->fetchAll(); ?>
<div class="card">
  <?php if (can('reservations.create')): ?><p><a class="btn" href="?action=form">+ Reservasi Baru</a></p><?php endif; ?>
  <table><tr><th>Tamu</th><th>Kamar</th><th>Check-in</th><th>Check-out</th><th>Total</th><th>Status</th><th>Aksi</th></tr>
  <?php foreach ($rows as $r): ?>
  <tr><td><?= e($r['guest']) ?></td><td><?= e($r['room_number']) ?></td><td><?= e($r['check_in']) ?></td><td><?= e($r['check_out']) ?></td>
    <td><?= rupiah($r['total_price']) ?></td><td><span class="badge"><?= e($r['status']) ?></span></td>
    <td>
      <?php if (can('reservations.update')): ?><a class="btn y" href="?action=form&id=<?= $r['id'] ?>">Edit</a><?php endif; ?>
      <?php if (can('reservations.delete')): ?><form class="inline" method="post" onsubmit="return confirm('Hapus reservasi ini?')"><?= csrf_field() ?>
        <input type="hidden" name="op" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn r">Hapus</button></form><?php endif; ?>
    </td></tr>
  <?php endforeach; ?></table></div>
<?php endif; include 'footer.php'; ?>
