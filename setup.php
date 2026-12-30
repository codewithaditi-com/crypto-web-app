<?php
declare(strict_types=1);
define('COIN_AREA', 'admin');
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$adminCount = (int)db_query('SELECT COUNT(*) FROM admins')->fetchColumn();
if ($adminCount > 0) {
    http_response_code(403);
    render_admin_head('Setup Locked', '');
    echo '<div class="auth-shell"><div class="card card-lg">'
        . '<h1 class="headline-lg">Admin setup is locked</h1>'
        . '<p class="body-md muted">An admin account already exists. Please delete <code>admin/setup.php</code> from your server for extra security.</p>'
        . '<a href="login.php" class="btn btn-primary btn-block">Go to Admin Login</a>'
        . '</div></div>';
    render_admin_foot();
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $username = post_str('username', 60);
    $email    = strtolower(post_str('email', 190));
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['confirm_password'] ?? '');

    if (!preg_match('/^[a-zA-Z0-9_.-]{3,60}$/', $username)) {
        $error = 'Username must be 3–60 characters (letters, numbers, underscore, dot, hyphen).';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid admin email address.';
    } elseif (strlen($password) < 10) {
        $error = 'Admin password must be at least 10 characters long.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        db_query(
            'INSERT INTO admins (username, email, password_hash) VALUES (?, ?, ?)',
            [$username, $email, password_hash($password, PASSWORD_DEFAULT)]
        );
        login_admin_session((int)db()->lastInsertId());
        flash_set('success', 'Admin account created! Delete admin/setup.php from your server now.');
        redirect('index.php');
    }
}

render_admin_head('First-Time Admin Setup', '');
?>
<div class="auth-shell">
  <div class="card card-lg">
    <div class="auth-heading">
      <span class="badge badge-admin" style="align-self:center">ONE-TIME SETUP</span>
      <h1 class="headline-lg">Create Admin Account</h1>
      <p class="body-md muted">This page permanently locks after creating your first admin.</p>
    </div>

    <?php if ($error !== ''): ?>
      <div class="alert alert-error" role="alert">
        <span class="material-symbols-outlined" aria-hidden="true">error</span>
        <span><?=e($error)?></span>
      </div>
    <?php endif; ?>

    <form method="post" class="form-stack">
      <?=csrf_field()?>
      <div class="field">
        <label for="st-user">Admin username</label>
        <input id="st-user" name="username" type="text" placeholder="admin" required>
      </div>
      <div class="field">
        <label for="st-email">Admin email</label>
        <input id="st-email" name="email" type="email" placeholder="admin@your-domain.com" required>
      </div>
      <div class="field">
        <label for="st-pw">Password (min 10 characters)</label>
        <input id="st-pw" name="password" type="password" minlength="10" required>
      </div>
      <div class="field">
        <label for="st-conf">Confirm password</label>
        <input id="st-conf" name="confirm_password" type="password" minlength="10" required>
      </div>
      <button type="submit" class="btn btn-primary btn-lg btn-block">Create Admin &amp; Lock Setup</button>
    </form>
  </div>
</div>
<?php render_admin_foot();
