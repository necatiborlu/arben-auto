/* ARBEN AUTO — Araçlar & Müşteriler (servis kayıt defteri) */
(function () {
  'use strict';
  var $ = function (s) { return document.querySelector(s); };
  var e = U.esc;
  var qs = new URLSearchParams(location.search);
  var state = { q: qs.get('q') || '', status: qs.get('status') || '', period: qs.get('period') || '', page: 1 };
  var q = $('#q'), st = $('#status'), per = $('#period');
  q.value = state.q; st.value = state.status; per.value = state.period;
  $('#qClear').hidden = !state.q;

  function syncUrl() {
    var p = new URLSearchParams();
    ['q', 'status', 'period'].forEach(function (k) { if (state[k]) p.set(k, state[k]); });
    history.replaceState(null, '', location.pathname + (p.toString() ? '?' + p : ''));
  }

  var reqId = 0;
  function load() {
    var my = ++reqId;
    syncUrl();
    U.api('services', state).then(function (r) {
      if (my !== reqId) return;
      $('#stVehicles').textContent = U.num(r.stats.vehicles);
      $('#stActive').textContent = U.num(r.stats.active);
      $('#stToday').textContent = U.num(r.stats.delivered_today);
      var filtered = state.q || state.status || state.period;
      $('#resultInfo').innerHTML = 'Gösterilen: <b>' + U.num(r.pagination.total) + ' servis kaydı</b>' + (filtered ? ' (filtrelenmiş sonuç)' : '') + ' · ' + U.num(r.stats.customers) + ' müşteri';
      $('#list').innerHTML = r.rows.length ? r.rows.map(card).join('') :
        '<div class="card empty">' + ico('search') + '<strong>' + (filtered ? 'Aramanızla eşleşen kayıt yok' : 'Henüz servis kaydı yok') + '</strong>' + (filtered ? 'Farklı bir plaka veya isim deneyin.' : '“Yeni Araç / Servis Kaydı” ile ilk kaydı oluşturun.') + '</div>';
      $('#pager').innerHTML = r.pagination.pages > 1 ? U.pager(r.pagination, 'kayıttan') : '';
    }).catch(function (x) { U.toast(x.message, 'err'); });
  }
  AA.refresh = load;

  function payChip(s) {
    if (s.payment_method) return '<span class="pay-chip">' + ico(/havale|eft|banka/i.test(s.payment_method) ? 'bank' : /nakit/i.test(s.payment_method) ? 'cash' : 'card', 'ico-sm') + e(s.payment_method) + (s.status === 'teslim_edildi' ? ' (Ödendi)' : '') + '</span>';
    return '<span class="pay-chip none">' + ico('clock', 'ico-sm') + 'Ödeme alınmadı</span>';
  }

  function card(s) {
    var active = s.status !== 'teslim_edildi';
    var title = [s.brand, s.model].filter(Boolean).join(' ') || 'Araç';
    var desc = s.description || '';
    return '<article class="card svc st-' + e(s.status) + '"><div class="svc-in">' +
      // 1. sütun: araç + müşteri
      '<div><div class="svc-plate">' + U.plateHtml(s.plate_display, true) + AA.statusBadge(s.status, s.status_label) + '</div>' +
      '<div class="svc-date">' + ico('calendar', 'ico-sm') + U.date(s.service_date) + (s.service_type ? ' · ' + e(s.service_type) : '') + '</div>' +
      '<h3>' + e(title) + '</h3>' +
      '<div class="svc-sub">' + (s.model_year ? e(s.model_year) + ' Model <span>·</span>' : '') + '<b class="mono">' + U.km(s.km) + '</b>' + (s.variant ? '<span class="chip">' + e(s.variant) + '</span>' : '') + '</div>' +
      '<div class="cust"><div><small>Müşteri Bilgisi</small><b>' + e(s.customer || '—') + '</b><span>' + e(s.phone || 'Telefon yok') + '</span></div>' +
      (s.phone ? '<a href="tel:' + e(String(s.phone).replace(/[^\d+]/g, '')) + '" title="Ara" aria-label="Müşteriyi ara">' + ico('phone', 'ico-sm') + '</a>' : '') + '</div>' +
      (s.next_service_km ? '<div class="next-info">' + ico('gauge', 'ico-sm') + 'Sonraki bakım: <b>' + U.km(s.next_service_km) + '</b></div>' : '') + '</div>' +
      // 2. sütun: işlem notu + parçalar
      '<div><div class="svc-label">' + ico('wrench', 'ico-sm') + 'Yapılan İşlemler &amp; Usta Notu</div>' +
      '<div class="note-box"><div class="t">' + e(s.title) + '</div>' + (desc ? '<p>' + e(desc) + '</p>' : '') + '</div>' +
      (s.items.length ? '<div class="svc-label" style="margin:16px 0 0">' + ico('box', 'ico-sm') + (active ? 'Kullanılan Parçalar:' : 'Değişen Parçalar:') + '</div><div class="parts-list">' +
        s.items.map(function (it) { return '<span class="part-chip">' + ico(active ? 'clock' : 'check-circle') + e(it.name) + (it.qty != 1 ? ' <em>×' + U.qty(it.qty) + '</em>' : '') + '</span>'; }).join('') + '</div>' : '') +
      (s.warranty ? '<div class="next-info" style="color:var(--green)">' + ico('shield', 'ico-sm') + e(s.warranty) + '</div>' : '') + '</div>' +
      // 3. sütun: tutar + usta + işlemler
      '<div><div class="svc-amount"><small>' + (active ? 'Ön Tahakkuk Tutarı' : 'Toplam Servis Tutarı') + '</small><b>' + U.money(s.total_amount) + '</b>' + payChip(s) + '</div>' +
      (s.technician ? '<div class="tech-box"><span class="avatar">' + e(AA.initials(s.technician)) + '</span><div><b>' + e(s.technician) + '</b><small>Sorumlu Usta</small></div></div>' : '<div style="height:16px"></div>') +
      '<div class="svc-actions">' +
        '<button class="btn btn-outline" data-hist="' + e(s.plate) + '">' + ico('history') + 'Geçmiş</button>' +
        '<button class="btn btn-outline" data-pdf="' + s.id + '" title="Araç Bilgilendirme Formu">' + ico('download') + 'PDF Form</button>' +
        '<button class="btn btn-outline" data-edit="' + s.id + '" style="color:var(--brand)">' + ico('edit') + 'Düzenle</button>' +
        (active ? '<button class="btn btn-dark" data-deliver="' + s.id + '">' + ico('check') + 'Teslim Et</button>'
                : '<a class="btn btn-outline" target="_blank" rel="noopener" href="../?plaka=' + encodeURIComponent(s.plate) + '">' + ico('eye') + 'Müşteri</a>') +
      '</div></div>' +
      '</div></article>';
  }

  // Olaylar
  q.addEventListener('input', U.debounce(function () { state.q = q.value.trim(); state.page = 1; $('#qClear').hidden = !state.q; load(); }, 280));
  q.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') { q.value = ''; state.q = ''; $('#qClear').hidden = true; load(); } });
  $('#qClear').addEventListener('click', function () { q.value = ''; state.q = ''; this.hidden = true; load(); q.focus(); });
  st.addEventListener('change', function () { state.status = st.value; state.page = 1; load(); });
  per.addEventListener('change', function () { state.period = per.value; state.page = 1; load(); });
  document.addEventListener('click', function (ev) {
    var b;
    if ((b = ev.target.closest('[data-page]')) && !b.disabled) { state.page = parseInt(b.dataset.page, 10); load(); window.scrollTo({ top: 0, behavior: 'smooth' }); }
    if ((b = ev.target.closest('[data-edit]'))) AA.serviceForm(parseInt(b.dataset.edit, 10));
    if ((b = ev.target.closest('[data-hist]'))) AA.history(b.dataset.hist);
    if ((b = ev.target.closest('[data-deliver]'))) deliver(parseInt(b.dataset.deliver, 10));
  });

  // Teslim et: ödeme yöntemi + gelir kaydı sor
  function deliver(id) {
    U.api('service', { id: id }).then(function (r) {
      var s = r.service;
      var m = U.modal({
        title: 'Aracı Teslim Et', subtitle: e(s.plate_display) + ' · ' + e(s.customer || ''), icon: 'check-circle', iconClass: 'green', size: 'sm',
        body: '<div class="grid"><div class="field"><label>Tahsil Edilen Tutar</label><div class="prefix-input"><span>₺</span><input class="input mono" id="dAmount" inputmode="decimal" value="' + e(String(s.total_amount).replace('.', ',')) + '"></div></div>' +
          '<div class="field"><label>Ödeme Yöntemi</label><select class="select" id="dPay">' + AA.options(AA.PAY_METHODS, s.payment_method || 'Nakit') + '</select></div>' +
          '<label class="check"><input type="checkbox" id="dIncome" checked>Finans’a gelir olarak işle</label></div>',
        foot: '<button class="btn btn-outline" data-close>Vazgeç</button><button class="btn btn-green" id="dOk">' + ico('check', 'ico-sm') + 'Teslim Edildi</button>'
      });
      document.getElementById('dOk').addEventListener('click', function () {
        var btn = this;
        var payload = {
          id: s.id, plate: s.plate, customer_name: s.customer, customer_phone: s.phone, brand: s.brand, model: s.model, model_year: s.model_year, variant: s.variant, vin: s.vin, color: s.color,
          service_date: s.service_date, km: s.km, service_type: s.service_type, status: 'teslim_edildi', technician: s.technician, title: s.title, description: s.description,
          total_amount: document.getElementById('dAmount').value, payment_method: document.getElementById('dPay').value, next_service_km: s.next_service_km, next_service_date: s.next_service_date,
          warranty: s.warranty, add_income: document.getElementById('dIncome').checked, items: s.items
        };
        U.busy(btn, true);
        U.api('service/save', null, payload).then(function () { m.close(); U.toast('Araç teslim edildi olarak işaretlendi.'); load(); })
          .catch(function (x) { U.busy(btn, false); U.toast(x.message, 'err'); });
      });
    }).catch(function (x) { U.toast(x.message, 'err'); });
  }

  load();
})();
