<?php
declare(strict_types=1);
define('COIN_AREA', 'admin');
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$admin = require_admin();

$buttonFields = [
    'btn_buy_url'     => ['label' => 'Buy Button Link',              'default' => 'buy-sell.php?side=buy',  'placeholder' => 'buy-sell.php?side=buy or https://...'],
    'btn_sell_url'    => ['label' => 'Sell Button Link',             'default' => 'buy-sell.php?side=sell', 'placeholder' => 'buy-sell.php?side=sell or https://...'],
    'btn_trade_url'   => ['label' => 'Trade / Paper Trade Button',   'default' => 'buy-sell.php',           'placeholder' => 'buy-sell.php or https://...'],
    'btn_markets_url' => ['label' => 'Explore Markets Button',       'default' => 'markets.php',            'placeholder' => 'markets.php or https://...'],
    'btn_signup_url'  => ['label' => 'Sign Up / Get Started Button', 'default' => 'signup.php',             'placeholder' => 'signup.php or https://...'],
    'btn_contact_url' => ['label' => 'Contact Us Button Link',       'default' => 'contact.php',            'placeholder' => 'contact.php or https://...'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = post_str('action', 24);

    if ($action === 'payment_settings') {
        $usdc = (float)post_str('usdc_price_inr', 20);
        $usdt = (float)post_str('usdt_price_inr', 20);
        $acct = post_str('payment_account_details', 1000);

        if ($usdc <= 0 || $usdt <= 0) {
            flash_set('error', 'USDC and USDT prices must be greater than 0.');
            redirect('settings.php');
        }
        set_setting('usdc_price_inr', (string)$usdc);
        set_setting('usdt_price_inr', (string)$usdt);
        set_setting('payment_account_details', $acct);

        // Keep coins fallback prices aligned too
        db_query("UPDATE coins SET fallback_price_inr = ? WHERE symbol = 'USDC'", [$usdc]);
        db_query("UPDATE coins SET fallback_price_inr = ? WHERE symbol = 'USDT'", [$usdt]);

        // Optional barcode QR upload
        $bf = $_FILES['barcode_image'] ?? null;
        if ($bf && ($bf['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $info = (($bf['error'] ?? 1) === UPLOAD_ERR_OK && ($bf['size'] ?? 0) <= 2097152 && is_uploaded_file((string)$bf['tmp_name']))
                ? @getimagesize((string)$bf['tmp_name'])
                : false;
            $extMap = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
            $ext = $info ? ($extMap[$info[2]] ?? null) : null;
            if (!$ext) {
                flash_set('error', 'Prices saved, but barcode must be a JPG/PNG/WEBP image under 2 MB.');
                redirect('settings.php');
            }
            $dir = COINNEST_ROOT . '/uploads/barcode';
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            $old = basename(get_setting('payment_barcode_file', ''));
            if ($old !== '') {
                @unlink($dir . '/' . $old);
            }
            $name = 'barcode_' . bin2hex(random_bytes(8)) . '.' . $ext;
            if (move_uploaded_file((string)$bf['tmp_name'], $dir . '/' . $name)) {
                set_setting('payment_barcode_file', $name);
            }
        }
        flash_set('success', 'USDC/USDT prices, Barcode, and A/c Details updated!');
        redirect('settings.php');
    }

    if ($action === 'company_details') {
        $cname = post_str('company_name', 120);
        $ctag  = post_str('company_tagline', 300);
        $caddr = post_str('company_address', 400);
        $chrs  = post_str('company_hours', 120);
        if ($cname === '') {
            flash_set('error', 'Company name cannot be empty.');
        } else {
            set_setting('company_name', $cname);
            set_setting('company_tagline', $ctag);
            set_setting('company_address', $caddr);
            set_setting('company_hours', $chrs);
            flash_set('success', 'Company details updated on the Home page!');
        }
        redirect('settings.php');
    }

    if ($action === 'site_settings') {
        $tg = trim(post_str('telegram_url', 300));
        $email = strtolower(trim(post_str('support_email', 190)));
        if ($tg === '' || filter_var($tg, FILTER_VALIDATE_URL) === false || !in_array(strtolower((string)parse_url($tg, PHP_URL_SCHEME)), ['http', 'https'], true)) {
            flash_set('error', 'Please enter a valid Telegram URL starting with https:// (e.g. https://t.me/your_channel).');
        } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash_set('error', 'Please enter a valid support email address.');
        } else {
            set_setting('telegram_url', $tg);
            if ($email !== '') {
                set_setting('support_email', $email);
            }
            flash_set('success', 'Settings saved! Contact Us Telegram button updated immediately.');
        }
        redirect('settings.php');
    }

    if ($action === 'button_links') {
        $updates = [];
        $badLabel = '';
        foreach ($buttonFields as $key => $meta) {
            $raw = post_str($key, 300);
            $safe = sanitize_button_url($raw);
            if ($safe === null) {
                $badLabel = $meta['label'];
                break;
            }
            $updates[$key] = $safe;
        }
        if ($badLabel !== '') {
            flash_set('error', 'Invalid URL for "' . $badLabel . '". Use a relative page (like buy-sell.php) or a full https:// URL.');
        } else {
            foreach ($updates as $key => $val) {
                set_setting($key, $val);
            }
            flash_set('success', 'Button links updated across the site!');
        }
        redirect('settings.php');
    }

    if ($action === 'reset_button_links') {
        foreach ($buttonFields as $key => $meta) {
            set_setting($key, '');
        }
        flash_set('success', 'All button links reset to default internal pages.');
        redirect('settings.php');
    }

    if ($action === 'admin_password') {
        $cur = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $cnf = (string)($_POST['confirm_password'] ?? '');
        $row = db_query('SELECT password_hash FROM admins WHERE id = ? LIMIT 1', [(int)$admin['id']])->fetch();
        if (!$row || !password_verify($cur, (string)$row['password_hash'])) {
            flash_set('error', 'Current admin password is incorrect.');
        } elseif (strlen($new) < 10) {
            flash_set('error', 'New admin password must be at least 10 characters.');
        } elseif ($new !== $cnf) {
            flash_set('error', 'New passwords do not match.');
        } else {
            db_query('UPDATE admins SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), (int)$admin['id']]);
            session_regenerate_id(true);
            flash_set('success', 'Admin password updated.');
        }
        redirect('settings.php');
    }

    if ($action === 'clear_cache') {
        $deleted = 0;
        foreach (glob(COINNEST_ROOT . '/cache/*.json') ?: [] as $f) {
            if (@unlink($f)) {
                $deleted++;
            }
        }
        flash_set('success', "Cleared $deleted cached CoinGecko files.");
        redirect('settings.php');
    }
}

$tgVal = get_setting('telegram_url', 'https://t.me/your_channel');
$supVal = get_setting('support_email', 'support@your-domain.com');

render_admin_head('Admin Settings', 'settings');
?>
<div class="grid-12">
  <div class="span-6">
    <form method="post" class="card card-lg form-stack">
      <?=csrf_field()?>
      <input type="hidden" name="action" value="site_settings">
      <h1 class="headline-md">Site &amp; Telegram settings</h1>
      <div class="field">
        <label for="st-tg">Telegram link (used on Contact Us &amp; Footer)</label>
        <input id="st-tg" name="telegram_url" type="url" value="<?=e($tgVal)?>" placeholder="https://t.me/your_channel" required>
      </div>
      <div class="field">
        <label for="st-mail">Support email</label>
        <input id="st-mail" name="support_email" type="email" value="<?=e($supVal)?>" placeholder="support@your-domain.com">
      </div>
      <div class="flex-row flex-wrap">
        <button type="submit" class="btn btn-primary">Save Settings</button>
        <a href="<?=e(sanitize_external_url($tgVal))?>" target="_blank" rel="noopener noreferrer" class="btn btn-telegram">Test Telegram Link</a>
      </div>
    </form>

    <div class="card card-lg">
      <div class="flex-between">
        <div>
          <h2 class="title-md">CoinGecko Server Cache</h2>
          <p class="body-md muted">Force-refresh cached prices &amp; historical charts on the next request.</p>
        </div>
        <form method="post">
          <?=csrf_field()?>
          <input type="hidden" name="action" value="clear_cache">
          <button type="submit" class="btn btn-secondary">Clear Cache</button>
        </form>
      </div>
    </div>
  </div>

  <div class="span-6">
    <form method="post" class="card card-lg form-stack">
      <?=csrf_field()?>
      <input type="hidden" name="action" value="admin_password">
      <h2 class="headline-md">Change admin password</h2>
      <div class="field">
        <label for="ap-cur">Current password</label>
        <input id="ap-cur" name="current_password" type="password" required>
      </div>
      <div class="field">
        <label for="ap-new">New password (min 10 chars)</label>
        <input id="ap-new" name="new_password" type="password" minlength="10" required>
      </div>
      <div class="field">
        <label for="ap-cnf">Confirm new password</label>
        <input id="ap-cnf" name="confirm_password" type="password" minlength="10" required>
      </div>
      <button type="submit" class="btn btn-secondary">Update Admin Password</button>
    </form>
  </div>
</div>

<!-- Company Details (displayed on Home page) -->
<?php
  $coName = get_setting('company_name', cfg('app_name', 'CoinNest') . ' Exchange Desk');
  $coTag  = get_setting('company_tagline', 'Transparent USDC & USDT buying and selling with clear upfront pricing, manual proof verification, and direct support.');
  $coAddr = get_setting('company_address', 'Your Office Address, City, State — India (Update in Admin → Settings)');
  $coHrs  = get_setting('company_hours', 'Mon – Sun • 10:00 AM – 10:00 PM IST');
?>
<section class="card card-lg form-stack">
  <div>
    <h2 class="headline-md">Home Page — Company Details</h2>
    <p class="body-md muted">Edit the company information shown on the Home page (separate from the Buy / Sale order page).</p>
  </div>
  <form method="post" class="form-stack">
    <?=csrf_field()?>
    <input type="hidden" name="action" value="company_details">
    <div class="grid-2">
      <div class="field">
        <label for="co-name">Company Name</label>
        <input id="co-name" name="company_name" type="text" value="<?=e($coName)?>" maxlength="120" required>
      </div>
      <div class="field">
        <label for="co-hrs">Business Hours</label>
        <input id="co-hrs" name="company_hours" type="text" value="<?=e($coHrs)?>" maxlength="120">
      </div>
    </div>
    <div class="field">
      <label for="co-tag">Headline / Short Description</label>
      <textarea id="co-tag" name="company_tagline" style="min-height:70px" maxlength="300"><?=e($coTag)?></textarea>
    </div>
    <div class="field">
      <label for="co-addr">Office Address / Location</label>
      <textarea id="co-addr" name="company_address" style="min-height:70px" maxlength="400"><?=e($coAddr)?></textarea>
    </div>
    <button type="submit" class="btn btn-primary btn-lg" style="align-self:flex-start">Save Company Details</button>
  </form>
</section>

<!-- Payment Prices, Barcode & A/c Details (used by Buy / Sale page) -->
<?php
  $psUsdc = get_setting('usdc_price_inr', '99');
  $psUsdt = get_setting('usdt_price_inr', '99');
  $psAcct = get_setting('payment_account_details', 'A/c Detail: XXXX-XXXX-XXXX (Set in Admin → Settings)');
  $psBarcode = basename(get_setting('payment_barcode_file', ''));
?>
<section class="card card-lg form-stack">
  <div>
    <h2 class="headline-md">Buy / Sale Prices, Barcode &amp; A/c Details</h2>
    <p class="body-md muted">Controls the USDC/USDT prices, QR barcode image, and account details displayed on the Buy / Sale page.</p>
  </div>
  <form method="post" enctype="multipart/form-data" class="form-stack">
    <?=csrf_field()?>
    <input type="hidden" name="action" value="payment_settings">
    <div class="grid-2">
      <div class="field">
        <label for="ps-usdc">USDC Price (INR)</label>
        <input id="ps-usdc" name="usdc_price_inr" type="number" min="0.01" step="0.01" value="<?=e($psUsdc)?>" required class="tabular-nums">
      </div>
      <div class="field">
        <label for="ps-usdt">USDT Price (INR)</label>
        <input id="ps-usdt" name="usdt_price_inr" type="number" min="0.01" step="0.01" value="<?=e($psUsdt)?>" required class="tabular-nums">
      </div>
    </div>
    <div class="field">
      <label for="ps-acct">A/c Detail (Bank / UPI text shown under Barcode)</label>
      <textarea id="ps-acct" name="payment_account_details" style="min-height:80px" maxlength="1000"><?=e($psAcct)?></textarea>
    </div>
    <div class="field">
      <label for="ps-qr">Upload Barcode / QR Code Image (JPG/PNG/WEBP, max 2 MB)</label>
      <input id="ps-qr" name="barcode_image" type="file" accept="image/jpeg,image/png,image/webp">
      <?php if ($psBarcode !== '' && is_file(COINNEST_ROOT . '/uploads/barcode/' . $psBarcode)): ?>
        <img src="../uploads/barcode/<?=e($psBarcode)?>" alt="Current Barcode" style="width:120px;height:120px;object-fit:contain;background:#EFF0FF;padding:6px;border-radius:8px;margin-top:8px">
      <?php endif; ?>
    </div>
    <button type="submit" class="btn btn-primary btn-lg" style="align-self:flex-start">Save Prices &amp; Payment Details</button>
  </form>
</section>

<!-- Full-width Button Links Manager -->
<section class="card card-lg form-stack">
  <div class="flex-between">
    <div>
      <h2 class="headline-md">All Button Links Manager</h2>
      <p class="body-md muted">Customize where Buy, Sell, Trade, Markets, Sign Up, and Contact buttons point. Leave a field blank to use the default page.</p>
    </div>
    <form method="post" onsubmit="return confirm('Reset all button links back to default internal pages?')">
      <?=csrf_field()?>
      <input type="hidden" name="action" value="reset_button_links">
      <button type="submit" class="btn btn-secondary btn-sm">Reset Defaults</button>
    </form>
  </div>

  <form method="post" class="form-stack">
    <?=csrf_field()?>
    <input type="hidden" name="action" value="button_links">
    <div class="grid-2">
      <?php foreach ($buttonFields as $key => $meta): $val = get_setting($key, ''); ?>
        <div class="field">
          <label for="bl-<?=e($key)?>"><?=e($meta['label'])?> <span class="muted">(default: <?=e($meta['default'])?>)</span></label>
          <input id="bl-<?=e($key)?>" name="<?=e($key)?>" type="text" value="<?=e($val)?>" placeholder="<?=e($meta['placeholder'])?>" maxlength="300">
        </div>
      <?php endforeach; ?>
    </div>
    <div class="flex-row flex-wrap">
      <button type="submit" class="btn btn-primary btn-lg">Save Button Links</button>
      <span class="label-sm muted">Supports full <code>https://...</code> URLs (opens in new tab) or internal pages like <code>buy-sell.php</code>.</span>
    </div>
  </form>
</section>
<?php render_admin_foot();
