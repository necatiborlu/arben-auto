<?php
define('ARBEN', true);
require __DIR__ . '/_layout.php';
db();
if (current_user()) { header('Location: dashboard.php'); exit; }
$shop = settings_all()['shop_name'] ?? 'ARBEN AUTO';
?><!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Yönetici Girişi · <?= h($shop) ?></title>
<link rel="icon" href="../images/favicon.svg" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/base.css">
<link rel="stylesheet" href="../css/admin.css">
<script>window.ARBEN_API = '../api/index.php';</script>
</head>
<body class="login-body">
<script src="../js/icons.js"></script>
<div class="login-wrap">
  <section class="login-art" aria-hidden="true">
    <div class="brand light">
      <span class="brand-mark"><svg class="ico"><use href="#i-car"></use></svg></span>
      <span><b><?= h($shop) ?></b><small>Servis Yönetim Sistemi</small></span>
    </div>
    <div class="login-art-txt">
      <h2>Atölyenizin tamamı<br>tek ekranda.</h2>
      <ul>
        <li><svg class="ico"><use href="#i-check-circle"></use></svg>Araç &amp; müşteri servis kayıtları</li>
        <li><svg class="ico"><use href="#i-check-circle"></use></svg>Stok takibi ve kritik stok uyarıları</li>
        <li><svg class="ico"><use href="#i-check-circle"></use></svg>Gelir, gider ve kasa yönetimi</li>
      </ul>
    </div>
    <small class="login-art-foot">© <?= date('Y') ?> <?= h($shop) ?></small>
  </section>
  <section class="login-form-side">
    <form class="login-card" id="loginForm" novalidate>
      <div class="ic-box"><svg class="ico"><use href="#i-lock"></use></svg></div>
      <h1>Yönetici Girişi</h1>
      <p class="muted">Devam etmek için hesabınızla giriş yapın.</p>
      <?php if (isset($_GET['expired'])): ?><div class="form-error"><svg class="ico"><use href="#i-clock"></use></svg>Oturumunuzun süresi doldu, tekrar giriş yapın.</div><?php endif; ?>
      <div class="form-error" id="loginErr" hidden></div>
      <div class="field">
        <label for="username">Kullanıcı adı</label>
        <div class="input-group"><svg class="ico"><use href="#i-user"></use></svg><input class="input" id="username" name="username" autocomplete="username" required autofocus></div>
      </div>
      <div class="field">
        <label for="password">Şifre</label>
        <div class="input-group"><svg class="ico"><use href="#i-lock"></use></svg><input class="input" id="password" name="password" type="password" autocomplete="current-password" required></div>
      </div>
      <button class="btn btn-primary btn-lg" type="submit" data-busy="Giriş yapılıyor…">Giriş Yap<svg class="ico"><use href="#i-arrow-right"></use></svg></button>
      <a class="back-link" href="../"><svg class="ico ico-sm"><use href="#i-chev-left"></use></svg>Müşteri portalına dön</a>
    </form>
  </section>
</div>
<script src="../js/util.js"></script>
<script>
document.getElementById('loginForm').addEventListener('submit', function (e) {
  e.preventDefault();
  var f = e.target, btn = f.querySelector('button[type=submit]'), err = document.getElementById('loginErr');
  err.hidden = true;
  if (!f.username.value || !f.password.value) { err.textContent = 'Kullanıcı adı ve şifre girin.'; err.hidden = false; return; }
  U.busy(btn, true);
  U.api('auth/login', null, { username: f.username.value, password: f.password.value })
    .then(function () { location.href = 'dashboard.php'; })
    .catch(function (x) { err.textContent = x.message; err.hidden = false; U.busy(btn, false); f.password.select(); });
});
</script>
</body>
</html>
