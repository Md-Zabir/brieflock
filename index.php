<?php
require 'config.php';
if (isset($_SESSION['user'])) go(home($_SESSION['user']));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = row('SELECT * FROM users WHERE email = ?', [post('email')]);
    if ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => $u['id'], 'name' => $u['name'], 'role' => $u['role']];
        go(home($u));
    }
    flash('Wrong email or password.', 'danger');
    go('index.php');
}
page_start('Log in'); ?>
<div class="panel narrow">
  <h1>Log in</h1>
  <p class="text-secondary">Always work from the latest assignment brief.</p>
  <form method="post"><?= csrf() ?>
    <label class="form-label" for="email">Email</label>
    <input class="form-control mb-3" id="email" type="email" name="email" required>
    <label class="form-label" for="password">Password</label>
    <input class="form-control mb-3" id="password" type="password" name="password" required>
    <button class="btn btn-primary w-100">Log in</button>
  </form>
  <p class="mt-3 mb-0">New student? <a href="register.php">Create an account</a></p>
</div>
<?php page_end();
