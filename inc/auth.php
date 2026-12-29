<?php
if (!defined('ARBEN')) { http_response_code(403); exit; }

function start_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') == 443);
    session_name('ARBENSESS');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function current_user(): ?array {
    start_session();
    if (empty($_SESSION['uid'])) return null;
    // 8 saat işlem yapılmazsa oturum kapanır
    if (!empty($_SESSION['last']) && time() - $_SESSION['last'] > 8 * 3600) {
        logout_user();
        return null;
    }
    $_SESSION['last'] = time();
    return ['id' => $_SESSION['uid'], 'username' => $_SESSION['uname'], 'full_name' => $_SESSION['fname'] ?? ''];
}

function csrf_token(): string {
    start_session();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function require_auth(bool $write = false): array {
    $u = current_user();
    if (!$u) fail('Oturum süreniz doldu. Lütfen tekrar giriş yapın.', 401);
    if ($write) {
        $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!$sent || !hash_equals(csrf_token(), $sent)) fail('Güvenlik doğrulaması başarısız. Sayfayı yenileyin.', 419);
    }
    return $u;
}

function login_user(string $username, string $password): ?array {
    start_session();
    // Basit kaba-kuvvet koruması: oturum başına 10 hatalı denemede 5 dk bekleme
    $_SESSION['fails'] = $_SESSION['fails'] ?? 0;
    if ($_SESSION['fails'] >= 10 && time() - ($_SESSION['fail_at'] ?? 0) < 300) {
        fail('Çok fazla hatalı deneme. 5 dakika sonra tekrar deneyin.', 429);
    }
    // IP bazlı koruma: 15 dakikada 15 hatalı deneme
    $ipKey = 'L:' . client_ip();
    db()->prepare('DELETE FROM lookups WHERE created_at < ?')->execute([time() - 900]);
    $c = db()->prepare('SELECT COUNT(*) FROM lookups WHERE ip = ?');
    $c->execute([$ipKey]);
    if ((int)$c->fetchColumn() >= 15) fail('Çok fazla hatalı deneme. 15 dakika sonra tekrar deneyin.', 429);

    $st = db()->prepare('SELECT * FROM users WHERE username = ?');
    $st->execute([$username]);
    $u = $st->fetch();
    if (!$u || !password_verify($password, $u['password_hash'])) {
        db()->prepare('INSERT INTO lookups (ip, created_at) VALUES (?,?)')->execute([$ipKey, time()]);
        $_SESSION['fails']++;
        $_SESSION['fail_at'] = time();
        usleep(400000);
        return null;
    }
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    $_SESSION['uname'] = $u['username'];
    $_SESSION['fname'] = $u['full_name'];
    $_SESSION['last'] = time();
    $_SESSION['fails'] = 0;
    unset($_SESSION['csrf']);
    return ['id' => (int)$u['id'], 'username' => $u['username'], 'full_name' => $u['full_name']];
}

function logout_user(): void {
    start_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
