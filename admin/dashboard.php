<?php
define('ARBEN', true);
require __DIR__ . '/_layout.php';
$user = admin_guard();
admin_head('dashboard', 'Dashboard', $user);
?>
<div class="page-head">
  <div>
    <div class="crumbs">Yönetim <svg class="ico"><use href="#i-chev-right"></use></svg><b>Dashboard</b></div>
    <h1>Atölye Genel Görünüm</h1>
    <p>Stok durumu, anlık kâr/zarar, müşteri sayısı ve atölyedeki işler — <span id="monthLabel"></span></p>
  </div>
  <div class="page-actions">
    <button class="btn btn-outline" data-new-service><svg class="ico ico-sm"><use href="#i-car"></use></svg>Yeni Araç Kabul</button>
    <a class="btn btn-outline" href="urunler.php?add=1"><svg class="ico ico-sm"><use href="#i-box-in"></use></svg>Ürün Ekle</a>
    <a class="btn btn-outline" href="finans.php?add=gelir"><svg class="ico ico-sm"><use href="#i-wallet"></use></svg>Kasa Girişi</a>
  </div>
</div>

<section class="kpis" id="kpis">
  <div class="card kpi skeleton" style="height:178px"></div><div class="card kpi skeleton" style="height:178px"></div>
  <div class="card kpi skeleton" style="height:178px"></div><div class="card kpi skeleton" style="height:178px"></div>
</section>

<section class="dash-grid">
  <div class="card">
    <div class="card-head">
      <div><h2>Finansal Kâr &amp; Zarar Trendi</h2><p>Son 6 aylık gelir, gider ve aylık net kâr</p></div>
      <div class="chart-legend"><span><i></i>Gelir</span><span><i class="gider"></i>Gider</span><span><i class="kar"></i>Net Kâr</span></div>
    </div>
    <div class="chart" id="chart"><div class="skeleton" style="height:260px"></div></div>
    <div class="chart-sum" id="chartSum"></div>
  </div>
  <div class="card" style="display:flex;flex-direction:column">
    <div class="card-head">
      <div><h2 style="display:flex;align-items:center;gap:8px"><span style="width:9px;height:9px;border-radius:50%;background:var(--brand)"></span>Atölyedeki Aktif İşler</h2><p>Teslim edilmemiş araçlar</p></div>
      <span class="badge badge-brand" id="activeCount">—</span>
    </div>
    <div class="list-panel" id="activeList" style="flex:1"></div>
    <div class="panel-foot"><span id="statusSummary"></span><a href="araclar.php?status=aktif">Tümünü gör<svg class="ico ico-sm"><use href="#i-arrow-right"></use></svg></a></div>
  </div>
</section>

<section class="dash-grid">
  <div class="card">
    <div class="card-head" style="padding-bottom:16px">
      <div><h2>Son Servis ve İş Emri Kayıtları</h2><p>Atölyeye en son giren ve teslim edilen araçlar</p></div>
      <a class="btn btn-outline btn-sm" href="araclar.php">Tüm kayıtlar<svg class="ico ico-sm"><use href="#i-arrow-right"></use></svg></a>
    </div>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Plaka</th><th>Müşteri / Araç</th><th>Yapılan İşlem</th><th class="num">Tutar</th><th>Durum</th></tr></thead>
        <tbody id="recent"><tr><td colspan="5"><div class="skeleton" style="height:180px"></div></td></tr></tbody>
      </table>
    </div>
  </div>
  <div class="card">
    <div class="card-head">
      <div><h2 style="display:flex;align-items:center;gap:8px"><svg class="ico" style="color:var(--red)"><use href="#i-alert"></use></svg>Kritik Stok Uyarıları</h2><p>Minimum seviyenin altına düşen ürünler</p></div>
    </div>
    <div class="list-panel" id="lowList" style="gap:0;padding-top:4px"></div>
    <div class="panel-foot"><span id="stockValue"></span><a href="urunler.php?filter=low">Stoğa git<svg class="ico ico-sm"><use href="#i-arrow-right"></use></svg></a></div>
  </div>
</section>
<?php admin_foot(['dashboard']); ?>
