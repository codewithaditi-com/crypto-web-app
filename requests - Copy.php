<?php
declare(strict_types=1);
define('COIN_AREA', 'admin');
require_once dirname(__DIR__) . '/includes/bootstrap.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = post_str('action', 20);
    $id = (int)post_str('request_id', 16);

    if ($id > 0 && $action === 'approve') {
        db_query("UPDATE payment_requests SET status = 'approved' WHERE id = ?", [$id]);
        flash_set('success', "Request #$id marked as Approved.");
    } elseif ($id > 0 && $action === 'reject') {
        db_query("UPDATE payment_requests SET status = 'rejected' WHERE id = ?", [$id]);
        flash_set('success', "Request #$id marked as Rejected.");
    } elseif ($id > 0 && $action === 'delete') {
        $file = (string)(db_query('SELECT screenshot_file FROM payment_requests WHERE id = ? LIMIT 1', [$id])->fetchColumn() ?: '');
        if ($file !== '') {
            $safe = basename($file);
            if ($safe !== '') {
                @unlink(COINNEST_ROOT . '/uploads/proofs/' . $safe);
            }
        }
        db_query('DELETE FROM payment_requests WHERE id = ?', [$id]);
        flash_set('success', "Request #$id deleted.");
    }
    redirect('requests.php');
}

$statusFilter = strtolower(get_str('status', 16));
if (in_array($statusFilter, ['pending', 'approved', 'rejected'], true)) {
    $rows = db_query(
        'SELECT pr.*, u.full_name, u.email
         FROM payment_requests pr
         JOIN users u ON u.id = pr.user_id
         WHERE pr.status = ?
         ORDER BY pr.id DESC LIMIT 200',
        [$statusFilter]
    )->fetchAll();
} else {
    $rows = db_query(
        'SELECT pr.*, u.full_name, u.email
         FROM payment_requests pr
         JOIN users u ON u.id = pr.user_id
         ORDER BY pr.id DESC LIMIT 200'
    )->fetchAll();
}

$pendingCount = (int)db_query("SELECT COUNT(*) FROM payment_requests WHERE status = 'pending'")->fetchColumn();

render_admin_head('Buy / Sale Requests', 'requests');
?>
<div class="flex-between">
  <div>
    <h1 class="headline-lg">Buy / Sale Requests</h1>
    <span class="label-sm muted"><?=$pendingCount?> pending screenshot review</span>
  </div>
  <div class="tab-group">
    <a href="requests.php" class="tab-btn sm<?=$statusFilter === '' ? ' active' : ''?>">All</a>
    <a href="requests.php?status=pending" class="tab-btn sm<?=$statusFilter === 'pending' ? ' active' : ''?>">Pending</a>
    <a href="requests.php?status=approved" class="tab-btn sm<?=$statusFilter === 'approved' ? ' active' : ''?>">Approved</a>
    <a href="requests.php?status=rejected" class="tab-btn sm<?=$statusFilter === 'rejected' ? ' active' : ''?>">Rejected</a>
  </div>
</div>

<div class="card card-flush">
  <div class="table-scroll">
    <table class="data-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>User</th>
          <th>Side / Coin</th>
          <th>Qty &times; Price</th>
          <th>Total</th>
          <th>Proof</th>
          <th>Status</th>
          <th class="text-right">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($rows): foreach ($rows as $r):
          $sc = $r['status'] === 'approved' ? 'badge-gain' : ($r['status'] === 'rejected' ? 'badge-loss' : 'badge-amber');
        ?>
          <tr>
            <td class="mono muted">#<?=(int)$r['id']?></td>
            <td>
              <div class="title-md"><?=e((string)$r['full_name'])?></div>
              <div class="label-sm muted"><?=e((string)$r['email'])?></div>
              <?php if ($r['user_note'] !== ''): ?>
                <div class="label-sm" style="margin-top:4px;color:var(--primary-glow)"><?=e((string)$r['user_note'])?></div>
              <?php endif; ?>
            </td>
            <td>
              <span class="badge <?=$r['side'] === 'buy' ? 'badge-gain' : 'badge-primary'?>"><?=strtoupper(e($r['side']))?></span>
              <strong><?=e($r['coin_symbol'])?></strong>
            </td>
            <td class="tabular-nums">
              <?=e(format_qty((float)$r['quantity']))?> &times; ₹<?=e(number_format((float)$r['unit_price_inr'], 2))?>
            </td>
            <td class="title-md text-gain tabular-nums">₹<?=e(number_format((float)$r['total_inr'], 2))?></td>
            <td>
              <a href="proof.php?id=<?=(int)$r['id']?>" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm">
                View Proof
              </a>
            </td>
            <td><span class="badge <?=$sc?>"><?=ucfirst(e($r['status']))?></span></td>
            <td class="text-right">
              <div class="flex-row" style="justify-content:flex-end;gap:6px">
                <?php if ($r['status'] !== 'approved'): ?>
                  <form method="post" class="inline-form">
                    <?=csrf_field()?>
                    <input type="hidden" name="request_id" value="<?=(int)$r['id']?>">
                    <button type="submit" name="action" value="approve" class="btn btn-gain btn-sm">Approve</button>
                  </form>
                <?php endif; ?>
                <?php if ($r['status'] !== 'rejected'): ?>
                  <form method="post" class="inline-form">
                    <?=csrf_field()?>
                    <input type="hidden" name="request_id" value="<?=(int)$r['id']?>">
                    <button type="submit" name="action" value="reject" class="btn btn-secondary btn-sm">Reject</button>
                  </form>
                <?php endif; ?>
                <form method="post" class="inline-form" onsubmit="return confirm('Delete this request and its uploaded screenshot?')">
                  <?=csrf_field()?>
                  <input type="hidden" name="request_id" value="<?=(int)$r['id']?>">
                  <button type="submit" name="action" value="delete" class="btn btn-danger btn-sm">Delete</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; else: ?>
          <tr><td colspan="8" class="muted text-center" style="padding:30px">No Buy/Sale payment requests submitted yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php render_admin_foot();
