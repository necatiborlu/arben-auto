/* ARBEN AUTO — Dashboard */
(function () {
  'use strict';
  var $ = function (s) { return document.querySelector(s); };
  var e = U.esc;

  function load() {
    U.api('dashboard').then(render).catch(function (x) { U.toast(x.message, 'err'); });
  }
  AA.refresh = load;

  function change(v, invert) {
    if (v === null || v === undefined) return '<span>Önceki ay verisi yok</span>';
    var up = v >= 0;
    return '<span class="' + ((invert ? !up : up) ? 'up' : 'down') + '">' + ico(up ? 'trend-up' : 'trend-down', 'ico-sm') + (up ? '+' : '') + String(v).replace('.', ',') + '%</span>';
  }

  function render(d) {
    $('#monthLabel').textContent = d.month_label;
    var f = d.finance, p = d.products, c = d.customers, s = d.services;

    $('#kpis').innerHTML =
      // 1) Stok
      '<div class="card kpi"><div class="kpi-top"><div class="kpi-label">Toplam Stoktaki Ürün</div><div class="ic-box">' + ico('box') + '</div></div>' +
      '<div class="kpi-value">' + U.qty(p.units) + '<small>adet · ' + p.kinds + ' çeşit</small></div>' +
      '<div class="kpi-foot">' + (p.low > 0 ? '<span class="pill-warn">' + ico('alert', 'ico-sm') + 'Kritik stok: ' + p.low + ' ürün</span><a href="urunler.php?filter=low">Tedarik et' + ico('arrow-right', 'ico-sm') + '</a>' : '<span class="pill-ok">' + ico('check-circle', 'ico-sm') + 'Tüm stoklar yeterli</span>') + '</div></div>' +
      // 2) Net kâr
      '<div class="card kpi blue"><div class="kpi-top"><div class="kpi-label">Bu Ay Net Kâr / Zarar</div><div class="ic-box blue">' + ico(f.net >= 0 ? 'trend-up' : 'trend-down') + '</div></div>' +
      '<div class="kpi-value" style="color:' + (f.net < 0 ? 'var(--red)' : 'var(--ink)') + '">' + U.money(f.net) + '</div>' +
      '<div class="kpi-foot" style="flex-direction:column;align-items:stretch;gap:6px"><div style="display:flex;justify-content:space-between">' + change(f.change) + '<span>Geçen ay: <b>' + U.money(f.prev_net) + '</b></span></div>' +
      '<div style="display:flex;justify-content:space-between"><span>Gelir: <b style="color:var(--green)">' + U.money(f.gelir) + '</b></span><span>Gider: <b style="color:var(--red)">' + U.money(f.gider) + '</b></span></div></div></div>' +
      // 3) Müşteri
      '<div class="card kpi green"><div class="kpi-top"><div class="kpi-label">Toplam Müşteri</div><div class="ic-box green">' + ico('users') + '</div></div>' +
      '<div class="kpi-value">' + U.num(c.total) + '<small>müşteri</small></div>' +
      '<div class="kpi-foot"><span class="pill-ok">' + ico('plus-circle', 'ico-sm') + 'Bu ay +' + c.new_month + ' yeni</span><span><b>' + U.num(c.vehicles) + '</b> kayıtlı araç</span></div></div>' +
      // 4) Atölye
      '<div class="card kpi dark"><div class="kpi-top"><div class="kpi-label">Atölyedeki Araçlar</div><div class="ic-box dark">' + ico('wrench') + '</div></div>' +
      '<div class="kpi-value">' + s.active + '<small>araç işlemde</small></div>' +
      '<div class="kpi-foot"><span class="pill-amber">' + ico('calendar', 'ico-sm') + 'Bu ay ' + s.month + ' servis</span><a href="araclar.php">Kayıtlar' + ico('arrow-right', 'ico-sm') + '</a></div></div>';

    chart(d.trend);
    var cur = d.trend[d.trend.length - 1], prev = d.trend[d.trend.length - 2] || { kar: 0 };
    $('#chartSum').innerHTML = '<div><small>Toplam Ciro (6 Ay)</small><b>' + U.money(d.trend_total) + '</b></div>' +
      '<div><small>Ortalama Kâr Marjı</small><b class="brand">%' + String(d.trend_margin).replace('.', ',') + '</b></div>' +
      '<div><small>Bu Ay / Geçen Ay Kâr</small><b>' + U.shortMoney(cur.kar) + ' / ' + U.shortMoney(prev.kar) + '</b></div>';

    // Aktif işler
    $('#activeCount').textContent = s.active + ' araç';
    $('#activeList').innerHTML = d.active_list.length ? d.active_list.map(function (j) {
      return '<div class="job" data-id="' + j.id + '">' + U.plateHtml(j.plate_display) + '<div class="job-main"><b>' + e([j.brand, j.model].filter(Boolean).join(' ')) + '</b><small>' + e(j.title) + (j.technician ? ' · ' + e(j.technician) : '') + '</small></div>' + AA.statusBadge(j.status, j.status_label) + '</div>';
    }).join('') : '<div class="empty">' + ico('check-circle') + '<strong>Atölye boş</strong>Şu an işlemde araç yok.</div>';
    var parts = [];
    Object.keys(s.by_status).forEach(function (k) { parts.push(s.by_status[k] + ' ' + (AA.STATUS[k] || k).toLocaleLowerCase('tr')); });
    $('#statusSummary').textContent = parts.join(' · ') || 'Bekleyen iş yok';

    // Son kayıtlar
    $('#recent').innerHTML = d.recent.length ? d.recent.map(function (r) {
      return '<tr data-id="' + r.id + '" style="cursor:pointer" title="Düzenlemek için tıklayın"><td>' + U.plateHtml(r.plate_display) + '</td><td><span class="strong">' + e(r.customer || '—') + '</span><span class="sub">' + e([r.brand, r.model, r.model_year ? '(' + r.model_year + ')' : ''].filter(Boolean).join(' ')) + '</span></td>' +
        '<td>' + e(r.title) + '<span class="sub">' + U.relDay(r.service_date) + (r.technician ? ' · ' + e(r.technician) : '') + ' · ' + U.km(r.km) + '</span></td><td class="num strong">' + U.money(r.total_amount) + '</td>' +
        '<td>' + AA.statusBadge(r.status, r.status_label) + '</td></tr>';
    }).join('') : '<tr><td colspan="5"><div class="empty">' + ico('file') + '<strong>Henüz servis kaydı yok</strong>“Yeni Servis Girişi” ile ilk kaydı oluşturun.</div></td></tr>';

    // Kritik stok
    $('#lowList').innerHTML = p.low_list.length ? p.low_list.map(function (x) {
      var pct = x.min_stock > 0 ? Math.max(4, Math.min(100, 100 * x.stock / x.min_stock)) : 0;
      return '<div class="low-row"><div class="nm">' + e(x.name) + '<small>Kalan ' + U.qty(x.stock) + ' / min. ' + U.qty(x.min_stock) + ' ' + e(x.unit) + '</small><div class="minibar"><i class="' + (x.stock > 0 ? 'amber' : '') + '" style="width:' + pct + '%"></i></div></div>' +
        '<span class="badge ' + (x.stock <= 0 ? 'badge-red' : 'badge-amber') + '">' + (x.stock <= 0 ? 'Tükendi' : 'Az kaldı') + '</span></div>';
    }).join('') : '<div class="empty">' + ico('check-circle') + '<strong>Kritik stok yok</strong>Tüm ürünler minimum seviyenin üstünde.</div>';
    $('#stockValue').innerHTML = 'Stok değeri: <b style="color:var(--ink)">' + U.money(p.value) + '</b>';
  }

  document.addEventListener('click', function (ev) {
    var j = ev.target.closest('.job[data-id], #recent tr[data-id]');
    if (j) AA.serviceForm(parseInt(j.dataset.id, 10));
  });

  // ---- Grafik (saf SVG) ----
  function chart(t) {
    var W = 640, H = 270, pl = 54, pr = 10, pt = 14, pb = 34;
    var max = Math.max.apply(null, t.map(function (x) { return Math.max(x.gelir, x.gider, x.kar); }).concat([1]));
    var min = Math.min.apply(null, t.map(function (x) { return x.kar; }).concat([0]));
    var step = niceStep((max - min) / 4);
    max = Math.ceil(max / step) * step; min = Math.floor(min / step) * step;
    var y = function (v) { return pt + (H - pt - pb) * (1 - (v - min) / (max - min || 1)); };
    var gw = (W - pl - pr) / t.length, bw = Math.min(26, gw * .28);
    var s = '<svg viewBox="0 0 ' + W + ' ' + H + '" role="img" aria-label="Son 6 ay gelir gider grafiği">';
    for (var v = min; v <= max + 1; v += step) {
      s += '<line x1="' + pl + '" x2="' + (W - pr) + '" y1="' + y(v) + '" y2="' + y(v) + '" stroke="' + (v === 0 ? '#cfd4dc' : '#eef0f3') + '" />' +
        '<text x="' + (pl - 10) + '" y="' + (y(v) + 4) + '" text-anchor="end" font-size="11" fill="#98a2b3" font-weight="600">' + U.shortMoney(v) + '</text>';
    }
    var pts = [];
    t.forEach(function (m, i) {
      var cx = pl + gw * i + gw / 2, last = i === t.length - 1;
      s += '<rect x="' + (cx - bw - 2) + '" y="' + y(m.gelir) + '" width="' + bw + '" height="' + Math.max(0, y(0) - y(m.gelir)) + '" rx="4" fill="#8a4b08"/>' +
        '<rect x="' + (cx + 2) + '" y="' + y(m.gider) + '" width="' + bw + '" height="' + Math.max(0, y(0) - y(m.gider)) + '" rx="4" fill="#c7d2fe"/>' +
        '<text x="' + cx + '" y="' + (H - 10) + '" text-anchor="middle" font-size="12" font-weight="' + (last ? 800 : 600) + '" fill="' + (last ? '#8a4b08' : '#667085') + '">' + m.label + (last ? ' (Bu Ay)' : '') + '</text>' +
        '<rect class="hit" data-i="' + i + '" x="' + (pl + gw * i) + '" y="' + pt + '" width="' + gw + '" height="' + (H - pt - pb) + '" fill="transparent"/>';
      pts.push([cx, y(m.kar)]);
    });
    s += '<polyline points="' + pts.map(function (p) { return p.join(','); }).join(' ') + '" fill="none" stroke="#1d4ed8" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" pointer-events="none"/>';
    pts.forEach(function (p) { s += '<circle cx="' + p[0] + '" cy="' + p[1] + '" r="4.5" fill="#fff" stroke="#1d4ed8" stroke-width="2.5" pointer-events="none"/>'; });
    s += '</svg><div class="tip"></div>';
    var box = $('#chart');
    box.innerHTML = s;
    var tip = box.querySelector('.tip'), svg = box.querySelector('svg');
    svg.addEventListener('mousemove', function (ev) {
      var h = ev.target.closest('.hit');
      if (!h) { tip.style.opacity = 0; return; }
      var m = t[+h.dataset.i], r = svg.getBoundingClientRect(), br = box.getBoundingClientRect();
      tip.innerHTML = '<b>' + U.monthLabel(m.month) + '</b><br>Gelir: ' + U.money(m.gelir) + '<br>Gider: ' + U.money(m.gider) + '<br>Net Kâr: <b>' + U.money(m.kar) + '</b>';
      tip.style.left = (r.left - br.left + (pl + gw * h.dataset.i + gw / 2) * r.width / W) + 'px';
      tip.style.top = (r.top - br.top + y(Math.max(m.gelir, m.gider)) * r.height / H - 8) + 'px';
      tip.style.opacity = 1;
    });
    svg.addEventListener('mouseleave', function () { tip.style.opacity = 0; });
  }
  function niceStep(raw) {
    var p = Math.pow(10, Math.floor(Math.log10(raw || 1))), n = raw / p;
    return (n <= 1 ? 1 : n <= 2 ? 2 : n <= 5 ? 5 : 10) * p;
  }

  load();
})();
