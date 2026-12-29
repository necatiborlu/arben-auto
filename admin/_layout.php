<?php
/** Yönetim paneli ortak şablonu (kenar menü + üst bar). Doğrudan açılamaz. */
if (!defined('ARBEN')) { http_response_code(403); exit; }
require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../inc/helpers.php';
require_once __DIR__ . '/../inc/auth.php';

function admin_guard(): array {
    db(); // ilk açılışta kurulum
    $u = current_user();
    if (!$u) { header('Location: login.php'); exit; }
    header('Cache-Control: no-store');
    header('X-Frame-Options: SAMEORIGIN');
    return $u;
}

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function admin_head(string $page, string $title, array $user): void {
    $shop = settings_all()['shop_name'] ?? 'ARBEN AUTO';
    $nav = [
        'dashboard' => ['Dashboard', 'grid', 'dashboard.php'],
        'araclar'   => ['Araçlar & Müşteriler', 'car', 'araclar.php'],
        'urunler'   => ['Ürünler & Stok', 'box', 'urunler.php'],
        'finans'    => ['Finans & Kasa', 'wallet', 'finans.php'],
        'ayarlar'   => ['Ayarlar', 'settings', 'ayarlar.php'],
    ];
    $initials = mb_strtoupper(mb_substr($user['full_name'] ?: $user['username'], 0, 1) . (mb_substr(explode(' ', trim($user['full_name']))[1] ?? '', 0, 1)));
    ?><!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="csrf" content="<?= h(csrf_token()) ?>">
<title><?= h($title) ?> · <?= h($shop) ?> Yönetim</title>
<link rel="icon" href="../images/favicon.svg" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/base.css">
<link rel="stylesheet" href="../css/admin.css">
<script>window.ARBEN_API = '../api/index.php'; window.ARBEN_ADMIN = true;</script>
</head>
<body data-page="<?= h($page) ?>">
<script src="../js/icons.js"></script>
<div class="app">
  <aside class="side" id="side">
    <a class="brand" href="dashboard.php">
      <img class="brand-logo" src="../images/logo.png" alt="<?= h($shop) ?>">
    </a>
    <button class="btn btn-primary side-cta" type="button" data-new-service>
      <svg class="ico"><use href="#i-plus-circle"></use></svg>Yeni Servis Girişi
    </button>
    <nav class="side-nav" aria-label="Ana menü">
      <?php foreach ($nav as $key => [$label, $icon, $href]): ?>
        <a href="<?= $href ?>" class="<?= $key === $page ? 'active' : '' ?>"<?= $key === $page ? ' aria-current="page"' : '' ?>>
          <svg class="ico"><use href="#i-<?= $icon ?>"></use></svg><span><?= h($label) ?></span>
          <?php if ($key === 'urunler'): ?><em class="side-badge" id="lowBadge" hidden></em><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="side-bottom">
      <a href="../" target="_blank" rel="noopener"><svg class="ico"><use href="#i-eye"></use></svg>Müşteri Portalını Aç</a>
      <button type="button" class="logout" data-logout><svg class="ico"><use href="#i-logout"></use></svg>Çıkış Yap</button>
      <div class="shop-status"><i></i><div><b>Atölye Durumu: Açık</b><small id="clock"></small></div></div>
    </div>
  </aside>
  <div class="side-overlay" data-side-close></div>

  <div class="main">
    <header class="top">
      <button class="btn btn-ghost btn-icon menu-btn" type="button" data-side-open aria-label="Menüyü aç"><svg class="ico"><use href="#i-menu"></use></svg></button>
      <div class="gsearch">
        <div class="input-group">
          <svg class="ico"><use href="#i-search"></use></svg>
          <input class="input" id="gsearch" placeholder="Plaka veya müşteri adı ara…" autocomplete="off" aria-label="Plaka veya müşteri ara">
          <span class="addon">/</span>
        </div>
        <div class="gsearch-drop" id="gsearchDrop" hidden></div>
      </div>
      <div class="top-actions">
        <a class="btn btn-outline btn-sm hide-sm" href="finans.php?add=gelir"><svg class="ico ico-sm"><use href="#i-plus"></use></svg>Gelir</a>
        <a class="btn btn-outline btn-sm hide-sm" href="finans.php?add=gider"><svg class="ico ico-sm"><use href="#i-minus-circle"></use></svg>Gider</a>
        <button class="btn btn-primary btn-sm" type="button" data-new-service><svg class="ico ico-sm"><use href="#i-file"></use></svg><span class="hide-xs">İş Emri Aç</span></button>
        <a class="user" href="ayarlar.php" title="Ayarlar">
          <span class="avatar"><?= h($initials ?: 'A') ?></span>
          <span class="user-txt"><b><?= h($user['full_name'] ?: $user['username']) ?></b><small>Yönetici</small></span>
        </a>
      </div>
    </header>
    <main class="content">
<?php
}

function admin_foot(array $scripts = []): void {
    ?>
    </main>
    <footer class="foot"><span><i></i>Sistem çevrimiçi · Veriler anlık</span><span>ARBEN AUTO Yönetim Paneli · <a href="https://locenta.com" target="_blank" rel="noopener" style="color:var(--brand);font-weight:700">Locenta Yazılım</a></span></footer>
  </div>
</div>
<script src="../js/util.js"></script>
<script src="../js/admin/common.js"></script>
<?php foreach ($scripts as $s): ?><script src="../js/admin/<?= h($s) ?>.js"></script>
<?php endforeach; ?>
</body>
</html>
<?php
}
