<?php
/**
 * Veritabanı bağlantısı + otomatik tablo kurulumu.
 * SQLite ve MySQL ile aynı şekilde çalışır (tarihler 'YYYY-MM-DD' metin olarak saklanır).
 */
if (!defined('ARBEN')) { http_response_code(403); exit; }

// Hata/uyarı mesajları sayfaya veya PDF'e yazılmaz, sunucu günlüğüne gider
@ini_set('display_errors', '0');
@ini_set('log_errors', '1');

function cfg(?string $key = null) {
    static $c = null;
    if ($c === null) {
        $c = require __DIR__ . '/../config.php';
        date_default_timezone_set($c['timezone'] ?? 'Europe/Istanbul');
    }
    return $key === null ? $c : ($c[$key] ?? null);
}

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $opts = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    if (cfg('db_driver') === 'mysql') {
        $dsn = 'mysql:host=' . cfg('mysql_host') . ';dbname=' . cfg('mysql_db') . ';charset=utf8mb4';
        $pdo = new PDO($dsn, cfg('mysql_user'), cfg('mysql_pass'), $opts);
        $pdo->exec("SET time_zone = '+03:00'");
    } else {
        $path = cfg('sqlite_path');
        $dir = dirname($path);
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        $pdo = new PDO('sqlite:' . $path, null, null, $opts);
        $pdo->exec('PRAGMA journal_mode = WAL');
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA busy_timeout = 5000');
    }
    db_install($pdo);
    return $pdo;
}

function is_mysql(): bool { return cfg('db_driver') === 'mysql'; }

function now(): string { return date('Y-m-d H:i:s'); }
function today(): string { return date('Y-m-d'); }

/** Tablolar yoksa oluşturur, ilk yöneticiyi ve (istenirse) demo verileri ekler. */
function db_install(PDO $pdo): void {
    try {
        $pdo->query('SELECT 1 FROM settings LIMIT 1');
        return; // kurulu
    } catch (Throwable $e) { /* kurulum gerekli */ }

    $my = is_mysql();
    $pk = $my ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $end = $my ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci' : '';

    $tables = [
        "CREATE TABLE users (
            id $pk,
            username VARCHAR(60) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            full_name VARCHAR(120) NOT NULL DEFAULT '',
            created_at VARCHAR(19) NOT NULL
        )$end",
        "CREATE TABLE settings (
            skey VARCHAR(60) NOT NULL PRIMARY KEY,
            svalue TEXT
        )$end",
        "CREATE TABLE customers (
            id $pk,
            name VARCHAR(150) NOT NULL,
            phone VARCHAR(30) NOT NULL DEFAULT '',
            note TEXT,
            created_at VARCHAR(19) NOT NULL
        )$end",
        "CREATE TABLE vehicles (
            id $pk,
            plate VARCHAR(16) NOT NULL UNIQUE,
            customer_id INT NULL,
            brand VARCHAR(60) NOT NULL DEFAULT '',
            model VARCHAR(120) NOT NULL DEFAULT '',
            model_year INT NULL,
            variant VARCHAR(120) NOT NULL DEFAULT '',
            vin VARCHAR(30) NOT NULL DEFAULT '',
            color VARCHAR(60) NOT NULL DEFAULT '',
            current_km INT NOT NULL DEFAULT 0,
            next_service_km INT NULL,
            next_service_date VARCHAR(10) NULL,
            created_at VARCHAR(19) NOT NULL,
            updated_at VARCHAR(19) NOT NULL
        )$end",
        "CREATE TABLE services (
            id $pk,
            vehicle_id INT NOT NULL,
            service_date VARCHAR(10) NOT NULL,
            km INT NOT NULL DEFAULT 0,
            service_type VARCHAR(60) NOT NULL DEFAULT '',
            title VARCHAR(200) NOT NULL,
            description TEXT,
            technician VARCHAR(100) NOT NULL DEFAULT '',
            status VARCHAR(30) NOT NULL DEFAULT 'islemde',
            total_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
            payment_method VARCHAR(60) NOT NULL DEFAULT '',
            next_service_km INT NULL,
            next_service_date VARCHAR(10) NULL,
            warranty VARCHAR(120) NOT NULL DEFAULT '',
            transaction_id INT NULL,
            created_at VARCHAR(19) NOT NULL
        )$end",
        "CREATE TABLE service_items (
            id $pk,
            service_id INT NOT NULL,
            name VARCHAR(200) NOT NULL,
            detail VARCHAR(200) NOT NULL DEFAULT '',
            product_id INT NULL,
            qty DECIMAL(10,2) NOT NULL DEFAULT 1
        )$end",
        "CREATE TABLE products (
            id $pk,
            name VARCHAR(200) NOT NULL,
            sku VARCHAR(60) NOT NULL DEFAULT '',
            category VARCHAR(80) NOT NULL DEFAULT '',
            brand VARCHAR(80) NOT NULL DEFAULT '',
            stock DECIMAL(10,2) NOT NULL DEFAULT 0,
            min_stock DECIMAL(10,2) NOT NULL DEFAULT 0,
            unit VARCHAR(20) NOT NULL DEFAULT 'Adet',
            buy_price DECIMAL(12,2) NOT NULL DEFAULT 0,
            sell_price DECIMAL(12,2) NOT NULL DEFAULT 0,
            shelf VARCHAR(40) NOT NULL DEFAULT '',
            created_at VARCHAR(19) NOT NULL,
            updated_at VARCHAR(19) NOT NULL
        )$end",
        "CREATE TABLE transactions (
            id $pk,
            tx_type VARCHAR(10) NOT NULL,
            title VARCHAR(200) NOT NULL,
            party VARCHAR(200) NOT NULL DEFAULT '',
            plate VARCHAR(16) NOT NULL DEFAULT '',
            amount DECIMAL(12,2) NOT NULL DEFAULT 0,
            vat_rate DECIMAL(5,2) NOT NULL DEFAULT 20,
            tx_date VARCHAR(10) NOT NULL,
            tx_time VARCHAR(5) NOT NULL DEFAULT '',
            payment_method VARCHAR(60) NOT NULL DEFAULT '',
            invoice_no VARCHAR(60) NOT NULL DEFAULT '',
            description TEXT,
            category VARCHAR(20) NOT NULL DEFAULT 'normal',
            fixed_expense_id INT NULL,
            period VARCHAR(7) NULL,
            service_id INT NULL,
            created_at VARCHAR(19) NOT NULL
        )$end",
        "CREATE TABLE fixed_expenses (
            id $pk,
            name VARCHAR(150) NOT NULL,
            description VARCHAR(255) NOT NULL DEFAULT '',
            amount DECIMAL(12,2) NOT NULL DEFAULT 0,
            day_of_month INT NOT NULL DEFAULT 1,
            active INT NOT NULL DEFAULT 1,
            created_at VARCHAR(19) NOT NULL
        )$end",
        "CREATE TABLE lookups (
            id $pk,
            ip VARCHAR(64) NOT NULL,
            created_at INT NOT NULL
        )$end",
        "CREATE INDEX idx_services_vehicle ON services (vehicle_id)",
        "CREATE INDEX idx_services_date ON services (service_date)",
        "CREATE INDEX idx_items_service ON service_items (service_id)",
        "CREATE INDEX idx_tx_date ON transactions (tx_date)",
        "CREATE INDEX idx_lookups_ip ON lookups (ip)",
    ];

    // Not: MySQL'de CREATE TABLE otomatik commit yaptığı için tablolar işlem (transaction) dışında kurulur.
    foreach ($tables as $sql) $pdo->exec($sql);

    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('INSERT INTO users (username, password_hash, full_name, created_at) VALUES (?,?,?,?)');
        $st->execute([cfg('admin_user'), password_hash(cfg('admin_pass'), PASSWORD_DEFAULT), 'Atölye Sahibi', now()]);

        $defaults = [
            'shop_name'    => 'ARBEN AUTO',
            'shop_tagline' => 'Servis & Bakım Takip',
            'phone'        => '+90 555 000 00 00',
            'whatsapp'     => '+90 555 000 00 00',
            'email'        => '',
            'address'      => 'Örnek Mah., Örnek Sok. No:1, Konya',
            'map_lat'      => '37.939708',
            'map_lng'      => '32.516534',
            'map_link'     => 'https://yandex.com.tr/maps/101474/konya/house/poyrazkoy_sok_no_126/Z0sYcwZmTEYDQF1tfXVyeHtjbA==/',
            'work_hours'   => '',
            'contact_v'    => '2',
            'service_interval_km' => '15000',
        ];
        $st = $pdo->prepare('INSERT INTO settings (skey, svalue) VALUES (?,?)');
        foreach ($defaults as $k => $v) $st->execute([$k, $v]);

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    if (cfg('seed_demo')) {
        require_once __DIR__ . '/seed.php';
        seed_demo($pdo);
    }
}
