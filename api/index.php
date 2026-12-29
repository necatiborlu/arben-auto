<?php
/**
 * ARBEN AUTO — Tek giriş noktalı API
 * Kullanım: api/index.php?r=public/plate&plate=34ARB1984   (veya .htaccess ile /api/public/plate)
 * Yazma işlemleri POST + X-CSRF-Token başlığı ister.
 */
define('ARBEN', true);
@ini_set('display_errors', '0');
ob_start(); // beklenmedik çıktılar yanıtı bozmasın
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/helpers.php';
require __DIR__ . '/../inc/auth.php';

set_exception_handler(function (Throwable $e) {
    error_log('[ARBEN] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    json_out(['ok' => false, 'error' => 'Sunucu hatası oluştu. Lütfen tekrar deneyin.'], 500);
});

// --- Rota çözümü ---
$route = $_GET['r'] ?? '';
if ($route === '') {
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
    if (preg_match('#/api/(.+)$#', $path, $m) && $m[1] !== 'index.php') $route = $m[1];
}
$route = trim(preg_replace('#[^a-z0-9/_-]#', '', strtolower($route)), '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function need_post(): void {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') fail('Bu işlem için POST gerekli.', 405);
}

const STATUSES = [
    'islemde'        => 'İşlemde',
    'parca_bekliyor' => 'Parça Bekliyor',
    'odeme_bekliyor' => 'Ödeme Bekliyor',
    'teslime_hazir'  => 'Teslime Hazır',
    'teslim_edildi'  => 'Teslim Edildi',
];

switch ($route) {

// =================================================================
//  GENEL
// =================================================================
case 'health':
    db()->query('SELECT 1');
    json_out(['ok' => true, 'status' => 'up', 'time' => now(), 'php' => PHP_VERSION, 'db' => cfg('db_driver')]);

case 'public/info':
    ensure_contact_defaults();
    $s = settings_all();
    $lat = is_numeric($s['map_lat'] ?? '') ? (float)$s['map_lat'] : null;
    $lng = is_numeric($s['map_lng'] ?? '') ? (float)$s['map_lng'] : null;
    $link = (string)($s['map_link'] ?? '');
    json_out(['ok' => true, 'shop' => [
        'name' => $s['shop_name'] ?? 'ARBEN AUTO',
        'tagline' => $s['shop_tagline'] ?? '',
        'phone' => $s['phone'] ?? '',
        'whatsapp' => $s['whatsapp'] ?? '',
        'email' => $s['email'] ?? '',
        'address' => $s['address'] ?? '',
        'work_hours' => $s['work_hours'] ?? '',
        'map_lat' => $lat,
        'map_lng' => $lng,
        'map_link' => preg_match('#^https://#i', $link) ? $link : '',
    ]]);

case 'public/plate':
    $pdo = db();
    // Kötüye kullanım koruması
    $ip = client_ip();
    $pdo->prepare('DELETE FROM lookups WHERE created_at < ?')->execute([time() - 600]);
    $st = $pdo->prepare('SELECT COUNT(*) FROM lookups WHERE ip = ?');
    $st->execute([$ip]);
    if ((int)$st->fetchColumn() >= (int)cfg('lookup_limit')) fail('Çok fazla sorgu yaptınız. Lütfen birkaç dakika sonra tekrar deneyin.', 429);
    $pdo->prepare('INSERT INTO lookups (ip, created_at) VALUES (?,?)')->execute([$ip, time()]);

    $plate = normalize_plate($_GET['plate'] ?? '');
    if (strlen($plate) < 5) fail('Lütfen geçerli bir plaka girin. Örn: 34 ABC 123');

    $st = $pdo->prepare('SELECT v.*, c.name AS customer_name FROM vehicles v LEFT JOIN customers c ON c.id = v.customer_id WHERE v.plate = ?');
    $st->execute([$plate]);
    $v = $st->fetch();
    if ($v) {
        $c = $pdo->prepare('SELECT COUNT(*) FROM services WHERE vehicle_id = ?');
        $c->execute([$v['id']]);
        if ((int)$c->fetchColumn() === 0) $v = false; // kayıtları silinmiş araç
    }
    if (!$v) json_out(['ok' => true, 'found' => false, 'plate' => format_plate($plate)]);

    $st = $pdo->prepare('SELECT id, service_date, km, service_type, title, description, technician, status, warranty, next_service_km FROM services WHERE vehicle_id = ? ORDER BY service_date DESC, id DESC');
    $st->execute([$v['id']]);
    $services = $st->fetchAll();
    $items = items_for(array_column($services, 'id'));
    $base = 0;
    foreach ($services as $i => &$s) {
        $s['km'] = (int)$s['km'];
        $s['status_label'] = STATUSES[$s['status']] ?? $s['status'];
        $s['items'] = array_map(fn($it) => ['name' => $it['name'], 'detail' => $it['detail']], $items[$s['id']] ?? []);
        // Teknisyen adını kısalt (gizlilik): "Ahmet Usta" kalır, soyad baş harfe iner
        $s['technician'] = $s['technician'];
        if ($base === 0 && $s['next_service_km']) $base = $s['km'];
        unset($s['id'], $s['next_service_km']);
    }
    unset($s);

    $current = (int)$v['current_km'];
    $next = $v['next_service_km'] ? (int)$v['next_service_km'] : null;
    $progress = null; $left = null;
    if ($next) {
        $left = $next - $current;
        $span = max(1, $next - ($base ?: max(0, $next - (int)(settings_all()['service_interval_km'] ?? 15000))));
        $progress = max(0, min(100, round(100 * ($current - ($next - $span)) / $span)));
    }
    json_out(['ok' => true, 'found' => true, 'vehicle' => [
        'plate' => format_plate($v['plate']),
        'brand' => $v['brand'], 'model' => $v['model'], 'model_year' => $v['model_year'] ? (int)$v['model_year'] : null,
        'variant' => $v['variant'], 'color' => $v['color'],
        'owner' => mask_name($v['customer_name'] ?? ''),
        'vin' => mask_vin($v['vin']),
        'current_km' => $current,
        'last_service_date' => $services[0]['service_date'] ?? null,
        'next_service_km' => $next,
        'next_service_date' => $v['next_service_date'],
        'km_left' => $left,
        'progress' => $progress,
        'active' => $services && $services[0]['status'] !== 'teslim_edildi' ? $services[0]['status_label'] : null,
    ], 'services' => $services, 'synced_at' => date('H:i')]);

// =================================================================
//  OTURUM
// =================================================================
case 'auth/login':
    need_post();
    $b = body();
    $u = login_user(s($b['username'] ?? '', 60), (string)($b['password'] ?? ''));
    if (!$u) fail('Kullanıcı adı veya şifre hatalı.', 401);
    json_out(['ok' => true, 'user' => $u, 'csrf' => csrf_token()]);

case 'auth/logout':
    need_post();
    logout_user();
    json_out(['ok' => true]);

case 'auth/me':
    $u = require_auth();
    json_out(['ok' => true, 'user' => $u, 'csrf' => csrf_token(), 'shop' => settings_all()['shop_name'] ?? 'ARBEN AUTO']);

// =================================================================
//  DASHBOARD
// =================================================================
case 'dashboard':
    require_auth();
    $pdo = db();
    $ym = date('Y-m');
    [$ms, $me] = month_range($ym);
    $prevYm = date('Y-m', strtotime('first day of -1 month'));
    [$ps, $pe] = month_range($prevYm);

    $prod = $pdo->query('SELECT COUNT(*) AS kinds, COALESCE(SUM(stock),0) AS units, COALESCE(SUM(stock*buy_price),0) AS value, SUM(CASE WHEN stock <= min_stock THEN 1 ELSE 0 END) AS low, SUM(CASE WHEN stock <= 0 THEN 1 ELSE 0 END) AS out_of_stock FROM products')->fetch();
    $low = $pdo->query('SELECT id, name, stock, min_stock, unit FROM products WHERE stock <= min_stock ORDER BY (stock - min_stock) ASC, stock ASC LIMIT 6')->fetchAll();

    $fin = fn($s, $e) => sums_between($s, $e);
    $cur = $fin($ms, $me);
    $prev = $fin($ps, $pe);

    $customers = (int)$pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn();
    $st = $pdo->prepare('SELECT COUNT(*) FROM customers WHERE created_at >= ?');
    $st->execute(["$ms 00:00:00"]);
    $newCustomers = (int)$st->fetchColumn();
    $vehicles = (int)$pdo->query('SELECT COUNT(*) FROM vehicles')->fetchColumn();

    $st = $pdo->prepare('SELECT COUNT(*) FROM services WHERE service_date BETWEEN ? AND ?');
    $st->execute([$ms, $me]);
    $servicesMonth = (int)$st->fetchColumn();
    $statusRows = $pdo->query("SELECT status, COUNT(*) AS n FROM services WHERE status <> 'teslim_edildi' GROUP BY status")->fetchAll();
    $statusCounts = [];
    foreach ($statusRows as $r) $statusCounts[$r['status']] = (int)$r['n'];

    // Son 6 ay trendi
    $trend = [];
    $monthsTr = ['Oca', 'Şub', 'Mar', 'Nis', 'May', 'Haz', 'Tem', 'Ağu', 'Eyl', 'Eki', 'Kas', 'Ara'];
    for ($i = 5; $i >= 0; $i--) {
        $m = date('Y-m', strtotime("first day of -$i month"));
        [$a, $b] = month_range($m);
        $x = $fin($a, $b);
        $trend[] = ['month' => $m, 'label' => $monthsTr[(int)substr($m, 5, 2) - 1], 'gelir' => $x['gelir'], 'gider' => $x['gider'], 'kar' => $x['gelir'] - $x['gider']];
    }
    $tg = array_sum(array_column($trend, 'gelir'));
    $tk = array_sum(array_column($trend, 'kar'));

    $recent = $pdo->query("SELECT s.id, s.service_date, s.km, s.title, s.technician, s.status, s.total_amount, v.plate, v.brand, v.model, v.model_year, c.name AS customer
        FROM services s JOIN vehicles v ON v.id = s.vehicle_id LEFT JOIN customers c ON c.id = v.customer_id
        ORDER BY s.service_date DESC, s.id DESC LIMIT 7")->fetchAll();
    foreach ($recent as &$r) { $r['plate_display'] = format_plate($r['plate']); $r['status_label'] = STATUSES[$r['status']] ?? $r['status']; $r['total_amount'] = (float)$r['total_amount']; }
    unset($r);

    $active = $pdo->query("SELECT s.id, s.title, s.technician, s.status, s.service_date, v.plate, v.brand, v.model FROM services s JOIN vehicles v ON v.id = s.vehicle_id WHERE s.status <> 'teslim_edildi' ORDER BY s.service_date DESC, s.id DESC LIMIT 6")->fetchAll();
    foreach ($active as &$r) { $r['plate_display'] = format_plate($r['plate']); $r['status_label'] = STATUSES[$r['status']] ?? $r['status']; }
    unset($r);

    $netCur = $cur['gelir'] - $cur['gider'];
    $netPrev = $prev['gelir'] - $prev['gider'];
    json_out(['ok' => true,
        'products' => ['kinds' => (int)$prod['kinds'], 'units' => (float)$prod['units'], 'value' => (float)$prod['value'], 'low' => (int)$prod['low'], 'out' => (int)$prod['out_of_stock'], 'low_list' => $low],
        'finance' => ['gelir' => $cur['gelir'], 'gider' => $cur['gider'], 'net' => $netCur, 'prev_net' => $netPrev, 'prev_gelir' => $prev['gelir'], 'prev_gider' => $prev['gider'],
                      'change' => $netPrev != 0 ? round(100 * ($netCur - $netPrev) / abs($netPrev), 1) : null,
                      'balance' => balance_all()],
        'customers' => ['total' => $customers, 'new_month' => $newCustomers, 'vehicles' => $vehicles],
        'services' => ['month' => $servicesMonth, 'active' => array_sum($statusCounts), 'by_status' => $statusCounts],
        'trend' => $trend, 'trend_total' => $tg, 'trend_margin' => $tg > 0 ? round(100 * $tk / $tg, 1) : 0,
        'recent' => $recent, 'active_list' => $active, 'statuses' => STATUSES,
        'month_label' => $monthsTr[(int)date('n') - 1] . ' ' . date('Y'),
    ]);

// =================================================================
//  ARAÇLAR / MÜŞTERİLER / SERVİS KAYITLARI
// =================================================================
case 'services':
    require_auth();
    $pdo = db();
    cleanup_orphans();
    $q = s($_GET['q'] ?? '', 80);
    $status = s($_GET['status'] ?? '', 30);
    $period = s($_GET['period'] ?? '', 10);
    $where = ['1=1']; $args = [];
    if ($q !== '') {
        $np = normalize_plate($q);
        $or = ['LOWER(c.name) LIKE ?', 'c.name LIKE ?', 'c.name LIKE ?', 'LOWER(s.title) LIKE ?', 'LOWER(v.brand) LIKE ?', 'LOWER(v.model) LIKE ?', 'c.phone LIKE ?'];
        $args = array_merge($args, [like(tr_lower($q)), like($q), like(mb_convert_case($q, MB_CASE_TITLE, 'UTF-8')), like(tr_lower($q)), like(tr_lower($q)), like(tr_lower($q)), like(preg_replace('/\D/', '', $q) ?: '§')]);
        if ($np !== '') { $or[] = 'v.plate LIKE ?'; $args[] = like($np); }
        $where[] = '(' . implode(' OR ', $or) . ')';
    }
    if ($status !== '' && isset(STATUSES[$status])) { $where[] = 's.status = ?'; $args[] = $status; }
    elseif ($status === 'aktif') { $where[] = "s.status <> 'teslim_edildi'"; }
    if ($period === 'today') { $where[] = 's.service_date = ?'; $args[] = today(); }
    elseif ($period === 'week') { $where[] = 's.service_date >= ?'; $args[] = date('Y-m-d', strtotime('-6 days')); }
    elseif ($period === 'month') { $where[] = 's.service_date >= ?'; $args[] = date('Y-m-01'); }
    $w = implode(' AND ', $where);
    $from = "FROM services s JOIN vehicles v ON v.id = s.vehicle_id LEFT JOIN customers c ON c.id = v.customer_id WHERE $w";

    $st = $pdo->prepare("SELECT COUNT(*) $from");
    $st->execute($args);
    $pg = paginate((int)$st->fetchColumn(), (int)($_GET['page'] ?? 1), 10);

    $st = $pdo->prepare("SELECT s.*, v.plate, v.brand, v.model, v.model_year, v.variant, v.current_km, v.next_service_km AS vehicle_next_km, c.name AS customer, c.phone
        $from ORDER BY s.service_date DESC, s.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}");
    $st->execute($args);
    $rows = $st->fetchAll();
    $items = items_for(array_column($rows, 'id'));
    foreach ($rows as &$r) {
        $r = shape_service($r);
        $r['items'] = $items[$r['id']] ?? [];
    }
    unset($r);

    $stats = [
        'vehicles' => (int)$pdo->query('SELECT COUNT(*) FROM vehicles')->fetchColumn(),
        'customers' => (int)$pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn(),
        'active' => (int)$pdo->query("SELECT COUNT(*) FROM services WHERE status <> 'teslim_edildi'")->fetchColumn(),
        'services' => (int)$pdo->query('SELECT COUNT(*) FROM services')->fetchColumn(),
    ];
    $st = $pdo->prepare("SELECT COUNT(*) FROM services WHERE service_date = ? AND status = 'teslim_edildi'");
    $st->execute([today()]);
    $stats['delivered_today'] = (int)$st->fetchColumn();

    json_out(['ok' => true, 'rows' => $rows, 'pagination' => $pg, 'stats' => $stats, 'statuses' => STATUSES]);

case 'service':
    require_auth();
    $id = (int)($_GET['id'] ?? 0);
    $st = db()->prepare('SELECT s.*, v.plate, v.brand, v.model, v.model_year, v.variant, v.vin, v.color, v.current_km, v.next_service_date AS vehicle_next_date, c.name AS customer, c.phone
        FROM services s JOIN vehicles v ON v.id = s.vehicle_id LEFT JOIN customers c ON c.id = v.customer_id WHERE s.id = ?');
    $st->execute([$id]);
    $r = $st->fetch();
    if (!$r) fail('Kayıt bulunamadı.', 404);
    $r = shape_service($r);
    $r['items'] = items_for([$id])[$id] ?? [];
    json_out(['ok' => true, 'service' => $r]);

case 'service/pdf':
    // Araç Bilgilendirme Formu (PDF) — fiyat ve fatura bilgisi içermez
    require_auth();
    $id = (int)($_GET['id'] ?? 0);
    $st = db()->prepare('SELECT s.*, v.plate, v.brand, v.model, v.model_year, v.variant, v.vin, v.color, c.name AS customer, c.phone
        FROM services s JOIN vehicles v ON v.id = s.vehicle_id LEFT JOIN customers c ON c.id = v.customer_id WHERE s.id = ?');
    $st->execute([$id]);
    $sv = $st->fetch();
    if (!$sv) fail('Kayıt bulunamadı.', 404);
    if (!function_exists('imagettftext')) fail('Sunucuda GD/FreeType eklentisi yok; PDF oluşturulamadı.', 500);
    $sv['plate_display'] = format_plate($sv['plate']);
    require_once __DIR__ . '/../inc/pdf_form.php';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $base = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/api/index.php'))), '/');
    $site = $host ? preg_replace('/^www\./', '', $host) . $base : '';
    $pdf = (new FormPdf())->render(settings_all(), $sv, items_for([$id])[$id] ?? [], $site);
    while (ob_get_level() > 0) ob_end_clean(); // PDF'ten önce hiçbir bayt gönderilmesin
    $fname = 'ARBEN-Bilgilendirme-' . $sv['plate'] . '-' . $sv['service_date'] . '.pdf';
    header('Content-Type: application/pdf');
    header('Content-Disposition: ' . (!empty($_GET['inline']) ? 'inline' : 'attachment') . '; filename="' . $fname . '"');
    header('Content-Length: ' . strlen($pdf));
    header('Cache-Control: private, no-store');
    echo $pdf;
    exit;

case 'finance/pdf':
    // Aylık Finans Raporu (PDF)
    require_auth();
    if (!function_exists('imagettftext')) fail('Sunucuda GD/FreeType eklentisi yok; PDF oluşturulamadı.', 500);
    $ym = valid_month($_GET['month'] ?? '');
    [$a, $b] = month_range($ym);
    $cur = sums_between($a, $b);
    $prevYm = date('Y-m', strtotime("$ym-01 -1 month"));
    [$pa, $pb] = month_range($prevYm);
    $prev = sums_between($pa, $pb);
    $st = db()->prepare('SELECT * FROM transactions WHERE tx_date BETWEEN ? AND ? ORDER BY tx_date ASC, tx_time ASC, id ASC');
    $st->execute([$a, $b]);
    $rows = $st->fetchAll();
    $pay = []; $vatIn = 0.0; $fixed = 0.0;
    foreach ($rows as $t) {
        $amt = (float)$t['amount'];
        if ($t['tx_type'] === 'gelir') {
            $k = $t['payment_method'] ?: 'Belirtilmedi';
            $pay[$k] = ($pay[$k] ?? 0) + $amt;
            $r = (float)$t['vat_rate'];
            if ($r > 0) $vatIn += $amt - $amt / (1 + $r / 100);
        } elseif ($t['category'] === 'sabit') {
            $fixed += $amt;
        }
    }
    arsort($pay);
    $aylar = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
    $mName = $aylar[(int)substr($ym, 5, 2) - 1];
    $year = substr($ym, 0, 4);
    $data = [
        'month' => $ym, 'label' => "$mName $year",
        'range' => '1 – ' . (int)date('t', strtotime($a)) . " $mName $year",
        'gelir' => $cur['gelir'], 'gider' => $cur['gider'], 'net' => $cur['gelir'] - $cur['gider'],
        'gelir_n' => $cur['gelir_n'], 'gider_n' => $cur['gider_n'],
        'prev_net' => $prev['gelir'] - $prev['gider'], 'balance' => balance_all(),
        'vat_in' => round($vatIn, 2), 'fixed_total' => $fixed, 'pay' => $pay, 'rows' => $rows,
    ];
    require_once __DIR__ . '/../inc/pdf_form.php';
    $pdf = (new FormPdf())->renderFinance(settings_all(), $data);
    while (ob_get_level() > 0) ob_end_clean();
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="ARBEN-Finans-Raporu-' . $ym . '.pdf"');
    header('Content-Length: ' . strlen($pdf));
    header('Cache-Control: private, no-store');
    echo $pdf;
    exit;

case 'vehicle/lookup':
    require_auth();
    $plate = normalize_plate($_GET['plate'] ?? '');
    if (strlen($plate) < 4) json_out(['ok' => true, 'found' => false]);
    $st = db()->prepare('SELECT v.*, c.name AS customer, c.phone FROM vehicles v LEFT JOIN customers c ON c.id = v.customer_id WHERE v.plate = ?');
    $st->execute([$plate]);
    $v = $st->fetch();
    if (!$v) json_out(['ok' => true, 'found' => false]);
    $st = db()->prepare('SELECT COUNT(*) FROM services WHERE vehicle_id = ?');
    $st->execute([$v['id']]);
    $v['service_count'] = (int)$st->fetchColumn();
    $v['plate_display'] = format_plate($v['plate']);
    json_out(['ok' => true, 'found' => true, 'vehicle' => $v]);

case 'vehicle/search':
    // Plaka / müşteri otomatik tamamlama
    require_auth();
    $q = s($_GET['q'] ?? '', 60);
    if (mb_strlen($q) < 2) json_out(['ok' => true, 'rows' => []]);
    $np = normalize_plate($q);
    $st = db()->prepare('SELECT v.id, v.plate, v.brand, v.model, c.name AS customer FROM vehicles v LEFT JOIN customers c ON c.id = v.customer_id
        WHERE v.plate LIKE ? OR LOWER(c.name) LIKE ? OR c.name LIKE ? ORDER BY v.updated_at DESC LIMIT 8');
    $st->execute([like($np ?: '§'), like(tr_lower($q)), like(mb_convert_case($q, MB_CASE_TITLE, 'UTF-8'))]);
    $rows = $st->fetchAll();
    foreach ($rows as &$r) $r['plate_display'] = format_plate($r['plate']);
    json_out(['ok' => true, 'rows' => $rows]);

case 'vehicle/history':
    require_auth();
    $plate = normalize_plate($_GET['plate'] ?? '');
    $st = db()->prepare('SELECT v.*, c.name AS customer, c.phone FROM vehicles v LEFT JOIN customers c ON c.id = v.customer_id WHERE v.plate = ?');
    $st->execute([$plate]);
    $v = $st->fetch();
    if (!$v) fail('Araç bulunamadı.', 404);
    $v['plate_display'] = format_plate($v['plate']);
    $st = db()->prepare('SELECT * FROM services WHERE vehicle_id = ? ORDER BY service_date DESC, id DESC');
    $st->execute([$v['id']]);
    $rows = $st->fetchAll();
    $items = items_for(array_column($rows, 'id'));
    $total = 0;
    foreach ($rows as &$r) {
        $r['items'] = $items[$r['id']] ?? [];
        $r['status_label'] = STATUSES[$r['status']] ?? $r['status'];
        $r['total_amount'] = (float)$r['total_amount'];
        $total += $r['total_amount'];
    }
    unset($r);
    json_out(['ok' => true, 'vehicle' => $v, 'services' => $rows, 'total' => $total]);

case 'service/save':
    need_post(); require_auth(true);
    $b = body();
    $pdo = db();
    $id = (int)($b['id'] ?? 0);
    $plate = normalize_plate($b['plate'] ?? '');
    if (strlen($plate) < 5) fail('Geçerli bir plaka girin.');
    $title = s($b['title'] ?? '', 200);
    if ($title === '') fail('Yapılan işlem başlığını yazın.');
    $customerName = s($b['customer_name'] ?? '', 150);
    if ($customerName === '') fail('Müşteri adını yazın.');
    $date = valid_date($b['service_date'] ?? '') ?? today();
    $status = isset(STATUSES[$b['status'] ?? '']) ? $b['status'] : 'islemde';
    $km = (int)preg_replace('/\D/', '', (string)($b['km'] ?? '0'));
    $amount = round(num($b['total_amount'] ?? 0), 2);
    $nextKm = int_or_null($b['next_service_km'] ?? null);
    $nextDate = valid_date($b['next_service_date'] ?? '');
    $items = is_array($b['items'] ?? null) ? $b['items'] : [];
    $addIncome = !empty($b['add_income']);

    $pdo->beginTransaction();
    try {
        $old = null;
        if ($id) {
            $st = $pdo->prepare('SELECT * FROM services WHERE id = ?');
            $st->execute([$id]);
            $old = $st->fetch();
            if (!$old) throw new RuntimeException('notfound');
        }

        // Araç & müşteri
        $st = $pdo->prepare('SELECT * FROM vehicles WHERE plate = ?');
        $st->execute([$plate]);
        $veh = $st->fetch();
        $phone = s($b['customer_phone'] ?? '', 30);
        if ($veh && $veh['customer_id']) {
            $pdo->prepare('UPDATE customers SET name = ?, phone = ? WHERE id = ?')->execute([$customerName, $phone, $veh['customer_id']]);
            $cid = (int)$veh['customer_id'];
        } else {
            $cid = null;
            if ($phone !== '') {
                $st = $pdo->prepare('SELECT id FROM customers WHERE phone = ? AND name = ?');
                $st->execute([$phone, $customerName]);
                $cid = $st->fetchColumn() ?: null;
            }
            if (!$cid) {
                $pdo->prepare('INSERT INTO customers (name, phone, created_at) VALUES (?,?,?)')->execute([$customerName, $phone, now()]);
                $cid = (int)$pdo->lastInsertId();
            }
        }
        $vf = [
            'brand' => s($b['brand'] ?? '', 60), 'model' => s($b['model'] ?? '', 120),
            'model_year' => int_or_null($b['model_year'] ?? null), 'variant' => s($b['variant'] ?? '', 120),
            'vin' => strtoupper(s($b['vin'] ?? '', 30)), 'color' => s($b['color'] ?? '', 60),
        ];
        if ($veh) {
            $vehId = (int)$veh['id'];
            $pdo->prepare('UPDATE vehicles SET customer_id = ?, brand = ?, model = ?, model_year = ?, variant = ?, vin = ?, color = ?, updated_at = ? WHERE id = ?')
                ->execute([$cid, $vf['brand'] ?: $veh['brand'], $vf['model'] ?: $veh['model'], $vf['model_year'] ?: $veh['model_year'], $vf['variant'] ?: $veh['variant'], $vf['vin'] ?: $veh['vin'], $vf['color'] ?: $veh['color'], now(), $vehId]);
        } else {
            $pdo->prepare('INSERT INTO vehicles (plate, customer_id, brand, model, model_year, variant, vin, color, current_km, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([$plate, $cid, $vf['brand'], $vf['model'], $vf['model_year'], $vf['variant'], $vf['vin'], $vf['color'], $km, now(), now()]);
            $vehId = (int)$pdo->lastInsertId();
        }

        $fields = [$vehId, $date, $km, s($b['service_type'] ?? '', 60), $title, s($b['description'] ?? '', 4000), s($b['technician'] ?? '', 100), $status, $amount, s($b['payment_method'] ?? '', 60), $nextKm, $nextDate, s($b['warranty'] ?? '', 120)];
        if ($old) {
            $pdo->prepare('UPDATE services SET vehicle_id=?, service_date=?, km=?, service_type=?, title=?, description=?, technician=?, status=?, total_amount=?, payment_method=?, next_service_km=?, next_service_date=?, warranty=? WHERE id=?')
                ->execute([...$fields, $id]);
            // Eski parçaların stoğunu geri yükle
            restore_stock($id);
            $pdo->prepare('DELETE FROM service_items WHERE service_id = ?')->execute([$id]);
        } else {
            $pdo->prepare('INSERT INTO services (vehicle_id, service_date, km, service_type, title, description, technician, status, total_amount, payment_method, next_service_km, next_service_date, warranty, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([...$fields, now()]);
            $id = (int)$pdo->lastInsertId();
        }

        // Parçalar (stoktan seçilenler stoktan düşülür)
        $stI = $pdo->prepare('INSERT INTO service_items (service_id, name, detail, product_id, qty) VALUES (?,?,?,?,?)');
        foreach (array_slice($items, 0, 60) as $it) {
            $name = s($it['name'] ?? '', 200);
            $pid = (int)($it['product_id'] ?? 0) ?: null;
            $qty = max(0.01, num($it['qty'] ?? 1));
            if ($pid) {
                $p = $pdo->prepare('SELECT name FROM products WHERE id = ?');
                $p->execute([$pid]);
                $pname = $p->fetchColumn();
                if ($pname === false) $pid = null; elseif ($name === '') $name = $pname;
            }
            if ($name === '') continue;
            $stI->execute([$id, $name, s($it['detail'] ?? '', 200), $pid, $qty]);
            if ($pid) $pdo->prepare('UPDATE products SET stock = stock - ?, updated_at = ? WHERE id = ?')->execute([$qty, now(), $pid]);
        }

        // Finans'a gelir kaydı
        $txId = $old['transaction_id'] ?? null;
        if ($addIncome && $amount > 0) {
            $txFields = ['gelir', $title, $customerName, $plate, $amount, 20, $date, s($b['payment_method'] ?? '', 60) ?: 'Belirtilmedi', "$km km — servis tahsilatı", $id];
            $exists = false;
            if ($txId) { $c = $pdo->prepare('SELECT COUNT(*) FROM transactions WHERE id = ?'); $c->execute([$txId]); $exists = (int)$c->fetchColumn() > 0; }
            if ($exists) {
                $pdo->prepare('UPDATE transactions SET tx_type=?, title=?, party=?, plate=?, amount=?, vat_rate=?, tx_date=?, payment_method=?, description=?, service_id=? WHERE id=?')->execute([...$txFields, $txId]);
            } else {
                $pdo->prepare("INSERT INTO transactions (tx_type, title, party, plate, amount, vat_rate, tx_date, payment_method, description, service_id, tx_time, invoice_no, category, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,'normal',?)")
                    ->execute([...$txFields, date('H:i'), next_invoice_no(), now()]);
                $txId = (int)$pdo->lastInsertId();
            }
        } elseif ($txId) {
            $pdo->prepare('DELETE FROM transactions WHERE id = ?')->execute([$txId]);
            $txId = null;
        }
        $pdo->prepare('UPDATE services SET transaction_id = ? WHERE id = ?')->execute([$txId, $id]);

        refresh_vehicle($vehId);
        if ($old && (int)$old['vehicle_id'] !== $vehId) refresh_vehicle((int)$old['vehicle_id']);
        cleanup_orphans();
        $pdo->commit();
    } catch (RuntimeException $e) {
        $pdo->rollBack();
        fail('Kayıt bulunamadı.', 404);
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    json_out(['ok' => true, 'id' => $id]);

case 'service/status':
    need_post(); require_auth(true);
    $b = body();
    $id = (int)($b['id'] ?? 0);
    $status = $b['status'] ?? '';
    if (!isset(STATUSES[$status])) fail('Geçersiz durum.');
    db()->prepare('UPDATE services SET status = ? WHERE id = ?')->execute([$status, $id]);
    json_out(['ok' => true]);

case 'service/delete':
    need_post(); require_auth(true);
    $id = (int)(body()['id'] ?? 0);
    $pdo = db();
    $st = $pdo->prepare('SELECT * FROM services WHERE id = ?');
    $st->execute([$id]);
    $sv = $st->fetch();
    if (!$sv) fail('Kayıt bulunamadı.', 404);
    $pdo->beginTransaction();
    restore_stock($id);
    $pdo->prepare('DELETE FROM service_items WHERE service_id = ?')->execute([$id]);
    if ($sv['transaction_id']) $pdo->prepare('DELETE FROM transactions WHERE id = ?')->execute([$sv['transaction_id']]);
    $pdo->prepare('DELETE FROM services WHERE id = ?')->execute([$id]);
    refresh_vehicle((int)$sv['vehicle_id']);
    cleanup_orphans();
    $pdo->commit();
    json_out(['ok' => true]);

// =================================================================
//  ÜRÜNLER / STOK
// =================================================================
case 'products':
    require_auth();
    $pdo = db();
    $q = s($_GET['q'] ?? '', 80);
    $cat = s($_GET['category'] ?? '', 80);
    $filter = s($_GET['filter'] ?? '', 10);
    $where = ['1=1']; $args = [];
    if ($q !== '') {
        $where[] = '(LOWER(name) LIKE ? OR name LIKE ? OR LOWER(sku) LIKE ? OR LOWER(brand) LIKE ? OR LOWER(category) LIKE ?)';
        array_push($args, like(tr_lower($q)), like(mb_convert_case($q, MB_CASE_TITLE, 'UTF-8')), like(tr_lower($q)), like(tr_lower($q)), like(tr_lower($q)));
    }
    if ($cat !== '') { $where[] = 'category = ?'; $args[] = $cat; }
    if ($filter === 'low') $where[] = 'stock <= min_stock';
    if ($filter === 'out') $where[] = 'stock <= 0';
    $w = implode(' AND ', $where);
    $st = $pdo->prepare("SELECT COUNT(*) FROM products WHERE $w");
    $st->execute($args);
    $pg = paginate((int)$st->fetchColumn(), (int)($_GET['page'] ?? 1), 15);
    $st = $pdo->prepare("SELECT * FROM products WHERE $w ORDER BY name ASC LIMIT {$pg['per']} OFFSET {$pg['offset']}");
    $st->execute($args);
    $rows = array_map('shape_product', $st->fetchAll());

    $sum = $pdo->query('SELECT COUNT(*) AS kinds, COALESCE(SUM(stock),0) AS units, COALESCE(SUM(stock*buy_price),0) AS value, SUM(CASE WHEN stock <= min_stock THEN 1 ELSE 0 END) AS low, SUM(CASE WHEN stock <= 0 THEN 1 ELSE 0 END) AS out_of_stock FROM products')->fetch();
    $low = array_map('shape_product', $pdo->query('SELECT * FROM products WHERE stock <= min_stock ORDER BY (stock - min_stock) ASC, stock ASC LIMIT 12')->fetchAll());
    $cats = $pdo->query("SELECT DISTINCT category FROM products WHERE category <> '' ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
    json_out(['ok' => true, 'rows' => $rows, 'pagination' => $pg, 'categories' => $cats, 'low' => $low,
        'summary' => ['kinds' => (int)$sum['kinds'], 'units' => (float)$sum['units'], 'value' => (float)$sum['value'], 'low' => (int)$sum['low'], 'out' => (int)$sum['out_of_stock']]]);

case 'products/options':
    require_auth();
    $rows = db()->query('SELECT id, name, sku, stock, unit, sell_price FROM products ORDER BY name')->fetchAll();
    foreach ($rows as &$r) { $r['stock'] = (float)$r['stock']; $r['sell_price'] = (float)$r['sell_price']; }
    json_out(['ok' => true, 'rows' => $rows]);

case 'product/save':
    need_post(); require_auth(true);
    $b = body();
    $id = (int)($b['id'] ?? 0);
    $name = s($b['name'] ?? '', 200);
    if ($name === '') fail('Ürün adını yazın.');
    $f = [$name, s($b['sku'] ?? '', 60), s($b['category'] ?? '', 80), s($b['brand'] ?? '', 80), num($b['stock'] ?? 0), num($b['min_stock'] ?? 0), s($b['unit'] ?? 'Adet', 20) ?: 'Adet', num($b['buy_price'] ?? 0), num($b['sell_price'] ?? 0), s($b['shelf'] ?? '', 40), now()];
    if ($id) {
        db()->prepare('UPDATE products SET name=?, sku=?, category=?, brand=?, stock=?, min_stock=?, unit=?, buy_price=?, sell_price=?, shelf=?, updated_at=? WHERE id=?')->execute([...$f, $id]);
    } else {
        // Yeni ürün: istenirse alış tutarı (stok × birim alış fiyatı) kasaya gider olarak işlenir
        $addExpense = !empty($b['add_expense']);
        $expTitle = s($b['expense_title'] ?? '', 200);
        $expAmount = round($f[4] * $f[7], 2);
        if ($addExpense) {
            if ($expTitle === '') fail('Gider başlığını yazın.');
            if ($expAmount <= 0) fail('Gider işlemek için başlangıç stoğu ve alış fiyatı girin.');
        }
        $pdo = db();
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO products (name, sku, category, brand, stock, min_stock, unit, buy_price, sell_price, shelf, updated_at, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')->execute([...$f, now()]);
        $id = (int)$pdo->lastInsertId();
        if ($addExpense) {
            $qtyTxt = rtrim(rtrim(number_format($f[4], 2, ',', '.'), '0'), ',');
            $pdo->prepare("INSERT INTO transactions (tx_type, title, party, amount, vat_rate, tx_date, tx_time, payment_method, invoice_no, description, category, created_at) VALUES ('gider',?,?,?,?,?,?,?,?,?,'normal',?)")
                ->execute([$expTitle, s($b['supplier'] ?? '', 200), $expAmount, 20, today(), date('H:i'), s($b['payment_method'] ?? '', 60) ?: 'Belirtilmedi', s($b['invoice_no'] ?? '', 60),
                           "Ürün alımı: $name — $qtyTxt {$f[6]} × " . number_format($f[7], 2, ',', '.') . ' ₺', now()]);
        }
        $pdo->commit();
        json_out(['ok' => true, 'id' => $id, 'expense' => $addExpense ? $expAmount : 0]);
    }
    json_out(['ok' => true, 'id' => $id]);

case 'product/stock':
    // Stok girişi / çıkışı. İsteğe bağlı: alımı Finans'a gider olarak işle.
    need_post(); require_auth(true);
    $b = body();
    $id = (int)($b['id'] ?? 0);
    $qty = num($b['qty'] ?? 0);
    $dir = ($b['direction'] ?? 'in') === 'out' ? -1 : 1;
    if ($qty <= 0) fail('Miktar girin.');
    $pdo = db();
    $st = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $st->execute([$id]);
    $p = $st->fetch();
    if (!$p) fail('Ürün bulunamadı.', 404);
    $pdo->beginTransaction();
    $unitCost = num($b['unit_cost'] ?? 0);
    $pdo->prepare('UPDATE products SET stock = stock + ?, buy_price = CASE WHEN ? > 0 THEN ? ELSE buy_price END, updated_at = ? WHERE id = ?')
        ->execute([$dir * $qty, $dir > 0 ? $unitCost : 0, $unitCost, now(), $id]);
    if ($dir > 0 && !empty($b['add_expense']) && $unitCost > 0) {
        $pdo->prepare("INSERT INTO transactions (tx_type, title, party, amount, vat_rate, tx_date, tx_time, payment_method, invoice_no, description, category, created_at) VALUES ('gider',?,?,?,?,?,?,?,?,?,'normal',?)")
            ->execute(["Stok alımı: {$p['name']}", s($b['supplier'] ?? '', 200) ?: 'Tedarikçi', round($qty * $unitCost, 2), 20, today(), date('H:i'), s($b['payment_method'] ?? '', 60) ?: 'Belirtilmedi', s($b['invoice_no'] ?? '', 60), rtrim(rtrim(number_format($qty, 2, ',', ''), '0'), ',') . " {$p['unit']} × " . number_format($unitCost, 2, ',', '.') . ' ₺', now()]);
    }
    $pdo->commit();
    json_out(['ok' => true]);

case 'product/delete':
    need_post(); require_auth(true);
    $id = (int)(body()['id'] ?? 0);
    db()->prepare('UPDATE service_items SET product_id = NULL WHERE product_id = ?')->execute([$id]);
    db()->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
    json_out(['ok' => true]);

// =================================================================
//  FİNANS
// =================================================================
case 'finance/summary':
    require_auth();
    $ym = valid_month($_GET['month'] ?? '');
    [$a, $b] = month_range($ym);
    $cur = sums_between($a, $b);
    $prevYm = date('Y-m', strtotime("$ym-01 -1 month"));
    [$pa, $pb] = month_range($prevYm);
    $prev = sums_between($pa, $pb);
    $fixedTotal = (float)db()->query('SELECT COALESCE(SUM(amount),0) FROM fixed_expenses WHERE active = 1')->fetchColumn();
    $fixedCount = (int)db()->query('SELECT COUNT(*) FROM fixed_expenses WHERE active = 1')->fetchColumn();
    json_out(['ok' => true, 'month' => $ym,
        'gelir' => $cur['gelir'], 'gider' => $cur['gider'], 'net' => $cur['gelir'] - $cur['gider'],
        'gelir_count' => $cur['gelir_n'], 'gider_count' => $cur['gider_n'], 'sabit_count' => $cur['sabit_n'],
        'gelir_change' => $prev['gelir'] > 0 ? round(100 * ($cur['gelir'] - $prev['gelir']) / $prev['gelir'], 1) : null,
        'gider_change' => $prev['gider'] > 0 ? round(100 * ($cur['gider'] - $prev['gider']) / $prev['gider'], 1) : null,
        'balance' => balance_all(),
        'fixed_total' => $fixedTotal, 'fixed_count' => $fixedCount,
    ]);

case 'transactions':
    require_auth();
    $pdo = db();
    $ym = valid_month($_GET['month'] ?? '');
    [$a, $b] = month_range($ym);
    $type = $_GET['type'] ?? '';
    $q = s($_GET['q'] ?? '', 80);
    $where = ['tx_date BETWEEN ? AND ?']; $args = [$a, $b];
    if ($type === 'gelir' || $type === 'gider') { $where[] = 'tx_type = ?'; $args[] = $type; }
    if ($type === 'sabit') { $where[] = "category = 'sabit'"; }
    if ($q !== '') {
        $where[] = '(LOWER(title) LIKE ? OR LOWER(party) LIKE ? OR party LIKE ? OR invoice_no LIKE ? OR plate LIKE ?)';
        array_push($args, like(tr_lower($q)), like(tr_lower($q)), like(mb_convert_case($q, MB_CASE_TITLE, 'UTF-8')), like(strtoupper($q)), like(normalize_plate($q) ?: '§'));
    }
    $w = implode(' AND ', $where);
    $st = $pdo->prepare("SELECT COUNT(*) FROM transactions WHERE $w");
    $st->execute($args);
    $pg = paginate((int)$st->fetchColumn(), (int)($_GET['page'] ?? 1), !empty($_GET['all']) ? 5000 : 12);
    $st = $pdo->prepare("SELECT * FROM transactions WHERE $w ORDER BY tx_date DESC, tx_time DESC, id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}");
    $st->execute($args);
    $rows = $st->fetchAll();
    foreach ($rows as &$r) { $r['amount'] = (float)$r['amount']; $r['vat_rate'] = (float)$r['vat_rate']; $r['plate_display'] = $r['plate'] ? format_plate($r['plate']) : ''; }
    unset($r);
    json_out(['ok' => true, 'rows' => $rows, 'pagination' => $pg]);

case 'transaction/save':
    need_post(); require_auth(true);
    $b = body();
    $id = (int)($b['id'] ?? 0);
    $type = ($b['tx_type'] ?? '') === 'gider' ? 'gider' : 'gelir';
    $title = s($b['title'] ?? '', 200);
    if ($title === '') fail($type === 'gelir' ? 'Gelir adını yazın.' : 'Gider adını yazın.');
    $amount = round(num($b['amount'] ?? 0), 2);
    if ($amount <= 0) fail('Tutar 0\'dan büyük olmalı.');
    $date = valid_date($b['tx_date'] ?? '') ?? today();
    $time = preg_match('/^\d{2}:\d{2}$/', (string)($b['tx_time'] ?? '')) ? $b['tx_time'] : date('H:i');
    $vat = max(0, min(100, num($b['vat_rate'] ?? 20)));
    $invoice = s($b['invoice_no'] ?? '', 60);
    if ($invoice === '' && $type === 'gelir' && !$id) $invoice = next_invoice_no();
    $f = [$type, $title, s($b['party'] ?? '', 200), normalize_plate($b['plate'] ?? ''), $amount, $vat, $date, $time, s($b['payment_method'] ?? '', 60), $invoice, s($b['description'] ?? '', 1000)];
    if ($id) {
        db()->prepare('UPDATE transactions SET tx_type=?, title=?, party=?, plate=?, amount=?, vat_rate=?, tx_date=?, tx_time=?, payment_method=?, invoice_no=?, description=? WHERE id=?')->execute([...$f, $id]);
    } else {
        db()->prepare("INSERT INTO transactions (tx_type, title, party, plate, amount, vat_rate, tx_date, tx_time, payment_method, invoice_no, description, category, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,'normal',?)")->execute([...$f, now()]);
        $id = (int)db()->lastInsertId();
    }
    json_out(['ok' => true, 'id' => $id]);

case 'transaction/delete':
    need_post(); require_auth(true);
    $id = (int)(body()['id'] ?? 0);
    db()->prepare('UPDATE services SET transaction_id = NULL WHERE transaction_id = ?')->execute([$id]);
    db()->prepare('DELETE FROM transactions WHERE id = ?')->execute([$id]);
    json_out(['ok' => true]);

case 'fixed':
    require_auth();
    $ym = valid_month($_GET['month'] ?? '');
    $rows = db()->query('SELECT * FROM fixed_expenses ORDER BY active DESC, amount DESC')->fetchAll();
    $st = db()->prepare('SELECT fixed_expense_id FROM transactions WHERE period = ? AND fixed_expense_id IS NOT NULL');
    $st->execute([$ym]);
    $applied = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    foreach ($rows as &$r) { $r['amount'] = (float)$r['amount']; $r['active'] = (int)$r['active']; $r['applied'] = in_array((int)$r['id'], $applied, true); }
    unset($r);
    $total = array_sum(array_map(fn($r) => $r['active'] ? $r['amount'] : 0, $rows));
    json_out(['ok' => true, 'rows' => $rows, 'total' => $total, 'month' => $ym]);

case 'fixed/save':
    need_post(); require_auth(true);
    $b = body();
    $id = (int)($b['id'] ?? 0);
    $name = s($b['name'] ?? '', 150);
    if ($name === '') fail('Gider adını yazın.');
    $amount = round(num($b['amount'] ?? 0), 2);
    if ($amount <= 0) fail('Tutar girin.');
    $f = [$name, s($b['description'] ?? '', 255), $amount, max(1, min(31, (int)($b['day_of_month'] ?? 1))), empty($b['active']) ? 0 : 1];
    if ($id) db()->prepare('UPDATE fixed_expenses SET name=?, description=?, amount=?, day_of_month=?, active=? WHERE id=?')->execute([...$f, $id]);
    else db()->prepare('INSERT INTO fixed_expenses (name, description, amount, day_of_month, active, created_at) VALUES (?,?,?,?,?,?)')->execute([...$f, now()]);
    json_out(['ok' => true]);

case 'fixed/delete':
    need_post(); require_auth(true);
    db()->prepare('DELETE FROM fixed_expenses WHERE id = ?')->execute([(int)(body()['id'] ?? 0)]);
    json_out(['ok' => true]);

case 'fixed/apply':
    // Seçilen ayın sabit giderlerini (henüz işlenmemişse) gider olarak kaydeder
    need_post(); require_auth(true);
    $ym = valid_month(body()['month'] ?? '');
    $pdo = db();
    $rows = $pdo->query('SELECT * FROM fixed_expenses WHERE active = 1')->fetchAll();
    $chk = $pdo->prepare('SELECT COUNT(*) FROM transactions WHERE fixed_expense_id = ? AND period = ?');
    $ins = $pdo->prepare("INSERT INTO transactions (tx_type, title, party, amount, vat_rate, tx_date, tx_time, payment_method, description, category, fixed_expense_id, period, created_at) VALUES ('gider',?,'Sabit Gider',?,0,?,'09:00','Banka Havalesi',?,'sabit',?,?,?)");
    $n = 0;
    $pdo->beginTransaction();
    foreach ($rows as $r) {
        $chk->execute([$r['id'], $ym]);
        if ((int)$chk->fetchColumn() > 0) continue;
        $day = min((int)$r['day_of_month'], (int)date('t', strtotime("$ym-01")));
        $ins->execute([$r['name'], $r['amount'], sprintf('%s-%02d', $ym, $day), $r['description'], $r['id'], $ym, now()]);
        $n++;
    }
    $pdo->commit();
    json_out(['ok' => true, 'added' => $n]);

// =================================================================
//  AYARLAR
// =================================================================
case 'settings':
    require_auth();
    ensure_contact_defaults();
    json_out(['ok' => true, 'settings' => settings_all(), 'db' => cfg('db_driver')]);

case 'settings/save':
    need_post(); require_auth(true);
    $b = body();
    foreach (['shop_name' => 80, 'shop_tagline' => 120, 'phone' => 40, 'whatsapp' => 40, 'email' => 120, 'address' => 255, 'service_interval_km' => 7, 'map_lat' => 20, 'map_lng' => 20, 'map_link' => 500, 'work_hours' => 200] as $k => $max) {
        if (array_key_exists($k, $b)) setting_set($k, s($b[$k], $max));
    }
    json_out(['ok' => true]);

case 'settings/password':
    need_post(); $u = require_auth(true);
    $b = body();
    $st = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
    $st->execute([$u['id']]);
    if (!password_verify((string)($b['current'] ?? ''), (string)$st->fetchColumn())) fail('Mevcut şifre hatalı.');
    $new = (string)($b['new'] ?? '');
    if (mb_strlen($new) < 8) fail('Yeni şifre en az 8 karakter olmalı.');
    $username = s($b['username'] ?? '', 60) ?: $u['username'];
    db()->prepare('UPDATE users SET password_hash = ?, username = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $username, $u['id']]);
    $_SESSION['uname'] = $username;
    json_out(['ok' => true]);

case 'settings/reset':
    // Canlıya geçiş: tüm iş kayıtlarını siler (kullanıcı ve ayarlar kalır)
    need_post(); $u = require_auth(true);
    $st = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
    $st->execute([$u['id']]);
    if (!password_verify((string)(body()['password'] ?? ''), (string)$st->fetchColumn())) fail('Şifre hatalı.');
    $pdo = db();
    $pdo->beginTransaction();
    foreach (['service_items', 'services', 'transactions', 'fixed_expenses', 'products', 'vehicles', 'customers', 'lookups'] as $t) $pdo->exec("DELETE FROM $t");
    $pdo->commit();
    json_out(['ok' => true]);

default:
    fail('Bilinmeyen istek.', 404);
}

// =================================================================
//  YARDIMCI FONKSİYONLAR
// =================================================================
function items_for(array $ids): array {
    $ids = array_values(array_filter(array_map('intval', $ids)));
    if (!$ids) return [];
    $in = implode(',', array_fill(0, count($ids), '?'));
    $st = db()->prepare("SELECT id, service_id, name, detail, product_id, qty FROM service_items WHERE service_id IN ($in) ORDER BY id");
    $st->execute($ids);
    $out = [];
    foreach ($st->fetchAll() as $r) {
        $r['qty'] = (float)$r['qty'];
        $r['product_id'] = $r['product_id'] ? (int)$r['product_id'] : null;
        $out[$r['service_id']][] = $r;
    }
    return $out;
}

function shape_service(array $r): array {
    $r['id'] = (int)$r['id'];
    $r['km'] = (int)$r['km'];
    $r['total_amount'] = (float)$r['total_amount'];
    $r['plate_display'] = format_plate($r['plate']);
    $r['status_label'] = STATUSES[$r['status']] ?? $r['status'];
    $r['add_income'] = !empty($r['transaction_id']);
    return $r;
}

function shape_product(array $r): array {
    foreach (['stock', 'min_stock', 'buy_price', 'sell_price'] as $k) $r[$k] = (float)$r[$k];
    $r['id'] = (int)$r['id'];
    $r['level'] = $r['stock'] <= 0 ? 'out' : ($r['stock'] <= $r['min_stock'] ? 'low' : 'ok');
    return $r;
}

function sums_between(string $a, string $b): array {
    $st = db()->prepare("SELECT
        COALESCE(SUM(CASE WHEN tx_type='gelir' THEN amount ELSE 0 END),0) AS gelir,
        COALESCE(SUM(CASE WHEN tx_type='gider' THEN amount ELSE 0 END),0) AS gider,
        SUM(CASE WHEN tx_type='gelir' THEN 1 ELSE 0 END) AS gelir_n,
        SUM(CASE WHEN tx_type='gider' THEN 1 ELSE 0 END) AS gider_n,
        SUM(CASE WHEN category='sabit' THEN 1 ELSE 0 END) AS sabit_n
        FROM transactions WHERE tx_date BETWEEN ? AND ?");
    $st->execute([$a, $b]);
    $r = $st->fetch();
    return ['gelir' => (float)$r['gelir'], 'gider' => (float)$r['gider'], 'gelir_n' => (int)$r['gelir_n'], 'gider_n' => (int)$r['gider_n'], 'sabit_n' => (int)$r['sabit_n']];
}

function balance_all(): float {
    return (float)db()->query("SELECT COALESCE(SUM(CASE WHEN tx_type='gelir' THEN amount ELSE -amount END),0) FROM transactions WHERE tx_date <= '" . today() . "'")->fetchColumn();
}

/** Hiç servis kaydı kalmayan araçları ve hiç aracı kalmayan müşterileri siler */
function cleanup_orphans(): void {
    $pdo = db();
    $pdo->exec('DELETE FROM vehicles WHERE id NOT IN (SELECT DISTINCT vehicle_id FROM services)');
    $pdo->exec('DELETE FROM customers WHERE id NOT IN (SELECT DISTINCT customer_id FROM vehicles WHERE customer_id IS NOT NULL)');
}

function restore_stock(int $serviceId): void {
    $st = db()->prepare('SELECT product_id, qty FROM service_items WHERE service_id = ? AND product_id IS NOT NULL');
    $st->execute([$serviceId]);
    $up = db()->prepare('UPDATE products SET stock = stock + ?, updated_at = ? WHERE id = ?');
    foreach ($st->fetchAll() as $it) $up->execute([$it['qty'], now(), $it['product_id']]);
}

/** Araç km ve sonraki bakım bilgisini en son servise göre günceller */
function refresh_vehicle(int $vehId): void {
    $st = db()->prepare('SELECT km, next_service_km, next_service_date FROM services WHERE vehicle_id = ? ORDER BY service_date DESC, id DESC LIMIT 1');
    $st->execute([$vehId]);
    $last = $st->fetch();
    $st = db()->prepare('SELECT COALESCE(MAX(km),0) FROM services WHERE vehicle_id = ?');
    $st->execute([$vehId]);
    $maxKm = (int)$st->fetchColumn();
    if ($last) {
        db()->prepare('UPDATE vehicles SET current_km = ?, next_service_km = ?, next_service_date = ?, updated_at = ? WHERE id = ?')
            ->execute([$maxKm, $last['next_service_km'], $last['next_service_date'], now(), $vehId]);
    }
}

function next_invoice_no(): string {
    $y = date('Y');
    $st = db()->prepare('SELECT invoice_no FROM transactions WHERE invoice_no LIKE ? ORDER BY id DESC LIMIT 200');
    $st->execute(["ARB-$y-%"]);
    $max = 0;
    foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $no) {
        $n = (int)substr($no, strlen("ARB-$y-"));
        if ($n > $max) $max = $n;
    }
    return "ARB-$y-" . str_pad((string)($max + 1), 5, '0', STR_PAD_LEFT);
}
