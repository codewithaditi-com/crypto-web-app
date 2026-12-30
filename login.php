<?php
declare(strict_types=1);
define('COIN_AREA', 'admin');
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once COINNEST_ROOT . '/includes/smtp.php';

if (current_admin()) {
    redirect('index.php');
}

if ((int)db_query('SELECT COUNT(*) FROM admins')->fetchColumn() === 0) {
    redirect('setup.php');
}

function issue_admin_otp(array $admin): array
{
    $adminId = (int)$admin['id'];
    $email   = (string)$admin['email'];
    $uname   = (string)$admin['username'];

    // Invalidate any previous unused OTPs for this admin
    db_query('UPDATE admin_login_otps SET used_at = ? WHERE admin_id = ? AND used_at IS NULL', [db_now(), $adminId]);

    $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $otpHash = hash('sha256', $otp);
    $expiresAt = date('Y-m-d H:i:s', time() + 600); // 10 minutes

    db_query(
        'INSERT INTO admin_login_otps (admin_id, otp_hash, attempts, expires_at) VALUES (?, ?, 0, ?)',
        [$adminId, $otpHash, $expiresAt]
    );

    $appName = get_setting('brand_name', (string)cfg('app_name', 'CoinNest'));
    $html = '<div style="font-family:Arial,sans-serif;max-width:480px;margin:auto;padding:24px;background:#0B1020;color:#EFF0FF;border-radius:16px">'
        . '<h2 style="color:#947DFF;margin-top:0">' . e($appName) . ' Admin Login OTP</h2>'
        . '<p>Hi ' . e($uname) . ',</p>'
        . '<p>Your one-time verification code to access the Admin Panel is:</p>'
        . '<div style="font-size:32px;font-weight:bold;letter-spacing:8px;padding:16px;text-align:center;background:#161B2B;border:1px solid #7C5CFF;border-radius:12px;margin:20px 0;color:#22C55E">'
        . e($otp) . '</div>'
        . '<p style="font-size:12px;color:#A6AAC0">This code expires in 10 minutes. Never share it with anyone.</p>'
        . '</div>';

    $sent = smtp_send_mail($email, $uname, $appName . ' — Admin Login OTP: ' . $otp, $html);

    if (!$sent) {
        error_log("Admin OTP email failed for admin_id=$adminId (SMTP not configured or unreachable).");
    }

    return ['sent' => $sent, 'otp' => $otp];
}

function mask_email(string $email): string
{
    $parts = explode('@', $email, 2);
    if (count($parts) !== 2) {
        return '***';
    }
    $local = $parts[0];
    $show = strlen($local) <= 2 ? substr($local, 0, 1) : substr($local, 0, 2);
    return $show . str_repeat('*', max(2, strlen($local) - strlen($show))) . '@' . $parts[1];
}

$error = '';
$loginVal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $loginVal = strtolower(post_str('identifier', 190));
    $password = (string)($_POST['password'] ?? '');

    if ($loginVal === '' || $password === '') {
        $error = 'Enter your admin username or email and password.';
    } elseif (is_rate_limited('admin', $loginVal)) {
        $error = 'Too many failed admin attempts. Locked for ' . (int)cfg('security.login_window_mins', 15) . ' minutes.';
    } else {
        $admin = db_query(
            'SELECT id, username, email, password_hash FROM admins WHERE LOWER(username) = ? OR LOWER(email) = ? LIMIT 1',
            [$loginVal, $loginVal]
        )->fetch();

        if (!$admin || !password_verify($password, (string)$admin['password_hash'])) {
            record_failed_login('admin', $loginVal);
            $error = 'Invalid admin credentials.';
        } else {
            clear_login_attempts('admin', $loginVal);
            $result = issue_admin_otp($admin);

            if (!$result['sent'] && !(bool)cfg('debug', false)) {
                $error = 'Could not send OTP email. Please check SMTP settings in config/config.php.';
            } else {
                session_regenerate_id(true);
                $_SESSION['admin_otp_pending'] = [
                    'admin_id'     => (int)$admin['id'],
                    'username'     => (string)$admin['username'],
                    'email_masked' => mask_email((string)$admin['email']),
                    'email_sent'   => $result['sent'],
                    'sent_at'      => time(),
                ];
                // Local debug mode ONLY (never shown when debug => false in production!)
                if (!$result['sent'] && (bool)cfg('debug', false)) {
                    $_SESSION['dev_admin_otp'] = $result['otp'];
                } else {
                    unset($_SESSION['dev_admin_otp']);
                }
                redirect('verify-otp.php');
            }
        }
    }
}

render_admin_head('Admin Login', '');
?>
<div class="auth-shell">
  <div class="card card-lg">
    <div class="auth-heading">
      <span class="badge badge-admin" style="align-self:center">2-STEP EMAIL OTP</span>
      <h1 class="headline-lg">Admin Console</h1>
      <p class="body-md muted">Step 1: Enter credentials. Step 2: Verify the 6-digit OTP sent to your email.</p>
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
        <label for="adm-id">Admin username or email</label>
        <div class="input-wrap">
          <span class="material-symbols-outlined input-icon" aria-hidden="true">admin_panel_settings</span>
          <input id="adm-id" name="identifier" type="text" class="has-icon" value="<?=e($loginVal)?>" placeholder="admin" required autocomplete="username">
        </div>
      </div>

      <div class="field">
        <label for="adm-pw">Password</label>
        <div class="input-wrap">
          <span class="material-symbols-outlined input-icon" aria-hidden="true">lock</span>
          <input id="adm-pw" name="password" type="password" class="has-icon" placeholder="Admin password" required autocomplete="current-password">
          <button type="button" class="input-end-btn" data-pw-toggle aria-label="Toggle password">
            <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
          </button>
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-lg btn-block">Continue &amp; Send Email OTP</button>
    </form>
  </div>
</div>
<?php render_admin_foot();
