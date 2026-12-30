<?php
declare(strict_types=1);
define('COIN_AREA', 'admin');
require_once dirname(__DIR__) . '/includes/bootstrap.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = post_str('action', 20);

    if ($action === 'add') {
        $geckoId  = strtolower(post_str('coingecko_id', 80));
        $symbol   = strtoupper(post_str('symbol', 16));
        $name     = post_str('name', 80);
        $glyph    = post_str('glyph', 8) ?: substr($symbol, 0, 1);
        $accent   = in_array(post_str('accent', 12), ['primary', 'gain', 'loss'], true) ? post_str('accent', 12) : 'primary';
        $fallback = max(0.0001, (float)post_str('fallback_price_inr', 20));
        $order    = (int)post_str('sort_order', 8);

        if (!preg_match('/^[a-z0-9-]+$/', $geckoId) || !preg_match('/^[A-Z0-9]{2,12}$/', $symbol) || $name === '') {
            flash_set('error', 'Enter a valid CoinGecko ID (e.g. chainlink), ticker symbol, and name.');
        } else {
            try {
                db_query(
                    'INSERT INTO coins (coingecko_id, symbol, name, glyph, accent, fallback_price_inr, sort_order)
                     VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [$geckoId, $symbol, $name, $glyph, $accent, $fallback, $order ?: 100]
                );
                // Clear market cache so new coin appears immediately
                foreach (glob(COINNEST_ROOT . '/cache/markets_*.json') ?: [] as $f) {
                    @unlink($f);
                }
                flash_set('success', $name . ' (' . $symbol . ') added to listed coins.');
            } catch (PDOException $ex) {
                flash_set('error', 'Coin with that CoinGecko ID or symbol already exists.');
            }
        }
    } elseif ($action === 'toggle') {
        $cid = (int)post_str('coin_id', 12);
        db_query('UPDATE coins SET is_active = CASE WHEN is_active = 1 THEN 0 ELSE 1 END WHERE id = ?', [$cid]);
        flash_set('success', 'Coin visibility toggled.');
    } elseif ($action === 'delete') {
        $cid = (int)post_str('coin_id', 12);
        $slug = (string)(db_query('SELECT coingecko_id FROM coins WHERE id = ? LIMIT 1', [$cid])->fetchColumn() ?: '');
        db_query('DELETE FROM coins WHERE id = ?', [$cid]);
        foreach (glob(COINNEST_ROOT . '/cache/markets_*.json') ?: [] as $f) {
            @unlink($f);
        }
        if ($slug !== '') {
            foreach (glob(COINNEST_ROOT . '/cache/chart_' . $slug . '_*.json') ?: [] as $f) {
                @unlink($f);
            }
        }
        flash_set('success', 'Coin deleted.');
    }
    redirect('coins.php');
}

$coins = get_listed_coins(false);
render_admin_head('Manage Coins', 'coins');
?>
<div class="grid-12">
  <div class="span-8">
    <div class="card card-flush">
      <div class="table-head-bar">
        <h1 class="headline-md">Listed CoinGecko coins</h1>
        <span class="label-sm muted"><?=count($coins)?> total</span>
      </div>
      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th>Coin</th>
              <th>CoinGecko ID</th>
              <th>Fallback ₹</th>
              <th>Status</th>
              <th class="text-right">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($coins as $c): $active = (int)$c['is_active'] === 1; ?>
              <tr>
                <td>
                  <div class="asset-cell">
                    <div class="coin-avatar <?=e($c['accent'])?>"><?=e($c['glyph'])?></div>
                    <div>
                      <div class="title-md"><?=e($c['name'])?></div>
                      <div class="label-sm muted"><?=e($c['symbol'])?></div>
                    </div>
                  </div>
                </td>
                <td class="mono muted"><?=e($c['coingecko_id'])?></td>
                <td class="tabular-nums"><?=e(format_inr((float)$c['fallback_price_inr'], 2))?></td>
                <td><span class="badge <?=$active ? 'badge-gain' : 'badge-muted'?>"><?=$active ? 'Active' : 'Hidden'?></span></td>
                <td class="text-right">
                  <div class="flex-row" style="justify-content:flex-end;gap:8px">
                    <form method="post" class="inline-form">
                      <?=csrf_field()?>
                      <input type="hidden" name="coin_id" value="<?=(int)$c['id']?>">
                      <button type="submit" name="action" value="toggle" class="btn btn-secondary btn-sm"><?=$active ? 'Hide' : 'Enable'?></button>
                    </form>
                    <form method="post" class="inline-form" onsubmit="return confirm('Delete this coin and any demo holdings/trades for it?')">
                      <?=csrf_field()?>
                      <input type="hidden" name="coin_id" value="<?=(int)$c['id']?>">
                      <button type="submit" name="action" value="delete" class="btn btn-danger btn-sm">Delete</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <aside class="span-4">
    <form method="post" class="card form-stack">
      <?=csrf_field()?>
      <input type="hidden" name="action" value="add">
      <h2 class="headline-md">Add new coin</h2>
      <div class="field">
        <label for="c-gecko">CoinGecko ID</label>
        <input id="c-gecko" name="coingecko_id" placeholder="chainlink" required>
      </div>
      <div class="grid-2">
        <div class="field">
          <label for="c-sym">Symbol</label>
          <input id="c-sym" name="symbol" placeholder="LINK" maxlength="12" required>
        </div>
        <div class="field">
          <label for="c-glyph">Icon glyph</label>
          <input id="c-glyph" name="glyph" placeholder="L" maxlength="4">
        </div>
      </div>
      <div class="field">
        <label for="c-name">Coin name</label>
        <input id="c-name" name="name" placeholder="Chainlink" required>
      </div>
      <div class="grid-2">
        <div class="field">
          <label for="c-fb">Fallback Price (₹)</label>
          <input id="c-fb" name="fallback_price_inr" type="number" min="0.01" step="any" value="1500" required>
        </div>
        <div class="field">
          <label for="c-acc">Color</label>
          <select id="c-acc" name="accent">
            <option value="primary">Violet</option>
            <option value="gain">Green</option>
            <option value="loss">Red</option>
          </select>
        </div>
      </div>
      <div class="field">
        <label for="c-ord">Sort order</label>
        <input id="c-ord" name="sort_order" type="number" value="20">
      </div>
      <button type="submit" class="btn btn-primary btn-block">Add Coin</button>
    </form>
  </aside>
</div>
<?php render_admin_foot();
