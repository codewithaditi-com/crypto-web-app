<?php
declare(strict_types=1);
define('COIN_AREA', 'admin');
require_once dirname(__DIR__) . '/includes/bootstrap.php';

require_admin();

$tabs = [
    'brand' => [
        'label' => 'Brand & Theme',
        'icon'  => 'palette',
        'fields' => [
            ['key' => 'brand_name',     'label' => 'Website / Brand Name',        'type' => 'text',     'default' => (string)cfg('app_name', 'CoinNest')],
            ['key' => 'ribbon_enabled', 'label' => 'Top Notice Ribbon',           'type' => 'select',   'default' => '1', 'options' => ['1' => 'Show Ribbon', '0' => 'Hide Ribbon']],
            ['key' => 'ribbon_text',    'label' => 'Top Notice Ribbon Text',      'type' => 'textarea', 'default' => 'Demo Only — Simulated paper trading with virtual funds. No real money, deposits, withdrawals, or real crypto wallets.'],
            ['key' => 'theme_primary',  'label' => 'Primary Accent Color (hex)',  'type' => 'color',    'default' => '#7C5CFF'],
            ['key' => 'theme_gain',     'label' => 'Green / Gain Color (hex)',    'type' => 'color',    'default' => '#22C55E'],
            ['key' => 'footer_text',    'label' => 'Footer Tagline Text',         'type' => 'text',     'default' => 'USDC & USDT Desk • Live prices via CoinGecko API'],
        ],
    ],
    'nav' => [
        'label' => 'Menu Labels',
        'icon'  => 'menu',
        'fields' => [
            ['key' => 'nav_home',    'label' => 'Home Menu Label',       'type' => 'text', 'default' => 'Home'],
            ['key' => 'nav_markets', 'label' => 'Markets Menu Label',    'type' => 'text', 'default' => 'Markets'],
            ['key' => 'nav_buysell', 'label' => 'Buy / Sale Menu Label', 'type' => 'text', 'default' => 'Buy / Sell'],
            ['key' => 'nav_about',   'label' => 'About Menu Label',      'type' => 'text', 'default' => 'About'],
            ['key' => 'nav_contact', 'label' => 'Contact Menu Label',    'type' => 'text', 'default' => 'Contact'],
        ],
    ],
    'home' => [
        'label' => 'Home Page',
        'icon'  => 'home',
        'fields' => [
            ['key' => 'company_name',       'label' => 'Company Name (Hero Title)',      'type' => 'text',     'default' => (string)cfg('app_name', 'CoinNest') . ' Exchange Desk'],
            ['key' => 'home_badge',         'label' => 'Hero Top Badge',                 'type' => 'text',     'default' => 'WELCOME TO OUR DESK'],
            ['key' => 'company_tagline',    'label' => 'Hero Subtitle / Description',    'type' => 'textarea', 'default' => 'Transparent USDC & USDT buying and selling with clear upfront pricing, manual proof verification, and direct support.'],
            ['key' => 'home_cta_primary',   'label' => 'Primary Hero Button Text',       'type' => 'text',     'default' => 'Go to Buy / Sale'],
            ['key' => 'home_cta_secondary', 'label' => 'Secondary Hero Button Text',     'type' => 'text',     'default' => 'Live Rates'],
            ['key' => 'company_address',    'label' => 'Office Address / Location',      'type' => 'textarea', 'default' => 'Your Office Address, City, State — India (Update in Admin → Site Editor)'],
            ['key' => 'company_hours',      'label' => 'Business Hours',                 'type' => 'text',     'default' => 'Mon – Sun • 10:00 AM – 10:00 PM IST'],
            ['key' => 'home_feat1_title',   'label' => 'Feature Card 1 Title',           'type' => 'text',     'default' => 'Transparent Pricing'],
            ['key' => 'home_feat1_desc',    'label' => 'Feature Card 1 Description',     'type' => 'textarea', 'default' => 'USDC and USDT rates are shown clearly before you enter quantity or click Pay — no hidden surprises.'],
            ['key' => 'home_feat2_title',   'label' => 'Feature Card 2 Title',           'type' => 'text',     'default' => 'Private Proof Handling'],
            ['key' => 'home_feat2_desc',    'label' => 'Feature Card 2 Description',     'type' => 'textarea', 'default' => 'Every uploaded screenshot is stored in a protected private directory accessible only to authorized administrators.'],
            ['key' => 'home_feat3_title',   'label' => 'Feature Card 3 Title',           'type' => 'text',     'default' => 'Direct Support'],
            ['key' => 'home_feat3_desc',    'label' => 'Feature Card 3 Description',     'type' => 'textarea', 'default' => 'Need assistance with an order? Reach us through the Contact form or message us directly on Telegram.'],
            ['key' => 'home_bottom_title',  'label' => 'Bottom Banner Title',            'type' => 'text',     'default' => 'Ready to place a Buy or Sale request?'],
            ['key' => 'home_bottom_sub',    'label' => 'Bottom Banner Subtitle',         'type' => 'text',     'default' => 'Go to the dedicated Buy / Sale page or contact our support desk for any query.'],
        ],
    ],
    'buysell' => [
        'label' => 'Buy / Sale Page',
        'icon'  => 'swap_horiz',
        'fields' => [
            ['key' => 'bs_eyebrow',          'label' => 'Page Subtitle Above Heading',   'type' => 'text',     'default' => 'USDC & USDT Exchange Flow'],
            ['key' => 'bs_title',            'label' => 'Page Heading',                  'type' => 'text',     'default' => 'Buy / Sale'],
            ['key' => 'bs_badge',            'label' => 'Top Right Status Badge',        'type' => 'text',     'default' => 'Demo / Manual Verification Flow'],
            ['key' => 'bs_buy_label',        'label' => 'BUY Button Label',              'type' => 'text',     'default' => 'BUY'],
            ['key' => 'bs_sale_label',       'label' => 'SALE Button Label',             'type' => 'text',     'default' => 'SALE'],
            ['key' => 'bs_default_qty',      'label' => 'Default Quantity Value',        'type' => 'text',     'default' => '1000'],
            ['key' => 'bs_pay_btn_label',    'label' => 'Buy Action Button Label',       'type' => 'text',     'default' => 'Pay Button'],
            ['key' => 'bs_sale_btn_label',   'label' => 'Sale Action Button Label',      'type' => 'text',     'default' => 'Proceed to Sale'],
            ['key' => 'bs_barcode_title',    'label' => 'Barcode Box Heading',           'type' => 'text',     'default' => 'Pay on Barcode'],
            ['key' => 'bs_upload_btn_label', 'label' => 'Upload Button Label',           'type' => 'text',     'default' => 'UPLOAD'],
            ['key' => 'bs_notice_text',      'label' => 'Hint Text Below QR (optional)', 'type' => 'text',     'default' => 'Upload real barcode in Admin → Settings'],
        ],
    ],
    'about' => [
        'label' => 'About Page',
        'icon'  => 'info',
        'fields' => [
            ['key' => 'about_badge',            'label' => 'Top Badge',                  'type' => 'text',     'default' => 'ABOUT ' . strtoupper((string)cfg('app_name', 'CoinNest'))],
            ['key' => 'about_title',            'label' => 'Main Heading',               'type' => 'text',     'default' => 'Learn crypto trading safely with zero financial risk.'],
            ['key' => 'about_intro',            'label' => 'Intro Paragraph',            'type' => 'textarea', 'default' => 'A responsive crypto portfolio and USDC/USDT desk built with upfront pricing, live CoinGecko rates, and direct support.'],
            ['key' => 'about_disclaimer_title', 'label' => 'Disclaimer Card Heading',    'type' => 'text',     'default' => 'Demo Disclaimer'],
            ['key' => 'about_disclaimer_text',  'label' => 'Disclaimer Card Body',       'type' => 'textarea', 'default' => 'Please verify all payment details carefully before uploading a screenshot. Never share passwords or seed phrases with anyone.'],
        ],
    ],
    'contact' => [
        'label' => 'Contact Page',
        'icon'  => 'mail',
        'fields' => [
            ['key' => 'contact_title',       'label' => 'Page Heading',            'type' => 'text',     'default' => 'Contact Us'],
            ['key' => 'contact_subtitle',    'label' => 'Page Subtitle',           'type' => 'text',     'default' => 'Send a message directly to our admin team.'],
            ['key' => 'contact_tg_title',    'label' => 'Telegram Card Title',     'type' => 'text',     'default' => 'Chat on Telegram'],
            ['key' => 'contact_tg_sub',      'label' => 'Telegram Card Subtitle',  'type' => 'textarea', 'default' => 'Prefer quick chat? Connect with us on Telegram for updates, support, and rates.'],
            ['key' => 'contact_tg_btn',      'label' => 'Telegram Button Label',   'type' => 'text',     'default' => 'Chat on Telegram'],
            ['key' => 'contact_email_title', 'label' => 'Email Card Title',        'type' => 'text',     'default' => 'Support Email'],
        ],
    ],
];

$activeTab = get_str('tab', 20);
if (!isset($tabs[$activeTab])) {
    $activeTab = 'brand';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = post_str('action', 24);
    $tabKey = post_str('tab', 20);
    if (!isset($tabs[$tabKey])) {
        $tabKey = 'brand';
    }

    if ($action === 'save_tab') {
        $saved = 0;
        foreach ($tabs[$tabKey]['fields'] as $field) {
            $k = $field['key'];
            $v = post_str($k, 1200);
            if ($field['type'] === 'color') {
                if (!preg_match('/^#[0-9a-fA-F]{6}$/', $v)) {
                    flash_set('error', 'Invalid hex color for "' . $field['label'] . '". Use format like #7C5CFF.');
                    redirect('content.php?tab=' . urlencode($tabKey));
                }
            } elseif ($field['type'] === 'select') {
                if (!array_key_exists($v, $field['options'])) {
                    $v = $field['default'];
                }
            }
            set_setting($k, $v);
            $saved++;
        }
        flash_set('success', "Saved $saved fields in \"" . $tabs[$tabKey]['label'] . "\"! Changes are live now.");
        redirect('content.php?tab=' . urlencode($tabKey));
    }

    if ($action === 'reset_tab') {
        foreach ($tabs[$tabKey]['fields'] as $field) {
            set_setting($field['key'], $field['default']);
        }
        flash_set('success', 'Reset "' . $tabs[$tabKey]['label'] . '" to default text.');
        redirect('content.php?tab=' . urlencode($tabKey));
    }
}

$curTab = $tabs[$activeTab];
render_admin_head('Site Editor', 'content');
?>
<div class="flex-between">
  <div>
    <span class="label-md text-primary">Full Website CMS</span>
    <h1 class="headline-lg">Site Editor — Edit Everything</h1>
    <p class="body-md muted">Edit brand name, colors, ribbon, menu labels, Home, Buy/Sale, About, and Contact text without touching code.</p>
  </div>
  <a href="settings.php" class="btn btn-secondary btn-sm">Prices, Barcode, Telegram &amp; Links &rarr;</a>
</div>

<!-- Tab Navigation -->
<div class="flex-row flex-wrap" role="tablist" aria-label="Site editor sections" style="gap:8px">
  <?php foreach ($tabs as $key => $meta): ?>
    <a href="content.php?tab=<?=urlencode($key)?>"
       role="tab"
       aria-selected="<?=$key === $activeTab ? 'true' : 'false'?>"
       class="btn btn-sm <?=$key === $activeTab ? 'btn-primary' : 'btn-secondary'?>">
      <span class="material-symbols-outlined" aria-hidden="true"><?=e($meta['icon'])?></span>
      <span><?=e($meta['label'])?></span>
    </a>
  <?php endforeach; ?>
</div>

<section class="card card-lg form-stack">
  <div class="flex-between">
    <h2 class="headline-md"><?=e($curTab['label'])?></h2>
    <form method="post" onsubmit="return confirm('Reset all fields on this tab back to default values?')">
      <?=csrf_field()?>
      <input type="hidden" name="action" value="reset_tab">
      <input type="hidden" name="tab" value="<?=e($activeTab)?>">
      <button type="submit" class="btn btn-secondary btn-sm">Reset Tab Defaults</button>
    </form>
  </div>

  <form method="post" class="form-stack">
    <?=csrf_field()?>
    <input type="hidden" name="action" value="save_tab">
    <input type="hidden" name="tab" value="<?=e($activeTab)?>">

    <div class="grid-2">
      <?php foreach ($curTab['fields'] as $field):
        $val = get_setting($field['key'], $field['default']);
        $isFull = $field['type'] === 'textarea';
      ?>
        <div class="field" style="<?=$isFull ? 'grid-column:1 / -1' : ''?>">
          <label for="ed-<?=e($field['key'])?>"><?=e($field['label'])?></label>
          <?php if ($field['type'] === 'textarea'): ?>
            <textarea id="ed-<?=e($field['key'])?>" name="<?=e($field['key'])?>" style="min-height:84px" maxlength="1200"><?=e($val)?></textarea>
          <?php elseif ($field['type'] === 'select'): ?>
            <select id="ed-<?=e($field['key'])?>" name="<?=e($field['key'])?>">
              <?php foreach ($field['options'] as $optVal => $optLabel): ?>
                <option value="<?=e($optVal)?>"<?=$val === $optVal ? ' selected' : ''?>><?=e($optLabel)?></option>
              <?php endforeach; ?>
            </select>
          <?php elseif ($field['type'] === 'color'): ?>
            <div class="flex-row">
              <input type="color" value="<?=e(preg_match('/^#[0-9a-fA-F]{6}$/', $val) ? $val : $field['default'])?>"
                     oninput="document.getElementById('ed-<?=e($field['key'])?>').value=this.value"
                     style="width:52px;height:42px;padding:3px;cursor:pointer;flex-shrink:0">
              <input id="ed-<?=e($field['key'])?>" name="<?=e($field['key'])?>" type="text" value="<?=e($val)?>" pattern="#[0-9a-fA-F]{6}" class="mono" required>
            </div>
          <?php else: ?>
            <input id="ed-<?=e($field['key'])?>" name="<?=e($field['key'])?>" type="text" value="<?=e($val)?>" maxlength="300">
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="flex-row flex-wrap">
      <button type="submit" class="btn btn-primary btn-lg">
        <span class="material-symbols-outlined" aria-hidden="true">save</span>
        <span>Save <?=e($curTab['label'])?></span>
      </button>
      <a href="../index.php" target="_blank" rel="noopener noreferrer" class="btn btn-secondary">Preview Live Site</a>
    </div>
  </form>
</section>
<?php render_admin_foot();
