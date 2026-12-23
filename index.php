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
<div class="auth-layout">
  <section class="auth-story">
    <p class="eyebrow">A CLEARER WAY TO LEARN</p>
    <h1>Every brief. One source of truth.</h1>
    <p>Find the latest assignment, see what changed, and get back to doing your best work.</p>
    <img src="assets/courses/hero-learning.jpg" alt="">
  </section>
  <section class="panel auth-card">
    <p class="eyebrow">WELCOME BACK</p>
    <h2>Log in</h2>
    <p class="auth-subtitle">Your courses and latest briefs are waiting.</p>
    <form method="post"><?= csrf() ?>
      <label class="form-label" for="email">Email</label>
      <input class="form-control mb-3" id="email" type="email" name="email" autocomplete="username" required>
      <label class="form-label" for="password">Password</label>
      <input class="form-control mb-3" id="password" type="password" name="password" autocomplete="current-password" required>
      <button class="btn btn-primary w-100">Log in</button>
    </form>
    <p class="auth-note">Demo lecturer and student accounts are ready to explore.</p>
    <p class="mt-3 mb-0">New student? <a href="register.php">Create an account</a></p>
  </section>
</div>
<?php page_end();
