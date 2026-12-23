<?php
require 'config.php';
if (isset($_SESSION['user'])) go(home($_SESSION['user']));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = post('name');
    $email = post('email');
    $pass = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if ($name === '' || strlen($name) > 100 || strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('Enter your name and a valid email address.', 'danger');
    } elseif (strlen($pass) < 8 || strlen($pass) > 72) {
        flash('Password must be 8 to 72 characters.', 'danger');
    } elseif (row('SELECT id FROM users WHERE email = ?', [$email])) {
        flash('That email is already registered.', 'danger');
    } else {
        // Public registration only ever creates students
        q("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, 'student')",
          [$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
        flash('Account created. You can log in now.');
        go('index.php');
    }
    go('register.php');
}
page_start('Register'); ?>
<div class="auth-layout">
  <section class="auth-story">
    <p class="eyebrow">YOUR NEXT CHAPTER</p>
    <h1>Stay in the loop. Focus on the work.</h1>
    <p>Create your student account to follow every brief update and keep your assignment history close.</p>
    <img src="assets/courses/hero-learning.jpg" alt="">
  </section>
  <section class="panel auth-card">
    <p class="eyebrow">JOIN BRIEFLOCK</p>
    <h2>Student registration</h2>
    <p class="auth-subtitle">A few details and you’re ready to go.</p>
    <form method="post"><?= csrf() ?>
      <label class="form-label" for="name">Full name</label>
      <input class="form-control mb-3" id="name" name="name" autocomplete="name" maxlength="100" required>
      <label class="form-label" for="email">Email</label>
      <input class="form-control mb-3" id="email" type="email" name="email" autocomplete="email" maxlength="150" required>
      <label class="form-label" for="password">Password (at least 8 characters)</label>
      <input class="form-control mb-3" id="password" type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required>
      <button class="btn btn-primary w-100">Create account</button>
    </form>
    <p class="mt-3 mb-0"><a href="index.php">Back to log in</a></p>
  </section>
</div>
<?php page_end();
