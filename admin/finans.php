<?php
define('ARBEN', true);
require __DIR__ . '/_layout.php';
$user = admin_guard();
admin_head('finans', 'Finans & Kasa', $user);
?>
<div class="page-head">
  <div>
    <div class="crumbs">Yönetim <svg class="ico"><use href="#i-chev-right"></use></svg><b>Finans, Gelir/Gider &amp; Kasa</b></div>
    <h1>Kasa ve Finansal Akış Yönetimi</h1>
    <p>Servis tahsilatları, tedarikçi ödemeleri, sabit giderler ve anlık kasa durumu.</p>
  </div>
  <div class="page-actions">
    <div class="month-picker">
      <button class="btn btn-ghost btn-icon btn-sm" id="mPrev" aria-label="Önceki ay"><svg class="ico ico-sm"><use href="#i-chev-left"></use></svg></button>
      <b><svg class="ico ico-sm"><use href="#i-calendar"></use></svg><span id="mLabel"></span></b>
      <button class="btn btn-ghost btn-icon btn-sm" id="mNext" aria-label="Sonraki ay"><svg class="ico ico-sm"><use href="#i-chev-right"></use></svg></button>
    </div>
    <button class="btn btn-primary" id="financePdf" title="Seçili ayın finans raporunu PDF olarak indir"><svg class="ico ico-sm"><use href="#i-file"></use></svg><span>Finans Raporu (PDF)</span></button>
    <button class="btn btn-outline btn-icon" id="exportCsv" title="Bu ayın hareketlerini Excel (CSV) olarak indir" aria-label="CSV indir"><svg class="ico"><use href="#i-download"></use></svg></button>
  </div>
</div>

<section class="kpis k3" id="summary">
  <div class="card skeleton" style="height:210px"></div><div class="card skeleton" style="height:210px"></div><div class="card skeleton" style="height:210px"></div>
</section>

<div class="card tabs-bar">
  <div class="tabs" id="tabs">
    <button class="tab on" data-type=""><svg class="ico ico-sm"><use href="#i-filter"></use></svg>Tümü <span class="n" id="nAll">0</span></button>
    <button class="tab" data-type="gelir"><span class="d" style="background:var(--green)"></span>Gelirler <span class="n" id="nIn">0</span></button>
    <button class="tab" data-type="gider"><span class="d" style="background:var(--red)"></span>Giderler <span class="n" id="nOut">0</span></button>
    <button class="tab" data-type="sabit"><span class="d" style="background:var(--brand)"></span>Sabit Giderler <span class="n" id="nFix">0</span></button>
  </div>
  <div class="right">
    <button class="btn btn-green" data-add="gelir"><svg class="ico ico-sm"><use href="#i-plus-circle"></use></svg>Gelir Ekle</button>
    <button class="btn btn-red" data-add="gider"><svg class="ico ico-sm"><use href="#i-minus-circle"></use></svg>Gider Ekle</button>
  </div>
</div>

<!-- Gelir / Gider formu (Gelir Ekle / Gider Ekle ile açılır) -->
<section class="card" id="txCard" hidden style="margin-bottom:18px">
  <div class="card-head" style="padding-bottom:16px;border-bottom:1px solid var(--line-2)">
    <div style="display:flex;gap:14px;align-items:center">
      <div class="ic-box" id="txIcon"><svg class="ico"><use href="#i-receipt"></use></svg></div>
      <div><h2 id="txTitle">Gelir Girişi</h2><p id="txSub">Servis tahsilatı veya parça satışını kasaya işleyin.</p></div>
    </div>
    <button class="btn btn-ghost btn-icon" data-tx-close aria-label="Formu kapat"><svg class="ico"><use href="#i-x"></use></svg></button>
  </div>
  <form id="txForm" class="card-pad" novalidate autocomplete="off">
    <input type="hidden" name="id"><input type="hidden" name="tx_type" value="gelir">
    <div class="grid g4">
      <div class="form-error span-all" id="txErr" hidden></div>
      <div class="field"><label id="lTitle">Gelir Adı / İşlem Türü <span class="req">*</span></label><input class="input" name="title" list="titleList" placeholder="Örn. Ağır bakım & mekanik işçilik"><datalist id="titleList"></datalist></div>
      <div class="field"><label id="lParty">Müşteri (Nereden geldi)</label><input class="input" name="party" placeholder="Örn. Selim Karaca"></div>
      <div class="field" id="plateField"><label>Araç Plakası</label><input class="input mono" name="plate" placeholder="34 ABC 123" style="text-transform:uppercase"></div>
      <div class="field"><label>Tutar (KDV dahil) <span class="req">*</span></label><div class="prefix-input"><span>₺</span><input class="input mono" name="amount" inputmode="decimal" placeholder="0,00"></div></div>
      <div class="field"><label>KDV Oranı</label><select class="select" name="vat_rate"><option value="20">%20 Dahil (Genel)</option><option value="10">%10 Dahil</option><option value="1">%1 Dahil</option><option value="0">KDV Yok / Muaf</option></select></div>
      <div class="field"><label id="lDate">Gelir Tarihi</label><input class="input" type="date" name="tx_date"></div>
      <div class="field"><label>Ödeme Yöntemi</label><select class="select" name="payment_method"></select></div>
      <div class="field"><label>Fatura / Fiş No</label><input class="input mono" name="invoice_no" placeholder="Boş bırakılırsa otomatik"></div>
      <div class="field span-all"><label>Açıklama / Not</label><input class="input" name="description" placeholder="Örn. 120.000 KM ağır bakım işçilik ve parça tahsil edildi"></div>
    </div>
    <div style="display:flex;align-items:center;gap:12px;margin-top:18px;flex-wrap:wrap">
      <span class="muted" id="vatInfo" style="font-size:12.5px;font-weight:600;display:inline-flex;align-items:center;gap:6px"><svg class="ico ico-sm"><use href="#i-lock"></use></svg>Kayıt kasa defterine işlenecek</span>
      <span style="margin-left:auto"></span>
      <button type="button" class="btn btn-outline" data-tx-reset>Formu Temizle</button>
      <button type="submit" class="btn btn-green" id="txSave"><svg class="ico ico-sm"><use href="#i-check"></use></svg><span>Geliri Kaydet</span></button>
    </div>
  </form>
</section>

<div class="fin-layout">
  <div class="card">
    <div class="card-head" style="padding-bottom:16px;align-items:center">
      <div style="display:flex;gap:12px;align-items:center">
        <div class="ic-box blue"><svg class="ico"><use href="#i-swap"></use></svg></div>
        <div><h2 id="listTitle">Gelir ve Gider Hareketleri</h2><p id="listSub">Seçilen aydaki tüm kasa hareketleri</p></div>
      </div>
      <div class="input-group" style="max-width:240px;width:100%">
        <svg class="ico"><use href="#i-search"></use></svg>
        <input class="input" id="q" placeholder="Ara: isim, plaka, fatura…" aria-label="Hareketlerde ara" style="height:38px">
      </div>
    </div>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Tarih</th><th>Tür</th><th>Nereden / Kime · Fatura</th><th>Ödeme Türü</th><th class="num">Tutar (+/−)</th><th></th></tr></thead>
        <tbody id="rows"><tr><td colspan="6"><div class="skeleton" style="height:300px"></div></td></tr></tbody>
      </table>
    </div>
    <div id="pager"></div>
  </div>

  <aside class="card" id="fixedPanel">
    <div class="card-head">
      <div style="display:flex;gap:12px;align-items:center">
        <div class="ic-box dark"><svg class="ico"><use href="#i-building"></use></svg></div>
        <div><h3>Sabit Giderler</h3><p>Aylık atölye masrafları</p></div>
      </div>
      <span class="badge badge-blue" id="fixedCount">0 kalem</span>
    </div>
    <div class="fixed-list" id="fixedList"></div>
    <div class="fixed-total">
      <div class="row"><div><small>Aylık Toplam Sabit Gider</small><p>Her ay kasadan ayrılan rezerv</p></div><b id="fixedTotal">₺0</b></div>
      <div class="grid">
        <button class="btn btn-outline" id="applyFixed"><svg class="ico ico-sm"><use href="#i-refresh"></use></svg><span>Bu ayın sabit giderlerini işle</span></button>
        <button class="btn btn-dark" id="addFixed"><svg class="ico ico-sm"><use href="#i-plus"></use></svg>Sabit Gider Ekle</button>
      </div>
    </div>
  </aside>
</div>
<?php admin_foot(['finans']); ?>
