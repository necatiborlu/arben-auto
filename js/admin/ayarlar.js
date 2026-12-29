/* ARBEN AUTO — Ayarlar */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var shop = $('#shopForm'), pass = $('#passForm');

  U.api('settings').then(function (r) {
    Object.keys(r.settings).forEach(function (k) { if (shop[k]) shop[k].value = r.settings[k]; });
    $('#sysInfo').innerHTML =
      '<div style="display:flex;justify-content:space-between"><span class="muted">Veritabanı</span><b>' + (r.db === 'mysql' ? 'MySQL' : 'SQLite (data/arben.sqlite)') + '</b></div>' +
      '<div style="display:flex;justify-content:space-between"><span class="muted">Durum</span><span class="badge badge-green"><i class="dot"></i>Çalışıyor</span></div>' +
      '<div style="display:flex;justify-content:space-between"><span class="muted">Sağlık kontrolü</span><a href="../api/index.php?r=health" target="_blank" rel="noopener" style="color:var(--brand);font-weight:700">/api/health</a></div>';
  }).catch(function (x) { U.toast(x.message, 'err'); });

  shop.addEventListener('submit', function (e) {
    e.preventDefault();
    var btn = shop.querySelector('[type=submit]');
    U.busy(btn, true);
    U.api('settings/save', null, U.formData(shop)).then(function () { U.busy(btn, false); U.toast('Atölye bilgileri kaydedildi.'); })
      .catch(function (x) { U.busy(btn, false); U.toast(x.message, 'err'); });
  });

  pass.addEventListener('submit', function (e) {
    e.preventDefault();
    var d = U.formData(pass), btn = pass.querySelector('[type=submit]');
    if (!d.current) return U.toast('Mevcut şifrenizi girin.', 'err');
    if (d.new.length < 8) return U.toast('Yeni şifre en az 8 karakter olmalı.', 'err');
    if (d.new !== d.new2) return U.toast('Yeni şifreler birbiriyle aynı değil.', 'err');
    U.busy(btn, true);
    U.api('settings/password', null, d).then(function () { U.busy(btn, false); pass.current.value = pass.new.value = pass.new2.value = ''; U.toast('Giriş bilgileri güncellendi.'); })
      .catch(function (x) { U.busy(btn, false); U.toast(x.message, 'err'); });
  });

  $('#resetBtn').addEventListener('click', function () {
    var m = U.modal({
      title: 'Tüm kayıtlar silinsin mi?', subtitle: 'Bu işlem geri alınamaz.', icon: 'alert', iconClass: 'red', size: 'sm',
      body: '<div class="grid"><p class="muted" style="font-size:13px">Onaylamak için şifrenizi girin.</p><div class="field"><label>Şifre</label><input class="input" type="password" id="rPass" autocomplete="current-password"></div></div>',
      foot: '<button class="btn btn-outline" data-close>Vazgeç</button><button class="btn btn-red" id="rOk">' + ico('trash', 'ico-sm') + 'Kalıcı olarak sil</button>'
    });
    $('#rOk', m).addEventListener('click', function () {
      var btn = this;
      U.busy(btn, true);
      U.api('settings/reset', null, { password: $('#rPass', m).value }).then(function () { m.close(); U.toast('Tüm kayıtlar temizlendi.'); setTimeout(function () { location.href = 'dashboard.php'; }, 900); })
        .catch(function (x) { U.busy(btn, false); U.toast(x.message, 'err'); });
    });
  });
})();
