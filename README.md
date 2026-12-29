# ARBEN AUTO — Servis Yönetim Sistemi

PHP 8 + SQLite/MySQL + HTML/CSS/JavaScript. Derleme (build), npm veya Node.js gerekmez.
Dosyaları FTP ile atınca çalışır.

## Bölümler
| Adres | Kim kullanır | Ne yapar |
|---|---|---|
| `/` (index.html) | Müşteri | Plakasını yazar, hangi tarihte neyin değiştiğini, güncel km'yi ve sıradaki bakımı görür |
| `/admin/` | Atölye sahibi | Dashboard, Araçlar & Müşteriler, Ürünler & Stok, Finans & Kasa, Ayarlar |
| `/api/index.php?r=health` | Kontrol | Sistemin çalıştığını gösterir |

## Kurulum (cPanel + FTP)
1. Bu klasörün **içindekileri** alan adınızın kendi klasörüne atın (eklenen alan adlarında `public_html` DEĞİL, örn. `/arbenauto.com/`).
2. `data/` ve `uploads/` klasörlerinin yazılabilir olduğundan emin olun (genelde 755 yeterli).
3. Tarayıcıda `https://alanadiniz.com/api/index.php?r=health` açın → `"ok":true` görmelisiniz.
4. `https://alanadiniz.com/admin/` adresinden giriş yapın:
   - Kullanıcı: **admin**
   - Şifre: `config.php` içindeki `admin_pass`
   - Girişten sonra **Ayarlar → Giriş Bilgileri**'nden şifreyi mutlaka değiştirin.
5. Ayarlar'dan atölye adı, telefon, adres ve e-postayı düzenleyin (müşteri ekranında görünür).

### Örnek veriler
İlk açılışta tasarımı görebilmeniz için örnek araç, ürün ve gelir/gider kayıtları eklenir.
Gerçek kullanıma geçerken **Ayarlar → Tüm Kayıtları Temizle** ile silin.
Hiç örnek veri istemiyorsanız ilk yüklemeden önce `config.php` içinde `'seed_demo' => false` yapın.

### MySQL kullanmak isterseniz
1. cPanel → **MySQL Databases**: veritabanı + kullanıcı oluşturun, kullanıcıyı **ALL PRIVILEGES** ile ekleyin.
2. `config.php` içinde `'db_driver' => 'mysql'` yapın ve `mysql_db`, `mysql_user`, `mysql_pass` alanlarını doldurun.
3. Siteyi açın; tablolar otomatik oluşturulur.

## Güvenlik
- `config.php`, `inc/`, `data/` klasörleri `.htaccess` ile web'e kapalıdır.
- Şifreler `password_hash` ile saklanır, tüm sorgular hazır ifadelerle (prepared statements) yapılır.
- Yönetim işlemleri oturum + CSRF anahtarı ister; hatalı girişler IP bazında sınırlanır.
- Müşteri ekranında ad, şasi no maskelenir; fiyat bilgisi gösterilmez.

## Klasör yapısı
```
index.html          Müşteri plaka sorgu ekranı
admin/              Yönetim paneli sayfaları (PHP)
api/index.php       Tüm API istekleri (tek giriş noktası)
inc/                Veritabanı, oturum, yardımcı fonksiyonlar (web'e kapalı)
css/ js/ images/    Arayüz dosyaları
data/               SQLite veritabanı (web'e kapalı, otomatik oluşur)
uploads/            Yüklenen dosyalar
config.php          Ayarlar (web'e kapalı)
```
