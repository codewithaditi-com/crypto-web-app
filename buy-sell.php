<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$user = current_user();
$usdcPrice = max(0.01, (float)get_setting('usdc_price_inr', '99'));
$usdtPrice = max(0.01, (float)get_setting('usdt_price_inr', '99'));
$accountDetails = get_setting('payment_account_details', 'A/c Detail: XXXX-XXXX-XXXX (Set in Admin → Settings)');
$barcodeFile = basename(get_setting('payment_barcode_file', ''));
$barcodeUrl = ($barcodeFile !== '' && is_file(COINNEST_ROOT . '/uploads/barcode/' . $barcodeFile))
    ? 'uploads/barcode/' . rawurlencode($barcodeFile)
    : '';

$coinPrices = [
    'USDC' => $usdcPrice,
    'USDT' => $usdtPrice,
];

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_str('action', 24) === 'submit_request') {
    require_csrf();
    if (!$user) {
        flash_set('error', 'Please log in first to upload your payment screenshot.');
        redirect('login.php');
    }

    $side = strtolower(post_str('side', 8));
    $coin = strtoupper(post_str('coin_symbol', 8));
    $qty  = (float)post_str('quantity', 24);
    $note = post_str('user_note', 500);

    $file = $_FILES['screenshot'] ?? null;
    $imgInfo = ($file && ($file['error'] ?? 1) === UPLOAD_ERR_OK && ($file['size'] ?? 0) <= 2097152 && is_uploaded_file((string)$file['tmp_name']))
        ? @getimagesize((string)$file['tmp_name'])
        : false;
    $extMap = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    $ext = $imgInfo ? ($extMap[$imgInfo[2]] ?? null) : null;

    if (!in_array($side, ['buy', 'sale'], true)) {
        $error = 'Please choose BUY or SALE.';
    } elseif (!isset($coinPrices[$coin])) {
        $error = 'Please select USDC or USDT from the dropdown.';
    } elseif (!is_finite($qty) || $qty <= 0 || $qty > 10000000) {
        $error = 'Please enter a valid quantity greater than 0.';
    } elseif (!$ext) {
        $error = 'Please upload a valid screenshot image (JPG, PNG, or WEBP, max 2 MB).';
    } else {
        $proofDir = COINNEST_ROOT . '/uploads/proofs';
        if (!is_dir($proofDir)) {
            @mkdir($proofDir, 0755, true);
        }
        $savedName = bin2hex(random_bytes(16)) . '.' . $ext;
        if (!move_uploaded_file((string)$file['tmp_name'], $proofDir . '/' . $savedName)) {
            $error = 'Could not save uploaded screenshot. Check folder permissions.';
        } else {
            // Recompute authoritative price & total on server (never trust client total)
            $unitPrice = $coinPrices[$coin];
            $totalInr  = round($unitPrice * $qty, 2);

            db_query(
                'INSERT INTO payment_requests (user_id, side, coin_symbol, unit_price_inr, quantity, total_inr, screenshot_file, user_note, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [(int)$user['id'], $side, $coin, $unitPrice, $qty, $totalInr, $savedName, $note, 'pending']
            );
            flash_set('success', sprintf('%s request submitted: %s %s = %s. Status: Pending review.', strtoupper($side), format_qty($qty), $coin, format_inr($totalInr, 2)));
            redirect('buy-sell.php');
        }
    }
}

$myRequests = [];
if ($user) {
    $myRequests = db_query(
        'SELECT * FROM payment_requests WHERE user_id = ? ORDER BY id DESC LIMIT 20',
        [(int)$user['id']]
    )->fetchAll();
}

$preSide = strtolower(get_str('side', 8)) === 'sale' || strtolower(get_str('side', 8)) === 'sell' ? 'sale' : 'buy';
$preCoin = strtoupper(get_str('coin', 8));
if (!isset($coinPrices[$preCoin])) {
    $preCoin = '';
}

$bsEyebrow     = get_setting('bs_eyebrow', 'USDC & USDT Exchange Flow');
$bsTitle       = get_setting('bs_title', 'Buy / Sale');
$bsBadge       = get_setting('bs_badge', 'Demo / Manual Verification Flow');
$bsBuyLbl      = get_setting('bs_buy_label', 'BUY');
$bsSaleLbl     = get_setting('bs_sale_label', 'SALE');
$bsDefQty      = get_setting('bs_default_qty', '1000');
$bsPayLbl      = get_setting('bs_pay_btn_label', 'Pay Button');
$bsSaleBtnLbl  = get_setting('bs_sale_btn_label', 'Proceed to Sale');
$bsBarcodeTitle= get_setting('bs_barcode_title', 'Pay on Barcode');
$bsUploadLbl   = get_setting('bs_upload_btn_label', 'UPLOAD');
$bsNoticeText  = get_setting('bs_notice_text', 'Upload real barcode in Admin → Settings');

render_head($bsTitle, 'buysell');
?>
<div class="wf-shell">
  <div class="flex-between">
    <div>
      <span class="label-md text-primary"><?=e($bsEyebrow)?></span>
      <h1 class="headline-lg"><?=e($bsTitle)?></h1>
    </div>
    <span class="badge badge-amber"><?=e($bsBadge)?></span>
  </div>

  <?php if ($error !== ''): ?>
    <div class="alert alert-error" role="alert">
      <span class="material-symbols-outlined" aria-hidden="true">error</span>
      <span><?=e($error)?></span>
    </div>
  <?php endif; ?>

  <!-- Step 1: BUY & SALE top boxes with side-by-side Dropdown Menus (matching wireframe) -->
  <div class="grid-2 wf-top-grid">
    <!-- BUY Box -->
    <article class="card card-lg wf-mode-card<?=$preSide === 'buy' ? ' active-buy' : ''?>" id="wf-buy-card">
      <button type="button" class="btn btn-gain btn-lg btn-block wf-mode-btn" id="wf-btn-buy"><?=e($bsBuyLbl)?></button>
      <div class="field">
        <label for="wf-buy-select">Dropdown Menu</label>
        <select id="wf-buy-select" data-wf-select="buy">
          <option value="">Select</option>
          <option value="USDC" data-price="<?=e((string)$usdcPrice)?>"<?=$preSide === 'buy' && $preCoin === 'USDC' ? ' selected' : ''?>>USDC</option>
          <option value="USDT" data-price="<?=e((string)$usdtPrice)?>"<?=$preSide === 'buy' && $preCoin === 'USDT' ? ' selected' : ''?>>USDT</option>
        </select>
      </div>
    </article>

    <!-- SALE Box -->
    <article class="card card-lg wf-mode-card<?=$preSide === 'sale' ? ' active-sale' : ''?>" id="wf-sale-card">
      <button type="button" class="btn btn-primary btn-lg btn-block wf-mode-btn" id="wf-btn-sale"><?=e($bsSaleLbl)?></button>
      <div class="field">
        <label for="wf-sale-select">Dropdown Menu</label>
        <select id="wf-sale-select" data-wf-select="sale">
          <option value="">Select</option>
          <option value="USDC" data-price="<?=e((string)$usdcPrice)?>"<?=$preSide === 'sale' && $preCoin === 'USDC' ? ' selected' : ''?>>USDC</option>
          <option value="USDT" data-price="<?=e((string)$usdtPrice)?>"<?=$preSide === 'sale' && $preCoin === 'USDT' ? ' selected' : ''?>>USDT</option>
        </select>
      </div>
    </article>
  </div>

  <!-- Step 2: After Select -> Shows Coin & Price -> Quantity -> Result -> Pay Button -->
  <form method="post" enctype="multipart/form-data" id="wf-order-form" class="form-stack hidden"
        data-usdc-price="<?=e((string)$usdcPrice)?>"
        data-usdt-price="<?=e((string)$usdtPrice)?>"
        data-pay-lbl="<?=e($bsPayLbl)?>"
        data-sale-lbl="<?=e($bsSaleBtnLbl)?>"
        data-barcode-title="<?=e($bsBarcodeTitle)?>">
    <?=csrf_field()?>
    <input type="hidden" name="action" value="submit_request">
    <input type="hidden" name="side" id="wf-side-input" value="<?=e($preSide)?>">
    <input type="hidden" name="coin_symbol" id="wf-coin-input" value="<?=e($preCoin)?>">

    <div class="grid-2">
      <!-- After Select Summary Card -->
      <article class="card card-lg">
        <div class="flex-between">
          <span class="label-md muted">Selected Order</span>
          <span class="badge badge-gain" id="wf-side-badge">BUY</span>
        </div>
        <div class="wf-selected-coin">
          <div class="coin-avatar gain" id="wf-coin-glyph">$</div>
          <div>
            <div class="display-lg" id="wf-coin-label">USDC</div>
            <div class="headline-md text-gain tabular-nums" id="wf-price-display">Price - ₹<?=e(number_format($usdcPrice, 2))?></div>
          </div>
        </div>
      </article>

      <!-- Quantity & Result Card -->
      <article class="card card-lg form-stack">
        <div class="summary-row">
          <span class="title-md muted">Price</span>
          <strong class="title-lg text-gain tabular-nums" id="wf-price-row">₹<?=e(number_format($usdcPrice, 2))?></strong>
        </div>

        <div class="field">
          <label for="wf-qty-input">Quantity</label>
          <input id="wf-qty-input" name="quantity" type="number" min="0.01" step="any" placeholder="1000" value="<?=e($bsDefQty)?>" class="headline-md tabular-nums" required>
        </div>

        <div class="wf-result-box">
          <span class="label-md muted">Result (Price &times; Quantity)</span>
          <div class="display-lg text-primary tabular-nums" id="wf-result-display">₹<?=e(number_format($usdcPrice * 1000, 2))?></div>
        </div>

        <button type="button" id="wf-pay-trigger" class="btn btn-primary btn-lg btn-block wf-pay-btn">
          <?=e($bsPayLbl)?>
        </button>
      </article>
    </div>

    <!-- Step 3: Payment Box (Revealed on Click -> Barcode + A/c Detail + Upload Screenshot) -->
    <section class="card card-lg form-stack hidden" id="wf-payment-step">
      <div class="flex-between">
        <div>
          <span class="label-md text-primary">Step 3 • Complete Payment &amp; Upload Proof</span>
          <h2 class="headline-md" id="wf-pay-heading"><?=e($bsBarcodeTitle)?></h2>
        </div>
        <span class="badge badge-amber">Demo / Manual Verification</span>
      </div>

      <div class="grid-2 wf-pay-grid">
        <!-- Left: Barcode + Account Details -->
        <div class="card card-sm" style="background:var(--surface-container-low);align-items:center;text-align:center">
          <h3 class="title-md"><?=e($bsBarcodeTitle)?></h3>
          <?php if ($barcodeUrl !== ''): ?>
            <div class="wf-qr-frame">
              <img src="<?=e($barcodeUrl)?>" alt="Payment Barcode / QR" class="wf-qr-img">
            </div>
          <?php else: ?>
            <div class="wf-qr-frame">
              <svg viewBox="0 0 120 120" class="wf-qr-svg" role="img" aria-label="Placeholder demo barcode">
                <rect width="120" height="120" fill="#EFF0FF"></rect>
                <rect x="8" y="8" width="28" height="28" rx="4" fill="#0B1020"></rect><rect x="13" y="13" width="18" height="18" rx="2" fill="#EFF0FF"></rect><rect x="17" y="17" width="10" height="10" rx="1" fill="#0B1020"></rect>
                <rect x="84" y="8" width="28" height="28" rx="4" fill="#0B1020"></rect><rect x="89" y="13" width="18" height="18" rx="2" fill="#EFF0FF"></rect><rect x="93" y="17" width="10" height="10" rx="1" fill="#0B1020"></rect>
                <rect x="8" y="84" width="28" height="28" rx="4" fill="#0B1020"></rect><rect x="13" y="89" width="18" height="18" rx="2" fill="#EFF0FF"></rect><rect x="17" y="93" width="10" height="10" rx="1" fill="#0B1020"></rect>
                <rect x="48" y="48" width="24" height="24" rx="4" fill="#7C5CFF"></rect><rect x="54" y="54" width="12" height="12" rx="2" fill="#EFF0FF"></rect>
                <rect x="44" y="12" width="10" height="10" fill="#0B1020"></rect><rect x="64" y="20" width="10" height="10" fill="#0B1020"></rect>
                <rect x="84" y="48" width="12" height="16" fill="#0B1020"></rect><rect x="48" y="88" width="16" height="12" fill="#0B1020"></rect>
              </svg>
            </div>
            <?php if ($bsNoticeText !== ''): ?><span class="label-sm muted"><?=e($bsNoticeText)?></span><?php endif; ?>
          <?php endif; ?>

          <div class="summary-box full-width" style="text-align:left">
            <span class="label-sm muted">A/c Detail</span>
            <div class="title-md mono" style="white-space:pre-line;word-break:break-word"><?=e($accountDetails)?></div>
            <div class="divider"></div>
            <div class="summary-row">
              <span class="muted">Amount</span>
              <strong class="title-md text-gain tabular-nums" id="wf-pay-total">₹0.00</strong>
            </div>
          </div>
        </div>

        <!-- Right: Upload Screenshot -->
        <div class="form-stack">
          <div class="field">
            <label for="wf-note">Reference / Payout Note (optional)</label>
            <textarea id="wf-note" name="user_note" style="min-height:80px" maxlength="500" placeholder="UTR / Transaction ID or your bank/UPI details for Sale..."></textarea>
          </div>

          <div class="field">
            <label for="wf-screenshot">Upload Screenshot (JPG / PNG / WEBP, max 2 MB)</label>
            <label class="wf-upload-box" for="wf-screenshot">
              <span class="material-symbols-outlined" style="font-size:28px;color:var(--primary-glow)" aria-hidden="true">cloud_upload</span>
              <strong id="wf-upload-name">Click to choose screenshot</strong>
              <span class="label-sm muted">Preview will appear right below</span>
              <input id="wf-screenshot" name="screenshot" type="file" accept="image/jpeg,image/png,image/webp" required class="wf-file-hidden">
            </label>
            <img id="wf-upload-preview" class="wf-upload-preview hidden" alt="Screenshot preview">
          </div>

          <?php if ($user): ?>
            <button type="submit" class="btn btn-gain btn-lg btn-block">
              <span class="material-symbols-outlined" aria-hidden="true">upload</span>
              <span><?=e($bsUploadLbl)?></span>
            </button>
          <?php else: ?>
            <div class="alert alert-info">
              <span class="material-symbols-outlined" aria-hidden="true">lock</span>
              <span>Please <a href="login.php" class="link-primary"><strong>log in</strong></a> or <a href="signup.php" class="link-primary"><strong>sign up</strong></a> to upload your screenshot and submit this request.</span>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </section>
  </form>

  <!-- User's Submitted Buy/Sale Requests -->
  <?php if ($user): ?>
    <section class="card card-flush">
      <div class="table-head-bar">
        <h2 class="headline-md">Your submitted requests</h2>
        <span class="label-sm muted"><?=count($myRequests)?> records</span>
      </div>
      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Type</th>
              <th>Coin</th>
              <th>Qty</th>
              <th>Price</th>
              <th>Total</th>
              <th>Status</th>
              <th>Date</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($myRequests): foreach ($myRequests as $r):
              $statusClass = $r['status'] === 'approved' ? 'badge-gain' : ($r['status'] === 'rejected' ? 'badge-loss' : 'badge-amber');
            ?>
              <tr>
                <td class="mono muted">#<?=(int)$r['id']?></td>
                <td><span class="badge <?=$r['side'] === 'buy' ? 'badge-gain' : 'badge-primary'?>"><?=strtoupper(e($r['side']))?></span></td>
                <td><strong><?=e($r['coin_symbol'])?></strong></td>
                <td class="tabular-nums"><?=e(format_qty((float)$r['quantity']))?></td>
                <td class="tabular-nums">₹<?=e(number_format((float)$r['unit_price_inr'], 2))?></td>
                <td class="title-md tabular-nums">₹<?=e(number_format((float)$r['total_inr'], 2))?></td>
                <td><span class="badge <?=$statusClass?>"><?=ucfirst(e($r['status']))?></span></td>
                <td class="label-sm muted tabular-nums"><?=date('M d, h:i A', strtotime((string)$r['created_at']))?></td>
              </tr>
            <?php endforeach; else: ?>
              <tr><td colspan="8" class="muted text-center" style="padding:26px">No requests submitted yet. Select USDC or USDT under BUY or SALE above.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  <?php endif; ?>
</div>

<script>
(() => {
  const buyCard   = document.getElementById('wf-buy-card');
  const saleCard  = document.getElementById('wf-sale-card');
  const buySel    = document.getElementById('wf-buy-select');
  const saleSel   = document.getElementById('wf-sale-select');
  const btnBuy    = document.getElementById('wf-btn-buy');
  const btnSale   = document.getElementById('wf-btn-sale');
  const form      = document.getElementById('wf-order-form');
  const sideInput = document.getElementById('wf-side-input');
  const coinInput = document.getElementById('wf-coin-input');
  const sideBadge = document.getElementById('wf-side-badge');
  const coinGlyph = document.getElementById('wf-coin-glyph');
  const coinLabel = document.getElementById('wf-coin-label');
  const priceDisp = document.getElementById('wf-price-display');
  const priceRow  = document.getElementById('wf-price-row');
  const qtyInput  = document.getElementById('wf-qty-input');
  const resultEl  = document.getElementById('wf-result-display');
  const payBtn    = document.getElementById('wf-pay-trigger');
  const payStep   = document.getElementById('wf-payment-step');
  const payHead   = document.getElementById('wf-pay-heading');
  const payTotal  = document.getElementById('wf-pay-total');
  const fileInput = document.getElementById('wf-screenshot');
  const fileName  = document.getElementById('wf-upload-name');
  const preview   = document.getElementById('wf-upload-preview');

  const prices = {
    USDC: Number(form?.dataset.usdcPrice || 99),
    USDT: Number(form?.dataset.usdtPrice || 99),
  };

  let curSide = sideInput?.value === 'sale' ? 'sale' : 'buy';
  let curCoin = coinInput?.value || '';

  const fmtInr = v => '₹' + Number(v || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

  const recalc = () => {
    const p = prices[curCoin] || 0;
    const q = Math.max(0, Number(qtyInput?.value || 0));
    const total = p * q;
    if (priceDisp) priceDisp.textContent = 'Price - ' + fmtInr(p);
    if (priceRow) priceRow.textContent = fmtInr(p);
    if (resultEl) resultEl.textContent = fmtInr(total);
    if (payTotal) payTotal.textContent = fmtInr(total);
  };

  const applySelection = (side, coin) => {
    curSide = side;
    curCoin = coin;
    if (buyCard) buyCard.classList.toggle('active-buy', side === 'buy');
    if (saleCard) saleCard.classList.toggle('active-sale', side === 'sale');
    if (side === 'buy' && saleSel) saleSel.value = '';
    if (side === 'sale' && buySel) buySel.value = '';

    if (sideInput) sideInput.value = side;
    if (coinInput) coinInput.value = coin;

    if (!coin) {
      form?.classList.add('hidden');
      payStep?.classList.add('hidden');
      return;
    }

    form?.classList.remove('hidden');
    if (sideBadge) {
      sideBadge.textContent = side === 'buy' ? 'BUY' : 'SALE';
      sideBadge.className = side === 'buy' ? 'badge badge-gain' : 'badge badge-primary';
    }
    if (coinGlyph) {
      coinGlyph.textContent = coin === 'USDT' ? '₮' : '$';
      coinGlyph.className = 'coin-avatar ' + (coin === 'USDT' ? 'primary' : 'gain');
    }
    if (coinLabel) coinLabel.textContent = coin;
    if (payBtn) payBtn.textContent = side === 'buy' ? (form?.dataset.payLbl || 'Pay Button') : (form?.dataset.saleLbl || 'Proceed to Sale');
    if (payHead) payHead.textContent = side === 'buy' ? (form?.dataset.barcodeTitle || 'Pay on Barcode') : 'Transfer / Upload Proof';
    recalc();
  };

  buySel?.addEventListener('change', () => applySelection('buy', buySel.value));
  saleSel?.addEventListener('change', () => applySelection('sale', saleSel.value));
  btnBuy?.addEventListener('click', () => {
    if (!buySel.value) buySel.value = 'USDC';
    applySelection('buy', buySel.value);
  });
  btnSale?.addEventListener('click', () => {
    if (!saleSel.value) saleSel.value = 'USDC';
    applySelection('sale', saleSel.value);
  });
  qtyInput?.addEventListener('input', recalc);

  payBtn?.addEventListener('click', () => {
    if (!curCoin) return;
    payStep?.classList.remove('hidden');
    recalc();
    payStep?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  });

  fileInput?.addEventListener('change', () => {
    const f = fileInput.files?.[0];
    if (!f) return;
    if (fileName) fileName.textContent = f.name + ' (' + Math.round(f.size / 1024) + ' KB)';
    if (f.type.startsWith('image/') && preview) {
      const r = new FileReader();
      r.onload = ev => { preview.src = ev.target.result; preview.classList.remove('hidden'); };
      r.readAsDataURL(f);
    }
  });

  if (curCoin) applySelection(curSide, curCoin);
})();
</script>
<?php render_foot();
