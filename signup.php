<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

if (current_user()) {
    redirect('buy-sell.php');
}

$error = '';
$nameVal = '';
$emailVal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $nameVal  = post_str('full_name', 100);
    $emailVal = strtolower(post_str('email', 190));
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['confirm_password'] ?? '');

    if (mb_strlen($nameVal, 'UTF-8') < 2) {
        $error = 'Please enter your full name (at least 2 characters).';
    } elseif (!filter_var($emailVal, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $exists = db_query('SELECT id FROM users WHERE email = ? LIMIT 1', [$emailVal])->fetch();
        if ($exists) {
            $error = 'An account with this email already exists. Try logging in instead.';
        } else {
            $startBal = (float)cfg('initial_balance', 100000.0);
            $hash = password_hash($password, PASSWORD_DEFAULT);
            db_query(
                'INSERT INTO users (full_name, email, password_hash, virtual_balance) VALUES (?, ?, ?, ?)',
                [$nameVal, $emailVal, $hash, $startBal]
            );
            $uid = (int)db()->lastInsertId();
            login_user_session($uid);
            flash_set('success', 'Demo account created! You received ' . format_inr($startBal, 0) . ' virtual balance.');
            redirect('buy-sell.php');
        }
    }
}

render_head('Sign up', 'signup');
?>
<div class="auth-shell">
  <div class="card card-lg">
    <div class="auth-heading">
      <span class="badge badge-gain" style="align-self:center">STARTS WITH ₹1,00,000 VIRTUAL CASH</span>
      <h1 class="headline-lg">Create Demo Account</h1>
      <p class="body-md muted">Free paper trading • No real money or KYC required</p>
    </div>

    <?php if ($error !== ''): ?>
      <div class="alert alert-error" role="alert">
        <span class="material-symbols-outlined" aria-hidden="true">error</span>
        <span><?=e($error)?></span>
      </div>
    <?php endif; ?>

    <form method="post" class="form-stack" autocomplete="on">
      <?=csrf_field()?>
      <div class="field">
        <label for="su-name">Full name</label>
        <div class="input-wrap">
          <span class="material-symbols-outlined input-icon" aria-hidden="true">person</span>
          <input id="su-name" name="full_name" type="text" class="has-icon" value="<?=e($nameVal)?>" placeholder="Aarav Sharma" maxlength="100" required>
        </div>
      </div>

      <div class="field">
        <label for="su-email">Email address</label>
        <div class="input-wrap">
          <span class="material-symbols-outlined input-icon" aria-hidden="true">mail</span>
          <input id="su-email" name="email" type="email" class="has-icon" value="<?=e($emailVal)?>" placeholder="you@example.com" maxlength="190" required autocomplete="email">
        </div>
      </div>

      <div class="field">
        <label for="su-password">Password (min 8 characters)</label>
        <div class="input-wrap">
          <span class="material-symbols-outlined input-icon" aria-hidden="true">lock</span>
          <input id="su-password" name="password" type="password" class="has-icon" placeholder="Create a strong password" minlength="8" required autocomplete="new-password">
          <button type="button" class="input-end-btn" data-pw-toggle aria-label="Toggle password visibility">
            <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
          </button>
        </div>
      </div>

      <div class="field">
        <label for="su-confirm">Confirm password</label>
        <div class="input-wrap">
          <span class="material-symbols-outlined input-icon" aria-hidden="true">verified_user</span>
          <input id="su-confirm" name="confirm_password" type="password" class="has-icon" placeholder="Repeat password" minlength="8" required autocomplete="new-password">
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-lg btn-block">Create Free Demo Account</button>
    </form>

    <div class="auth-links">
      <span class="muted">Demo only — virtual funds</span>
      <a href="login.php" class="link-primary">Log in instead &rarr;</a>
    </div>
  </div>
</div>
<?php render_foot();
