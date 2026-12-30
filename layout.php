<?php
declare(strict_types=1);

/**
 * CoinNest Demo — Shared Layout (Exact Google Stitch Header, Nav, Footer, Admin Shell)
 */

function render_head(string $title, string $activeNav = '', array $opts = []): void
{
    $user = COIN_AREA === 'user' ? current_user() : null;
    $theme = $user['theme_pref'] ?? 'dark';
    $currency = $user['currency_pref'] ?? 'INR';
    $flash = flash_get();
    $assetPrefix = $opts['asset_prefix'] ?? '';
    $appName = get_setting('brand_name', (string)cfg('app_name', 'CoinNest'));
    if ($appName === '') {
        $appName = (string)cfg('app_name', 'CoinNest');
    }
    $ribbonEnabled = get_setting('ribbon_enabled', '1') !== '0';
    $ribbonText = get_setting('ribbon_text', 'Demo Only — Simulated paper trading with virtual funds. No real money, deposits, withdrawals, or real crypto wallets.');
    $themePrimary = get_setting('theme_primary', '#7C5CFF');
    $themeGain = get_setting('theme_gain', '#22C55E');
    $customVars = [];
    if (preg_match('/^#[0-9a-fA-F]{6}$/', $themePrimary)) {
        $customVars[] = '--primary:' . $themePrimary;
    }
    if (preg_match('/^#[0-9a-fA-F]{6}$/', $themeGain)) {
        $customVars[] = '--gain:' . $themeGain;
    }

    $navItems = [
        ['key' => 'home',    'label' => get_setting('nav_home', 'Home'),          'href' => 'index.php'],
        ['key' => 'markets', 'label' => get_setting('nav_markets', 'Markets'),    'href' => 'markets.php'],
        ['key' => 'buysell', 'label' => get_setting('nav_buysell', 'Buy / Sell'), 'href' => 'buy-sell.php'],
        ['key' => 'about',   'label' => get_setting('nav_about', 'About'),        'href' => 'about.php'],
        ['key' => 'contact', 'label' => get_setting('nav_contact', 'Contact'),    'href' => 'contact.php'],
    ];

    $balanceLabel = '₹1,00,000';
    $usdcLabel = '0 USDC';
    if ($user) {
        $balanceLabel = format_money((float)$user['virtual_balance'], $currency, 0);
        $usdcHeld = (float)(db_query(
            "SELECT COALESCE(h.quantity, 0) FROM holdings h JOIN coins c ON c.id = h.coin_id WHERE h.user_id = ? AND c.symbol = 'USDC' LIMIT 1",
            [(int)$user['id']]
        )->fetchColumn() ?: 0);
        $usdcLabel = format_qty($usdcHeld) . ' USDC';
    }
    ?>
<!doctype html>
<html lang="en" data-theme="<?=e($theme)?>" data-currency="<?=e($currency)?>" data-usd-rate="<?=e((string)cfg('usd_inr_rate', 84))?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?=e(csrf_token())?>">
  <title><?=e($title)?> — <?=e($appName)?> Demo</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Red+Hat+Text:wght@600;700&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Radio+Canada+Big:wght@400;500;600&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Spline+Sans+Mono:wght@400;500&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
  <link rel="stylesheet" href="<?=e($assetPrefix)?>assets/css/app.css">
  <?php if ($customVars): ?><style>:root{<?=implode(';', $customVars)?>}</style><?php endif; ?>
</head>
<body class="app-body">
  <?php if ($ribbonEnabled && $ribbonText !== ''): ?>
  <div class="demo-ribbon" role="note">
    <span class="demo-dot" aria-hidden="true"></span>
    <span><?=e($ribbonText)?></span>
  </div>
  <?php endif; ?>

  <header class="site-header">
    <div class="header-inner">
      <div class="header-left">
        <a href="index.php" class="brand-link">
          <div class="brand-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
              <path d="M12 3L4 7.5V16.5L12 21L20 16.5V7.5L12 3Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"></path>
              <circle cx="12" cy="12" r="3" fill="currentColor"></circle>
            </svg>
          </div>
          <span class="brand-name"><?=e($appName)?></span>
          <span class="badge-demo">DEMO</span>
        </a>

        <?php if ($user): ?>
        <nav class="primary-nav" aria-label="Primary web navigation">
          <?php foreach ($navItems as $item): ?>
            <a href="<?=e($item['href'])?>" class="nav-link<?=$activeNav === $item['key'] ? ' active' : ''?>"<?=$activeNav === $item['key'] ? ' aria-current="page"' : ''?>><?=e($item['label'])?></a>
          <?php endforeach; ?>
        </nav>
        <?php else: ?>
        <nav class="primary-nav" aria-label="Public navigation">
          <?php foreach ($navItems as $item): ?>
            <a href="<?=e($item['href'])?>" class="nav-link<?=$activeNav === $item['key'] ? ' active' : ''?>"<?=$activeNav === $item['key'] ? ' aria-current="page"' : ''?>><?=e($item['label'])?></a>
          <?php endforeach; ?>
        </nav>
        <?php endif; ?>
      </div>

      <div class="header-right">
        <?php if ($user): ?>
          <span class="pill-chip hide-sm tabular-nums" title="Demo USDC holding"><?=e($usdcLabel)?></span>
          <span class="pill-chip pill-primary tabular-nums" title="Virtual INR Balance">
            <span class="material-symbols-outlined" aria-hidden="true">account_balance_wallet</span>
            <span id="header-cash-balance"><?=e($balanceLabel)?></span>
          </span>
          <span class="avatar-btn" title="<?=e((string)$user['full_name'])?>"><?=e(initials((string)$user['full_name']))?></span>
          <form method="post" action="logout.php" class="inline-form hide-sm">
            <?=csrf_field()?>
            <button type="submit" class="btn btn-secondary btn-sm">Log out</button>
          </form>
        <?php else: $btnSignupHdr = get_button_link('btn_signup_url', 'signup.php'); ?>
          <a href="login.php" class="btn btn-secondary btn-sm">Log in</a>
          <a href="<?=e($btnSignupHdr)?>"<?=link_target_attrs($btnSignupHdr)?> class="btn btn-primary btn-sm">Sign up free</a>
        <?php endif; ?>
        <button type="button" class="icon-btn mobile-only" data-menu-toggle aria-expanded="false" aria-label="Open menu">
          <span class="material-symbols-outlined" aria-hidden="true">menu</span>
        </button>
      </div>
    </div>

    <nav class="mobile-nav" aria-label="Mobile navigation">
      <?php if ($user): ?>
        <?php foreach ($navItems as $item): ?>
          <a href="<?=e($item['href'])?>" class="mobile-nav-link<?=$activeNav === $item['key'] ? ' active' : ''?>"><?=e($item['label'])?></a>
        <?php endforeach; ?>
        <form method="post" action="logout.php" style="margin-top:6px">
          <?=csrf_field()?>
          <button type="submit" class="btn btn-secondary btn-sm btn-block">Log out</button>
        </form>
      <?php else: ?>
        <?php foreach ($navItems as $item): ?>
          <a href="<?=e($item['href'])?>" class="mobile-nav-link<?=$activeNav === $item['key'] ? ' active' : ''?>"><?=e($item['label'])?></a>
        <?php endforeach; ?>
        <a href="login.php" class="mobile-nav-link">Log in</a>
        <a href="signup.php" class="mobile-nav-link">Create Demo Account</a>
      <?php endif; ?>
    </nav>
  </header>

  <?php if ($flash): ?>
  <div class="toast-wrap" role="status" aria-live="polite">
    <div class="toast toast-<?=e($flash['type'] === 'error' ? 'error' : ($flash['type'] === 'info' ? 'info' : 'success'))?>">
      <span class="material-symbols-outlined" aria-hidden="true"><?=$flash['type'] === 'error' ? 'error' : 'check_circle'?></span>
      <span><?=e((string)$flash['message'])?></span>
      <button type="button" class="toast-close" aria-label="Dismiss">&times;</button>
    </div>
  </div>
  <?php endif; ?>

  <main class="page-container">
<?php
}

function render_foot(string $assetPrefix = ''): void
{
    $tg = sanitize_external_url(get_setting('telegram_url', 'https://t.me/'));
    $appName = get_setting('brand_name', (string)cfg('app_name', 'CoinNest'));
    $footerText = get_setting('footer_text', 'USDC & USDT Desk • Live prices via CoinGecko API');
    ?>
  </main>

  <footer class="site-footer">
    <div class="footer-inner">
      <div class="footer-brand">
        <strong><?=e($appName)?></strong>
        <span class="badge-demo">DEMO ONLY</span>
        <span class="muted"><?=e($footerText)?></span>
      </div>
      <div class="footer-links">
        <?php
          $ftMarkets = get_button_link('btn_markets_url', 'markets.php');
          $ftBuy = get_button_link('btn_buy_url', 'buy-sell.php');
          $ftContact = get_button_link('btn_contact_url', 'contact.php');
        ?>
        <a href="<?=e($ftMarkets)?>"<?=link_target_attrs($ftMarkets)?>>Markets</a>
        <a href="<?=e($ftBuy)?>"<?=link_target_attrs($ftBuy)?>>Buy / Sell</a>
        <a href="about.php">About</a>
        <a href="<?=e($ftContact)?>"<?=link_target_attrs($ftContact)?>>Contact Us</a>
        <a href="<?=e($tg)?>" target="_blank" rel="noopener noreferrer">Telegram</a>
        <span class="muted">&copy; <?=date('Y')?></span>
      </div>
    </div>
  </footer>
  <script src="<?=e($assetPrefix)?>assets/js/app.js" defer></script>
</body>
</html>
<?php
}

// ---- Dedicated Admin Console Layout ----

function render_admin_head(string $title, string $active = 'users'): void
{
    $admin = current_admin();
    $flash = flash_get();
    $appName = (string)cfg('app_name', 'CoinNest');
    $nav = [
        ['key' => 'users',        'label' => 'Users',        'href' => 'index.php',        'icon' => 'group'],
        ['key' => 'requests',     'label' => 'Requests',     'href' => 'requests.php',     'icon' => 'fact_check'],
        ['key' => 'content',      'label' => 'Site Editor',  'href' => 'content.php',      'icon' => 'edit_note'],
        ['key' => 'transactions', 'label' => 'Transactions', 'href' => 'transactions.php', 'icon' => 'receipt_long'],
        ['key' => 'coins',        'label' => 'Coins',        'href' => 'coins.php',        'icon' => 'paid'],
        ['key' => 'messages',     'label' => 'Messages',     'href' => 'messages.php',     'icon' => 'mail'],
        ['key' => 'settings',     'label' => 'Settings',     'href' => 'settings.php',     'icon' => 'settings'],
    ];
    ?>
<!doctype html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title><?=e($title)?> — <?=e($appName)?> Admin</title>
  <link href="https://fonts.googleapis.com/css2?family=Red+Hat+Text:wght@600;700&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Radio+Canada+Big:wght@400;500;600&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Spline+Sans+Mono:wght@400;500&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/app.css">
</head>
<body class="app-body">
  <header class="site-header">
    <div class="header-inner">
      <div class="header-left">
        <a href="index.php" class="brand-link">
          <div class="brand-icon admin-icon">
            <span class="material-symbols-outlined" aria-hidden="true">shield_person</span>
          </div>
          <span class="brand-name"><?=e($appName)?></span>
          <span class="badge-admin">ADMIN</span>
        </a>
        <?php if ($admin): ?>
        <nav class="primary-nav" aria-label="Admin navigation">
          <?php foreach ($nav as $item): ?>
            <a href="<?=e($item['href'])?>" class="nav-link<?=$active === $item['key'] ? ' active' : ''?>"><?=e($item['label'])?></a>
          <?php endforeach; ?>
        </nav>
        <?php endif; ?>
      </div>
      <div class="header-right">
        <?php if ($admin): ?>
          <span class="pill-chip hide-sm"><?=e((string)$admin['username'])?></span>
          <form method="post" action="logout.php" class="inline-form">
            <?=csrf_field()?>
            <button type="submit" class="btn btn-secondary btn-sm">Log out</button>
          </form>
        <?php endif; ?>
        <a href="../index.php" class="btn btn-secondary btn-sm hide-sm">View Site</a>
        <?php if ($admin): ?>
        <button type="button" class="icon-btn mobile-only" data-menu-toggle aria-expanded="false" aria-label="Open menu">
          <span class="material-symbols-outlined" aria-hidden="true">menu</span>
        </button>
        <?php endif; ?>
      </div>
    </div>
    <?php if ($admin): ?>
    <nav class="mobile-nav" aria-label="Admin mobile navigation">
      <?php foreach ($nav as $item): ?>
        <a href="<?=e($item['href'])?>" class="mobile-nav-link<?=$active === $item['key'] ? ' active' : ''?>"><?=e($item['label'])?></a>
      <?php endforeach; ?>
      <a href="../index.php" class="mobile-nav-link">View Public Site</a>
    </nav>
    <?php endif; ?>
  </header>

  <?php if ($flash): ?>
  <div class="toast-wrap" role="status" aria-live="polite">
    <div class="toast toast-<?=e($flash['type'] === 'error' ? 'error' : 'success')?>">
      <span class="material-symbols-outlined" aria-hidden="true"><?=$flash['type'] === 'error' ? 'error' : 'check_circle'?></span>
      <span><?=e((string)$flash['message'])?></span>
      <button type="button" class="toast-close" aria-label="Dismiss">&times;</button>
    </div>
  </div>
  <?php endif; ?>

  <main class="page-container">
<?php
}

function render_admin_foot(): void
{
    ?>
  </main>
  <footer class="site-footer">
    <div class="footer-inner">
      <span class="muted">CoinNest Admin Console — Isolated session &amp; protected routes</span>
      <span class="muted">&copy; <?=date('Y')?></span>
    </div>
  </footer>
  <script src="../assets/js/app.js" defer></script>
</body>
</html>
<?php
}
