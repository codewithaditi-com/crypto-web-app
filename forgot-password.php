<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/smtp.php';

$sent = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $email = strtolower(post_str('email', 190));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (is_rate_limited('user', 'reset:' . $email)) {
        $error = 'Too many reset requests. Please wait a few minutes before trying again.';
    } else {
        record_failed_login('user', 'reset:' . $email);
        $user = db_query('SELECT id, full_name, email, is_blocked FROM users WHERE email = ? LIMIT 1', [$email])->fetch();

        if ($user && (int)$user['is_blocked'] === 0) {
            $rawToken = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $rawToken);
            $ttlMins = max(10, (int)cfg('security.reset_token_mins', 30));
            $expiresAt = date('Y-m-d H:i:s', time() + ($ttlMins * 60));

            db_query(
                'INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)',
                [(int)$user['id'], $tokenHash, $expiresAt]
            );

            $resetUrl = app_url('reset-password.php?token=' . urlencode($rawToken));
            $appName = (string)cfg('app_name', 'CoinNest');
            $html = '<div style="font-family:Arial,sans-serif;max-width:520px;margin:auto;padding:24px;background:#0B1020;color:#EFF0FF;border-radius:16px">'
                . '<h2 style="color:#947DFF;margin-top:0">Reset your ' . e($appName) . ' Demo password</h2>'
                . '<p>Hi ' . e((string)$user['full_name']) . ',</p>'
                . '<p>We received a request to reset your password. Click the button below within ' . $ttlMins . ' minutes:</p>'
                . '<p style="margin:24px 0"><a href="' . e($resetUrl) . '" style="background:#7C5CFF;color:#0C0C0C;text-decoration:none;padding:12px 24px;border-radius:999px;font-weight:bold;display:inline-block">Reset Password</a></p>'
                . '<p style="font-size:12px;color:#A6AAC0">If you did not request this, you can safely ignore this email.</p>'
                . '</div>';

            $ok = smtp_send_mail((string)$user['email'], (string)$user['full_name'], $appName . ' — Password Reset Link', $html);
            if (!$ok) {
                error_log('Password reset SMTP failed for user_id=' . (int)$user['id']);
            }
        }
        // Always show the same message so attackers cannot enumerate registered emails
        $sent = true;
    }
}

render_head('Forgot Password', 'login');
?>
<div class="auth-shell">
  <div class="card card-lg">
    <div class="auth-heading">
      <h1 class="headline-lg">Forgot password?</h1>
      <p class="body-md muted">We’ll email you a secure password reset link via SMTP</p>
    </div>

    <?php if ($error !== ''): ?>
      <div class="alert alert-error" role="alert">
        <span class="material-symbols-outlined" aria-hidden="true">error</span>
        <span><?=e($error)?></span>
      </div>
    <?php endif; ?>

    <?php if ($sent): ?>
      <div class="alert alert-success" role="status">
        <span class="material-symbols-outlined" aria-hidden="true">mark_email_read</span>
        <span>If an account matches that email, a password reset link has been sent. Please check your inbox and spam folder.</span>
      </div>
      <a href="login.php" class="btn btn-secondary btn-block">Back to log in</a>
    <?php else: ?>
      <form method="post" class="form-stack">
        <?=csrf_field()?>
        <div class="field">
          <label for="fp-email">Account email</label>
          <div class="input-wrap">
            <span class="material-symbols-outlined input-icon" aria-hidden="true">mail</span>
            <input id="fp-email" name="email" type="email" class="has-icon" placeholder="you@example.com" required>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-lg btn-block">Send Reset Link</button>
      </form>
      <div class="auth-links">
        <a href="login.php">&larr; Back to log in</a>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php render_foot();
