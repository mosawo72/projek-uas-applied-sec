<?php
// admin/audit_logs.php - Pemantauan Audit Trail & Security Alerting (OWASP A09:2025)
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/security.php';

require_admin(); // Khusus Administrator

// Hitung insiden keamanan 24 jam terakhir untuk mekanisme Alerting (A09:2025)
$alertEvents = ['LOGIN_FAILED', 'ACCESS_DENIED_403', 'CSRF_FAILED', 'PASSWORD_CHANGE_FAILED'];
$placeholders = implode(',', array_fill(0, count($alertEvents), '?'));
$alertStmt = $pdo->prepare("SELECT action, COUNT(*) as total FROM audit_logs WHERE action IN ($placeholders) AND created_at >= datetime('now', '-1 day') GROUP BY action");
$alertStmt->execute($alertEvents);
$alertCounts = $alertStmt->fetchAll(PDO::FETCH_KEY_PAIR);
$totalSecurityAlerts = array_sum($alertCounts);

// Ambil 100 aktivitas log terbaru
$logs = $pdo->query("SELECT a.*, u.email as user_email, u.role as user_role 
                     FROM audit_logs a 
                     LEFT JOIN users u ON a.user_id = u.id 
                     ORDER BY a.id DESC LIMIT 100")->fetchAll();

$pageTitle = 'Audit Log & Peringatan Keamanan';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <h3>Kelola Toko</h3>
        <ul class="admin-nav">
            <li><a href="/admin/index.php">Dashboard</a></li>
            <li><a href="/admin/products.php">Tambah Barang</a></li>
            <li><a href="/admin/categories.php">Tambah Kategori</a></li>
            <li><a href="/admin/purchases.php">Pembelian (PO)</a></li>
            <li><a href="/admin/report.php">Laporan Penjualan</a></li>
            <li><a href="/admin/users.php">Master Pengguna</a></li>
            <li><a href="/admin/audit_logs.php" class="active">Audit Log</a></li>
        </ul>
    </aside>

    <div class="admin-main">
        <div class="section-header">
            <h2>Audit Log & Peringatan Keamanan (OWASP A09:2025)</h2>
            <span class="badge badge-accent">100 Aktivitas Terbaru</span>
        </div>

        <?php if ($totalSecurityAlerts >= 5): ?>
            <div class="alert alert-danger">
                <strong>Peringatan Keamanan (Security Alert):</strong> Terdeteksi <strong><?= (int)$totalSecurityAlerts ?></strong> peristiwa mencurigakan dalam 24 jam terakhir
                (Gagal Login: <?= (int)($alertCounts['LOGIN_FAILED'] ?? 0) ?>,
                Akses Ditolak 403: <?= (int)($alertCounts['ACCESS_DENIED_403'] ?? 0) ?>,
                CSRF Gagal: <?= (int)($alertCounts['CSRF_FAILED'] ?? 0) ?>,
                Gagal Ubah Sandi: <?= (int)($alertCounts['PASSWORD_CHANGE_FAILED'] ?? 0) ?>).
            </div>
        <?php elseif ($totalSecurityAlerts > 0): ?>
            <div class="alert alert-info">
                <strong>Pemantauan Keamanan:</strong> Tercatat <?= (int)$totalSecurityAlerts ?> percobaan ditolak dalam 24 jam terakhir (dalam batas normal).
            </div>
        <?php else: ?>
            <div class="alert alert-success">
                <strong>Status Aman:</strong> Tidak ada peringatan insiden keamanan dalam 24 jam terakhir.
            </div>
        <?php endif; ?>

        <div class="admin-card">
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Waktu (UTC)</th>
                            <th>Aktor</th>
                            <th>Aksi / Event</th>
                            <th>Detail</th>
                            <th>Alamat IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($logs)): ?>
                            <tr><td colspan="5" class="text-center">Belum ada catatan audit.</td></tr>
                        <?php else: ?>
                            <?php foreach ($logs as $log):
                                $isAlert = in_array($log['action'], $alertEvents, true);
                            ?>
                                <tr>
                                    <td><small><?= e($log['created_at']) ?></small></td>
                                    <td>
                                        <?php if (!empty($log['user_email'])): ?>
                                            <strong><?= e($log['user_email']) ?></strong><br>
                                            <small class="muted"><?= e($log['user_role']) ?></small>
                                        <?php else: ?>
                                            <span class="muted">Anonim / Guest</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?= $isAlert ? 'badge-danger' : 'badge-success' ?>">
                                            <?= e($log['action']) ?>
                                        </span>
                                    </td>
                                    <td><?= e($log['details']) ?></td>
                                    <td><code><?= e($log['ip_address']) ?></code></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
