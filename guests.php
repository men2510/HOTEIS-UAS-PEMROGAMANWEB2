<?php
require 'helpers.php';
require_perm('guests.view');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if ($_POST['op'] === 'save') {                      // CREATE & UPDATE
        $id = (int)($_POST['id'] ?? 0);
        require_perm($id ? 'guests.update' : 'guests.create');
        $d = [trim($_POST['name']), trim($_POST['id_number']), trim($_POST['phone']), trim($_POST['email']), trim($_POST['address'])];
        if ($id) { $d[] = $id; db()->prepare('UPDATE guests SET name=?,id_number=?,phone=?,email=?,address=? WHERE id=?')->execute($d); }
        else     { db()->prepare('INSERT INTO guests (name,id_number,phone,email,address) VALUES (?,?,?,?,?)')->execute($d); }
        flash('Data tamu disimpan.');
    } elseif ($_POST['op'] === 'delete') {              // DELETE
        require_perm('guests.delete');
        try { db()->prepare('DELETE FROM guests WHERE id=?')->execute([(int)$_POST['id']]); flash('Tamu dihapus.'); }
        catch (PDOException $ex) { flash('Tamu tidak bisa dihapus karena memiliki reservasi.', 'err'); }
    }
    redirect('guests.php');
}

$action = $_GET['action'] ?? 'list';
$title = 'Data Tamu';
include 'header.php';

if ($action === 'form' && (can('guests.create') || can('guests.update'))):
    $row = ['id'=>0,'name'=>'','id_number'=>'','phone'=>'','email'=>'','address'=>''];
    if (!empty($_GET['id'])) { $st = db()->prepare('SELECT * FROM guests WHERE id=?'); $st->execute([(int)$_GET['id']]); $row = $st->fetch() ?: $row; }
?>
<div class="card"><h3><?= $row['id'] ? 'Edit' : 'Tambah' ?> Tamu</h3>
<form method="post"><?= csrf_field() ?><input type="hidden" name="op" value="save"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
  <label>Nama Lengkap</label><input name="name" value="<?= e($row['name']) ?>" required>
  <label>No. KTP/Paspor</label><input name="id_number" value="<?= e($row['id_number']) ?>" required>
  <label>Telepon</label><input name="phone" value="<?= e($row['phone']) ?>">
  <label>Email</label><input type="email" name="email" value="<?= e($row['email']) ?>">
  <label>Alamat</label><textarea name="address" rows="3"><?= e($row['address']) ?></textarea>
  <p><button class="btn">Simpan</button> <a class="btn g" href="guests.php">Batal</a></p>
</form></div>
<?php else:
    $rows = db()->query('SELECT * FROM guests ORDER BY name')->fetchAll(); ?>
<div class="card">
  <?php if (can('guests.create')): ?><p><a class="btn" href="?action=form">+ Tambah Tamu</a></p><?php endif; ?>
  <table><tr><th>Nama</th><th>No. ID</th><th>Telepon</th><th>Email</th><th>Aksi</th></tr>
  <?php foreach ($rows as $r): ?>
  <tr><td><?= e($r['name']) ?></td><td><?= e($r['id_number']) ?></td><td><?= e($r['phone']) ?></td><td><?= e($r['email']) ?></td>
    <td>
      <?php if (can('guests.update')): ?><a class="btn y" href="?action=form&id=<?= $r['id'] ?>">Edit</a><?php endif; ?>
      <?php if (can('guests.delete')): ?><form class="inline" method="post" onsubmit="return confirm('Hapus tamu ini?')"><?= csrf_field() ?>
        <input type="hidden" name="op" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn r">Hapus</button></form><?php endif; ?>
    </td></tr>
  <?php endforeach; ?></table></div>
<?php endif; include 'footer.php'; ?>
