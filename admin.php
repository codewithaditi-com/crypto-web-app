<?php require 'lib.php';
if($_SERVER['REQUEST_METHOD']==='POST'){
  if(isset($_POST['pw'])){
    if(ADMIN_PASSWORD!=='change-me'&&hash_equals(ADMIN_PASSWORD,in('pw'))){
      session_regenerate_id(true); $_SESSION['admin']=1;
    } else {
      sleep(2); $_SESSION['msg']='Password galat hai, ya config.php mein default password badla nahi gaya.';
    }
  }elseif(!empty($_SESSION['admin'])){
    if(in('do')==='out') unset($_SESSION['admin']);
    if(in('do')==='ok') q("UPDATE products SET status='approved' WHERE id=?",[(int)in('id')]);
    if(in('do')==='del'){
      $id=(int)in('id');
      $img=q('SELECT img FROM products WHERE id=?',[$id])->fetchColumn();
      if($img){ $safeImg=basename((string)$img); if($safeImg!=='') @unlink("uploads/$safeImg"); }
      q('DELETE FROM orders WHERE pid=?',[$id]);
      q('DELETE FROM products WHERE id=?',[$id]);
    }
  }
  go('admin.php');
}
head('Admin');
if(empty($_SESSION['admin'])): ?>
  <div class="auth-single reveal">
    <form class="card form-stack" method="post">
      <div style="text-align:center;margin-bottom:6px">
        <div class="empty-icon" style="margin:0 auto 12px"><span class="material-symbols-outlined" aria-hidden="true">admin_panel_settings</span></div>
        <h1>Admin login</h1>
        <p class="text-muted" style="font-size:0.88rem;margin-top:4px">Protected moderation dashboard</p>
      </div>
      <?=csrf()?>
      <div class="field">
        <label for="admin-pw">Admin password</label>
        <div class="input-wrap">
          <span class="material-symbols-outlined input-icon" aria-hidden="true">lock</span>
          <input id="admin-pw" class="has-icon" type="password" name="pw" placeholder="Admin password" required>
          <button type="button" class="input-action" data-pw-toggle aria-label="Show password">
            <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
          </button>
        </div>
      </div>
      <button class="btn btn-primary btn-lg btn-block" type="submit">
        <span class="material-symbols-outlined" aria-hidden="true">login</span>
        <span>Unlock Admin Panel</span>
      </button>
    </form>
  </div>
<?php else:
  $userCount = (int)q('SELECT COUNT(*) FROM users')->fetchColumn();
  $orderCount = (int)q('SELECT COUNT(*) FROM orders')->fetchColumn();
  $pendingCount = (int)q("SELECT COUNT(*) FROM products WHERE status='pending'")->fetchColumn();
  $items = q('SELECT p.*,u.name,u.phone FROM products p JOIN users u ON u.id=p.uid ORDER BY p.id DESC')->fetchAll();
?>
  <div class="toolbar reveal">
    <div>
      <span class="eyebrow"><span class="live-dot" aria-hidden="true"></span> Moderation Control</span>
      <h1>Admin panel</h1>
    </div>
    <form method="post">
      <?=csrf()?>
      <button class="btn btn-secondary btn-sm" name="do" value="out" type="submit">
        <span class="material-symbols-outlined" aria-hidden="true">logout</span> Logout
      </button>
    </form>
  </div>

  <section class="card kpi-strip reveal" style="--d:50ms">
    <div class="kpi-item">
      <span class="kpi-label">Total Users</span>
      <span class="kpi-value" data-count="<?=$userCount?>"><?=$userCount?></span>
    </div>
    <div class="kpi-item">
      <span class="kpi-label">Total Products</span>
      <span class="kpi-value text-primary" data-count="<?=count($items)?>"><?=count($items)?></span>
    </div>
    <div class="kpi-item">
      <span class="kpi-label">Pending Approval</span>
      <span class="kpi-value" style="color:var(--warn)" data-count="<?=$pendingCount?>"><?=$pendingCount?></span>
    </div>
    <div class="kpi-item">
      <span class="kpi-label">Buy Requests</span>
      <span class="kpi-value text-gain" data-count="<?=$orderCount?>"><?=$orderCount?></span>
    </div>
  </section>

  <div class="filter-bar reveal" style="--d:90ms">
    <div role="tablist" aria-label="Filter products by status" class="tab-rail">
      <button role="tab" type="button" data-admin-filter="all" aria-selected="true" class="tab-btn">All</button>
      <button role="tab" type="button" data-admin-filter="pending" aria-selected="false" class="tab-btn">Pending</button>
      <button role="tab" type="button" data-admin-filter="approved" aria-selected="false" class="tab-btn">Approved</button>
      <button role="tab" type="button" data-admin-filter="sold" aria-selected="false" class="tab-btn">Sold</button>
    </div>
  </div>

  <div class="card table-card reveal" style="--d:130ms">
    <?php if($items): ?>
      <table class="data-table">
        <thead>
          <tr>
            <th>Product</th>
            <th>Price</th>
            <th>Seller</th>
            <th>Status</th>
            <th class="text-right">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($items as $r): ?>
            <tr data-status="<?=e($r['status'])?>">
              <td>
                <div class="asset-cell">
                  <img class="thumb-sm" src="uploads/<?=e(basename($r['img']))?>" alt="<?=e($r['title'])?>">
                  <strong><?=e($r['title'])?></strong>
                </div>
              </td>
              <td class="tabular-nums text-gain" style="font-weight:700">₹<?=number_format($r['price'])?></td>
              <td>
                <div><?=e($r['name'])?></div>
                <div class="mono text-muted" style="font-size:0.8rem"><?=e($r['phone'])?></div>
              </td>
              <td><?=status_badge($r['status'])?></td>
              <td class="text-right">
                <form method="post" style="display:inline-flex;gap:8px;flex-wrap:wrap;justify-content:flex-end">
                  <?=csrf()?>
                  <input type="hidden" name="id" value="<?=(int)$r['id']?>">
                  <?php if($r['status']==='pending'): ?>
                    <button class="btn btn-gain btn-sm" name="do" value="ok" type="submit">Approve</button>
                  <?php endif; ?>
                  <button class="btn btn-danger btn-sm" name="do" value="del" type="submit" onclick="return confirm('Is product ko delete karna hai?')">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php else: ?>
      <div class="empty-state" style="padding:36px">
        <p class="text-muted">Abhi koi product submit nahi hua hai.</p>
      </div>
    <?php endif; ?>
  </div>
<?php endif; foot();
