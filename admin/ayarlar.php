<?php
define('ARBEN', true);
require __DIR__ . '/_layout.php';
$user = admin_guard();
admin_head('ayarlar', 'Ayarlar', $user);
?>
<div class="page-head">
  <div>
    <div class="crumbs">Yönetim <svg class="ico"><use href="#i-chev-right"></use></svg><b>Ayarlar</b></div>
    <h1>Ayarlar</h1>
    <p>Atölye bilgileri (müşteri portalında görünür), giriş bilgileri ve veri yönetimi.</p>
  </div>
</div>

<div class="settings-grid">
  <section class="card">
    <div class="card-head"><div style="display:flex;gap:12px;align-items:center"><div class="ic-box"><svg class="ico"><use href="#i-garage"></use></svg></div><div><h3>Atölye Bilgileri</h3><p>Müşteri plaka sorgu ekranının üst ve alt kısmında görünür.</p></div></div></div>
    <form id="shopForm" class="card-pad" novalidate>
      <div class="grid g2">
        <div class="field"><label>Atölye Adı</label><input class="input" name="shop_name"></div>
        <div class="field"><label>Kısa Slogan</label><input class="input" name="shop_tagline"></div>
        <div class="field"><label>Telefon</label><input class="input" name="phone" inputmode="tel"></div>
        <div class="field"><label>WhatsApp (isteğe bağlı)</label><input class="input" name="whatsapp" inputmode="tel" placeholder="05xx xxx xx xx"></div>
        <div class="field span-all"><label>E-posta</label><input class="input" name="email" type="email"></div>
        <div class="field span-all"><label>Adres</label><input class="input" name="address"></div>
        <div class="field span-all"><label>Çalışma Saatleri (boş bırakılırsa gösterilmez)</label><input class="input" name="work_hours" placeholder="Örn. Pzt–Cmt 08:30 – 19:00 · Pazar kapalı"></div>
        <div class="field"><label>Varsayılan Bakım Aralığı (km)</label><input class="input mono" name="service_interval_km" inputmode="numeric"></div>
        <div class="field"></div>
        <div class="section-title span-all"><svg class="ico ico-sm"><use href="#i-pin"></use></svg>Harita Konumu</div>
        <div class="field"><label>Enlem (latitude)</label><input class="input mono" name="map_lat" inputmode="decimal" placeholder="37.939708"></div>
        <div class="field"><label>Boylam (longitude)</label><input class="input mono" name="map_lng" inputmode="decimal" placeholder="32.516534"></div>
        <div class="field span-all"><label>Harita Bağlantısı (Yandex / Google)</label><input class="input" name="map_link" placeholder="https://yandex.com.tr/maps/..."><span class="hint">Konumu değiştirmek için haritada işletmeye sağ tıklayıp koordinatları kopyalayın. Enlem/boylam boş bırakılırsa harita gizlenir.</span></div>
      </div>
      <div style="display:flex;justify-content:flex-end;margin-top:18px"><button class="btn btn-primary" type="submit"><svg class="ico ico-sm"><use href="#i-check"></use></svg>Bilgileri Kaydet</button></div>
    </form>
  </section>

  <div class="grid" style="gap:18px">
    <section class="card">
      <div class="card-head"><div style="display:flex;gap:12px;align-items:center"><div class="ic-box blue"><svg class="ico"><use href="#i-lock"></use></svg></div><div><h3>Giriş Bilgileri</h3><p>Kullanıcı adı ve şifrenizi değiştirin.</p></div></div></div>
      <form id="passForm" class="card-pad" novalidate autocomplete="off">
        <div class="grid">
          <div class="field"><label>Kullanıcı Adı</label><input class="input" name="username" value="<?= h($user['username']) ?>" autocomplete="username"></div>
          <div class="field"><label>Mevcut Şifre</label><input class="input" name="current" type="password" autocomplete="current-password"></div>
          <div class="grid g2">
            <div class="field"><label>Yeni Şifre</label><input class="input" name="new" type="password" autocomplete="new-password" placeholder="En az 8 karakter"></div>
            <div class="field"><label>Yeni Şifre (tekrar)</label><input class="input" name="new2" type="password" autocomplete="new-password"></div>
          </div>
        </div>
        <div style="display:flex;justify-content:flex-end;margin-top:18px"><button class="btn btn-dark" type="submit"><svg class="ico ico-sm"><use href="#i-lock"></use></svg>Şifreyi Güncelle</button></div>
      </form>
    </section>

    <section class="card">
      <div class="card-head"><div style="display:flex;gap:12px;align-items:center"><div class="ic-box green"><svg class="ico"><use href="#i-layers"></use></svg></div><div><h3>Sistem</h3><p>Sunucu ve veritabanı durumu</p></div></div></div>
      <div class="card-pad" id="sysInfo" style="font-size:13px;display:grid;gap:8px"></div>
    </section>

    <section class="card danger-zone">
      <div class="card-head"><div style="display:flex;gap:12px;align-items:center"><div class="ic-box red"><svg class="ico"><use href="#i-trash"></use></svg></div><div><h3>Tüm Kayıtları Temizle</h3><p>Canlıya geçerken örnek (demo) verileri silmek için.</p></div></div></div>
      <div class="card-pad">
        <p class="muted" style="font-size:13px;margin-bottom:14px">Araç, müşteri, servis, ürün, gelir/gider ve sabit gider kayıtlarının <b>tamamı</b> silinir. Giriş bilgileriniz ve atölye bilgileri korunur. Bu işlem geri alınamaz.</p>
        <button class="btn btn-soft-red" id="resetBtn"><svg class="ico ico-sm"><use href="#i-trash"></use></svg>Tüm kayıtları temizle</button>
      </div>
    </section>
  </div>
</div>
<?php admin_foot(['ayarlar']); ?>
