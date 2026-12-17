<?php
require 'helpers.php';
require_perm('roles.manage');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $pdo = db();
    if ($_POST['op'] === 'save') {                      // CREATE & UPDATE role + permission
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name']); $desc = trim($_POST['description']);
        $perms = array_map('intval', $_POST['perms'] ?? []);
        try {
            $pdo->beginTransaction();
            if ($id) { $pdo->prepare('UPDATE roles SET name=?,description=? WHERE id=?')->execute([$name, $desc, $id]); }
            else     { $pdo->prepare('INSERT INTO roles (name,description) VALUES (?,?)')->execute([$name, $desc]); $id = (int)$pdo->lastInsertId(); }

            // Pengaman: role Admin (id=1) selalu memiliki roles.manage agar tidak terkunci
            if ($id === 1) {
                $pid = (int)$pdo->query("SELECT id FROM permissions WHERE code='roles.manage'")->fetchColumn();
                if (!in_array($pid, $perms)) $perms[] = $pid;
            }
            $pdo->prepare('DELETE FROM role_permissions WHERE role_id=?')->execute([$id]);
            $ins = $pdo->prepare('INSERT INTO role_permissions (role_id, permission_id) VALUES (?,?)');
            foreach (array_unique($perms) as $pid) $ins->execute([$id, $pid]);
            $pdo->commit();
            flash('Role & hak akses disimpan.');
        } catch (PDOException $ex) { $pdo->rollBack(); flash('Gagal menyimpan: nama role sudah ada.', 'err'); }
    } elseif ($_POST['op'] === 'delete') {              // DELETE role
        $id = (int)$_POST['id'];
        $cnt = db()->prepare('SELECT COUNT(*) FROM users WHERE role_id=?'); $cnt->execute([$id]);
        if ($id === 1) flash('Role Admin tidak boleh dihapus.', 'err');
        elseif ($cnt->fetchColumn() > 0) flash('Role masih dipakai oleh pengguna.', 'err');
        else { db()->prepare('DELETE FROM roles WHERE id=?')->execute([$id]); flash('Role dihapus.'); }
    }
    redirect('roles.php');
}

$action = $_GET['action'] ?? 'list';
$title = 'Role & Hak Akses (RBAC)';
include 'header.php';

if ($action === 'form'):
    $row = ['id'=>0,'name'=>'','description'=>''];
    $have = [];
    if (!empty($_GET['id'])) {
        $st = db()->prepare('SELECT * FROM roles WHERE id=?'); $st->execute([(int)$_GET['id']]); $row = $st->fetch() ?: $row;
        $st = db()->prepare('SELECT permission_id FROM role_permissions WHERE role_id=?'); $st->execute([$row['id']]); $have = $st->fetchAll(PDO::FETCH_COLUMN);
    }
    $all = db()->query('SELECT * FROM permissions ORDER BY code')->fetchAll();
    $groups = []; foreach ($all as $p) $groups[explode('.', $p['code'])[0]][] = $p;
?>
<div class="card"><h3><?= $row['id'] ? 'Edit' : 'Tambah' ?> Role</h3>
<form method="post"><?= csrf_field() ?><input type="hidden" name="op" value="save"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
  <label>Nama Role</label><input name="name" value="<?= e($row['name']) ?>" required>
  <label>Deskripsi</label><input name="description" value="<?= e($row['description']) ?>">
  <h4>Hak Akses (Permission)</h4>
  <?php foreach ($groups as $g => $ps): ?>
    <div style="margin-bottom:10px"><b><?= e(strtoupper($g)) ?></b><br>
    <?php foreach ($ps as $p): ?>
      <label class="perm"><input type="checkbox" name="perms[]" value="<?= $p['id'] ?>" <?= in_array($p['id'], $have) ? 'checked' : '' ?>>
        <?= e($p['description']) ?> <span class="muted">(<?= e($p['code']) ?>)</span></label>
    <?php endforeach; ?></div>
  <?php endforeach; ?>
  <p><button class="btn">Simpan</button> <a class="btn g" href="roles.php">Batal</a></p>
</form></div>
<?php else:
    $rows = db()->query('SELECT r.*, (SELECT COUNT(*) FROM users u WHERE u.role_id=r.id) AS users,
        (SELECT COUNT(*) FROM role_permissions rp WHERE rp.role_id=r.id) AS perms FROM roles r ORDER BY r.id')->fetchAll(); ?>
<div class="card"><p><a class="btn" href="?action=form">+ Tambah Role</a></p>
  <table><tr><th>Role</th><th>Deskripsi</th><th>Jumlah Permission</th><th>Pengguna</th><th>Aksi</th></tr>
  <?php foreach ($rows as $r): ?>
  <tr><td><b><?= e($r['name']) ?></b></td><td><?= e($r['description']) ?></td><td><?= $r['perms'] ?></td><td><?= $r['users'] ?></td>
    <td><a class="btn y" href="?action=form&id=<?= $r['id'] ?>">Atur Akses</a>
    <?php if ($r['id'] != 1): ?><form class="inline" method="post" onsubmit="return confirm('Hapus role ini?')"><?= csrf_field() ?>
      <input type="hidden" name="op" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn r">Hapus</button></form><?php endif; ?></td></tr>
  <?php endforeach; ?></table></div>
<?php endif; include 'footer.php'; ?>
