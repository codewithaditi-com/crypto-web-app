<?php
declare(strict_types=1);
define('COIN_AREA', 'admin');
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$admin = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = post_str('action', 20);
    $uid = (int)post_str('user_id', 16);

    if ($uid > 0 && $action === 'toggle_block') {
        db_query('UPDATE users SET is_blocked = CASE WHEN is_blocked = 1 THEN 0 ELSE 1 END WHERE id = ?', [$uid]);
        flash_set('success', 'User status updated.');
    } elseif ($uid > 0 && $action === 'delete') {
        db_query('DELETE FROM users WHERE id = ?', [$uid]);
        flash_set('success', 'User and associated demo records deleted.');
    }
    $redirectQ = get_str('q', 100);
    redirect($redirectQ !== '' ? 'index.php?q=' . rawurlencode($redirectQ) : 'index.php');
}

$totalUsers = (int)db_query('SELECT COUNT(*) FROM users')->fetchColumn();
$totalTrades = (int)db_query('SELECT COUNT(*) FROM transactions')->fetchColumn();
$totalVolume = (float)(db_query('SELECT COALESCE(SUM(subtotal_inr), 0) FROM transactions')->fetchColumn() ?: 0);
$unreadMsgs = (int)db_query('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0')->fetchColumn();

$q = get_str('q', 100);
if ($q !== '') {
    $like = '%' . $q . '%';
    $users = db_query(
        'SELECT u.*, (SELECT COUNT(*) FROM transactions t WHERE t.user_id = u.id) AS trade_count
         FROM users u
         WHERE u.full_name LIKE ? OR u.email LIKE ?
         ORDER BY u.id DESC LIMIT 100',
        [$like, $like]
    )->fetchAll();
} else {
    $users = db_query(
        'SELECT u.*, (SELECT COUNT(*) FROM transactions t WHERE t.user_id = u.id) AS trade_count
         FROM users u ORDER BY u.id DESC LIMIT 100'
    )->fetchAll();
}

render_admin_head('Dashboard & Users', 'users');
?>
<section class="card card-kpi" aria-label="Admin KPIs">
  <div class="kpi-cell">
    <span class="kpi-label">Total Users</span>
    <span class="kpi-value text-primary"><?=$totalUsers?></span>
  </div>
  <div class="kpi-cell">
    <span class="kpi-label">Total Demo Trades</span>
    <span class="kpi-value text-gain"><?=$totalTrades?></span>
  </div>
  <div class="kpi-cell">
    <span class="kpi-label">Virtual Volume</span>
    <span class="kpi-value"><?=e(format_compact_inr($totalVolume))?></span>
  </div>
  <div class="kpi-cell">
    <span class="kpi-label">Unread Messages</span>
    <span class="kpi-value" style="color:var(--amber)"><?=$unreadMsgs?></span>
  </div>
</section>

<div class="flex-between">
  <div>
    <h1 class="headline-lg">Manage users</h1>
    <span class="label-sm muted">Search, block/unblock, or delete demo accounts</span>
  </div>
  <form method="get" class="flex-row" style="width:100%;max-width:380px">
    <div class="input-wrap" style="flex:1">
      <span class="material-symbols-outlined input-icon" aria-hidden="true">search</span>
      <input name="q" type="search" class="has-icon pill" value="<?=e($q)?>" placeholder="Search by name or email...">
    </div>
    <button type="submit" class="btn btn-primary btn-sm">Search</button>
    <?php if ($q !== ''): ?>
      <a href="index.php" class="btn btn-secondary btn-sm">Clear</a>
    <?php endif; ?>
  </form>
</div>

<div class="card card-flush">
  <div class="table-scroll">
    <table class="data-table">
      <thead>
        <tr>
          <th>User</th>
          <th>Virtual Balance</th>
          <th>Trades</th>
          <th>Joined</th>
          <th>Status</th>
          <th class="text-right">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($users): foreach ($users as $u): $blocked = (int)$u['is_blocked'] === 1; ?>
          <tr>
            <td>
              <div class="asset-cell">
                <div class="avatar-btn"><?=e(initials((string)$u['full_name']))?></div>
                <div>
                  <div class="title-md"><?=e((string)$u['full_name'])?></div>
                  <div class="label-sm muted"><?=e((string)$u['email'])?></div>
                </div>
              </div>
            </td>
            <td class="tabular-nums"><?=e(format_inr((float)$u['virtual_balance'], 2))?></td>
            <td class="tabular-nums"><?=(int)$u['trade_count']?></td>
            <td class="label-sm muted tabular-nums"><?=date('M d, Y', strtotime((string)$u['created_at']))?></td>
            <td>
              <span class="badge <?=$blocked ? 'badge-loss' : 'badge-gain'?>">
                <?=$blocked ? 'Blocked' : 'Active'?>
              </span>
            </td>
            <td class="text-right">
              <div class="flex-row" style="justify-content:flex-end;gap:8px">
                <form method="post" class="inline-form">
                  <?=csrf_field()?>
                  <input type="hidden" name="user_id" value="<?=(int)$u['id']?>">
                  <button type="submit" name="action" value="toggle_block" class="btn btn-secondary btn-sm">
                    <?=$blocked ? 'Unblock' : 'Block'?>
                  </button>
                </form>
                <form method="post" class="inline-form" onsubmit="return confirm('Permanently delete this user and all their demo trades?')">
                  <?=csrf_field()?>
                  <input type="hidden" name="user_id" value="<?=(int)$u['id']?>">
                  <button type="submit" name="action" value="delete" class="btn btn-danger btn-sm">Delete</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; else: ?>
          <tr><td colspan="6" class="muted text-center" style="padding:28px">No matching users found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php render_admin_foot();
