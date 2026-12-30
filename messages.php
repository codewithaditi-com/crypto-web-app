<?php
declare(strict_types=1);
define('COIN_AREA', 'admin');
require_once dirname(__DIR__) . '/includes/bootstrap.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = post_str('action', 20);
    $mid = (int)post_str('message_id', 16);

    if ($mid > 0 && $action === 'mark_read') {
        db_query('UPDATE contact_messages SET is_read = 1 WHERE id = ?', [$mid]);
        flash_set('success', 'Message marked as read.');
    } elseif ($mid > 0 && $action === 'delete') {
        db_query('DELETE FROM contact_messages WHERE id = ?', [$mid]);
        flash_set('success', 'Message deleted.');
    }
    redirect('messages.php');
}

$messages = db_query('SELECT * FROM contact_messages ORDER BY id DESC LIMIT 150')->fetchAll();
render_admin_head('Contact Messages', 'messages');
?>
<div class="flex-between">
  <div>
    <h1 class="headline-lg">Contact messages</h1>
    <span class="label-sm muted">Messages submitted via the Contact Us page</span>
  </div>
  <span class="badge badge-primary"><?=count($messages)?> total</span>
</div>

<div class="form-stack">
  <?php if ($messages): foreach ($messages as $m): $unread = (int)$m['is_read'] === 0; ?>
    <article class="card">
      <div class="flex-between">
        <div class="flex-row flex-wrap">
          <h2 class="title-md"><?=e((string)$m['subject'])?></h2>
          <?php if ($unread): ?><span class="badge badge-amber">New</span><?php endif; ?>
        </div>
        <span class="label-sm muted tabular-nums"><?=date('M d, Y h:i A', strtotime((string)$m['created_at']))?></span>
      </div>
      <div class="label-sm muted">From: <strong><?=e((string)$m['name'])?></strong> &lt;<?=e((string)$m['email'])?>&gt;</div>
      <p class="body-md" style="white-space:pre-line"><?=e((string)$m['message'])?></p>
      <div class="flex-row" style="gap:8px">
        <a href="mailto:<?=e((string)$m['email'])?>?subject=Re:%20<?=rawurlencode((string)$m['subject'])?>" class="btn btn-secondary btn-sm">Reply via Email</a>
        <?php if ($unread): ?>
          <form method="post" class="inline-form">
            <?=csrf_field()?>
            <input type="hidden" name="message_id" value="<?=(int)$m['id']?>">
            <button type="submit" name="action" value="mark_read" class="btn btn-gain btn-sm">Mark read</button>
          </form>
        <?php endif; ?>
        <form method="post" class="inline-form" onsubmit="return confirm('Delete this message?')">
          <?=csrf_field()?>
          <input type="hidden" name="message_id" value="<?=(int)$m['id']?>">
          <button type="submit" name="action" value="delete" class="btn btn-danger btn-sm">Delete</button>
        </form>
      </div>
    </article>
  <?php endforeach; else: ?>
    <div class="card text-center muted" style="padding:36px">No contact messages yet.</div>
  <?php endif; ?>
</div>
<?php render_admin_foot();
