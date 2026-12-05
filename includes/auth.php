<?php
// includes/auth.php - Pengelolaan Autentikasi dan Otorisasi Berbasis Peran (RBAC - OWASP A01 & A07:2025)

declare(strict_types=1);
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';

// Sinkronisasi sesi aktif dengan status & role terbaru di database (A01 & A07:2025)
function sync_auth_session(): void {
    global $pdo;
    if (empty($_SESSION['user']['id']) || !isset($pdo) || !($pdo instanceof PDO)) {
        return;
    }
    try {
        $stmt = $pdo->prepare("SELECT id, name, email, role, avatar, active FROM users WHERE id = ?");
        $stmt->execute([(int)$_SESSION['user']['id']]);
        $fresh = $stmt->fetch();

        if (!$fresh || (int)$fresh['active'] !== 1) {
            // Akun dinonaktifkan atau dihapus -> putuskan sesi segera
            $_SESSION = [];
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_regenerate_id(true);
            }
            $_SESSION['flash_error'] = 'Sesi Anda berakhir karena status akun berubah atau dinonaktifkan.';
            return;
        }

        $_SESSION['user'] = [
            'id'     => (int)$fresh['id'],
            'name'   => $fresh['name'],
            'email'  => $fresh['email'],
            'role'   => $fresh['role'],
            'avatar' => $fresh['avatar'],
        ];
    } catch (Throwable $t) {
        error_log('[TortaShop Auth Sync Error] ' . $t->getMessage());
    }
}

sync_auth_session();

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool {
    return current_user() !== null;
}

function user_role(): ?string {
    return $_SESSION['user']['role'] ?? null;
}

function is_admin(): bool {
    return user_role() === 'administrator';
}

function is_pegawai(): bool {
    return user_role() === 'pegawai';
}

function is_staff(): bool {
    return is_admin() || is_pegawai();
}

function require_login(): void {
    if (!is_logged_in()) {
        $_SESSION['flash_error'] = 'Silakan masuk terlebih dahulu.';
        header('Location: /login.php');
        exit;
    }
}

function require_staff(): void {
    global $pdo;
    require_login();
    if (!is_staff()) {
        if (isset($pdo) && $pdo instanceof PDO) {
            log_audit($pdo, (int)$_SESSION['user']['id'], 'ACCESS_DENIED_403', 'Akses ditolak ke area staff: ' . ($_SERVER['REQUEST_URI'] ?? ''));
        }
        http_response_code(403);
        die('<h1>403 Forbidden</h1><p>Anda tidak memiliki akses ke halaman ini.</p><a href="/index.php">Kembali ke Beranda</a>');
    }
}

function require_admin(): void {
    global $pdo;
    require_login();
    if (!is_admin()) {
        if (isset($pdo) && $pdo instanceof PDO) {
            log_audit($pdo, (int)$_SESSION['user']['id'], 'ACCESS_DENIED_403', 'Akses ditolak ke area administrator: ' . ($_SERVER['REQUEST_URI'] ?? ''));
        }
        http_response_code(403);
        die('<h1>403 Forbidden</h1><p>Hanya Administrator yang memiliki akses ke halaman ini.</p><a href="/index.php">Kembali ke Beranda</a>');
    }
}
