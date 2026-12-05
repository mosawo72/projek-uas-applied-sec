<?php
// router.php - Router Keamanan untuk PHP Built-in Server (OWASP A01 & A02)
// Jalankan dengan: php -S 127.0.0.1:8000 router.php

declare(strict_types=1);

$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$normalized = str_replace('\\', '/', $uriPath);

// Blokir akses langsung ke direktori/file sensitif & non-publik
$blockedPatterns = [
    '#^/(database|includes|docs|\.git)(/|$)#i',
    '#^/(config\.php|router\.php|README\.md|\.gitignore)$#i',
    '#\.(sqlite|sqlite-shm|sqlite-wal|sql|docx|pptx|md|log|htaccess)$#i',
];

foreach ($blockedPatterns as $pattern) {
    if (preg_match($pattern, $normalized)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo '403 Forbidden';
        exit;
    }
}

// Proteksi folder uploads: hanya izinkan file gambar statis, tolak eksekusi skrip lain
if (preg_match('#^/uploads/(.*)$#i', $normalized, $m)) {
    $file = $m[1];
    $target = __DIR__ . '/uploads/' . basename($file);
    if ($file === '' || strpos($file, '/') !== false || strpos($file, '..') !== false || !preg_match('/^[a-f0-9]+\.(jpg|jpeg|png|webp)$/i', $file) || !is_file($target)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo '403 Forbidden';
        exit;
    }
    $ext = strtolower(pathinfo($target, PATHINFO_EXTENSION));
    $mimes = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
    header('Content-Type: ' . $mimes[$ext]);
    header('X-Content-Type-Options: nosniff');
    readfile($target);
    exit;
}

// Layani file PHP atau aset statis di root/assets/admin secara aman
$targetFile = realpath(__DIR__ . $normalized);
$baseReal = realpath(__DIR__);
if ($targetFile && $baseReal && strpos($targetFile, $baseReal) === 0) {
    if (is_dir($targetFile) && is_file($targetFile . DIRECTORY_SEPARATOR . 'index.php')) {
        require $targetFile . DIRECTORY_SEPARATOR . 'index.php';
        exit;
    }
    if (is_file($targetFile)) {
        if (pathinfo($targetFile, PATHINFO_EXTENSION) === 'php') {
            require $targetFile;
            exit;
        }
        return false;
    }
}

http_response_code(404);
header('Content-Type: text/html; charset=utf-8');
echo '<h1>404 Not Found</h1><p>Halaman tidak ditemukan.</p><a href="/index.php">Kembali ke Beranda</a>';
