<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$token = $_SERVER['REQUEST_METHOD'] === 'POST' ? post_str('token', 128) : get_str('token', 128);
$error = '';
$validRow = null;

if ($token !== '' && ctype_xdigit($token)) {
    $tokenHash = hash('sha256', $token);
    $validRow = db_query(
        'SELECT pr.id, pr.user_id, pr.expires_at, pr.used_at, u.email
         FROM password_resets pr
         JOIN users u ON u.id = pr.user_id
         WHERE pr.token_hash = ? AND pr.used_at IS NULL AND pr.expires_at >= ?
         LIMIT 1',
        [$tokenHash, db_now()]
    )->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['confirm_password'] ?? '');

    if (!$validRow) {
        $error = 'This password reset link is invalid or has expired.';
    } elseif (strlen($password) < 8) {
        $error = 'New password must be at least 8 characters long.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($password, PASSWORD_DEFAULT), (int)$validRow['user_id']]);
            $pdo->prepare('UPDATE password_resets SET used_at = ? WHERE id = ?')
                ->execute([db_now(), (int)$validRow['id']]);
            $pdo->commit();
        } catch (Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }
        clear_login_attempts('user', (string)$validRow['email']);
        flash_set('success', 'Your password has been updated. You can now log in.');
        redirect('login.php');
    }
}

render_head('Reset Password', 'login');
?>
<div class="auth-shell">
  <div class="card card-lg">
    <div class="auth-heading">
      <h1 class="headline-lg">Set a new password</h1>
      <p class="body-md muted">Choose a strong password of at least 8 characters</p>
    </div>

    <?php if ($error !== ''): ?>
      <div class="alert alert-error" role="alert">
        <span class="material-symbols-outlined" aria-hidden="true">error</span>
        <span><?=e($error)?></span>
      </div>
    <?php endif; ?>

    <?php if (!$validRow && $_SERVER['REQUEST_METHOD'] !== 'POST'): ?>
      <div class="alert alert-error">
        <span class="material-symbols-outlined" aria-hidden="true">link_off</span>
        <span>This reset link is invalid or expired. Please request a new one.</span>
      </div>
      <a href="forgot-password.php" class="btn btn-primary btn-block">Request New Reset Link</a>
    <?php elseif ($validRow): ?>
      <form method="post" class="form-stack">
        <?=csrf_field()?>
        <input type="hidden" name="token" value="<?=e($token)?>">
        <div class="field">
          <label for="rp-pw">New password</label>
          <div class="input-wrap">
            <span class="material-symbols-outlined input-icon" aria-hidden="true">lock</span>
            <input id="rp-pw" name="password" type="password" class="has-icon" minlength="8" placeholder="At least 8 characters" required>
            <button type="button" class="input-end-btn" data-pw-toggle aria-label="Toggle password">
              <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
            </button>
          </div>
        </div>
        <div class="field">
          <label for="rp-confirm">Confirm new password</label>
          <div class="input-wrap">
            <span class="material-symbols-outlined input-icon" aria-hidden="true">verified_user</span>
            <input id="rp-confirm" name="confirm_password" type="password" class="has-icon" minlength="8" placeholder="Repeat password" required>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-lg btn-block">Update Password</button>
      </form>
    <?php endif; ?>
  </div>
</div>
<?php render_foot();
