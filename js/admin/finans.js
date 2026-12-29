/* ARBEN AUTO — Finans & Kasa */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var e = U.esc;
  var qs = new URLSearchParams(location.search);
  var state = { month: qs.get('month') || U.thisMonth(), type: '', q: '', page: 1 };
  var rowsCache = {}, fixedCache = {}, fixedPending = 0;
  var PAY_IN = ['Nakit', 'Kredi Kartı / POS', 'Havale / EFT', 'Banka Havalesi', 'Cari Hesap (Veresiye)', 'Çek / Senet'];
  var PAY_OUT = ['Banka Havalesi', 'Kredi Kartı', 'Nakit', 'Havale / EFT', 'Cari Hesap (Veresiye)', 'Çek / Senet'];
  var TITLES_IN = ['Periyodik bakım işçiliği', 'Ağır bakım & mekanik işçilik', 'Yedek parça satışı', 'Arıza teşhis', 'Rot balans & lastik', 'Klima gazı dolumu', 'Fren sistemi onarımı'];
  var TITLES_OUT = ['Yedek parça alımı', 'Motor yağı alımı', 'Atölye sarf malzemesi', 'Ekipman / takım alımı', 'Yakıt', 'Yemek', 'Vergi / SGK ödemesi', 'Bakım-onarım'];

  // ---- Yükleme ----
  function loadAll() { loadSummary(); loadRows(); loadFixed(); }
  AA.refresh = loadAll;

  function loadSummary() {
    $('#mLabel').textContent = U.monthLabel(state.month);
    $('#mNext').disabled = state.month >= U.thisMonth();
    U.api('finance/summary', { month: state.month }).then(function (s) {
      var bal = s.balance;
      $('#summary').innerHTML =
        '<div class="card kpi fin-card green"><div class="kpi-top"><div class="t"><div class="ic-box green">' + ico('arrow-down') + '</div><div class="kpi-label"><small>Net Gelen Tutar</small>Toplam Gelir</div></div>' + chg(s.gelir_change, false) + '</div>' +
          '<div class="kpi-value">' + U.moneyBig(s.gelir) + '</div><div class="kpi-foot"><span>' + ico('check-circle', 'ico-sm').replace('class="ico', 'style="display:inline;vertical-align:-3px;color:var(--green)" class="ico') + ' <b>' + s.gelir_count + ' gelir hareketi</b> · ' + U.monthLabel(state.month) + '</span></div></div>' +
        '<div class="card kpi fin-card red"><div class="kpi-top"><div class="t"><div class="ic-box red">' + ico('arrow-up') + '</div><div class="kpi-label"><small>Net Giden Tutar</small>Toplam Gider</div></div>' + chg(s.gider_change, true) + '</div>' +
          '<div class="kpi-value">' + U.moneyBig(s.gider) + '</div><div class="kpi-foot"><span>' + ico('receipt', 'ico-sm').replace('class="ico', 'style="display:inline;vertical-align:-3px;color:var(--red)" class="ico') + ' Parça alımları + sabit giderler (<b>' + s.gider_count + ' işlem</b>)</span></div></div>' +
        '<div class="card kpi fin-card highlight"><div class="kpi-top"><div class="t"><div class="ic-box">' + ico('bank') + '</div><div class="kpi-label"><small>Anlık Tutar</small>Net Kasa / Bakiye</div></div>' +
          '<span class="badge ' + (bal >= 0 ? 'badge-green' : 'badge-red') + '">' + ico(bal >= 0 ? 'check-circle' : 'alert', 'ico-sm') + (bal >= 0 ? 'Pozitif' : 'Negatif') + '</span></div>' +
          '<div class="kpi-value ' + (bal >= 0 ? 'brand' : 'neg') + '">' + U.moneyBig(bal) + '</div>' +
          '<div class="kpi-foot"><span>Tüm zamanlar kasa bakiyesi</span><span>Bu ay net: <b style="color:' + (s.net >= 0 ? 'var(--green)' : 'var(--red)') + '">' + U.money(s.net) + '</b></span></div></div>';
      $('#nAll').textContent = s.gelir_count + s.gider_count;
      $('#nIn').textContent = s.gelir_count;
      $('#nOut').textContent = s.gider_count;
      $('#nFix').textContent = s.sabit_count;
    }).catch(function (x) { U.toast(x.message, 'err'); });
  }
  function chg(v, isExpense) {
    if (v === null || v === undefined) return '';
    var up = v >= 0, good = isExpense ? !up : up;
    return '<span class="badge ' + (good ? 'badge-green' : 'badge-red') + '">' + ico(up ? 'trend-up' : 'trend-down', 'ico-sm') + (up ? '+' : '') + String(v).replace('.', ',') + '% geçen aya göre</span>';
  }

  var reqId = 0;
  function loadRows() {
    var my = ++reqId;
    var titles = { '': ['Gelir ve Gider Hareketleri', 'Seçilen aydaki tüm kasa hareketleri'], gelir: ['Gelir Hareketleri', 'Servis tahsilatları ve satışlar'], gider: ['Gider Hareketleri', 'Tedarikçi ödemeleri, alımlar ve sabit giderler'], sabit: ['Sabit Gider Ödemeleri', 'Bu ay kasadan çıkan sabit giderler'] };
    $('#listTitle').textContent = titles[state.type][0];
    $('#listSub').textContent = titles[state.type][1] + ' · ' + U.monthLabel(state.month);
    U.api('transactions', state).then(function (r) {
      if (my !== reqId) return;
      rowsCache = {};
      r.rows.forEach(function (x) { rowsCache[x.id] = x; });
      $('#rows').innerHTML = r.rows.length ? r.rows.map(row).join('') :
        '<tr><td colspan="6"><div class="empty">' + ico('receipt') + '<strong>Bu ay için hareket yok</strong>' + (state.q ? 'Aramanızla eşleşen kayıt bulunamadı.' : '“Gelir Ekle” veya “Gider Ekle” ile kayıt oluşturun.') + '</div></td></tr>';
      $('#pager').innerHTML = r.pagination.pages > 1 ? U.pager(r.pagination, 'işlemden') : (r.pagination.total ? '<div class="pager"><span class="muted">Toplam <b>' + r.pagination.total + '</b> işlem</span></div>' : '');
    }).catch(function (x) { U.toast(x.message, 'err'); });
  }

  function payIcon(p) { return /havale|eft|banka/i.test(p) ? 'bank' : /nakit/i.test(p) ? 'cash' : /cari|çek/i.test(p) ? 'file' : 'card'; }
  function row(x) {
    var isIn = x.tx_type === 'gelir';
    return '<tr><td class="nowrap"><span class="strong" style="font-weight:600">' + U.dateDots(x.tx_date) + '</span><span class="sub">' + e(x.tx_time) + '</span></td>' +
      '<td>' + (x.category === 'sabit' ? '<span class="type-badge sabit">' + ico('building', 'ico-sm') + 'Sabit</span>' : '<span class="type-badge ' + x.tx_type + '">' + (isIn ? '+ Gelir' : '− Gider') + '</span>') + '</td>' +
      '<td style="min-width:200px"><span class="strong">' + e(x.party || x.title) + '</span><span class="sub">' + e(x.party ? x.title : '') + (x.plate_display ? ' · <span class="mono nowrap">' + e(x.plate_display) + '</span>' : '') + '</span>' + (x.invoice_no ? '<span class="sub mono" style="font-size:11px">' + ico('file', 'ico-sm').replace('class="ico', 'style="display:inline;width:11px;height:11px;vertical-align:-1px" class="ico') + ' ' + e(x.invoice_no) + '</span>' : '') +
        (x.description ? '<span class="sub" style="font-size:11.5px;color:var(--muted-2)">' + e(x.description) + '</span>' : '') + '</td>' +
      '<td class="nowrap">' + (x.payment_method ? ico(payIcon(x.payment_method), 'ico-sm').replace('class="ico', 'style="display:inline;vertical-align:-3px;color:var(--muted)" class="ico') + ' ' + e(x.payment_method) : '<span class="muted">—</span>') + '</td>' +
      '<td class="num"><span class="' + (isIn ? 'amt-plus' : 'amt-minus') + '">' + (isIn ? '+' : '−') + U.money(x.amount, true) + '</span>' + (x.vat_rate > 0 ? '<span class="sub">KDV %' + U.qty(x.vat_rate) + ' dahil</span>' : '') + '</td>' +
      '<td><div class="row-actions"><button class="btn btn-ghost btn-icon btn-sm" data-edit="' + x.id + '" title="Düzenle" aria-label="Düzenle">' + ico('edit', 'ico-sm') + '</button>' +
      '<button class="btn btn-ghost btn-icon btn-sm" data-del="' + x.id + '" title="Sil" aria-label="Sil" style="color:var(--red)">' + ico('trash', 'ico-sm') + '</button></div></td></tr>';
  }

  function loadFixed() {
    U.api('fixed', { month: state.month }).then(function (r) {
      fixedCache = {};
      fixedPending = 0;
      r.rows.forEach(function (x) { fixedCache[x.id] = x; if (x.active && !x.applied) fixedPending++; });
      var icons = [[/kira|dükkan/i, 'building'], [/maaş|personel|sgk/i, 'users'], [/elektrik|kompresör/i, 'zap'], [/su|doğalgaz|ısıtma/i, 'flame'], [/muhasebe|yazılım|lisans/i, 'file'], [/internet|telefon/i, 'phone'], [/sigorta/i, 'shield']];
      $('#fixedList').innerHTML = r.rows.length ? r.rows.map(function (x) {
        var ic = 'receipt';
        icons.forEach(function (p) { if (p[0].test(x.name)) ic = p[1]; });
        return '<div class="fixed-item' + (x.active ? '' : ' off') + '"><div class="ic-box">' + ico(ic, 'ico-sm') + '</div><div class="nm"><b>' + e(x.name) + '</b><small>' + e(x.description || 'Her ayın ' + x.day_of_month + '. günü') + '</small>' +
          (x.active ? (x.applied ? '<span class="applied">' + ico('check', 'ico-sm') + 'Bu ay işlendi</span>' : '<span class="notyet">' + ico('clock', 'ico-sm') + 'Bu ay işlenmedi</span>') : '<span class="notyet" style="color:var(--muted)">Pasif</span>') + '</div>' +
          '<div class="amt">' + U.money(x.amount) + '<small>/ Ay</small></div><div class="acts"><button class="btn btn-ghost btn-icon btn-sm" data-fedit="' + x.id + '" aria-label="Düzenle">' + ico('edit', 'ico-sm') + '</button></div></div>';
      }).join('') : '<div class="empty" style="padding:24px">' + ico('building') + '<strong>Sabit gider yok</strong>Kira, maaş, elektrik gibi aylık giderleri ekleyin.</div>';
      $('#fixedCount').textContent = r.rows.length + ' kalem';
      $('#fixedTotal').textContent = U.money(r.total);
      var ab = $('#applyFixed');
      ab.disabled = fixedPending === 0;
      $('span', ab).textContent = fixedPending ? 'Bu ayın sabit giderlerini işle (' + fixedPending + ')' : 'Bu ayın sabit giderleri işlendi';
    }).catch(function (x) { U.toast(x.message, 'err'); });
  }

  // ---- Gelir / Gider formu ----
  var card = $('#txCard'), f = $('#txForm');
  function openTx(type, x) {
    x = x || {};
    var isIn = type === 'gelir';
    f.reset();
    f.id.value = x.id || '';
    f.tx_type.value = type;
    $('#txTitle').textContent = (x.id ? 'Kaydı Düzenle · ' : '') + (isIn ? 'Gelir Girişi' : 'Gider Girişi');
    $('#txSub').textContent = isIn ? 'Servis tahsilatı veya parça satışını kasaya işleyin.' : 'Tedarikçi ödemesi, parça alımı veya masrafı kasadan düşün.';
    $('#txIcon').className = 'ic-box ' + (isIn ? 'green' : 'red');
    $('#lTitle').innerHTML = (isIn ? 'Gelir Adı / İşlem Türü' : 'Gider Adı / Kalemi') + ' <span class="req">*</span>';
    $('#lParty').textContent = isIn ? 'Müşteri (Nereden geldi)' : 'Tedarikçi / Kime ödendi';
    f.party.placeholder = isIn ? 'Örn. Selim Karaca' : 'Örn. Bosch Otomotiv Yedek Parça';
    f.title.placeholder = isIn ? 'Örn. Ağır bakım & mekanik işçilik' : 'Örn. Fren balata & disk toptan alımı';
    $('#lDate').textContent = isIn ? 'Gelir Tarihi' : 'Gider Tarihi';
    $('#plateField').hidden = !isIn;
    $('#titleList').innerHTML = (isIn ? TITLES_IN : TITLES_OUT).map(function (t) { return '<option value="' + e(t) + '">'; }).join('');
    f.payment_method.innerHTML = AA.options(isIn ? PAY_IN : PAY_OUT, x.payment_method || (isIn ? 'Nakit' : 'Banka Havalesi'));
    f.title.value = x.title || '';
    f.party.value = x.party || '';
    f.plate.value = x.plate_display || '';
    f.amount.value = x.amount ? String(x.amount).replace('.', ',') : '';
    f.vat_rate.value = x.id ? String(Math.round(x.vat_rate)) : '20';
    if (!f.vat_rate.value) f.vat_rate.value = '20';
    var defDate = state.month === U.thisMonth() ? U.today() : state.month + '-01';
    f.tx_date.value = x.tx_date || defDate;
    f.invoice_no.value = x.invoice_no || '';
    f.invoice_no.placeholder = isIn ? 'Boş bırakılırsa otomatik (ARB-…)' : 'Tedarikçi fatura no';
    f.description.value = x.description || '';
    var sb = $('#txSave');
    sb.className = 'btn ' + (isIn ? 'btn-green' : 'btn-red');
    $('span', sb).textContent = x.id ? 'Değişiklikleri Kaydet' : (isIn ? 'Geliri Kaydet' : 'Gideri Kaydet');
    $('#txErr').hidden = true;
    vatInfo();
    card.hidden = false;
    card.scrollIntoView({ behavior: 'smooth', block: 'start' });
    setTimeout(function () { f.title.focus({ preventScroll: true }); }, 350);
  }
  function vatInfo() {
    var a = parseFloat(String(f.amount.value).replace(/\./g, '').replace(',', '.')) || 0, r = parseFloat(f.vat_rate.value) || 0;
    var el = $('#vatInfo');
    if (a && r) { var base = a / (1 + r / 100); el.innerHTML = ico('receipt', 'ico-sm') + 'Matrah: <b style="color:var(--ink)">' + U.money(base, true) + '</b> · KDV (%' + r + '): <b style="color:var(--ink)">' + U.money(a - base, true) + '</b>'; }
    else el.innerHTML = ico('lock', 'ico-sm') + 'Kayıt kasa defterine işlenecek';
  }
  f.amount.addEventListener('input', vatInfo);
  f.vat_rate.addEventListener('change', vatInfo);
  f.plate.addEventListener('input', function () { f.plate.value = U.plateFormat(f.plate.value); });
  f.addEventListener('submit', function (ev) {
    ev.preventDefault();
    var d = U.formData(f), err = $('#txErr'), btn = $('#txSave');
    d.id = parseInt(d.id, 10) || 0;
    if (!d.title.trim()) { err.innerHTML = ico('alert') + (d.tx_type === 'gelir' ? 'Gelir adını' : 'Gider adını') + ' yazın.'; err.hidden = false; return; }
    if (!(parseFloat(String(d.amount).replace(/\./g, '').replace(',', '.')) > 0)) { err.innerHTML = ico('alert') + 'Geçerli bir tutar girin.'; err.hidden = false; f.amount.focus(); return; }
    U.busy(btn, true);
    U.api('transaction/save', null, d).then(function () {
      U.busy(btn, false);
      U.toast(d.id ? 'Kayıt güncellendi.' : (d.tx_type === 'gelir' ? 'Gelir kaydedildi.' : 'Gider kaydedildi.'));
      card.hidden = true;
      var m = d.tx_date.slice(0, 7);
      if (m !== state.month) { state.month = m; }
      loadAll();
    }).catch(function (x) { U.busy(btn, false); err.innerHTML = ico('alert') + e(x.message); err.hidden = false; });
  });

  // ---- Sabit gider formu ----
  function fixedForm(x) {
    x = x || { active: 1, day_of_month: 1 };
    var m = U.modal({
      title: x.id ? 'Sabit Gideri Düzenle' : 'Yeni Sabit Gider', subtitle: 'Her ay tekrar eden atölye masrafı', icon: 'building', size: 'sm',
      body: '<form id="fForm" novalidate><div class="grid"><div class="form-error" id="fErr" hidden></div>' +
        '<div class="field"><label>Gider Adı <span class="req">*</span></label><input class="input" name="name" value="' + e(x.name || '') + '" placeholder="Örn. Atölye Kirası"></div>' +
        '<div class="field"><label>Açıklama</label><input class="input" name="description" value="' + e(x.description || '') + '" placeholder="Örn. Her ayın 1’i peşin ödeme"></div>' +
        '<div class="grid g2"><div class="field"><label>Aylık Tutar <span class="req">*</span></label><div class="prefix-input"><span>₺</span><input class="input mono" name="amount" inputmode="decimal" value="' + (x.amount ? e(String(x.amount).replace('.', ',')) : '') + '"></div></div>' +
        '<div class="field"><label>Ödeme Günü</label><input class="input mono" type="number" min="1" max="31" name="day_of_month" value="' + e(x.day_of_month) + '"></div></div>' +
        '<label class="check"><input type="checkbox" name="active"' + (x.active ? ' checked' : '') + '>Aktif (her ay gider olarak işlensin)</label></div></form>',
      foot: (x.id ? '<button class="btn btn-soft-red left" data-fdel>' + ico('trash', 'ico-sm') + 'Sil</button>' : '') + '<button class="btn btn-outline" data-close>Vazgeç</button><button class="btn btn-primary" data-save>' + ico('check', 'ico-sm') + 'Kaydet</button>'
    });
    $('[data-save]', m).addEventListener('click', function () {
      var btn = this, d = U.formData($('#fForm', m)), err = $('#fErr', m);
      d.id = x.id || 0;
      U.busy(btn, true);
      U.api('fixed/save', null, d).then(function () { m.close(); U.toast('Sabit gider kaydedildi.'); loadFixed(); loadSummary(); })
        .catch(function (z) { err.innerHTML = ico('alert') + e(z.message); err.hidden = false; U.busy(btn, false); });
    });
    var del = $('[data-fdel]', m);
    if (del) del.addEventListener('click', function () {
      U.confirm('Sabit gider silinsin mi?', 'Geçmişte işlenmiş gider kayıtları kasada kalır; sadece bu tanım silinir.', 'Sil', true).then(function (ok) {
        if (ok) U.api('fixed/delete', null, { id: x.id }).then(function () { m.close(); U.toast('Sabit gider silindi.'); loadFixed(); });
      });
    });
  }

  // ---- CSV dışa aktarma ----
  function exportCsv() {
    U.api('transactions', { month: state.month, type: state.type, q: state.q, all: 1 }).then(function (r) {
      var lines = [['Tarih', 'Saat', 'Tür', 'Başlık', 'Nereden/Kime', 'Plaka', 'Fatura No', 'Ödeme', 'KDV %', 'Tutar', 'Açıklama']];
      r.rows.forEach(function (x) {
        lines.push([U.dateDots(x.tx_date), x.tx_time, x.category === 'sabit' ? 'Sabit Gider' : (x.tx_type === 'gelir' ? 'Gelir' : 'Gider'), x.title, x.party, x.plate_display, x.invoice_no, x.payment_method, x.vat_rate, (x.tx_type === 'gelir' ? '' : '-') + String(x.amount.toFixed(2)).replace('.', ','), x.description || '']);
      });
      var csv = '﻿' + lines.map(function (l) { return l.map(function (c) { c = String(c == null ? '' : c); return /[;"\n]/.test(c) ? '"' + c.replace(/"/g, '""') + '"' : c; }).join(';'); }).join('\r\n');
      var a = document.createElement('a');
      a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
      a.download = 'arben-kasa-' + state.month + '.csv';
      document.body.appendChild(a); a.click(); a.remove();
      U.toast(r.rows.length + ' hareket indirildi.');
    }).catch(function (x) { U.toast(x.message, 'err'); });
  }

  // ---- Olaylar ----
  function shiftMonth(n) {
    var p = state.month.split('-').map(Number), d = new Date(p[0], p[1] - 1 + n, 1);
    state.month = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0');
    state.page = 1;
    loadAll();
  }
  $('#mPrev').addEventListener('click', function () { shiftMonth(-1); });
  $('#mNext').addEventListener('click', function () { shiftMonth(1); });
  $('#exportCsv').addEventListener('click', exportCsv);
  $('#financePdf').addEventListener('click', function () {
    var a = document.createElement('a');
    a.href = U.API + '?r=finance/pdf&month=' + encodeURIComponent(state.month);
    document.body.appendChild(a); a.click(); a.remove();
    U.toast(U.monthLabel(state.month) + ' finans raporu indiriliyor…');
  });
  $('#q').addEventListener('input', U.debounce(function () { state.q = this.value.trim(); state.page = 1; loadRows(); }, 260));
  $('#tabs').addEventListener('click', function (ev) {
    var t = ev.target.closest('[data-type]'); if (!t) return;
    document.querySelectorAll('#tabs .tab').forEach(function (b) { b.classList.toggle('on', b === t); });
    state.type = t.dataset.type; state.page = 1; loadRows();
  });
  $('#addFixed').addEventListener('click', function () { fixedForm(); });
  $('#applyFixed').addEventListener('click', function () {
    var btn = this;
    U.confirm('Sabit giderler işlensin mi?', U.monthLabel(state.month) + ' için henüz işlenmemiş <b>' + fixedPending + '</b> sabit gider, ödeme günlerine göre gider olarak kasaya kaydedilecek.', 'Evet, işle').then(function (ok) {
      if (!ok) return;
      U.busy(btn, true);
      U.api('fixed/apply', null, { month: state.month }).then(function (r) { U.busy(btn, false); U.toast(r.added + ' sabit gider işlendi.'); loadAll(); })
        .catch(function (x) { U.busy(btn, false); U.toast(x.message, 'err'); });
    });
  });
  document.addEventListener('click', function (ev) {
    var b;
    if ((b = ev.target.closest('[data-add]'))) openTx(b.dataset.add);
    if (ev.target.closest('[data-tx-close]')) card.hidden = true;
    if (ev.target.closest('[data-tx-reset]')) openTx(f.tx_type.value);
    if ((b = ev.target.closest('[data-page]')) && !b.disabled) { state.page = parseInt(b.dataset.page, 10); loadRows(); }
    if ((b = ev.target.closest('[data-edit]'))) { var x = rowsCache[b.dataset.edit]; openTx(x.tx_type, x); }
    if ((b = ev.target.closest('[data-fedit]'))) fixedForm(fixedCache[b.dataset.fedit]);
    if ((b = ev.target.closest('[data-del]'))) {
      var r = rowsCache[b.dataset.del];
      U.confirm('Kayıt silinsin mi?', '<b>' + e(r.title) + '</b> (' + U.money(r.amount, true) + ') kasa defterinden kalıcı olarak silinecek.', 'Evet, sil', true).then(function (ok) {
        if (ok) U.api('transaction/delete', null, { id: r.id }).then(function () { U.toast('Kayıt silindi.'); loadAll(); }).catch(function (x) { U.toast(x.message, 'err'); });
      });
    }
  });

  loadAll();
  var add = qs.get('add');
  if (add === 'gelir' || add === 'gider') { setTimeout(function () { openTx(add); }, 250); history.replaceState(null, '', location.pathname); }
})();
