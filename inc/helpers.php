<?php
if (!defined('ARBEN')) { http_response_code(403); exit; }

function json_out($data, int $code = 200): void {
    while (ob_get_level() > 0) ob_end_clean();
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function fail(string $msg, int $code = 400): void {
    json_out(['ok' => false, 'error' => $msg], $code);
}

/** JSON gövdesini veya form verisini okur. */
function body(): array {
    static $b = null;
    if ($b !== null) return $b;
    $raw = file_get_contents('php://input');
    $b = [];
    if ($raw !== '' && $raw !== false) {
        $j = json_decode($raw, true);
        if (is_array($j)) $b = $j;
    }
    if (!$b && $_POST) $b = $_POST;
    return $b;
}

function s($v, int $max = 255): string {
    $v = trim((string)($v ?? ''));
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $v);
    return mb_substr($v, 0, $max);
}

function num($v): float {
    if ($v === null || $v === '') return 0.0;
    if (is_int($v) || is_float($v)) return (float)$v;
    // "14.250,50", "14.250" (Türkçe binlik) veya "14250.50" biçimlerini kabul et
    $v = str_replace([' ', '₺', 'TL'], '', (string)$v);
    if (preg_match('/^-?\d{1,3}(\.\d{3})+$/', $v)) $v = str_replace('.', '', $v);
    if (strpos($v, ',') !== false) $v = str_replace(['.', ','], ['', '.'], $v);
    return is_numeric($v) ? (float)$v : 0.0;
}

function int_or_null($v): ?int {
    if ($v === null || $v === '') return null;
    $n = (int)preg_replace('/\D/', '', (string)$v);
    return $n > 0 ? $n : null;
}

function valid_date($v): ?string {
    $v = (string)$v;
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) return null;
    [$y, $m, $d] = array_map('intval', explode('-', $v));
    return checkdate($m, $d, $y) ? $v : null;
}

function valid_month($v): string {
    return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string)$v) ? $v : date('Y-m');
}

/** Ay için [ilk gün, son gün] */
function month_range(string $ym): array {
    $start = $ym . '-01';
    $end = date('Y-m-t', strtotime($start));
    return [$start, $end];
}

/** "34 arb 1984" → "34ARB1984" */
function normalize_plate($p): string {
    $p = strtr((string)$p, ['i' => 'I', 'ı' => 'I', 'İ' => 'I', 'ş' => 'S', 'Ş' => 'S', 'ğ' => 'G', 'Ğ' => 'G',
                           'ü' => 'U', 'Ü' => 'U', 'ö' => 'O', 'Ö' => 'O', 'ç' => 'C', 'Ç' => 'C']);
    return substr(preg_replace('/[^A-Z0-9]/', '', strtoupper($p)), 0, 12);
}

/** "34ARB1984" → "34 ARB 1984" */
function format_plate(string $p): string {
    if (preg_match('/^(\d{2})([A-Z]{1,3})(\d{1,5})$/', $p, $m)) return "$m[1] $m[2] $m[3]";
    return $p;
}

function mask_name(string $name): string {
    $parts = preg_split('/\s+/u', trim($name));
    $out = [];
    foreach ($parts as $i => $w) {
        if ($w === '') continue;
        $out[] = $i === 0 ? $w : mb_substr($w, 0, 1) . str_repeat('*', max(3, mb_strlen($w) - 1));
    }
    return implode(' ', $out);
}

function mask_vin(string $vin): string {
    $len = strlen($vin);
    if ($len < 8) return $vin ? str_repeat('*', $len) : '';
    return substr($vin, 0, 6) . str_repeat('*', $len - 10) . substr($vin, -4);
}

function mask_phone(string $p): string {
    $d = preg_replace('/\D/', '', $p);
    if (strlen($d) < 7) return $p;
    return substr($d, 0, 4) . ' ' . substr($d, 4, 3) . ' ** **';
}

function client_ip(): string {
    return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 64);
}

function settings_all(): array {
    $rows = db()->query('SELECT skey, svalue FROM settings')->fetchAll();
    $out = [];
    foreach ($rows as $r) $out[$r['skey']] = $r['svalue'];
    return $out;
}

function setting_set(string $k, string $v): void {
    $pdo = db();
    $st = $pdo->prepare('SELECT COUNT(*) FROM settings WHERE skey = ?');
    $st->execute([$k]);
    if ((int)$st->fetchColumn() > 0) {
        $pdo->prepare('UPDATE settings SET svalue = ? WHERE skey = ?')->execute([$v, $k]);
    } else {
        $pdo->prepare('INSERT INTO settings (skey, svalue) VALUES (?,?)')->execute([$k, $v]);
    }
}

/** Arama için LIKE kalıbı */
function like(string $q): string {
    return '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
}

/** Türkçe karakterleri de küçük harfe çevirir (arama karşılaştırması için) */
function tr_lower(string $s): string {
    return mb_strtolower(strtr($s, ['I' => 'ı', 'İ' => 'i']), 'UTF-8');
}

function paginate(int $total, int $page, int $per): array {
    $pages = max(1, (int)ceil($total / $per));
    $page = min(max(1, $page), $pages);
    return ['total' => $total, 'page' => $page, 'pages' => $pages, 'per' => $per, 'offset' => ($page - 1) * $per];
}

/** Eski kurulumlarda örnek iletişim bilgilerini gerçek bilgilerle bir kez günceller. */
function ensure_contact_defaults(): void {
    $s = settings_all();
    if (($s['contact_v'] ?? '') === '2') return;
    $defaults = [
        'phone'    => ['0850 000 00 00', '+90 555 000 00 00'],
        'whatsapp' => ['', '+90 555 000 00 00'],
        'email'    => ['info@arbenauto.com', ''],
        'address'  => ['Oto Sanayi Sitesi, İstanbul', 'Örnek Mah., Örnek Sok. No:1, Konya'],
    ];
    foreach ($defaults as $k => [$placeholder, $real]) {
        if (!isset($s[$k]) || $s[$k] === $placeholder) setting_set($k, $real);
    }
    foreach (['map_lat' => '37.939708', 'map_lng' => '32.516534',
              'map_link' => 'https://yandex.com.tr/maps/101474/konya/house/poyrazkoy_sok_no_126/Z0sYcwZmTEYDQF1tfXVyeHtjbA==/',
              'work_hours' => ''] as $k => $v) {
        if (!isset($s[$k])) setting_set($k, $v);
    }
    setting_set('contact_v', '2');
}
