<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$user = current_user();
$telegramUrl = sanitize_external_url(get_setting('telegram_url', 'https://t.me/your_channel'));
$supportEmail = get_setting('support_email', 'support@your-domain.com');

$error = '';
$sent = false;
$nameVal = $user ? (string)$user['full_name'] : '';
$emailVal = $user ? (string)$user['email'] : '';
$subjVal = '';
$msgVal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $nameVal  = post_str('name', 100);
    $emailVal = strtolower(post_str('email', 190));
    $subjVal  = post_str('subject', 160);
    $msgVal   = post_str('message', 3000);

    if (mb_strlen($nameVal, 'UTF-8') < 2) {
        $error = 'Please enter your name.';
    } elseif (!filter_var($emailVal, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (mb_strlen($subjVal, 'UTF-8') < 3) {
        $error = 'Please enter a short subject.';
    } elseif (mb_strlen($msgVal, 'UTF-8') < 10) {
        $error = 'Message must be at least 10 characters long.';
    } elseif (is_rate_limited('user', 'contact:' . client_ip())) {
        $error = 'Too many messages sent recently. Please try again in a few minutes.';
    } else {
        db_query(
            'INSERT INTO contact_messages (name, email, subject, message, ip_address) VALUES (?, ?, ?, ?, ?)',
            [$nameVal, $emailVal, $subjVal, $msgVal, client_ip()]
        );
        record_failed_login('user', 'contact:' . client_ip());
        $sent = true;
        $subjVal = '';
        $msgVal = '';
    }
}

render_head('Contact Us', 'contact');
?>
<div class="grid-12">
  <div class="span-7">
    <div class="card card-lg">
      <div>
        <span class="label-md text-primary">Support &amp; Feedback</span>
        <h1 class="headline-lg"><?=e(get_setting('contact_title', 'Contact Us'))?></h1>
        <p class="body-md muted" style="margin-top:4px"><?=e(get_setting('contact_subtitle', 'Send a message directly to our admin team.'))?></p>
      </div>

      <?php if ($error !== ''): ?>
        <div class="alert alert-error" role="alert">
          <span class="material-symbols-outlined" aria-hidden="true">error</span>
          <span><?=e($error)?></span>
        </div>
      <?php endif; ?>

      <?php if ($sent): ?>
        <div class="alert alert-success" role="status">
          <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
          <span>Thank you! Your message has been saved for the admin team.</span>
        </div>
      <?php endif; ?>

      <form method="post" class="form-stack">
        <?=csrf_field()?>
        <div class="grid-2">
          <div class="field">
            <label for="ct-name">Your name</label>
            <input id="ct-name" name="name" type="text" value="<?=e($nameVal)?>" placeholder="Aarav Sharma" maxlength="100" required>
          </div>
          <div class="field">
            <label for="ct-email">Email address</label>
            <input id="ct-email" name="email" type="email" value="<?=e($emailVal)?>" placeholder="you@example.com" maxlength="190" required>
          </div>
        </div>
        <div class="field">
          <label for="ct-subj">Subject</label>
          <input id="ct-subj" name="subject" type="text" value="<?=e($subjVal)?>" placeholder="Coin request, bug report, or feedback" maxlength="160" required>
        </div>
        <div class="field">
          <label for="ct-msg">Message</label>
          <textarea id="ct-msg" name="message" placeholder="Write your message here..." maxlength="3000" required><?=e($msgVal)?></textarea>
        </div>
        <button type="submit" class="btn btn-primary btn-lg">
          <span class="material-symbols-outlined" aria-hidden="true">send</span>
          <span>Send Message</span>
        </button>
      </form>
    </div>
  </div>

  <aside class="span-5">
    <article class="card card-lg">
      <div class="flex-between">
        <h2 class="headline-md"><?=e(get_setting('contact_tg_title', 'Chat on Telegram'))?></h2>
        <span class="badge badge-gain">Fast Reply</span>
      </div>
      <p class="body-md muted">
        <?=e(get_setting('contact_tg_sub', 'Prefer quick chat? Connect with us on Telegram for updates, support, and rates.'))?>
      </p>
      <a href="<?=e($telegramUrl)?>" target="_blank" rel="noopener noreferrer" class="btn btn-telegram btn-lg btn-block">
        <span class="material-symbols-outlined" aria-hidden="true">chat</span>
        <span><?=e(get_setting('contact_tg_btn', 'Chat on Telegram'))?></span>
      </a>
      <span class="label-sm muted mono" style="word-break:break-all"><?=e($telegramUrl)?></span>
    </article>

    <article class="card card-lg">
      <h2 class="title-lg"><?=e(get_setting('contact_email_title', 'Support Email'))?></h2>
      <p class="body-md muted">You can also reach out via email at:</p>
      <a href="mailto:<?=e($supportEmail)?>" class="title-md text-primary"><?=e($supportEmail)?></a>
    </article>
  </aside>
</div>
<?php render_foot();
