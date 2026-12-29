/* ARBEN AUTO — Yönetim paneli ortak kodu: oturum, menü, global arama, servis formu, araç geçmişi */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var meta = $('meta[name=csrf]');
  if (meta) U.csrf = meta.content;

  var AA = window.AA = {};
  AA.refresh = function () {};
  AA.SERVICE_TYPES = ['Periyodik Bakım', 'Ağır Bakım', 'Yürür Aksam & Mekanik', 'Fren Sistemi', 'Şanzıman & Debriyaj', 'Turbo & Dizel', 'Elektrik', 'Klima', 'Lastik & Rot Balans', 'Kaporta & Boya', 'Arıza Teşhis', 'Diğer'];
  AA.PAY_METHODS = ['Nakit', 'Kredi Kartı / POS', 'Havale / EFT', 'Cari Hesap (Veresiye)', 'Çek / Senet'];
  AA.STATUS_CLASS = { islemde: 'badge-amber', parca_bekliyor: 'badge-red', odeme_bekliyor: 'badge-blue', teslime_hazir: 'badge-violet', teslim_edildi: 'badge-green' };
  AA.STATUS = { islemde: 'İşlemde', parca_bekliyor: 'Parça Bekliyor', odeme_bekliyor: 'Ödeme Bekliyor', teslime_hazir: 'Teslime Hazır', teslim_edildi: 'Teslim Edildi' };
  /** Araç Bilgilendirme Formu (PDF) indir */
  AA.pdf = function (id) {
    if (!id) return;
    var a = document.createElement('a');
    a.href = U.API + '?r=service/pdf&id=' + encodeURIComponent(id);
    a.rel = 'noopener';
    document.body.appendChild(a); a.click(); a.remove();
  };
  document.addEventListener('click', function (e) { var b = e.target.closest('[data-pdf]'); if (b) { e.preventDefault(); AA.pdf(b.dataset.pdf); } });
  AA.statusBadge = function (st, label) {
    return '<span class="badge ' + (AA.STATUS_CLASS[st] || '') + '"><i class="dot"></i>' + U.esc(label || AA.STATUS[st] || st) + '</span>';
  };
  AA.initials = function (n) { var p = String(n || '?').trim().split(/\s+/); return (p[0].charAt(0) + (p[1] ? p[1].charAt(0) : '')).toLocaleUpperCase('tr'); };
  AA.options = function (list, val, placeholder) {
    var h = placeholder !== undefined ? '<option value="">' + U.esc(placeholder) + '</option>' : '';
    var has = false;
    list.forEach(function (o) {
      var v = typeof o === 'string' ? o : o[0], l = typeof o === 'string' ? o : o[1];
      if (String(v) === String(val)) has = true;
      h += '<option value="' + U.esc(v) + '"' + (String(v) === String(val) ? ' selected' : '') + '>' + U.esc(l) + '</option>';
    });
    if (val && !has) h += '<option value="' + U.esc(val) + '" selected>' + U.esc(val) + '</option>';
    return h;
  };

  // ---- Menü / çıkış / saat ----
  document.addEventListener('click', function (e) {
    if (e.target.closest('[data-side-open]')) $('#side').classList.add('open');
    if (e.target.closest('[data-side-close]')) $('#side').classList.remove('open');
    if (e.target.closest('[data-new-service]')) { e.preventDefault(); AA.serviceForm(); }
    if (e.target.closest('[data-logout]')) {
      window.ARBEN_LOGOUT = true;
      U.api('auth/logout', null, {}).finally(function () { location.href = 'login.php'; });
    }
  });
  function tick() {
    var c = $('#clock'); if (!c) return;
    var d = new Date();
    c.textContent = d.toLocaleDateString('tr-TR', { weekday: 'long', day: 'numeric', month: 'long' }) + ' · ' + d.toLocaleTimeString('tr-TR', { hour: '2-digit', minute: '2-digit' });
  }
  tick(); setInterval(tick, 30000);

  // Kritik stok rozeti
  U.api('products', { filter: 'low' }).then(function (r) {
    var b = $('#lowBadge');
    if (b && r.summary.low > 0) { b.textContent = r.summary.low; b.hidden = false; b.title = r.summary.low + ' üründe stok kritik seviyede'; }
  }).catch(function () {});

  // ---- Global arama (plaka / müşteri) ----
  var gs = $('#gsearch'), drop = $('#gsearchDrop'), gsRows = [], gsIdx = -1;
  if (gs) {
    document.addEventListener('keydown', function (e) {
      if (e.key === '/' && !/INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName) && !document.querySelector('.modal-backdrop')) { e.preventDefault(); gs.focus(); }
    });
    gs.addEventListener('input', U.debounce(function () {
      var q = gs.value.trim();
      if (q.length < 2) { drop.hidden = true; return; }
      U.api('vehicle/search', { q: q }).then(function (r) {
        gsRows = r.rows; gsIdx = -1;
        drop.innerHTML = r.rows.length ? r.rows.map(function (x) {
          return '<a href="araclar.php?q=' + encodeURIComponent(x.plate) + '">' + U.plateHtml(x.plate_display) + '<span>' + U.esc(x.customer || '') + '</span><small>' + U.esc([x.brand, x.model].filter(Boolean).join(' ')) + '</small></a>';
        }).join('') + '<a href="araclar.php?q=' + encodeURIComponent(q) + '" style="color:var(--brand);font-weight:700">' + ico('search', 'ico-sm') + '“' + U.esc(q) + '” için tüm kayıtları göster</a>'
          : '<div class="none">Eşleşen araç veya müşteri bulunamadı.</div>';
        drop.hidden = false;
      }).catch(function () {});
    }, 220));
    gs.addEventListener('keydown', function (e) {
      var links = $$('a', drop);
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault(); if (!links.length) return;
        gsIdx = (gsIdx + (e.key === 'ArrowDown' ? 1 : -1) + links.length) % links.length;
        links.forEach(function (a, i) { a.classList.toggle('on', i === gsIdx); });
      } else if (e.key === 'Enter') {
        e.preventDefault();
        if (gsIdx >= 0 && links[gsIdx]) location.href = links[gsIdx].href;
        else if (gs.value.trim()) location.href = 'araclar.php?q=' + encodeURIComponent(gs.value.trim());
      } else if (e.key === 'Escape') { drop.hidden = true; gs.blur(); }
    });
    document.addEventListener('click', function (e) { if (!e.target.closest('.gsearch')) drop.hidden = true; });
  }

  // =====================================================================
  //  SERVİS / İŞ EMRİ FORMU (yeni + düzenle)
  // =====================================================================
  var productCache = null;
  function loadProducts() {
    if (productCache) return Promise.resolve(productCache);
    return U.api('products/options').then(function (r) { productCache = r.rows; return r.rows; });
  }

  AA.serviceForm = function (id, preset) {
    var isEdit = !!id;
    var m = U.modal({
      title: isEdit ? 'Servis Kaydını Düzenle' : 'Yeni Servis / İş Emri',
      subtitle: isEdit ? 'Kaydı güncelleyin. Parça stokları otomatik düzeltilir.' : 'Araç, müşteri ve yapılan işlemleri kaydedin. Plaka kayıtlıysa bilgiler otomatik dolar.',
      icon: 'file', size: 'lg',
      body: '<div class="empty"><span class="spinner dark" style="margin:0 auto"></span></div>',
      foot: (isEdit ? '<button class="btn btn-soft-red left" data-del>' + ico('trash', 'ico-sm') + 'Kaydı Sil</button><button class="btn btn-outline" type="button" data-pdf="' + id + '">' + ico('download', 'ico-sm') + 'PDF Form</button>' : '') +
        '<button class="btn btn-outline" data-close>Vazgeç</button><button class="btn btn-primary" data-save>' + ico('check', 'ico-sm') + (isEdit ? 'Değişiklikleri Kaydet' : 'Servis Kaydını Oluştur') + '</button>'
    });
    var p1 = loadProducts();
    var p2 = isEdit ? U.api('service', { id: id }).then(function (r) { return r.service; }) : Promise.resolve(Object.assign({ service_date: U.today(), status: 'islemde', items: [] }, preset || {}));
    Promise.all([p1, p2]).then(function (res) { build(m, res[0], res[1], isEdit); }).catch(function (e) { m.close(); U.toast(e.message, 'err'); });
  };

  function build(m, products, s, isEdit) {
    var body = $('.modal-body', m);
    var e = U.esc;
    body.innerHTML = '<form id="svcForm" novalidate autocomplete="off"><div class="grid">' +
      '<div class="form-error" id="svcErr" hidden></div>' +
      '<div class="section-title">' + ico('car', 'ico-sm') + 'Araç &amp; Müşteri</div>' +
      '<div class="grid g3">' +
        '<div class="field"><label>Plaka <span class="req">*</span></label><input class="input mono" name="plate" value="' + e(s.plate_display || s.plate || '') + '" placeholder="34 ABC 123" style="text-transform:uppercase;letter-spacing:.06em;font-weight:700"></div>' +
        '<div class="field"><label>Müşteri Adı Soyadı <span class="req">*</span></label><input class="input" name="customer_name" value="' + e(s.customer || '') + '" placeholder="Örn. Selim Karaca"></div>' +
        '<div class="field"><label>Telefon</label><input class="input" name="customer_phone" inputmode="tel" value="' + e(s.phone || '') + '" placeholder="05xx xxx xx xx"></div>' +
        '<div class="span-all" id="vehStatus"></div>' +
        '<div class="field"><label>Marka</label><input class="input" name="brand" value="' + e(s.brand || '') + '" placeholder="Volkswagen" list="brandList"></div>' +
        '<div class="field"><label>Model</label><input class="input" name="model" value="' + e(s.model || '') + '" placeholder="Passat 2.0 TDI"></div>' +
        '<div class="field"><label>Model Yılı</label><input class="input" name="model_year" inputmode="numeric" maxlength="4" value="' + e(s.model_year || '') + '" placeholder="2021"></div>' +
        '<div class="field"><label>Donanım / Paket</label><input class="input" name="variant" value="' + e(s.variant || '') + '" placeholder="Highline DSG"></div>' +
        '<div class="field"><label>Şasi No</label><input class="input mono" name="vin" value="' + e(s.vin || '') + '" placeholder="17 haneli" maxlength="17" style="text-transform:uppercase"></div>' +
        '<div class="field"><label>Renk</label><input class="input" name="color" value="' + e(s.color || '') + '" placeholder="Siyah"></div>' +
      '</div>' +
      '<div class="section-title">' + ico('wrench', 'ico-sm') + 'Yapılan İşlem</div>' +
      '<div class="grid g4">' +
        '<div class="field"><label>Servis Tarihi</label><input class="input" type="date" name="service_date" value="' + e(s.service_date || U.today()) + '"></div>' +
        '<div class="field"><label>Araç KM <span class="req">*</span></label><input class="input mono" name="km" inputmode="numeric" value="' + e(s.km ? U.num(s.km) : '') + '" placeholder="142.500"></div>' +
        '<div class="field"><label>İşlem Türü</label><select class="select" name="service_type">' + AA.options(AA.SERVICE_TYPES, s.service_type || '', 'Seçin') + '</select></div>' +
        '<div class="field"><label>Durum</label><select class="select" name="status">' + AA.options(Object.keys(AA.STATUS).map(function (k) { return [k, AA.STATUS[k]]; }), s.status || 'islemde') + '</select></div>' +
        '<div class="field span3"><label>İşlem Başlığı <span class="req">*</span></label><input class="input" name="title" value="' + e(s.title || '') + '" placeholder="Örn. 120.000 km periyodik bakım"></div>' +
        '<div class="field"><label>Sorumlu Usta</label><input class="input" name="technician" value="' + e(s.technician || '') + '" placeholder="Ahmet Usta"></div>' +
        '<div class="field span-all"><label>Açıklama / Usta Notu</label><textarea class="textarea" name="description" placeholder="Yapılan işlemleri detaylı yazın. Bu not müşterinin plaka sorgu ekranında da görünür.">' + e(s.description || '') + '</textarea></div>' +
      '</div>' +
      '<div class="section-title">' + ico('box', 'ico-sm') + 'Değişen Parçalar &amp; Yapılanlar</div>' +
      '<div class="items-table"><div class="item-row head"><span>Parça / İşlem</span><span class="detail-col">Detay (marka, kod…)</span><span>Adet</span><span></span></div><div id="itemRows"></div>' +
        '<div class="items-add"><select class="select" id="prodPick"><option value="">Stoktan parça ekle (stoktan otomatik düşülür)…</option>' +
        products.map(function (p) { return '<option value="' + p.id + '">' + e(p.name) + ' — Stok: ' + U.qty(p.stock) + ' ' + e(p.unit) + '</option>'; }).join('') +
        '</select><button type="button" class="btn btn-outline btn-sm" id="addFree" style="height:38px">' + ico('plus', 'ico-sm') + 'Serbest satır</button></div></div>' +
      '<div class="section-title">' + ico('wallet', 'ico-sm') + 'Ücret &amp; Sonraki Bakım</div>' +
      '<div class="grid g4">' +
        '<div class="field"><label>Toplam Tutar (KDV dahil)</label><div class="prefix-input"><span>₺</span><input class="input mono" name="total_amount" inputmode="decimal" value="' + (s.total_amount ? e(String(s.total_amount).replace('.', ',')) : '') + '" placeholder="0,00"></div></div>' +
        '<div class="field"><label>Ödeme Yöntemi</label><select class="select" name="payment_method">' + AA.options(AA.PAY_METHODS, s.payment_method || '', 'Henüz ödenmedi') + '</select></div>' +
        '<div class="field"><label>Sonraki Bakım KM</label><input class="input mono" name="next_service_km" inputmode="numeric" value="' + e(s.next_service_km ? U.num(s.next_service_km) : '') + '" placeholder="Örn. 155.000"><span class="hint"><a href="#" id="suggestKm" style="color:var(--brand);font-weight:700">+15.000 km öner</a></span></div>' +
        '<div class="field"><label>Sonraki Bakım Tarihi</label><input class="input" type="date" name="next_service_date" value="' + e(s.next_service_date || '') + '"></div>' +
        '<div class="field span2"><label>Garanti</label><input class="input" name="warranty" value="' + e(s.warranty || '') + '" placeholder="Örn. 1 Yıl / 20.000 KM Parça Garantisi"></div>' +
        '<div class="span2 switch-row"><div><b style="font-size:13px">Finans’a gelir olarak işle</b><small>Tutar, Finans &amp; Kasa sayfasına gelir kaydı olarak eklenir.</small></div><label class="check"><input type="checkbox" name="add_income"' + ((isEdit ? s.add_income : s.status === 'teslim_edildi') ? ' checked' : '') + '>İşle</label></div>' +
      '</div>' +
      '</div><datalist id="brandList">' + ['Volkswagen', 'Renault', 'Fiat', 'Ford', 'Toyota', 'Hyundai', 'BMW', 'Mercedes-Benz', 'Audi', 'Opel', 'Peugeot', 'Citroën', 'Dacia', 'Skoda', 'Honda', 'Nissan', 'Kia', 'Seat', 'Volvo', 'Togg'].map(function (b) { return '<option value="' + b + '">'; }).join('') + '</datalist></form>';

    var f = $('#svcForm', m), rows = $('#itemRows', m);
    function row(it) {
      var p = it.product_id ? products.filter(function (x) { return x.id === it.product_id; })[0] : null;
      var d = document.createElement('div');
      d.className = 'item-row';
      d.dataset.pid = it.product_id || '';
      d.innerHTML = '<div><input class="input" data-k="name" value="' + e(it.name || '') + '" placeholder="Parça veya işlem adı">' +
        (p ? '<span class="stock-tag' + (p.stock <= 0 ? ' low' : '') + '">' + ico('box', 'ico-sm').replace('class="ico', 'style="display:inline;width:11px;height:11px;vertical-align:-1px" class="ico') + ' Stoktan · Kalan: ' + U.qty(p.stock) + ' ' + e(p.unit) + '</span>' : '') + '</div>' +
        '<input class="input detail-col" data-k="detail" value="' + e(it.detail || '') + '" placeholder="Detay">' +
        '<input class="input mono" data-k="qty" inputmode="decimal" value="' + e(U.qty(it.qty || 1)) + '">' +
        '<button type="button" class="btn btn-ghost btn-icon btn-sm" data-rm aria-label="Satırı sil">' + ico('x', 'ico-sm') + '</button>';
      rows.appendChild(d);
      return d;
    }
    (s.items || []).forEach(row);
    if (!(s.items || []).length) row({});
    rows.addEventListener('click', function (ev) { var b = ev.target.closest('[data-rm]'); if (b) b.closest('.item-row').remove(); });
    $('#prodPick', m).addEventListener('change', function () {
      var p = products.filter(function (x) { return String(x.id) === this.value; }, this)[0];
      if (!p) return;
      var empty = $$('.item-row', rows).filter(function (r) { return !$('[data-k=name]', r).value && !r.dataset.pid; })[0];
      if (empty) empty.remove();
      row({ product_id: p.id, name: p.name, qty: 1 });
      this.value = '';
    });
    $('#addFree', m).addEventListener('click', function () { $('[data-k=name]', row({})).focus(); });
    $('#suggestKm', m).addEventListener('click', function (ev) {
      ev.preventDefault();
      var km = parseInt(String(f.km.value).replace(/\D/g, ''), 10) || 0;
      if (!km) { f.km.focus(); return; }
      f.next_service_km.value = U.num(km + 15000);
    });
    f.km.addEventListener('blur', function () { var n = parseInt(String(f.km.value).replace(/\D/g, ''), 10); if (n) f.km.value = U.num(n); });
    f.next_service_km.addEventListener('blur', function () { var n = parseInt(String(f.next_service_km.value).replace(/\D/g, ''), 10); if (n) f.next_service_km.value = U.num(n); });
    f.status.addEventListener('change', function () { if (!isEdit && f.status.value === 'teslim_edildi') f.add_income.checked = true; });

    // Plaka girildiğinde kayıtlı aracı bul ve bilgileri doldur
    var lastLookup = '';
    function lookup() {
      f.plate.value = U.plateFormat(f.plate.value);
      var p = f.plate.value.replace(/\s/g, '');
      var st = $('#vehStatus', m);
      if (p.length < 5) { st.innerHTML = ''; return; }
      if (p === lastLookup) return;
      lastLookup = p;
      U.api('vehicle/lookup', { plate: p }).then(function (r) {
        if (!r.found) { st.innerHTML = '<div class="veh-found new">' + ico('plus-circle', 'ico-sm') + 'Yeni araç — kayıt ilk servisle birlikte oluşturulacak.</div>'; return; }
        var v = r.vehicle;
        st.innerHTML = '<div class="veh-found">' + ico('check-circle', 'ico-sm') + 'Kayıtlı araç: ' + e([v.model_year, v.brand, v.model].filter(Boolean).join(' ')) + ' · ' + e(v.customer || '') + ' · Son KM: ' + U.num(v.current_km) + ' · ' + v.service_count + ' servis kaydı</div>';
        var map = { customer_name: v.customer, customer_phone: v.phone, brand: v.brand, model: v.model, model_year: v.model_year, variant: v.variant, vin: v.vin, color: v.color };
        Object.keys(map).forEach(function (k) { if (!f[k].value && map[k]) f[k].value = map[k]; });
        if (!f.km.value && v.current_km) f.km.placeholder = 'Son: ' + U.num(v.current_km);
      }).catch(function () {});
    }
    f.plate.addEventListener('input', U.debounce(lookup, 450));
    f.plate.addEventListener('blur', lookup);
    if (s.plate && !isEdit) lookup();

    function collect() {
      var d = U.formData(f);
      d.id = isEdit ? s.id : 0;
      d.items = $$('.item-row', rows).map(function (r) {
        return { product_id: r.dataset.pid ? parseInt(r.dataset.pid, 10) : null, name: $('[data-k=name]', r).value.trim(), detail: $('[data-k=detail]', r).value.trim(), qty: $('[data-k=qty]', r).value };
      }).filter(function (x) { return x.name; });
      return d;
    }
    var save = $('[data-save]', m);
    save.addEventListener('click', function () {
      var d = collect(), err = $('#svcErr', m);
      err.hidden = true;
      var miss = !d.plate.replace(/\s/g, '') ? 'Plaka' : !d.customer_name.trim() ? 'Müşteri adı' : !String(d.km).replace(/\D/g, '') ? 'Araç KM' : !d.title.trim() ? 'İşlem başlığı' : '';
      if (miss) { err.innerHTML = ico('alert') + U.esc(miss) + ' alanı zorunludur.'; err.hidden = false; m.parentNode.scrollTop = 0; return; }
      U.busy(save, true);
      U.api('service/save', null, d).then(function (r) {
        productCache = null;
        m.close();
        if (isEdit) U.toast('Servis kaydı güncellendi.');
        else { U.toast('Servis kaydı oluşturuldu. Bilgilendirme formu (PDF) indiriliyor…'); AA.pdf(r.id); }
        AA.refresh();
      }).catch(function (x) { err.innerHTML = ico('alert') + U.esc(x.message); err.hidden = false; U.busy(save, false); m.parentNode.scrollTop = 0; });
    });
    var del = $('[data-del]', m);
    if (del) del.addEventListener('click', function () {
      U.confirm('Servis kaydı silinsin mi?', 'Bu işlem geri alınamaz. Kayıtta stoktan düşülen parçalar stoğa geri eklenir ve bağlı gelir kaydı da silinir.', 'Evet, sil', true).then(function (ok) {
        if (!ok) return;
        U.api('service/delete', null, { id: s.id }).then(function () { productCache = null; m.close(); U.toast('Servis kaydı silindi.'); AA.refresh(); }).catch(function (x) { U.toast(x.message, 'err'); });
      });
    });
  }

  // =====================================================================
  //  ARAÇ GEÇMİŞİ MODALI
  // =====================================================================
  AA.history = function (plate) {
    var m = U.modal({ title: 'Araç Servis Geçmişi', subtitle: 'Bu araca yapılan tüm işlemler ve tutarlar', icon: 'history', size: 'lg',
      body: '<div class="empty"><span class="spinner dark" style="margin:0 auto"></span></div>',
      foot: '<a class="btn btn-outline left" target="_blank" rel="noopener" href="../?plaka=' + encodeURIComponent(plate) + '">' + ico('eye', 'ico-sm') + 'Müşteri görünümü</a><button class="btn btn-outline" data-close>Kapat</button><button class="btn btn-primary" data-new>' + ico('plus', 'ico-sm') + 'Bu araca yeni servis</button>' });
    U.api('vehicle/history', { plate: plate }).then(function (r) {
      var v = r.vehicle;
      $('[data-new]', m).addEventListener('click', function () { m.close(); AA.serviceForm(0, { plate: v.plate }); });
      var h = '<div class="hist-head">' + U.plateHtml(v.plate_display, true) + '<div class="grow"><b>' + U.esc([v.model_year, v.brand, v.model].filter(Boolean).join(' ')) + '</b><small>' + U.esc(v.customer || '') + (v.phone ? ' · ' + U.esc(v.phone) : '') + '</small></div>' +
        '<div><small class="muted">Güncel KM</small><b class="mono">' + U.km(v.current_km) + '</b></div>' +
        '<div><small class="muted">Sonraki Bakım</small><b class="mono">' + (v.next_service_km ? U.km(v.next_service_km) : '—') + '</b></div>' +
        '<div><small class="muted">Toplam Harcama</small><b>' + U.money(r.total) + '</b></div></div>';
      h += r.services.map(function (x) {
        return '<div class="hist-item"><div class="d"><b>' + U.date(x.service_date) + '</b><small>' + U.km(x.km) + '</small></div><div><b style="font-size:13.5px">' + U.esc(x.title) + '</b> ' + AA.statusBadge(x.status, x.status_label) +
          (x.description ? '<p class="muted" style="font-size:12.5px;margin-top:4px">' + U.esc(x.description) + '</p>' : '') +
          (x.items.length ? '<div class="parts-list">' + x.items.map(function (it) { return '<span class="part-chip">' + ico('check-circle') + U.esc(it.name) + (it.qty != 1 ? ' <em>×' + U.qty(it.qty) + '</em>' : '') + '</span>'; }).join('') + '</div>' : '') +
          '</div><div style="text-align:right"><b>' + U.money(x.total_amount) + '</b><br><button class="btn btn-ghost btn-sm" data-pdf="' + x.id + '">' + ico('download', 'ico-sm') + 'PDF</button><button class="btn btn-ghost btn-sm" data-edit="' + x.id + '">' + ico('edit', 'ico-sm') + 'Düzenle</button></div></div>';
      }).join('') || '<div class="empty">Kayıt yok.</div>';
      $('.modal-body', m).innerHTML = h;
      $('.modal-body', m).addEventListener('click', function (ev) { var b = ev.target.closest('[data-edit]'); if (b) { m.close(); AA.serviceForm(parseInt(b.dataset.edit, 10)); } });
    }).catch(function (x) { m.close(); U.toast(x.message, 'err'); });
  };
})();
