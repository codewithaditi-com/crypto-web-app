<?php
declare(strict_types=1);
define('COIN_AREA', 'admin');
require_once dirname(__DIR__) . '/includes/bootstrap.php';

require_admin();

$q = get_str('q', 100);
$side = get_str('side', 8);

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(u.email LIKE ? OR u.full_name LIKE ? OR c.symbol LIKE ? OR c.name LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}
if (in_array($side, ['buy', 'sell'], true)) {
    $where[] = 't.side = ?';
    $params[] = $side;
}

$sql = 'SELECT t.*, u.full_name, u.email, c.symbol, c.name
        FROM transactions t
        JOIN users u ON u.id = t.user_id
        JOIN coins c ON c.id = t.coin_id'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
    . ' ORDER BY t.id DESC LIMIT 200';

$txs = db_query($sql, $params)->fetchAll();

render_admin_head('All Transactions', 'transactions');
?>
<div class="flex-between">
  <div>
    <h1 class="headline-lg">All demo transactions</h1>
    <span class="label-sm muted">Showing latest <?=count($txs)?> trades across all users</span>
  </div>
  <form method="get" class="flex-row flex-wrap">
    <input name="q" type="search" value="<?=e($q)?>" placeholder="User or coin..." style="width:220px" class="pill">
    <select name="side" style="width:120px">
      <option value="">All sides</option>
      <option value="buy"<?=$side === 'buy' ? ' selected' : ''?>>Buy</option>
      <option value="sell"<?=$side === 'sell' ? ' selected' : ''?>>Sell</option>
    </select>
    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
  </form>
</div>

<div class="card card-flush">
  <div class="table-scroll">
    <table class="data-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>User</th>
          <th>Coin</th>
          <th>Side</th>
          <th>Qty</th>
          <th>Price (INR)</th>
          <th>Total</th>
          <th>Date</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($txs): foreach ($txs as $t): $isBuy = $t['side'] === 'buy'; ?>
          <tr>
            <td class="mono muted">#<?=(int)$t['id']?></td>
            <td>
              <div class="title-md"><?=e((string)$t['full_name'])?></div>
              <div class="label-sm muted"><?=e((string)$t['email'])?></div>
            </td>
            <td><strong><?=e((string)$t['symbol'])?></strong> <span class="muted"><?=e((string)$t['name'])?></span></td>
            <td><span class="badge <?=$isBuy ? 'badge-gain' : 'badge-loss'?>"><?=strtoupper(e((string)$t['side']))?></span></td>
            <td class="tabular-nums"><?=e(format_qty((float)$t['quantity']))?></td>
            <td class="tabular-nums"><?=e(format_inr((float)$t['price_inr'], $t['price_inr'] < 100 ? 2 : 0))?></td>
            <td class="tabular-nums"><?=e(format_inr((float)$t['total_inr'], 2))?></td>
            <td class="label-sm muted tabular-nums"><?=date('M d, h:i A', strtotime((string)$t['created_at']))?></td>
          </tr>
        <?php endforeach; else: ?>
          <tr><td colspan="8" class="muted text-center" style="padding:28px">No transactions found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php render_admin_foot();
