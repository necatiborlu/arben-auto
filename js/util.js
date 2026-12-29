/* ARBEN AUTO — ortak yardımcılar (portal + yönetim paneli) */
(function (w) {
  'use strict';
  var U = {};
  var MONTHS = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
  var MONTHS_S = ['Oca', 'Şub', 'Mar', 'Nis', 'May', 'Haz', 'Tem', 'Ağu', 'Eyl', 'Eki', 'Kas', 'Ara'];
  U.MONTHS = MONTHS;

  U.API = w.ARBEN_API || 'api/index.php';
  U.csrf = '';

  /** API çağrısı. GET: U.api('services', {q:'x'}) — POST: U.api('service/save', null, {body}) */
  U.api = function (route, params, body) {
    var url = U.API + '?r=' + encodeURIComponent(route);
    if (params) Object.keys(params).forEach(function (k) {
      if (params[k] !== undefined && params[k] !== null && params[k] !== '') url += '&' + encodeURIComponent(k) + '=' + encodeURIComponent(params[k]);
    });
    var opt = { credentials: 'same-origin', headers: { 'Accept': 'application/json' } };
    if (body !== undefined) {
      opt.method = 'POST';
      opt.headers['Content-Type'] = 'application/json';
      if (U.csrf) opt.headers['X-CSRF-Token'] = U.csrf;
      opt.body = JSON.stringify(body || {});
    }
    return fetch(url, opt).then(function (r) {
      return r.json().catch(function () { return { ok: false, error: 'Sunucudan geçersiz yanıt alındı.' }; }).then(function (j) {
        if (r.status === 401 && w.ARBEN_ADMIN && !w.ARBEN_LOGOUT) { w.location.href = 'login.php?expired=1'; }
        if (!j.ok) { var e = new Error(j.error || 'İşlem başarısız.'); e.status = r.status; throw e; }
        return j;
      });
    }, function () { throw new Error('Bağlantı hatası. İnternet bağlantınızı kontrol edin.'); });
  };

  U.esc = function (s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  };

  var nf0 = new Intl.NumberFormat('tr-TR', { maximumFractionDigits: 0 });
  var nf2 = new Intl.NumberFormat('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  U.num = function (n) { return nf0.format(Math.round(Number(n) || 0)); };
  U.qty = function (n) { n = Number(n) || 0; return n % 1 === 0 ? nf0.format(n) : nf2.format(n); };
  U.km = function (n) { return nf0.format(Number(n) || 0) + ' km'; };
  /** ₺14.250 */
  U.money = function (n, dec) {
    n = Number(n) || 0;
    var s = (dec ? nf2 : nf0).format(Math.abs(dec ? n : Math.round(n)));
    return (n < 0 ? '−' : '') + '₺' + s;
  };
  /** Büyük ekran tutarı: ₺184.650<small>,00</small> */
  U.moneyBig = function (n) {
    n = Number(n) || 0;
    var parts = nf2.format(Math.abs(n)).split(',');
    return (n < 0 ? '−' : '') + '₺' + parts[0] + '<small>,' + parts[1] + '</small>';
  };
  U.shortMoney = function (n) {
    n = Number(n) || 0;
    if (Math.abs(n) >= 1e6) return '₺' + (n / 1e6).toLocaleString('tr-TR', { maximumFractionDigits: 1 }) + 'M';
    if (Math.abs(n) >= 1e3) return '₺' + Math.round(n / 1e3) + 'B';
    return '₺' + Math.round(n);
  };
  /** "2024-01-18" → "18 Ocak 2024" */
  U.date = function (d, short) {
    if (!d) return '—';
    var p = String(d).slice(0, 10).split('-');
    if (p.length < 3) return d;
    return parseInt(p[2], 10) + ' ' + (short ? MONTHS_S : MONTHS)[parseInt(p[1], 10) - 1] + ' ' + p[0];
  };
  U.dateDots = function (d) { if (!d) return ''; var p = String(d).slice(0, 10).split('-'); return p[2] + '.' + p[1] + '.' + p[0]; };
  U.today = function () { var d = new Date(); return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); };
  U.thisMonth = function () { return U.today().slice(0, 7); };
  U.monthLabel = function (ym) { var p = ym.split('-'); return MONTHS[parseInt(p[1], 10) - 1] + ' ' + p[0]; };
  U.relDay = function (d) {
    if (!d) return '';
    var t = new Date(U.today() + 'T00:00:00'), x = new Date(String(d).slice(0, 10) + 'T00:00:00');
    var diff = Math.round((t - x) / 86400000);
    if (diff === 0) return 'Bugün';
    if (diff === 1) return 'Dün';
    if (diff > 1 && diff < 7) return diff + ' gün önce';
    return U.date(d, true);
  };

  /** "34arb1984" → "34 ARB 1984" */
  U.plateFormat = function (v) {
    var tr = { 'i': 'I', 'ı': 'I', 'İ': 'I', 'ş': 'S', 'Ş': 'S', 'ğ': 'G', 'Ğ': 'G', 'ü': 'U', 'Ü': 'U', 'ö': 'O', 'Ö': 'O', 'ç': 'C', 'Ç': 'C' };
    var s = String(v || '').replace(/[iıİşŞğĞüÜöÖçÇ]/g, function (c) { return tr[c]; }).toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 9);
    var m = s.match(/^(\d{1,2})([A-Z]{0,3})(\d{0,5})$/);
    if (!m) return s;
    return [m[1], m[2], m[3]].filter(Boolean).join(' ');
  };
  U.plateHtml = function (p, lg) { return '<span class="plate' + (lg ? ' plate-lg' : '') + '"><span>' + U.esc(p) + '</span></span>'; };

  U.debounce = function (fn, ms) { var t; return function () { var a = arguments, c = this; clearTimeout(t); t = setTimeout(function () { fn.apply(c, a); }, ms || 300); }; };

  U.toast = function (msg, type) {
    var box = document.querySelector('.toasts');
    if (!box) { box = document.createElement('div'); box.className = 'toasts'; box.setAttribute('role', 'status'); document.body.appendChild(box); }
    var t = document.createElement('div');
    t.className = 'toast ' + (type || 'ok');
    t.innerHTML = w.ico(type === 'err' ? 'alert' : 'check-circle') + '<span>' + U.esc(msg) + '</span>';
    box.appendChild(t);
    setTimeout(function () { t.style.transition = 'opacity .3s'; t.style.opacity = '0'; setTimeout(function () { t.remove(); }, 300); }, 3200);
  };

  /** Modal aç. opts: {title, subtitle, icon, size, body(html), foot(html), onOpen(el), onClose} */
  U.modal = function (opts) {
    var bd = document.createElement('div');
    bd.className = 'modal-backdrop';
    bd.innerHTML = '<div class="modal ' + (opts.size ? 'modal-' + opts.size : '') + '" role="dialog" aria-modal="true" aria-label="' + U.esc(opts.title) + '">' +
      '<div class="modal-head">' + (opts.icon ? '<div class="ic-box ' + (opts.iconClass || '') + '">' + w.ico(opts.icon) + '</div>' : '') +
      '<div><h3>' + U.esc(opts.title) + '</h3>' + (opts.subtitle ? '<p>' + opts.subtitle + '</p>' : '') + '</div>' +
      '<button type="button" class="btn btn-ghost btn-icon close" data-close aria-label="Kapat">' + w.ico('x') + '</button></div>' +
      '<div class="modal-body">' + (opts.body || '') + '</div>' + (opts.foot ? '<div class="modal-foot">' + opts.foot + '</div>' : '') + '</div>';
    document.body.appendChild(bd);
    document.body.style.overflow = 'hidden';
    var m = bd.firstChild;
    function close() { bd.remove(); if (!document.querySelector('.modal-backdrop')) document.body.style.overflow = ''; document.removeEventListener('keydown', onKey); if (opts.onClose) opts.onClose(); }
    function onKey(e) { if (e.key === 'Escape' && bd === document.querySelector('.modal-backdrop:last-of-type')) close(); }
    document.addEventListener('keydown', onKey);
    bd.addEventListener('mousedown', function (e) { if (e.target === bd) bd._down = true; });
    bd.addEventListener('mouseup', function (e) { if (e.target === bd && bd._down) close(); bd._down = false; });
    m.addEventListener('click', function (e) { if (e.target.closest('[data-close]')) close(); });
    m.close = close;
    if (opts.onOpen) opts.onOpen(m);
    var f = m.querySelector('[autofocus], .modal-body input:not([type=hidden]):not([readonly]), .modal-body select');
    if (f) setTimeout(function () { f.focus(); }, 40);
    return m;
  };

  U.confirm = function (title, text, okText, danger) {
    return new Promise(function (resolve) {
      var done = false;
      var m = U.modal({
        title: title, size: 'sm', icon: danger ? 'alert' : 'help', iconClass: danger ? 'red' : '',
        body: '<p style="color:var(--muted)">' + text + '</p>',
        foot: '<button class="btn btn-outline" data-close>Vazgeç</button><button class="btn ' + (danger ? 'btn-red' : 'btn-primary') + '" data-ok>' + U.esc(okText || 'Onayla') + '</button>',
        onClose: function () { if (!done) resolve(false); }
      });
      m.querySelector('[data-ok]').addEventListener('click', function () { done = true; m.close(); resolve(true); });
      setTimeout(function () { m.querySelector('[data-ok]').focus(); }, 50);
    });
  };

  /** Form verisini nesneye çevir */
  U.formData = function (form) {
    var o = {};
    Array.prototype.forEach.call(form.elements, function (el) {
      if (!el.name || el.disabled) return;
      if (el.type === 'checkbox') o[el.name] = el.checked;
      else if (el.type === 'radio') { if (el.checked) o[el.name] = el.value; }
      else o[el.name] = el.value;
    });
    return o;
  };

  /** Buton yükleniyor durumu */
  U.busy = function (btn, on) {
    if (!btn) return;
    if (on) { btn._html = btn.innerHTML; btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>' + (btn.dataset.busy || 'Kaydediliyor…'); }
    else { btn.disabled = false; if (btn._html) btn.innerHTML = btn._html; }
  };

  /** Sayfalama HTML'i */
  U.pager = function (pg, label) {
    if (!pg) return '';
    var from = pg.total ? pg.offset + 1 : 0, to = Math.min(pg.offset + pg.per, pg.total);
    var h = '<div class="pager"><span class="muted">Toplam <b>' + U.num(pg.total) + '</b> ' + (label || 'kayıttan') + ' ' + from + '–' + to + ' arası gösteriliyor</span><div class="pager-btns">';
    h += '<button class="btn btn-outline btn-sm" data-page="' + (pg.page - 1) + '"' + (pg.page <= 1 ? ' disabled' : '') + '>' + w.ico('chev-left', 'ico-sm') + 'Önceki</button>';
    var pages = [], p;
    for (p = 1; p <= pg.pages; p++) if (p === 1 || p === pg.pages || Math.abs(p - pg.page) <= 1) pages.push(p);
    var last = 0;
    pages.forEach(function (p) {
      if (p - last > 1) h += '<span class="pager-gap">…</span>';
      h += '<button class="btn btn-sm ' + (p === pg.page ? 'btn-primary' : 'btn-outline') + '" data-page="' + p + '">' + p + '</button>';
      last = p;
    });
    h += '<button class="btn btn-outline btn-sm" data-page="' + (pg.page + 1) + '"' + (pg.page >= pg.pages ? ' disabled' : '') + '>Sonraki' + w.ico('chev-right', 'ico-sm') + '</button>';
    return h + '</div></div>';
  };

  w.U = U;
})(window);
