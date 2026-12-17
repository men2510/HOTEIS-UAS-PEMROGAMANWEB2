<?php
require 'helpers.php';
require_perm('rooms.view');
$statuses = ['tersedia', 'terisi', 'perawatan'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if ($_POST['op'] === 'save') {                      // CREATE & UPDATE
        $id = (int)($_POST['id'] ?? 0);
        require_perm($id ? 'rooms.update' : 'rooms.create');
        $d = [trim($_POST['room_number']), trim($_POST['type']), (float)$_POST['price'],
              in_array($_POST['status'], $statuses) ? $_POST['status'] : 'tersedia', trim($_POST['description'])];
        try {
            if ($id) { $d[] = $id; db()->prepare('UPDATE rooms SET room_number=?,type=?,price=?,status=?,description=? WHERE id=?')->execute($d); }
            else     { db()->prepare('INSERT INTO rooms (room_number,type,price,status,description) VALUES (?,?,?,?,?)')->execute($d); }
            flash('Data kamar disimpan.');
        } catch (PDOException $ex) { flash('Gagal menyimpan: nomor kamar sudah dipakai.', 'err'); }
    } elseif ($_POST['op'] === 'delete') {              // DELETE
        require_perm('rooms.delete');
        try { db()->prepare('DELETE FROM rooms WHERE id=?')->execute([(int)$_POST['id']]); flash('Kamar dihapus.'); }
        catch (PDOException $ex) { flash('Kamar tidak bisa dihapus karena masih dipakai reservasi.', 'err'); }
    }
    redirect('rooms.php');
}

$action = $_GET['action'] ?? 'list';
$title = 'Manajemen Kamar';
include 'header.php';

if ($action === 'form' && (can('rooms.create') || can('rooms.update'))):
    $row = ['id'=>0,'room_number'=>'','type'=>'Standard','price'=>0,'status'=>'tersedia','description'=>''];
    if (!empty($_GET['id'])) { $st = db()->prepare('SELECT * FROM rooms WHERE id=?'); $st->execute([(int)$_GET['id']]); $row = $st->fetch() ?: $row; }
?>
<div class="card"><h3><?= $row['id'] ? 'Edit' : 'Tambah' ?> Kamar</h3>
<form method="post"><?= csrf_field() ?><input type="hidden" name="op" value="save"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
  <label>Nomor Kamar</label><input name="room_number" value="<?= e($row['room_number']) ?>" required>
  <label>Tipe</label><select name="type"><?php foreach (['Standard','Deluxe','Suite'] as $t) echo '<option ' . ($row['type']===$t?'selected':'') . '>' . $t . '</option>'; ?></select>
  <label>Harga per Malam</label><input type="number" name="price" min="0" value="<?= e($row['price']) ?>" required>
  <label>Status</label><select name="status"><?php foreach ($statuses as $s) echo '<option ' . ($row['status']===$s?'selected':'') . '>' . $s . '</option>'; ?></select>
  <label>Deskripsi</label><textarea name="description" rows="3"><?= e($row['description']) ?></textarea>
  <p><button class="btn">Simpan</button> <a class="btn g" href="rooms.php">Batal</a></p>
</form></div>
<?php else:                                              // READ
    $rows = db()->query('SELECT * FROM rooms ORDER BY room_number')->fetchAll(); ?>
<div class="card">
  <?php if (can('rooms.create')): ?><p><a class="btn" href="?action=form">+ Tambah Kamar</a></p><?php endif; ?>
  <table><tr><th>No</th><th>Tipe</th><th>Harga/Malam</th><th>Status</th><th>Deskripsi</th><th>Aksi</th></tr>
  <?php foreach ($rows as $r): ?>
  <tr><td><?= e($r['room_number']) ?></td><td><?= e($r['type']) ?></td><td><?= rupiah($r['price']) ?></td>
    <td><span class="badge"><?= e($r['status']) ?></span></td><td><?= e($r['description']) ?></td>
    <td>
      <?php if (can('rooms.update')): ?><a class="btn y" href="?action=form&id=<?= $r['id'] ?>">Edit</a><?php endif; ?>
      <?php if (can('rooms.delete')): ?><form class="inline" method="post" onsubmit="return confirm('Hapus kamar ini?')"><?= csrf_field() ?>
        <input type="hidden" name="op" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn r">Hapus</button></form><?php endif; ?>
    </td></tr>
  <?php endforeach; ?></table></div>
<?php endif; include 'footer.php'; ?>
