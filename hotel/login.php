<?php
require 'helpers.php';
if (current_user()) redirect('index.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $st = db()->prepare('SELECT * FROM users WHERE username = ?');
    $st->execute([trim($_POST['username'] ?? '')]);
    $user = $st->fetch();
    if ($user && password_verify($_POST['password'] ?? '', $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['uid'] = $user['id'];
        redirect('index.php');
    }
    $error = 'Username atau password salah.';
}
$title = 'Login';
include 'header.php';
?>
<div style="max-width:380px;margin:80px auto" class="card">
  <h2>🏨 Login Sistem Hotel</h2>
  <?php if ($error): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>
  <form method="post"><?= csrf_field() ?>
    <label>Username</label><input name="username" required autofocus>
    <label>Password</label><input type="password" name="password" required>
    <p><button class="btn" style="width:100%">Masuk</button></p>
  </form>
  <p class="muted">Demo: admin / resepsionis / manajer &mdash; password: <code>password123</code></p>
</div>
<?php include 'footer.php'; ?>
