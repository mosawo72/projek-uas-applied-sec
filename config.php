<?php
// config.php - Konfigurasi Utama & Keamanan Aplikasi Torta Shop (OWASP Top 10:2025)

declare(strict_types=1);

define('APP_NAME', 'Torta Shop - Toko Kue Online');
define('APP_URL', 'http://127.0.0.1:8000');
define('BASE_DIR', __DIR__);
define('DB_FILE', BASE_DIR . '/database/torta.sqlite');
define('UPLOAD_DIR', BASE_DIR . '/uploads');

// A10:2025 - Sembunyikan error/stack-trace mentah dari pengguna, catat ke log server
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');

// A10:2025 - Global Exception Handler (Fail-Closed & Tanpa Kebocoran Informasi Teknis)
set_exception_handler(function (Throwable $e): void {
    error_log('[TortaShop Exception] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Kesalahan Sistem</title></head><body>'
       . '<h2>Terjadi Kesalahan pada Server</h2>'
       . '<p>Permintaan Anda tidak dapat diproses saat ini. Silakan coba beberapa saat lagi.</p>'
       . '<p><a href="/index.php">Kembali ke Beranda</a></p>'
       . '</body></html>';
    exit;
});

// A04 & A07:2025 - Keamanan Sesi PHP
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') === '443');
ini_set('session.cookie_httponly', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.cookie_secure', $isHttps ? '1' : '0');
ini_set('session.gc_maxlifetime', '28800'); // 8 Jam

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// A02:2025 - Security Response Headers (Strict CSP tanpa unsafe-inline)
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: no-referrer");
header("Permissions-Policy: geolocation=(), microphone=(), camera=()");
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; font-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self';");
