/* ARBEN AUTO — Ürünler & Stok */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var e = U.esc;
  var qs = new URLSearchParams(location.search);
  var state = { q: '', category: '', filter: qs.get('filter') || '', page: 1 };
  var cache = {}, categories = [];
  $('#filter').value = state.filter;
  var UNITS = ['Adet', 'Litre', 'Takım', 'Set', 'Çift', 'Kg', 'Metre', 'Kutu'];

  var reqId = 0;
  function load() {
    var my = ++reqId;
    U.api('products', state).then(function (r) {
      if (my !== reqId) return;
      cache = {};
      r.rows.concat(r.low).forEach(function (p) { cache[p.id] = p; });
      categories = r.categories;
      var cs = $('#cat'), cur = cs.value;
      cs.innerHTML = '<option value="">Kategori: Tümü</option>' + r.categories.map(function (c) { return '<option' + (c === cur ? ' selected' : '') + '>' + e(c) + '</option>'; }).join('');
      var s = r.summary;
      $('#kpis').innerHTML =
        kpi('', 'Ürün Çeşidi', 'layers', U.num(s.kinds), 'kalem', '<span>Kayıtlı ürün kartı</span>') +
        kpi('blue', 'Toplam Stok Adedi', 'box', U.qty(s.units), 'birim', '<span>Tüm depo toplamı</span>') +
        kpi('green', 'Stok Değeri (Alış)', 'wallet', U.money(s.value), '', '<span>Alış fiyatı × stok</span>') +
        kpi('red', 'Kritik / Tükenen', 'alert', s.low + ' <small>/ ' + s.out + '</small>', '', s.low ? '<a href="#" data-f="low">Kritikleri listele' + ico('arrow-right', 'ico-sm') + '</a>' : '<span class="pill-ok">' + ico('check-circle', 'ico-sm') + 'Stoklar yeterli</span>');

      $('#rows').innerHTML = r.rows.length ? r.rows.map(row).join('') :
        '<tr><td colspan="5"><div class="empty">' + ico('box') + '<strong>' + (state.q || state.category || state.filter ? 'Eşleşen ürün bulunamadı' : 'Henüz ürün yok') + '</strong>' + (state.q || state.category || state.filter ? 'Farklı bir arama deneyin.' : '“Yeni Ürün Ekle” ile stok kartı oluşturun.') + '</div></td></tr>';
      $('#pager').innerHTML = r.pagination.pages > 1 ? U.pager(r.pagination, 'üründen') : '';

      $('#lowCount').textContent = s.low;
      $('#alerts').innerHTML = r.low.length ? r.low.map(function (p) {
        return '<div class="alert-item"><div class="ic-box ' + (p.stock <= 0 ? 'red' : '') + '">' + ico(p.stock <= 0 ? 'x' : 'alert', 'ico-sm') + '</div>' +
          '<div class="nm"><b title="' + e(p.name) + '">' + e(p.name) + '</b><small>' + (p.stock <= 0 ? '<span style="color:var(--red)">Stokta yok</span>' : 'Kalan <b style="display:inline;color:var(--amber)">' + U.qty(p.stock) + '</b>') + ' · Min. ' + U.qty(p.min_stock) + ' ' + e(p.unit) + '</small></div>' +
          '<button class="btn btn-outline btn-sm" data-stock="' + p.id + '">' + ico('plus', 'ico-sm') + 'Stok</button></div>';
      }).join('') : '<div class="alert-ok">' + ico('check-circle') + '<b style="display:block;color:var(--ink)">Her şey yolunda</b>Kritik seviyede ürün yok.</div>';
    }).catch(function (x) { U.toast(x.message, 'err'); });
  }
  AA.refresh = load;

  function kpi(cls, label, icon, val, unit, foot) {
    return '<div class="card kpi ' + cls + '"><div class="kpi-top"><div class="kpi-label">' + label + '</div><div class="ic-box ' + cls + '">' + ico(icon) + '</div></div>' +
      '<div class="kpi-value" style="font-size:28px">' + val + (unit ? '<small>' + unit + '</small>' : '') + '</div><div class="kpi-foot">' + foot + '</div></div>';
  }

  function row(p) {
    var max = Math.max(p.min_stock * 2, p.stock, 1), pct = Math.max(p.stock > 0 ? 4 : 0, Math.min(100, 100 * p.stock / max));
    return '<tr><td><span class="strong">' + e(p.name) + '</span><span class="sub">' + e([p.sku, p.brand].filter(Boolean).join(' · ') || '—') + '</span></td>' +
      '<td>' + (p.category ? '<span class="badge badge-square">' + e(p.category) + '</span>' : '<span class="muted">—</span>') + '</td>' +
      '<td class="stock-cell"><b>' + U.qty(p.stock) + '</b> <span class="muted" style="font-size:12px">' + e(p.unit) + '</span>' +
        (p.level !== 'ok' ? ' <span class="badge badge-square ' + (p.level === 'out' ? 'badge-red' : 'badge-amber') + '">' + (p.level === 'out' ? 'Tükendi' : 'Kritik') + '</span>' : '') +
        '<div class="minibar"><i class="' + p.level + '" style="width:' + pct + '%"></i></div></td>' +
      '<td class="num"><span class="strong">' + U.money(p.sell_price, true) + '</span><span class="sub">Alış ' + U.money(p.buy_price, true) + '</span></td>' +
      '<td><div class="row-actions">' +
        '<button class="btn btn-outline btn-sm" data-stock="' + p.id + '" title="Stok girişi / çıkışı">' + ico('swap', 'ico-sm') + 'Stok</button>' +
        '<button class="btn btn-ghost btn-icon btn-sm" data-edit="' + p.id + '" title="Düzenle" aria-label="Düzenle">' + ico('edit', 'ico-sm') + '</button>' +
        '<button class="btn btn-ghost btn-icon btn-sm" data-del="' + p.id + '" title="Sil" aria-label="Sil" style="color:var(--red)">' + ico('trash', 'ico-sm') + '</button>' +
      '</div></td></tr>';
  }

  // ---- Ürün formu ----
  function productForm(p) {
    p = p || { unit: 'Adet' };
    var m = U.modal({
      title: p.id ? 'Ürünü Düzenle' : 'Yeni Ürün / Stok Kartı', subtitle: p.id ? e(p.name) : 'Yedek parça, yağ veya sarf malzemesi ekleyin.', icon: 'box',
      body: '<form id="pForm" novalidate autocomplete="off"><div class="grid g2"><div class="form-error span-all" id="pErr" hidden></div>' +
        '<div class="field span-all"><label>Ürün Adı <span class="req">*</span></label><input class="input" name="name" value="' + e(p.name || '') + '" placeholder="Örn. Castrol Edge 5W-30 LL (1L)"></div>' +
        '<div class="field"><label>Stok Kodu / Parça No</label><input class="input mono" name="sku" value="' + e(p.sku || '') + '" placeholder="CAS-5W30-1"></div>' +
        '<div class="field"><label>Marka</label><input class="input" name="brand" value="' + e(p.brand || '') + '" placeholder="Castrol"></div>' +
        '<div class="field"><label>Kategori</label><input class="input" name="category" list="catList" value="' + e(p.category || '') + '" placeholder="Motor Yağı, Filtre, Fren…"><datalist id="catList">' +
          categories.concat(['Motor Yağı', 'Filtre', 'Fren Sistemi', 'Motor Parçaları', 'Yürür Aksam', 'Elektrik', 'Ateşleme', 'Sıvılar', 'Şanzıman', 'Sarf Malzeme']).filter(function (v, i, a) { return a.indexOf(v) === i; }).map(function (c) { return '<option value="' + e(c) + '">'; }).join('') + '</datalist></div>' +
        '<div class="field"><label>Raf / Konum</label><input class="input mono" name="shelf" value="' + e(p.shelf || '') + '" placeholder="A-01"></div>' +
        '<div class="field"><label>' + (p.id ? 'Mevcut Stok' : 'Başlangıç Stoğu') + '</label><input class="input mono" name="stock" inputmode="decimal" value="' + e(p.id ? U.qty(p.stock) : '') + '" placeholder="0"></div>' +
        '<div class="field"><label>Birim</label><select class="select" name="unit">' + AA.options(UNITS, p.unit || 'Adet') + '</select></div>' +
        '<div class="field"><label>Minimum Stok (uyarı seviyesi)</label><input class="input mono" name="min_stock" inputmode="decimal" value="' + e(p.id ? U.qty(p.min_stock) : '') + '" placeholder="Örn. 5"><span class="hint">Stok bu sayıya düşünce uyarı panelinde görünür.</span></div>' +
        '<div class="field"></div>' +
        '<div class="field"><label>Alış Fiyatı (birim)</label><div class="prefix-input"><span>₺</span><input class="input mono" name="buy_price" inputmode="decimal" value="' + (p.buy_price ? e(String(p.buy_price).replace('.', ',')) : '') + '" placeholder="0,00"></div></div>' +
        '<div class="field"><label>Satış Fiyatı (birim)</label><div class="prefix-input"><span>₺</span><input class="input mono" name="sell_price" inputmode="decimal" value="' + (p.sell_price ? e(String(p.sell_price).replace('.', ',')) : '') + '" placeholder="0,00"></div></div>' +
        (p.id ? '' :
          '<div class="span-all switch-row"><div><b style="font-size:13px">Kasaya gider olarak işle</b><small>Alış tutarı (başlangıç stoğu × alış fiyatı) Finans’ta giderlere eklenir.</small></div><label class="check"><input type="checkbox" name="add_expense">İşle</label></div>' +
          '<div class="span-all grid g2" id="expFields" hidden>' +
            '<div class="field span-all"><label>Gider Başlığı <span class="req">*</span></label><input class="input" name="expense_title" placeholder="Örn. Motor yağı alımı"></div>' +
            '<div class="field"><label>Tedarikçi / Kime ödendi</label><input class="input" name="supplier" placeholder="Örn. Castrol Bayi"></div>' +
            '<div class="field"><label>Ödeme Yöntemi</label><select class="select" name="payment_method">' + AA.options(['Banka Havalesi', 'Kredi Kartı', 'Nakit', 'Havale / EFT', 'Cari Hesap (Veresiye)', 'Çek / Senet'], 'Banka Havalesi') + '</select></div>' +
            '<div class="field"><label>Fatura No</label><input class="input mono" name="invoice_no" placeholder="Tedarikçi fatura no"></div>' +
            '<div class="field"><label>Kasadan Düşülecek Tutar</label><div class="input mono" id="expTotal" style="display:flex;align-items:center;background:var(--red-50);color:var(--red);font-weight:800;border-color:#f7c6c1">₺0,00</div></div>' +
          '</div>') +
        '</div></form>',
      foot: '<button class="btn btn-outline" data-close>Vazgeç</button><button class="btn btn-primary" data-save>' + ico('check', 'ico-sm') + (p.id ? 'Kaydet' : 'Ürünü Ekle') + '</button>'
    });
    var pf = $('#pForm', m);
    function parseNum(v) { v = String(v || '').trim(); if (/^\d{1,3}(\.\d{3})+(,\d+)?$/.test(v) || v.indexOf(',') > -1) v = v.replace(/\./g, '').replace(',', '.'); return parseFloat(v) || 0; }
    function expTotal() {
      var t = $('#expTotal', m); if (!t) return 0;
      var amt = parseNum(pf.stock.value) * parseNum(pf.buy_price.value);
      t.textContent = '−' + U.money(amt, true);
      return amt;
    }
    if (pf.add_expense) {
      pf.add_expense.addEventListener('change', function () {
        $('#expFields', m).hidden = !this.checked;
        if (this.checked) { if (!pf.expense_title.value) pf.expense_title.value = pf.name.value ? pf.name.value + ' alımı' : ''; expTotal(); pf.expense_title.focus(); }
      });
      pf.addEventListener('input', expTotal);
    }
    $('[data-save]', m).addEventListener('click', function () {
      var btn = this, d = U.formData(pf), err = $('#pErr', m);
      d.id = p.id || 0;
      if (!d.name.trim()) { err.innerHTML = ico('alert') + 'Ürün adı zorunludur.'; err.hidden = false; return; }
      if (d.add_expense) {
        if (!String(d.expense_title || '').trim()) { err.innerHTML = ico('alert') + 'Gider başlığını yazın.'; err.hidden = false; pf.expense_title.focus(); return; }
        if (!(expTotal() > 0)) { err.innerHTML = ico('alert') + 'Kasadan düşmek için başlangıç stoğu ve alış fiyatı girin.'; err.hidden = false; return; }
      }
      U.busy(btn, true);
      U.api('product/save', null, d).then(function (r) { m.close(); U.toast(p.id ? 'Ürün güncellendi.' : (r.expense ? 'Ürün eklendi, ' + U.money(r.expense, true) + ' gider olarak kasadan düşüldü.' : 'Ürün eklendi.')); load(); })
        .catch(function (x) { err.innerHTML = ico('alert') + e(x.message); err.hidden = false; U.busy(btn, false); });
    });
  }

  // ---- Stok girişi / çıkışı ----
  function stockForm(p) {
    var m = U.modal({
      title: 'Stok Hareketi', subtitle: e(p.name) + ' · Mevcut: <b>' + U.qty(p.stock) + ' ' + e(p.unit) + '</b>', icon: 'swap', size: 'sm',
      body: '<form id="sForm" novalidate><div class="grid"><div class="form-error" id="sErr" hidden></div>' +
        '<div class="tabs" id="dir"><button type="button" class="tab on" data-d="in">' + ico('box-in', 'ico-sm') + 'Stok Girişi</button><button type="button" class="tab" data-d="out">' + ico('box-out', 'ico-sm') + 'Stok Çıkışı</button></div>' +
        '<div class="field"><label>Miktar (' + e(p.unit) + ') <span class="req">*</span></label><input class="input mono" name="qty" inputmode="decimal" placeholder="Örn. 10" autofocus></div>' +
        '<div data-in><div class="grid">' +
          '<div class="field"><label>Birim Alış Fiyatı</label><div class="prefix-input"><span>₺</span><input class="input mono" name="unit_cost" inputmode="decimal" value="' + (p.buy_price ? e(String(p.buy_price).replace('.', ',')) : '') + '"></div></div>' +
          '<label class="check"><input type="checkbox" name="add_expense" checked>Alımı Finans’a gider olarak işle</label>' +
          '<div class="field" data-exp><label>Tedarikçi</label><input class="input" name="supplier" placeholder="Örn. Bosch Otomotiv Yedek Parça"></div>' +
          '<div class="grid g2" data-exp><div class="field"><label>Ödeme</label><select class="select" name="payment_method">' + AA.options(['Banka Havalesi', 'Kredi Kartı', 'Nakit', 'Cari Hesap (Veresiye)'], 'Banka Havalesi') + '</select></div>' +
          '<div class="field"><label>Fatura No</label><input class="input mono" name="invoice_no"></div></div>' +
          '<div class="muted" id="sTotal" style="font-size:12.5px;font-weight:600"></div>' +
        '</div></div>' +
        '</div></form>',
      foot: '<button class="btn btn-outline" data-close>Vazgeç</button><button class="btn btn-primary" data-save>' + ico('check', 'ico-sm') + 'Kaydet</button>'
    });
    var f = $('#sForm', m), dir = 'in';
    function total() {
      var t = U.formData(f), q = parseFloat(String(t.qty).replace(',', '.')) || 0, c = parseFloat(String(t.unit_cost).replace(/\./g, '').replace(',', '.')) || 0;
      $('#sTotal', m).innerHTML = q && c ? 'Toplam alım tutarı: <b style="color:var(--ink)">' + U.money(q * c, true) + '</b>' : '';
    }
    f.addEventListener('input', total);
    f.add_expense.addEventListener('change', function () { m.querySelectorAll('[data-exp]').forEach(function (x) { x.hidden = !f.add_expense.checked; }); });
    $('#dir', m).addEventListener('click', function (ev) {
      var b = ev.target.closest('[data-d]'); if (!b) return;
      dir = b.dataset.d;
      m.querySelectorAll('#dir .tab').forEach(function (t) { t.classList.toggle('on', t === b); });
      $('[data-in]', m).hidden = dir !== 'in';
    });
    $('[data-save]', m).addEventListener('click', function () {
      var btn = this, d = U.formData(f), err = $('#sErr', m);
      d.id = p.id; d.direction = dir;
      if (!(parseFloat(String(d.qty).replace(',', '.')) > 0)) { err.innerHTML = ico('alert') + 'Geçerli bir miktar girin.'; err.hidden = false; return; }
      if (dir === 'out') d.add_expense = false;
      U.busy(btn, true);
      U.api('product/stock', null, d).then(function () { m.close(); U.toast(dir === 'in' ? 'Stok girişi kaydedildi.' : 'Stok çıkışı kaydedildi.'); load(); })
        .catch(function (x) { err.innerHTML = ico('alert') + e(x.message); err.hidden = false; U.busy(btn, false); });
    });
  }

  // ---- Olaylar ----
  $('#q').addEventListener('input', U.debounce(function () { state.q = this.value.trim(); state.page = 1; load(); }, 250));
  $('#cat').addEventListener('change', function () { state.category = this.value; state.page = 1; load(); });
  $('#filter').addEventListener('change', function () { state.filter = this.value; state.page = 1; load(); });
  document.addEventListener('click', function (ev) {
    var b;
    if ((b = ev.target.closest('[data-page]')) && !b.disabled) { state.page = parseInt(b.dataset.page, 10); load(); }
    if (ev.target.closest('[data-add-product]')) productForm();
    if ((b = ev.target.closest('[data-f]'))) { ev.preventDefault(); state.filter = b.dataset.f; $('#filter').value = state.filter; state.page = 1; load(); }
    if ((b = ev.target.closest('[data-edit]'))) productForm(cache[b.dataset.edit]);
    if ((b = ev.target.closest('[data-stock]'))) stockForm(cache[b.dataset.stock]);
    if ((b = ev.target.closest('[data-del]'))) {
      var p = cache[b.dataset.del];
      U.confirm('Ürün silinsin mi?', '<b>' + e(p.name) + '</b> stok kartı kalıcı olarak silinecek. Geçmiş servis kayıtlarındaki parça adları korunur.', 'Evet, sil', true).then(function (ok) {
        if (ok) U.api('product/delete', null, { id: p.id }).then(function () { U.toast('Ürün silindi.'); load(); }).catch(function (x) { U.toast(x.message, 'err'); });
      });
    }
  });

  load();
  if (qs.get('add')) setTimeout(function () { productForm(); history.replaceState(null, '', location.pathname); }, 300);
})();
