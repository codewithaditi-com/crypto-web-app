<?php
require __DIR__.'/config.php';
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? null) == 443);
ini_set('session.use_strict_mode', '1');
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>$isHttps]);
session_start();
if(!headers_sent()){
  header('X-Content-Type-Options: nosniff');
  header('X-Frame-Options: SAMEORIGIN');
  header('Referrer-Policy: strict-origin-when-cross-origin');
}
$db = new PDO('sqlite:'.__DIR__.'/data/shop.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec("CREATE TABLE IF NOT EXISTS users(id INTEGER PRIMARY KEY,name TEXT,phone TEXT UNIQUE,pass TEXT);
CREATE TABLE IF NOT EXISTS products(id INTEGER PRIMARY KEY,uid INT,title TEXT,price REAL,info TEXT,img TEXT,status TEXT DEFAULT 'pending');
CREATE TABLE IF NOT EXISTS orders(id INTEGER PRIMARY KEY,pid INT,uid INT,at TEXT DEFAULT CURRENT_TIMESTAMP,UNIQUE(pid,uid));");
function q($s,$a=[]){global $db;$x=$db->prepare($s);$x->execute($a);return $x;}
function e($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function in($k){return is_string($_POST[$k]??null)?trim($_POST[$k]):'';}
function go($u){header('Location: '.str_replace(["\r","\n"],'',$u));exit;}
function csrf(){$_SESSION['t']??=bin2hex(random_bytes(16));return '<input type="hidden" name="t" value="'.$_SESSION['t'].'">';}
if($_SERVER['REQUEST_METHOD']==='POST' && !hash_equals($_SESSION['t']??'-',in('t'))) exit('Page refresh karke dobara try karein.');

function initials($name){
  $parts = preg_split('/\s+/', trim((string)$name));
  $out = '';
  foreach($parts as $part){ if($part!=='') $out .= strtoupper(substr($part,0,1)); if(strlen($out)>=2) break; }
  return $out !== '' ? $out : 'BU';
}

function status_badge($status){
  $map = [
    'approved' => ['badge-gain', 'Live'],
    'pending'  => ['badge-primary', 'Pending'],
    'sold'     => ['badge-warn', 'Sold'],
  ];
  $info = $map[$status] ?? ['badge-muted', ucfirst($status)];
  return '<span class="badge '.$info[0].'">'.e($info[1]).'</span>';
}

function sparkline_svg($seed=0, $color='#22C55E'){
  $paths = [
    'M2,20 L16,16 L28,18 L42,10 L52,12 L62,4',
    'M2,21 L16,18 L30,12 L44,14 L54,6 L62,4',
    'M2,22 L14,18 L28,12 L42,9 L54,5 L62,2',
    'M2,19 L18,15 L32,17 L46,9 L56,11 L62,5',
  ];
  $d = $paths[$seed % count($paths)];
  return '<svg viewBox="0 0 64 24" class="sparkline" aria-hidden="true"><path d="'.$d.'" fill="none" stroke="'.$color.'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path></svg>';
}

function head($title, $active=''){
  $m = $_SESSION['msg'] ?? ''; unset($_SESSION['msg']);
  $me = $_SESSION['uid'] ?? 0;
  $liveCount = (int)q("SELECT COUNT(*) FROM products WHERE status='approved'")->fetchColumn();
  $userName = '';
  if($me){
    $userName = (string)(q('SELECT name FROM users WHERE id=?',[$me])->fetchColumn() ?: '');
  }
  $avatar = $me ? initials($userName) : '';
  $cur = function($key) use ($active){ return $active===$key ? ' aria-current="page"' : ''; };
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?=e($title.' | '.SITE)?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Red+Hat+Text:wght@600;700&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Radio+Canada+Big:wght@400;500;600&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Spline+Sans+Mono:wght@400;500&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="bg-canvas" aria-hidden="true">
    <div class="bg-grid"></div>
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    <div class="orb orb-3"></div>
  </div>

  <header class="site-header">
    <div class="header-inner">
      <div class="header-left">
        <a class="logo" href="index.php">
          <span class="logo-mark">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
              <path d="M12 3L4 7.5V16.5L12 21L20 16.5V7.5L12 3Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"></path>
              <circle cx="12" cy="12" r="3" fill="currentColor"></circle>
            </svg>
          </span>
          <span><?=e(SITE)?></span>
        </a>

        <nav class="main-nav" aria-label="Primary navigation">
          <a href="index.php"<?=$cur('home')?>>Home</a>
          <a href="index.php?p=buy"<?=$cur('buy')?>>Buy</a>
          <a href="index.php?p=sell"<?=$cur('sell')?>>Sell</a>
          <a href="index.php?p=who"<?=$cur('who')?>>Who am I</a>
          <a href="index.php?p=about"<?=$cur('about')?>>About</a>
          <a href="index.php?p=contact"<?=$cur('contact')?>>Contact</a>
          <a href="index.php?p=<?=$me?'my':'login'?>"<?=$cur($me?'my':'login')?>><?=$me?'My panel':'Login'?></a>
        </nav>
      </div>

      <div class="header-right">
        <span class="status-chip hide-sm tabular-nums">
          <span class="live-dot" aria-hidden="true"></span>
          <span>Live Market</span>
        </span>
        <a href="index.php?p=buy" class="status-chip primary-chip tabular-nums" title="Live products">
          <span class="material-symbols-outlined" aria-hidden="true">storefront</span>
          <span><?=$liveCount?> Live</span>
        </a>
        <button type="button" class="icon-btn" data-theme-toggle aria-label="Toggle theme">
          <span class="material-symbols-outlined" aria-hidden="true">light_mode</span>
        </button>
        <a href="index.php?p=<?=$me?'my':'login'?>" class="avatar-pill" aria-label="<?=$me?'My panel':'Login'?>">
          <?=$me ? e($avatar) : '<span class="material-symbols-outlined" aria-hidden="true">person</span>'?>
        </a>
        <button type="button" class="icon-btn menu-toggle" data-menu-toggle aria-expanded="false" aria-label="Toggle menu">
          <span class="material-symbols-outlined" aria-hidden="true">menu</span>
        </button>
      </div>
    </div>

    <nav class="mobile-nav" aria-label="Mobile navigation">
      <a href="index.php"<?=$cur('home')?>>Home</a>
      <a href="index.php?p=buy"<?=$cur('buy')?>>Buy Products</a>
      <a href="index.php?p=sell"<?=$cur('sell')?>>Sell Product</a>
      <a href="index.php?p=who"<?=$cur('who')?>>Who am I</a>
      <a href="index.php?p=about"<?=$cur('about')?>>About us</a>
      <a href="index.php?p=contact"<?=$cur('contact')?>>Contact</a>
      <a href="index.php?p=<?=$me?'my':'login'?>"<?=$cur($me?'my':'login')?>><?=$me?'My panel':'Login / Register'?></a>
    </nav>
  </header>

  <main class="page-main">
<?php if($m): ?>
    <div class="toast-msg" role="status" aria-live="polite">
      <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
      <span><?=e($m)?></span>
      <button type="button" class="toast-close" aria-label="Dismiss notification">
        <span class="material-symbols-outlined" aria-hidden="true">close</span>
      </button>
    </div>
<?php endif; }

function foot(){ ?>
  </main>
  <footer class="site-footer">
    <div class="footer-inner">
      <span>&copy; <?=date('Y')?> <?=e(SITE)?> &bull; Fast, direct buy &amp; sell marketplace</span>
      <div class="footer-links">
        <a href="index.php?p=buy">Buy</a>
        <a href="index.php?p=sell">Sell</a>
        <a href="index.php?p=about">About</a>
        <a href="index.php?p=contact">Contact</a>
        <a href="admin.php">Admin</a>
      </div>
    </div>
  </footer>
  <script src="app.js" defer></script>
</body>
</html>
<?php }
