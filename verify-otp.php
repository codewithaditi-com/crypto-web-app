<?php
declare(strict_types=1);
define('COIN_AREA', 'admin');
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once COINNEST_ROOT . '/includes/smtp.php';

if (current_admin()) {
    redirect('index.php');
}

$pending = $_SESSION['admin_otp_pending'] ?? null;
if (!is_array($pending) || empty($pending['admin_id'])) {
    redirect('login.php');
}

$adminId = (int)$pending['admin_id'];
$error = '';
$info = '';
$maxOtpAttempts = 5;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = post_str('action', 16);

    if ($action === 'cancel') {
        unset($_SESSION['admin_otp_pending'], $_SESSION['dev_admin_otp']);
        redirect('login.php');
    }

    if ($action === 'resend') {
        $elapsed = time() - (int)($pending['sent_at'] ?? 0);
        if ($elapsed < 60) {
            $error = 'Please wait ' . (60 - $elapsed) . ' seconds before requesting a new OTP.';
        } else {
            $admin = db_query('SELECT id, username, email FROM admins WHERE id = ? LIMIT 1', [$adminId])->fetch();
            if (!$admin) {
                unset($_SESSION['admin_otp_pending'], $_SESSION['dev_admin_otp']);
                redirect('login.php');
            }
            // Regenerate & send new OTP
            db_query('UPDATE admin_login_otps SET used_at = ? WHERE admin_id = ? AND used_at IS NULL', [db_now(), $adminId]);
            $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $expiresAt = date('Y-m-d H:i:s', time() + 600);
            db_query(
                'INSERT INTO admin_login_otps (admin_id, otp_hash, attempts, expires_at) VALUES (?, ?, 0, ?)',
                [$adminId, hash('sha256', $otp), $expiresAt]
            );
            $appName = get_setting('brand_name', (string)cfg('app_name', 'CoinNest'));
            $html = '<div style="font-family:Arial,sans-serif;max-width:480px;margin:auto;padding:24px;background:#0B1020;color:#EFF0FF;border-radius:16px">'
                . '<h2 style="color:#947DFF;margin-top:0">' . e($appName) . ' Admin Login OTP</h2>'
                . '<div style="font-size:32px;font-weight:bold;letter-spacing:8px;padding:16px;text-align:center;background:#161B2B;border:1px solid #7C5CFF;border-radius:12px;margin:20px 0;color:#22C55E">'
                . e($otp) . '</div><p style="font-size:12px;color:#A6AAC0">Valid for 10 minutes.</p></div>';
            $sent = smtp_send_mail((string)$admin['email'], (string)$admin['username'], $appName . ' — New Admin Login OTP: ' . $otp, $html);

            if (!$sent && !(bool)cfg('debug', false)) {
                $error = 'Failed to resend OTP email. Check SMTP config.';
            } else {
                $_SESSION['admin_otp_pending']['sent_at'] = time();
                $_SESSION['admin_otp_pending']['email_sent'] = $sent;
                if (!$sent && (bool)cfg('debug', false)) {
                    $_SESSION['dev_admin_otp'] = $otp;
                } else {
                    unset($_SESSION['dev_admin_otp']);
                }
                $info = 'A new 6-digit OTP has been generated.';
            }
        }
    } else {
        // Verify submitted 6-digit OTP
        $code = preg_replace('/\D/', '', post_str('otp', 12)) ?? '';
        $row = db_query(
            'SELECT * FROM admin_login_otps
             WHERE admin_id = ? AND used_at IS NULL
             ORDER BY id DESC LIMIT 1',
            [$adminId]
        )->fetch();

        if (!$row) {
            unset($_SESSION['admin_otp_pending'], $_SESSION['dev_admin_otp']);
            flash_set('error', 'No active OTP found. Please sign in again.');
            redirect('login.php');
        } elseif ((string)$row['expires_at'] < db_now()) {
            db_query('UPDATE admin_login_otps SET used_at = ? WHERE id = ?', [db_now(), (int)$row['id']]);
            unset($_SESSION['admin_otp_pending'], $_SESSION['dev_admin_otp']);
            flash_set('error', 'OTP expired. Please log in again to get a new code.');
            redirect('login.php');
        } elseif ((int)$row['attempts'] >= $maxOtpAttempts) {
            db_query('UPDATE admin_login_otps SET used_at = ? WHERE id = ?', [db_now(), (int)$row['id']]);
            unset($_SESSION['admin_otp_pending'], $_SESSION['dev_admin_otp']);
            flash_set('error', 'Too many wrong OTP attempts. Please sign in again.');
            redirect('login.php');
        } elseif (strlen($code) !== 6 || !hash_equals((string)$row['otp_hash'], hash('sha256', $code))) {
            $newAttempts = (int)$row['attempts'] + 1;
            db_query('UPDATE admin_login_otps SET attempts = ? WHERE id = ?', [$newAttempts, (int)$row['id']]);
            if ($newAttempts >= $maxOtpAttempts) {
                db_query('UPDATE admin_login_otps SET used_at = ? WHERE id = ?', [db_now(), (int)$row['id']]);
                unset($_SESSION['admin_otp_pending'], $_SESSION['dev_admin_otp']);
                flash_set('error', 'OTP locked after 5 failed attempts. Please sign in again.');
                redirect('login.php');
            }
            $left = $maxOtpAttempts - $newAttempts;
            $error = "Invalid OTP code. $left attempt(s) remaining.";
        } else {
            // Success: mark OTP used, clear pending state, grant isolated admin session!
            db_query('UPDATE admin_login_otps SET used_at = ? WHERE id = ?', [db_now(), (int)$row['id']]);
            unset($_SESSION['admin_otp_pending'], $_SESSION['dev_admin_otp']);
            login_admin_session($adminId);
            flash_set('success', 'Email OTP verified! Welcome to the Admin Panel.');
            redirect('index.php');
        }
    }
}

$devOtp = ((bool)cfg('debug', false) && !empty($_SESSION['dev_admin_otp'])) ? (string)$_SESSION['dev_admin_otp'] : '';
$emailMasked = (string)($pending['email_masked'] ?? '***');

render_admin_head('Verify Admin OTP', '');
?>
<div class="auth-shell">
  <div class="card card-lg">
    <div class="auth-heading">
      <span class="badge badge-admin" style="align-self:center">STEP 2 OF 2 • EMAIL OTP</span>
      <h1 class="headline-lg">Verify your identity</h1>
      <p class="body-md muted">
        Enter the 6-digit OTP sent to <strong><?=e($emailMasked)?></strong>. Valid for 10 minutes.
      </p>
    </div>

    <?php if ($devOtp !== ''): ?>
      <div class="alert alert-info" role="note">
        <span class="material-symbols-outlined" aria-hidden="true">developer_mode</span>
        <span>
          <strong>Local Debug Preview (SMTP not configured):</strong> Your OTP is
          <strong class="mono" style="font-size:16px;letter-spacing:3px;color:var(--gain)"><?=e($devOtp)?></strong>.
          On MilesWeb (`debug => false`), this box never appears and OTP is sent only by email.
        </span>
      </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
      <div class="alert alert-error" role="alert">
        <span class="material-symbols-outlined" aria-hidden="true">error</span>
        <span><?=e($error)?></span>
      </div>
    <?php endif; ?>

    <?php if ($info !== ''): ?>
      <div class="alert alert-success" role="status">
        <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
        <span><?=e($info)?></span>
      </div>
    <?php endif; ?>

    <form method="post" class="form-stack">
      <?=csrf_field()?>
      <input type="hidden" name="action" value="verify">
      <div class="field">
        <label for="otp-input">6-digit OTP code</label>
        <input id="otp-input"
               name="otp"
               type="text"
               inputmode="numeric"
               pattern="[0-9]{6}"
               maxlength="6"
               autocomplete="one-time-code"
               placeholder="000000"
               class="headline-lg mono text-center"
               style="letter-spacing:10px"
               required
               autofocus>
      </div>
      <button type="submit" class="btn btn-primary btn-lg btn-block">Verify OTP &amp; Unlock Admin</button>
    </form>

    <div class="flex-between" style="padding-top:4px">
      <form method="post" class="inline-form">
        <?=csrf_field()?>
        <input type="hidden" name="action" value="resend">
        <button type="submit" class="btn btn-secondary btn-sm">Resend OTP</button>
      </form>
      <form method="post" class="inline-form">
        <?=csrf_field()?>
        <input type="hidden" name="action" value="cancel">
        <button type="submit" class="btn btn-secondary btn-sm">&larr; Back to Login</button>
      </form>
    </div>
  </div>
</div>
<?php render_admin_foot();
