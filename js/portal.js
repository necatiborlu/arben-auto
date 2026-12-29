/* ARBEN AUTO — Müşteri plaka sorgu portalı */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var form = $('#plateForm'), input = $('#plateInput'), btn = $('#plateBtn'), out = $('#result');
  var shop = {};
  $('#yr').textContent = new Date().getFullYear();

  // Atölye bilgileri (ad, telefon, adres...) Ayarlar'dan gelir
  U.api('public/info').then(function (r) {
    shop = r.shop;
    document.querySelectorAll('[data-shop]').forEach(function (el) {
      var v = shop[el.dataset.shop];
      if (v) el.textContent = v;
    });
    var tel = 'tel:' + String(shop.phone || '').replace(/[^\d+]/g, '');
    document.querySelectorAll('[data-shop-tel]').forEach(function (a) { a.href = tel; });
    document.querySelectorAll('[data-shop-mail]').forEach(function (a) { a.href = 'mailto:' + shop.email; });
    var all = function (sel, fn) { document.querySelectorAll(sel).forEach(fn); };
    if (shop.whatsapp) {
      var wa = String(shop.whatsapp).replace(/\D/g, '');
      if (wa.charAt(0) === '0') wa = '9' + wa;
      var msg = encodeURIComponent('Merhaba ' + (shop.name || 'ARBEN AUTO') + ', aracım hakkında bilgi almak istiyorum.');
      all('[data-shop-wa]', function (a) { a.href = 'https://wa.me/' + wa + '?text=' + msg; });
      all('[data-wa]', function (el) { el.hidden = false; });
    }
    if (shop.email) all('[data-mail]', function (el) { el.hidden = false; });
    if (shop.work_hours) all('[data-hours]', function (el) { el.hidden = false; });
    renderMap();
    document.title = (shop.name || 'ARBEN AUTO') + ' · Araç Servis Geçmişi Sorgulama';
  }).catch(function () { var m = $('[data-map]'); if (m) m.hidden = true; });

  // Harita (Yandex Haritalar gömülü görünüm + yol tarifi bağlantıları)
  function renderMap() {
    var box = $('[data-map]');
    if (!box) return;
    var lat = shop.map_lat, lng = shop.map_lng;
    if (lat === null || lng === null || lat === undefined) { box.hidden = true; return; }
    var ll = lng + '%2C' + lat;
    var frame = box.querySelector('.map-frame');
    var srcs = {
      yandex: 'https://yandex.com.tr/map-widget/v1/?ll=' + ll + '&z=17&pt=' + ll + '%2Cpm2rdl&lang=tr_TR',
      google: 'https://maps.google.com/maps?q=' + lat + '%2C' + lng + '&z=17&hl=tr&output=embed'
    };
    var ifr = document.createElement('iframe');
    ifr.title = (shop.name || 'ARBEN AUTO') + ' konumu';
    ifr.loading = 'lazy';
    ifr.allowFullscreen = true;
    ifr.referrerPolicy = 'no-referrer-when-downgrade';
    ifr.addEventListener('load', function () { var l = frame.querySelector('.map-load'); if (l) l.remove(); });
    ifr.src = srcs.yandex;
    frame.insertBefore(ifr, frame.querySelector('.map-switch'));
    frame.querySelectorAll('[data-map-src]').forEach(function (b) {
      b.addEventListener('click', function () {
        frame.querySelectorAll('[data-map-src]').forEach(function (x) { x.classList.toggle('on', x === b); x.setAttribute('aria-selected', x === b); });
        ifr.src = srcs[b.dataset.mapSrc];
      });
    });
    $('[data-route-yandex]').href = 'https://yandex.com.tr/maps/?rtext=~' + lat + '%2C' + lng + '&rtt=auto';
    var addr = $('.c-addr .c-txt');
    if (addr && shop.map_link) addr.insertAdjacentHTML('beforeend', '<a href="' + U.esc(shop.map_link) + '" target="_blank" rel="noopener" style="font-size:12.5px;font-weight:700;color:var(--brand);margin-top:4px">Haritada aç →</a>');
    $('[data-route-google]').href = 'https://www.google.com/maps/dir/?api=1&destination=' + lat + '%2C' + lng;
  }

  // Yazarken plakayı biçimlendir: 34arb1984 → 34 ARB 1984
  input.addEventListener('input', function () {
    var pos = input.selectionStart, before = input.value.length;
    input.value = U.plateFormat(input.value);
    var diff = input.value.length - before;
    try { input.setSelectionRange(pos + diff, pos + diff); } catch (e) {}
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var plate = input.value.replace(/\s/g, '');
    if (plate.length < 5) { showMsg('Lütfen geçerli bir plaka girin. Örnek: 34 ABC 123'); input.focus(); return; }
    query(plate, true);
  });

  function showMsg(text) {
    var old = $('.form-msg'); if (old) old.remove();
    var d = document.createElement('div');
    d.className = 'form-error form-msg';
    d.innerHTML = ico('alert') + '<span>' + U.esc(text) + '</span>';
    form.insertAdjacentElement('afterend', d);
    setTimeout(function () { d.remove(); }, 4500);
  }

  function query(plate, push) {
    var old = $('.form-msg'); if (old) old.remove();
    U.busy(btn, true);
    out.innerHTML = '<div class="card skeleton sk-block"></div>';
    U.api('public/plate', { plate: plate }).then(function (r) {
      if (push) history.replaceState(null, '', '?plaka=' + encodeURIComponent(plate));
      if (!r.found) renderNotFound(r.plate); else render(r);
      setTimeout(function () { out.scrollIntoView({ behavior: 'smooth', block: 'start' }); }, 60);
    }).catch(function (err) {
      out.innerHTML = '';
      showMsg(err.message);
    }).finally(function () { U.busy(btn, false); });
  }

  function renderNotFound(plate) {
    out.innerHTML = '<div class="card notfound">' +
      '<div class="ic-box red">' + ico('search', 'ico-lg') + '</div>' +
      '<h3>' + U.plateHtml(plate) + ' için kayıt bulunamadı</h3>' +
      '<p style="margin-top:10px">Bu plakaya ait bir servis kaydımız görünmüyor. Plakayı doğru yazdığınızdan emin olun. Aracınız bize ilk kez geldiyse kayıt, ilk servis işleminden sonra oluşur.</p>' +
      (shop.phone ? '<p style="margin-top:14px"><a class="btn btn-outline" href="tel:' + U.esc(String(shop.phone).replace(/[^\d+]/g, '')) + '">' + ico('phone', 'ico-sm') + 'Bizi arayın: ' + U.esc(shop.phone) + '</a></p>' : '') +
      '</div>';
  }

  function partIcon(name) {
    var n = name.toLocaleLowerCase('tr');
    if (/yağ|oil|hidrolik|antifriz|sıvı/.test(n)) return 'drop';
    if (/filtre/.test(n)) return 'filterpart';
    if (/balata|disk|fren|kaliper/.test(n)) return 'disc';
    if (/akü|şarj|buji|bobin|elektrik/.test(n)) return 'battery';
    if (/kayış|triger|gergi|rulman/.test(n)) return 'refresh';
    if (/rot|balans|ayar|kalibr/.test(n)) return 'gauge';
    return 'wrench';
  }
  function typeBadge(t) {
    var map = { 'Periyodik Bakım': 'badge-blue', 'Ağır Bakım': 'badge-amber', 'Yürür Aksam & Mekanik': 'badge-violet', 'Fren Sistemi': 'badge-red', 'Elektrik': 'badge-green' };
    return t ? '<span class="badge badge-square ' + (map[t] || 'badge-brand') + '">' + U.esc(t) + '</span>' : '';
  }

  function render(r) {
    var v = r.vehicle, s = r.services;
    var title = [v.model_year, v.brand, v.model].filter(Boolean).join(' ');
    var sub = [v.variant, v.color].filter(Boolean).join(' · ');
    var h = '<div class="card">' +
      '<div class="verified"><div class="l">' + ico('shield') + 'Servis Kaydı Doğrulandı <span class="badge badge-green badge-square">Kayıt Aktif</span></div>' +
      '<div class="r">' + ico('refresh', 'ico-sm') + 'Son güncelleme: Bugün, ' + U.esc(r.synced_at) + '</div></div>' +
      '<div class="veh-body"><div>' +
      '<div class="veh-title"><div class="ic-box">' + ico('car') + '</div><div><h2>' + U.esc(title || 'Araç') + ' ' + U.plateHtml(v.plate) + '</h2>' +
      (sub ? '<p>' + U.esc(sub) + '</p>' : '') + '</div></div>' +
      '<dl class="veh-meta">' +
      '<div><dt>Ruhsat Sahibi</dt><dd>' + ico('user', 'ico-sm') + U.esc(v.owner || '—') + '</dd></div>' +
      '<div><dt>Şasi Numarası</dt><dd class="mono" style="font-size:12px">' + U.esc(v.vin || '—') + '</dd></div>' +
      '<div><dt>Son Servis Tarihi</dt><dd>' + ico('calendar', 'ico-sm') + U.esc(U.dateDots(v.last_service_date) || '—') + '</dd></div>' +
      '<div><dt>Kayıtlı Güncel KM</dt><dd class="km">' + U.esc(U.km(v.current_km)) + '</dd></div>' +
      '</dl></div>';

    // Sıradaki bakım kartı
    h += '<div class="next-card"><div class="h"><span>' + ico('calendar') + 'Planlanan Sıradaki Bakım</span>';
    if (v.next_service_km) {
      var left = v.km_left, over = left <= 0, soon = left > 0 && left <= 2000;
      h += '<span class="badge ' + (over ? 'badge-red' : soon ? 'badge-amber' : 'badge-brand') + '">' + (over ? 'Bakım Zamanı Geldi' : soon ? 'Yaklaşıyor' : 'Planlandı') + '</span></div>' +
        '<div class="next-km"><b>' + U.esc(U.km(v.next_service_km)) + '</b><span class="badge badge-square ' + (over ? 'badge-red' : 'badge-amber') + ' mono">' +
        (over ? U.num(-left) + ' km geçti' : U.num(left) + ' km kaldı') + '</span></div>' +
        '<div class="next-sub">' + (v.next_service_date ? 'veya ' + U.esc(U.date(v.next_service_date)) + ' (hangisi önce gelirse)' : 'Kilometre esaslı bakım planı') + '</div>' +
        '<div class="bar' + (over || soon ? ' warn' : '') + '"><i style="width:0%" data-w="' + (v.progress || 0) + '"></i></div>' +
        '<div class="bar-legend"><span>Şu an: ' + U.num(v.current_km) + ' km</span><span>Hedef: ' + U.num(v.next_service_km) + ' km</span></div>';
    } else {
      h += '</div><p class="next-sub" style="margin-top:14px">Bu araç için henüz bir sonraki bakım kilometresi belirlenmemiş. Bilgi almak için bizi arayabilirsiniz.</p>';
    }
    if (shop.phone) h += '<a class="next-call" href="tel:' + U.esc(String(shop.phone).replace(/[^\d+]/g, '')) + '">' + ico('phone', 'ico-sm') + 'Bakım için arayın: ' + U.esc(shop.phone) + '</a>';
    h += '</div></div>';
    if (v.active) h += '<div class="active-banner">' + ico('wrench') + 'Aracınız şu anda atölyemizde · Durum: ' + U.esc(v.active) + '</div>';
    h += '</div>';

    // Zaman çizelgesi
    h += '<div class="tl-head"><div><h2>' + ico('trend-up') + 'Servis İşlemleri &amp; Parça Değişim Geçmişi</h2>' +
      '<p>Bu araca ' + U.esc(shop.name || 'ARBEN AUTO') + ' tarafından yapılan işlemler, en yeniden en eskiye.</p></div>' +
      '<span class="tl-count">Toplam ' + s.length + ' kayıt</span></div>';
    if (!s.length) {
      h += '<div class="card empty">' + ico('file') + '<strong>Henüz servis kaydı yok</strong>Bu araca ait işlem kaydı bulunmuyor.</div>';
    } else {
      h += '<div class="timeline">';
      s.forEach(function (x, i) {
        var items = x.items || [];
        h += '<article class="tl-item"><span class="tl-dot">' + ico(i === 0 ? 'wrench' : 'check', 'ico-sm') + '</span><div class="card tl-card">' +
          '<div class="tl-top"><h3>' + U.esc(U.date(x.service_date)) + '</h3><span class="km">' + U.esc(U.km(x.km)) + '</span>' + typeBadge(x.service_type) +
          '<div class="right">' + (x.status !== 'teslim_edildi' ? '<span class="badge badge-amber"><i class="dot"></i>' + U.esc(x.status_label) + '</span>' : '') +
          (x.warranty ? '<span class="badge badge-green">' + ico('check-circle', 'ico-sm') + U.esc(x.warranty) + '</span>' : '') + '</div></div>' +
          '<div class="tl-grid"><div><div class="tl-label">Yapılan İşlem</div><div class="tl-title">' + U.esc(x.title) + '</div>' +
          (x.description ? '<p class="tl-desc">' + U.esc(x.description) + '</p>' : '') +
          (x.technician ? '<div class="tech"><div class="ic-box">' + ico('user', 'ico-sm') + '</div><div><small>Sorumlu Teknisyen</small><b>' + U.esc(x.technician) + '</b></div></div>' : '') +
          '</div><div><div class="tl-label"><span>Değişen Parçalar &amp; Yapılanlar (' + items.length + ' kalem)</span></div>';
        if (items.length) {
          h += '<div class="parts">' + items.map(function (p) {
            return '<div class="part">' + ico(partIcon(p.name + ' ' + (p.detail || ''))) + '<div><b>' + U.esc(p.name) + '</b>' + (p.detail ? '<small>' + U.esc(p.detail) + '</small>' : '') + '</div></div>';
          }).join('') + '</div>';
        } else h += '<div class="no-parts">Bu işlemde parça değişimi kaydedilmedi.</div>';
        h += '</div></div></div></article>';
      });
      h += '</div>';
    }
    out.innerHTML = h;
    requestAnimationFrame(function () { var b = $('.bar i'); if (b) setTimeout(function () { b.style.width = b.dataset.w + '%'; }, 120); });
  }

  // ?plaka=34ARB1984 ile doğrudan sorgu
  var qp = new URLSearchParams(location.search).get('plaka');
  if (qp) { input.value = U.plateFormat(qp); query(qp.replace(/\s/g, ''), false); }
})();
