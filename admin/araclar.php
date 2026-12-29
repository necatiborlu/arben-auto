<?php
define('ARBEN', true);
require __DIR__ . '/_layout.php';
$user = admin_guard();
admin_head('araclar', 'Araçlar & Müşteriler', $user);
?>
<div class="page-head">
  <div>
    <div class="crumbs">Yönetim <svg class="ico"><use href="#i-chev-right"></use></svg><b>Kayıt Defteri</b></div>
    <h1>Araç &amp; Müşteri Kayıtları</h1>
    <p>Tamir edilen tüm araçların servis kayıtları, yapılan işlemler ve değişen parçalar.</p>
  </div>
  <div class="stat-mini">
    <div class="card"><small><svg class="ico ico-sm"><use href="#i-car"></use></svg>Toplam Araç</small><b id="stVehicles">—</b></div>
    <div class="card amber"><small><svg class="ico ico-sm"><use href="#i-wrench"></use></svg>Atölyede / Aktif</small><b id="stActive">—</b></div>
    <div class="card green"><small><svg class="ico ico-sm"><use href="#i-check-circle"></use></svg>Bugün Teslim</small><b id="stToday">—</b></div>
  </div>
</div>

<div class="card toolbar">
  <div class="input-group">
    <svg class="ico"><use href="#i-search"></use></svg>
    <input class="input" id="q" placeholder="Plaka, müşteri adı, telefon veya işlem yazın…" autocomplete="off" aria-label="Kayıtlarda ara">
    <span class="addon" id="qClear" role="button" style="cursor:pointer" hidden>ESC: Temizle</span>
  </div>
  <select class="select" id="period" aria-label="Zaman aralığı">
    <option value="">Tüm Zamanlar</option><option value="today">Bugün</option><option value="week">Son 7 Gün</option><option value="month">Bu Ay</option>
  </select>
  <select class="select" id="status" aria-label="Durum">
    <option value="">Durum: Tümü</option><option value="aktif">Atölyedekiler (aktif)</option>
    <option value="islemde">İşlemde</option><option value="parca_bekliyor">Parça Bekliyor</option><option value="odeme_bekliyor">Ödeme Bekliyor</option>
    <option value="teslime_hazir">Teslime Hazır</option><option value="teslim_edildi">Teslim Edildi</option>
  </select>
  <button class="btn btn-primary" data-new-service><svg class="ico ico-sm"><use href="#i-plus"></use></svg>Yeni Araç / Servis Kaydı</button>
</div>

<div class="result-info"><span id="resultInfo">Yükleniyor…</span></div>
<div id="list"><div class="card skeleton" style="height:260px;margin-bottom:18px"></div><div class="card skeleton" style="height:260px"></div></div>
<div id="pager"></div>
<?php admin_foot(['araclar']); ?>
