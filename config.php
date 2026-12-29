<?php
/**
 * ARBEN AUTO — Ayar dosyası
 * Bu dosya .htaccess ile web'den erişime KAPALIDIR.
 *
 * Veritabanı seçimi:
 *  - 'sqlite' : Hiçbir kurulum gerekmez. data/arben.sqlite dosyası ilk açılışta otomatik oluşur.
 *  - 'mysql'  : cPanel → MySQL Databases'ten veritabanı + kullanıcı oluşturup aşağıya yazın.
 *               Tablolar ilk açılışta otomatik oluşturulur.
 */
if (!defined('ARBEN')) { http_response_code(403); exit; }

return [
    'db_driver' => 'sqlite',            // 'sqlite' veya 'mysql'

    // SQLite
    'sqlite_path' => __DIR__ . '/data/arben.sqlite',

    // MySQL (db_driver = 'mysql' ise doldurun)
    'mysql_host' => 'localhost',
    'mysql_db'   => 'KULLANICI_arbenauto',
    'mysql_user' => 'KULLANICI_arben',
    'mysql_pass' => 'DB_SIFRESI',

    // İlk kurulumda oluşturulacak yönetici hesabı (giriş yaptıktan sonra Ayarlar'dan şifreyi değiştirin!)
    'admin_user' => 'admin',
    'admin_pass' => 'BURAYA_GUCLU_SIFRE_YAZIN',

    // İlk kurulumda örnek (demo) veriler eklensin mi?
    // Canlıya geçerken Ayarlar → "Tüm kayıtları temizle" ile silebilirsiniz.
    'seed_demo' => true,

    'timezone' => 'Europe/Istanbul',

    // Müşteri plaka sorgusu: aynı IP'den 10 dakikada en fazla kaç sorgu
    'lookup_limit' => 40,
];
