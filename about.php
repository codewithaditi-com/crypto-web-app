<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$user = current_user();
$telegramUrl = sanitize_external_url(get_setting('telegram_url', 'https://t.me/your_channel'));
$appName = (string)cfg('app_name', 'CoinNest');
$coinCount = (int)db_query('SELECT COUNT(*) FROM coins WHERE is_active = 1')->fetchColumn();
$userCount = (int)db_query('SELECT COUNT(*) FROM users')->fetchColumn();
$tradeCount = (int)db_query('SELECT COUNT(*) FROM transactions')->fetchColumn();

render_head('About', 'about');
?>
<div class="form-stack" style="gap:24px">
  <!-- Hero Section -->
  <section class="card card-lg">
    <div class="flex-between">
      <span class="badge badge-primary"><?=e(get_setting('about_badge', 'ABOUT ' . strtoupper($appName)))?></span>
      <span class="badge badge-amber">DEMO ONLY • PAPER TRADING</span>
    </div>
    <h1 class="display-lg"><?=e(get_setting('about_title', 'Learn crypto trading safely with zero financial risk.'))?></h1>
    <p class="body-md muted" style="max-width:780px">
      <?=e(get_setting('about_intro', $appName . ' is a responsive crypto portfolio and USDC/USDT desk built with upfront pricing, live CoinGecko rates, and direct support.'))?>
    </p>
    <?php
      $abPrimary = $user ? get_button_link('btn_buy_url', 'buy-sell.php') : get_button_link('btn_signup_url', 'signup.php');
      $abContact = get_button_link('btn_contact_url', 'contact.php');
    ?>
    <div class="flex-row flex-wrap">
      <a href="<?=e($abPrimary)?>"<?=link_target_attrs($abPrimary)?> class="btn btn-primary btn-lg">
        <?=$user ? 'Open Buy / Sell' : 'Start with ₹1,00,000 Virtual Cash'?>
      </a>
      <a href="<?=e($abContact)?>"<?=link_target_attrs($abContact)?> class="btn btn-secondary btn-lg">Contact Us</a>
      <a href="<?=e($telegramUrl)?>" target="_blank" rel="noopener noreferrer" class="btn btn-telegram btn-lg">
        <span class="material-symbols-outlined" aria-hidden="true">chat</span>
        <span>Chat on Telegram</span>
      </a>
    </div>
  </section>

  <!-- Live Platform Snapshot KPIs -->
  <section class="card card-kpi" aria-label="Platform snapshot">
    <div class="kpi-cell">
      <span class="kpi-label">Starting Demo Balance</span>
      <span class="kpi-value text-gain"><?=e(format_inr((float)cfg('initial_balance', 100000), 0))?></span>
    </div>
    <div class="kpi-cell">
      <span class="kpi-label">Listed Coins</span>
      <span class="kpi-value text-primary"><?=$coinCount?></span>
    </div>
    <div class="kpi-cell">
      <span class="kpi-label">Demo Traders</span>
      <span class="kpi-value"><?=$userCount?></span>
    </div>
    <div class="kpi-cell">
      <span class="kpi-label">Simulated Trades</span>
      <span class="kpi-value"><?=$tradeCount?></span>
    </div>
  </section>

  <!-- Core Features (3-Col Stitch Cards) -->
  <section class="grid-3">
    <article class="card card-lg">
      <div class="coin-avatar primary">
        <span class="material-symbols-outlined" aria-hidden="true">candlestick_chart</span>
      </div>
      <h2 class="title-lg">Live CoinGecko Prices</h2>
      <p class="body-md muted">
        Market rates, 24h changes, sparklines, and historical price charts are fetched from the CoinGecko API and cached on our server for fast, reliable loading.
      </p>
    </article>

    <article class="card card-lg">
      <div class="coin-avatar gain">
        <span class="material-symbols-outlined" aria-hidden="true">trending_up</span>
      </div>
      <h2 class="title-lg">Accurate Paper Trading</h2>
      <p class="body-md muted">
        Instant virtual buy and sell execution tracks weighted average buy prices, simulated 0.1% brokerage fees, unrealized P&amp;L, and realized gains/losses.
      </p>
    </article>

    <article class="card card-lg">
      <div class="coin-avatar primary">
        <span class="material-symbols-outlined" aria-hidden="true">shield</span>
      </div>
      <h2 class="title-lg">Security First</h2>
      <p class="body-md muted">
        Built with hashed passwords, prepared SQL statements, CSRF protection, isolated admin sessions, login rate limiting, and expiring SHA-256 reset tokens.
      </p>
    </article>
  </section>

  <!-- How It Works + Disclaimer -->
  <div class="grid-12">
    <section class="span-7">
      <article class="card card-lg">
        <h2 class="headline-md">How it works</h2>
        <div class="row-divider">
          <div class="flex-row" style="align-items:flex-start">
            <span class="badge badge-primary">1</span>
            <div>
              <div class="title-md">Create your free demo account</div>
              <p class="body-md muted">Sign up with email and password to instantly receive ₹1,00,000 in virtual INR funds.</p>
            </div>
          </div>
          <div class="flex-row" style="align-items:flex-start">
            <span class="badge badge-primary">2</span>
            <div>
              <div class="title-md">Buy &amp; sell at real market prices</div>
              <p class="body-md muted">Use the <a href="buy-sell.php" class="link-primary">Buy / Sell</a> page to place paper orders with zero risk.</p>
            </div>
          </div>
          <div class="flex-row" style="align-items:flex-start">
            <span class="badge badge-primary">3</span>
            <div>
              <div class="title-md">Track holdings &amp; watchlist</div>
              <p class="body-md muted">Check your live holdings and recent trades right on Buy / Sell, and star favorite coins on Markets.</p>
            </div>
          </div>
        </div>
      </article>
    </section>

    <aside class="span-5">
      <article class="card card-lg">
        <div class="flex-between">
          <h2 class="headline-md"><?=e(get_setting('about_disclaimer_title', 'Demo Disclaimer'))?></h2>
          <span class="badge badge-amber">Important</span>
        </div>
        <p class="body-md muted">
          <?=e(get_setting('about_disclaimer_text', 'Please verify all payment details carefully before uploading a screenshot. Never share passwords or seed phrases with anyone.'))?>
        </p>
        <div class="divider"></div>
        <div class="flex-between">
          <span class="label-sm muted">Questions or coin requests?</span>
          <a href="<?=e($abContact)?>"<?=link_target_attrs($abContact)?> class="label-md text-primary">Get in touch &rarr;</a>
        </div>
      </article>
    </aside>
  </div>
</div>
<?php render_foot();
