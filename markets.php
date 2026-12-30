<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$user = current_user();
$currency = $user ? (string)$user['currency_pref'] : 'INR';
$market = get_market_data();
$coins = $market['coins'];
$watchIds = $user ? get_user_watchlist_ids((int)$user['id']) : [];

render_head('Markets', 'markets');
?>
<div class="form-stack" style="gap:20px" data-live-prices>
  <div class="flex-between">
    <div>
      <span class="label-md text-primary">Live INR Market • CoinGecko API (<?=e(ucfirst(str_replace('_', ' ', $market['source'])))?>)</span>
      <h1 class="headline-lg">Explore crypto markets</h1>
    </div>

    <div class="input-wrap" style="width:100%;max-width:340px">
      <span class="material-symbols-outlined input-icon" aria-hidden="true">search</span>
      <input id="market-search" type="search" class="has-icon pill" placeholder="Search USDC..." aria-label="Search markets">
    </div>
  </div>

  <div class="flex-between">
    <div class="tab-group" role="tablist" aria-label="Market filters">
      <button type="button" role="tab" data-mkt-filter="all" class="tab-btn active">All</button>
      <button type="button" role="tab" data-mkt-filter="watchlist" class="tab-btn">Watchlist</button>
      <button type="button" role="tab" data-mkt-filter="gainers" class="tab-btn">Gainers</button>
      <button type="button" role="tab" data-mkt-filter="losers" class="tab-btn">Losers</button>
    </div>
    <span class="badge badge-muted">Cached • Updated <?=date('h:i A', (int)$market['updated_at'])?></span>
  </div>

  <div class="card card-flush">
    <div class="table-scroll">
      <table class="data-table">
        <thead>
          <tr>
            <th>Watch</th>
            <th>Asset</th>
            <th>Price (<?=e($currency)?>)</th>
            <th>24h Change</th>
            <th>7d Trend</th>
            <th>24h Volume</th>
            <th class="text-right">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($coins as $c):
            $up = $c['change_24h'] >= 0;
            $isWatched = in_array((int)$c['id'], $watchIds, true);
          ?>
            <tr data-market-row
                data-name="<?=e(strtolower($c['name'] . ' ' . $c['symbol'] . ' ' . $c['coingecko_id']))?>"
                data-watchlist="<?=$isWatched ? '1' : '0'?>"
                data-trend="<?=$up ? 'gain' : 'loss'?>">
              <td style="width:48px">
                <button type="button"
                        class="star-btn<?=$isWatched ? ' active' : ''?>"
                        data-watchlist-toggle="<?=(int)$c['id']?>"
                        aria-label="Toggle <?=e($c['symbol'])?> watchlist">
                  <span class="material-symbols-outlined" aria-hidden="true"><?=$isWatched ? 'star' : 'star_outline'?></span>
                </button>
              </td>
              <td>
                <div class="asset-cell">
                  <div class="coin-avatar <?=e($c['accent'])?>"><?=e($c['glyph'])?></div>
                  <div>
                    <div class="title-md"><?=e($c['name'])?></div>
                    <div class="label-sm muted"><?=e($c['symbol'])?></div>
                  </div>
                </div>
              </td>
              <td class="title-md tabular-nums" data-price-inr="<?=(int)$c['id']?>">
                <?=e(format_money((float)$c['price_inr'], $currency, $c['price_inr'] < 100 ? 2 : 0))?>
              </td>
              <td>
                <span class="badge <?=$up ? 'badge-gain' : 'badge-loss'?> tabular-nums" data-change-24h="<?=(int)$c['id']?>">
                  <?=$up ? '+' : ''?><?=number_format((float)$c['change_24h'], 2)?>%
                </span>
              </td>
              <td><?=build_sparkline_svg($c['sparkline'], $up)?></td>
              <td class="body-md muted tabular-nums"><?=e(format_compact_inr((float)$c['volume_24h']))?></td>
              <td class="text-right">
                <?php
                  $customTrade = trim(get_setting('btn_trade_url', ''));
                  $mActionUrl = $customTrade !== ''
                    ? get_button_link('btn_trade_url', 'buy-sell.php?coin=' . urlencode($c['coingecko_id']))
                    : ($user ? 'buy-sell.php?coin=' . urlencode($c['coingecko_id']) : get_button_link('btn_signup_url', 'signup.php'));
                ?>
                <a href="<?=e($mActionUrl)?>"<?=link_target_attrs($mActionUrl)?> class="btn btn-primary btn-sm">Demo Trade</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php render_foot();
