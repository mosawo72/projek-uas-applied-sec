<?php
// includes/security.php - Helper Keamanan Komprehensif (OWASP Top 10:2025)

declare(strict_types=1);
require_once __DIR__ . '/../config.php';

// A01:2025 - CSRF Token Generator & Validator
function get_csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token(?string $token): bool {
    $valid = !empty($_SESSION['csrf_token']) && !empty($token) && hash_equals($_SESSION['csrf_token'], $token);
    if (!$valid) {
        global $pdo;
        if (isset($pdo) && $pdo instanceof PDO) {
            $uri = $_SERVER['REQUEST_URI'] ?? 'unknown';
            log_audit($pdo, $_SESSION['user']['id'] ?? null, 'CSRF_FAILED', 'Validasi token CSRF gagal pada ' . $uri);
        }
    }
    return $valid;
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(get_csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

// A05:2025 - Sanitasi Output (Mencegah XSS)
function e(?string $string): string {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

// Validasi format tanggal YYYY-MM-DD (A06 & A10:2025)
function valid_date(?string $date): bool {
    if ($date === null || $date === '') {
        return false;
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return false;
    }
    [$y, $m, $d] = array_map('intval', explode('-', $date));
    return checkdate($m, $d, $y);
}

// Format Rupiah
function rp(int|float $angka): string {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

// A06 & A07:2025 - Rate Limiting Umum (Login, Register, dll.)
function check_rate_limit(PDO $pdo, string $key, int $maxAttempts = 5, int $window = 900): bool {
    $now = time();
    $pdo->prepare("DELETE FROM login_attempts WHERE last_attempt < ?")->execute([$now - $window]);

    $stmt = $pdo->prepare("SELECT attempts FROM login_attempts WHERE ip_key = ?");
    $stmt->execute([$key]);
    $row = $stmt->fetch();

    if ($row && (int)$row['attempts'] >= $maxAttempts) {
        return false;
    }
    return true;
}

function record_rate_limit(PDO $pdo, string $key): void {
    $now = time();
    $stmt = $pdo->prepare("INSERT INTO login_attempts (ip_key, attempts, last_attempt) VALUES (?, 1, ?)
        ON CONFLICT(ip_key) DO UPDATE SET attempts = attempts + 1, last_attempt = ?");
    $stmt->execute([$key, $now, $now]);
}

function reset_rate_limit(PDO $pdo, string $key): void {
    $pdo->prepare("DELETE FROM login_attempts WHERE ip_key = ?")->execute([$key]);
}

function check_login_rate_limit(PDO $pdo, string $ip): bool {
    return check_rate_limit($pdo, 'login_' . $ip, 5, 900);
}

function record_failed_login(PDO $pdo, string $ip): void {
    record_rate_limit($pdo, 'login_' . $ip);
}

function reset_login_attempts(PDO $pdo, string $ip): void {
    reset_rate_limit($pdo, 'login_' . $ip);
}

// A09:2025 - Security Audit Logging
function log_audit(PDO $pdo, ?int $userId, string $action, string $details = ''): void {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $stmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
        $stmt->execute([$userId, $action, mb_substr($details, 0, 500), $ip]);
    } catch (Throwable $t) {
        error_log('[TortaShop Audit Error] ' . $t->getMessage());
    }
}

// A08:2025 - File Upload Sanitization & Validator
function validate_and_upload_image(array $file, string $targetFolder = UPLOAD_DIR): ?string {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception("Gagal mengunggah berkas (kode error: " . (int)$file['error'] . ").");
    }

    // Maksimal 2MB
    if ($file['size'] <= 0 || $file['size'] > 2 * 1024 * 1024) {
        throw new Exception("Ukuran gambar tidak valid atau melebihi batas 2MB.");
    }

    // Cek MIME type dengan finfo asli (bukan ekstensi)
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];

    if (!array_key_exists($mime, $allowedMimes)) {
        throw new Exception("Format berkas tidak valid. Hanya JPG, PNG, dan WebP yang diizinkan.");
    }

    // Re-verify struktur & dimensi gambar asli
    $imageInfo = @getimagesize($file['tmp_name']);
    if ($imageInfo === false || $imageInfo[0] <= 0 || $imageInfo[1] <= 0 || $imageInfo[0] > 4096 || $imageInfo[1] > 4096) {
        throw new Exception("Berkas bukan gambar yang valid atau dimensinya melebihi 4096px.");
    }

    $ext = $allowedMimes[$mime];
    $newFileName = bin2hex(random_bytes(16)) . '.' . $ext;
    $destination = $targetFolder . '/' . $newFileName;

    if (!is_dir($targetFolder)) {
        mkdir($targetFolder, 0755, true);
    }

    // Jika ekstensi GD aktif, re-encode ulang untuk membuang metadata/EXIF/payload tersembunyi
    if (extension_loaded('gd')) {
        $img = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($file['tmp_name']),
            'image/png'  => @imagecreatefrompng($file['tmp_name']),
            'image/webp' => @imagecreatefromwebp($file['tmp_name']),
            default      => false,
        };
        if ($img === false) {
            throw new Exception("Gagal memproses struktur piksel gambar.");
        }
        $saved = match ($mime) {
            'image/jpeg' => imagejpeg($img, $destination, 90),
            'image/png'  => imagepng($img, $destination),
            'image/webp' => imagewebp($img, $destination, 90),
        };
        imagedestroy($img);
        if (!$saved) {
            throw new Exception("Gagal menyimpan gambar yang telah disanitasi.");
        }
    } else {
        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new Exception("Gagal menyimpan gambar di server.");
        }
    }

    return $newFileName;
}
