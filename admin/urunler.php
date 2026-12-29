<?php
define('ARBEN', true);
require __DIR__ . '/_layout.php';
$user = admin_guard();
admin_head('urunler', 'Ürünler & Stok', $user);
?>
<div class="page-head">
  <div>
    <div class="crumbs">Yönetim <svg class="ico"><use href="#i-chev-right"></use></svg><b>Ürünler &amp; Yedek Parça</b></div>
    <h1>Ürün &amp; Stok Takibi</h1>
    <p>Yedek parça, yağ ve sarf malzemesi stokları. Servis kaydında kullanılan parçalar stoktan otomatik düşer.</p>
  </div>
  <div class="page-actions">
    <button class="btn btn-primary" data-add-product><svg class="ico ico-sm"><use href="#i-plus"></use></svg>Yeni Ürün Ekle</button>
  </div>
</div>

<section class="kpis" id="kpis">
  <div class="card kpi skeleton" style="height:150px"></div><div class="card kpi skeleton" style="height:150px"></div>
  <div class="card kpi skeleton" style="height:150px"></div><div class="card kpi skeleton" style="height:150px"></div>
</section>

<div class="prod-layout">
  <div class="card">
    <div class="toolbar" style="margin:0;border-bottom:1px solid var(--line-2)">
      <div class="input-group">
        <svg class="ico"><use href="#i-search"></use></svg>
        <input class="input" id="q" placeholder="Ürün adı, stok kodu, marka veya kategori ara…" autocomplete="off" aria-label="Ürün ara">
      </div>
      <select class="select" id="cat" aria-label="Kategori"><option value="">Kategori: Tümü</option></select>
      <select class="select" id="filter" aria-label="Stok durumu">
        <option value="">Stok: Tümü</option><option value="low">Kritik (az kalan)</option><option value="out">Tükenenler</option>
      </select>
    </div>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Ürün</th><th>Kategori</th><th>Stok</th><th class="num">Satış / Alış</th><th style="text-align:right">İşlem</th></tr></thead>
        <tbody id="rows"><tr><td colspan="5"><div class="skeleton" style="height:300px"></div></td></tr></tbody>
      </table>
    </div>
    <div id="pager"></div>
  </div>

  <aside class="card alert-panel">
    <div class="card-head">
      <div style="display:flex;gap:12px;align-items:center">
        <div class="ic-box red"><svg class="ico"><use href="#i-alert"></use></svg></div>
        <div><h3>Stok Uyarı Paneli</h3><p>Minimum seviyenin altına düşenler</p></div>
      </div>
      <span class="badge badge-red" id="lowCount">0</span>
    </div>
    <div class="alert-list" id="alerts"></div>
  </aside>
</div>
<?php admin_foot(['urunler']); ?>
