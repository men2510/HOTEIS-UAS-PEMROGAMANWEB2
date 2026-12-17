<?php
require 'helpers.php';
require_perm('users.view');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if ($_POST['op'] === 'save') {                      // CREATE & UPDATE
        $id = (int)($_POST['id'] ?? 0);
        require_perm($id ? 'users.update' : 'users.create');
        $name = trim($_POST['name']); $username = trim($_POST['username']); $role = (int)$_POST['role_id']; $pass = $_POST['password'] ?? '';
        try {
            if ($id) {
                db()->prepare('UPDATE users SET name=?,username=?,role_id=? WHERE id=?')->execute([$name, $username, $role, $id]);
                if ($pass !== '') db()->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($pass, PASSWORD_DEFAULT), $id]);
            } else {
                if (strlen($pass) < 6) { flash('Password minimal 6 karakter.', 'err'); redirect('users.php?action=form'); }
                db()->prepare('INSERT INTO users (name,username,password,role_id) VALUES (?,?,?,?)')->execute([$name, $username, password_hash($pass, PASSWORD_DEFAULT), $role]);
            }
            flash('Data pengguna disimpan.');
        } catch (PDOException $ex) { flash('Username sudah dipakai.', 'err'); }
    } elseif ($_POST['op'] === 'delete') {              // DELETE
        require_perm('users.delete');
        if ((int)$_POST['id'] === (int)current_user()['id']) flash('Anda tidak bisa menghapus akun sendiri.', 'err');
        else { db()->prepare('DELETE FROM users WHERE id=?')->execute([(int)$_POST['id']]); flash('Pengguna dihapus.'); }
    }
    redirect('users.php');
}

$action = $_GET['action'] ?? 'list';
$title = 'Manajemen Pengguna';
include 'header.php';

if ($action === 'form' && (can('users.create') || can('users.update'))):
    $row = ['id'=>0,'name'=>'','username'=>'','role_id'=>0];
    if (!empty($_GET['id'])) { $st = db()->prepare('SELECT * FROM users WHERE id=?'); $st->execute([(int)$_GET['id']]); $row = $st->fetch() ?: $row; }
    $roles = db()->query('SELECT id,name FROM roles ORDER BY name')->fetchAll();
?>
<div class="card"><h3><?= $row['id'] ? 'Edit' : 'Tambah' ?> Pengguna</h3>
<form method="post"><?= csrf_field() ?><input type="hidden" name="op" value="save"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
  <label>Nama</label><input name="name" value="<?= e($row['name']) ?>" required>
  <label>Username</label><input name="username" value="<?= e($row['username']) ?>" required>
  <label>Password <?= $row['id'] ? '(kosongkan jika tidak diganti)' : '' ?></label><input type="password" name="password" <?= $row['id'] ? '' : 'required' ?>>
  <label>Role</label><select name="role_id"><?php foreach ($roles as $r) echo '<option value="' . $r['id'] . '" ' . ($r['id']==$row['role_id']?'selected':'') . '>' . e($r['name']) . '</option>'; ?></select>
  <p><button class="btn">Simpan</button> <a class="btn g" href="users.php">Batal</a></p>
</form></div>
<?php else:
    $rows = db()->query('SELECT u.*, r.name AS role_name FROM users u JOIN roles r ON r.id=u.role_id ORDER BY u.name')->fetchAll(); ?>
<div class="card">
  <?php if (can('users.create')): ?><p><a class="btn" href="?action=form">+ Tambah Pengguna</a></p><?php endif; ?>
  <table><tr><th>Nama</th><th>Username</th><th>Role</th><th>Aksi</th></tr>
  <?php foreach ($rows as $r): ?>
  <tr><td><?= e($r['name']) ?></td><td><?= e($r['username']) ?></td><td><span class="badge"><?= e($r['role_name']) ?></span></td>
    <td>
      <?php if (can('users.update')): ?><a class="btn y" href="?action=form&id=<?= $r['id'] ?>">Edit</a><?php endif; ?>
      <?php if (can('users.delete')): ?><form class="inline" method="post" onsubmit="return confirm('Hapus pengguna ini?')"><?= csrf_field() ?>
        <input type="hidden" name="op" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn r">Hapus</button></form><?php endif; ?>
    </td></tr>
  <?php endforeach; ?></table></div>
<?php endif; include 'footer.php'; ?>
