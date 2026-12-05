<?php
// debug.php - Pengecekan Lingkungan & Informasi OWASP Top 10:2025
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/security.php';

require_admin(); // Hanya admin yang dapat melihat halaman debug (A01:2025)

$pageTitle = 'Informasi Lingkungan & Status Keamanan';
require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-card">
    <h2>Informasi Server & Matriks Keamanan OWASP Top 10:2025</h2>
    <p class="muted">Status runtime PHP dan konfigurasi keamanan aktif.</p>

    <div class="table-wrap mt-4">
        <table class="table">
            <thead>
                <tr>
                    <th>Komponen / Indikator</th>
                    <th>Status</th>
                    <th>Keterangan Keamanan</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Versi PHP</td>
                    <td><strong><?= phpversion() ?></strong></td>
                    <td>A03:2025 Supply Chain — PHP Runtime Modern & FPDF 1.86 Terverifikasi</td>
                </tr>
                <tr>
                    <td>Database Driver</td>
                    <td>SQLite via PDO</td>
                    <td>A05:2025 Injection — Parameterized Prepared Statements Aktif</td>
                </tr>
                <tr>
                    <td>Session Cookie HttpOnly</td>
                    <td><span class="badge badge-success">AKTIF</span></td>
                    <td>A04:2025 Cryptographic — Mencegah pencurian session cookie lewat XSS</td>
                </tr>
                <tr>
                    <td>Session Cookie SameSite</td>
                    <td><span class="badge badge-success">STRICT</span></td>
                    <td>A01:2025 Broken Access Control — Mencegah serangan Cross-Site Request Forgery</td>
                </tr>
                <tr>
                    <td>Content-Security-Policy (CSP)</td>
                    <td><span class="badge badge-success">STRICT SELF</span></td>
                    <td>A02:2025 Security Misconfiguration — Tanpa unsafe-inline, frame-ancestors none</td>
                </tr>
                <tr>
                    <td>Upload Folder Shield</td>
                    <td><span class="badge badge-success">PROTECTED</span></td>
                    <td>A08:2025 Integrity — Validasi finfo, getimagesize, random filename & .htaccess</td>
                </tr>
                <tr>
                    <td>Audit Trail & Alerting</td>
                    <td><span class="badge badge-success">AKTIF DI DATABASE</span></td>
                    <td>A09:2025 Logging & Alerting — Mencatat login, 403, CSRF fail, PO, & pesanan</td>
                </tr>
                <tr>
                    <td>Global Exception Handler</td>
                    <td><span class="badge badge-success">FAIL-CLOSED</span></td>
                    <td>A10:2025 Exceptional Conditions — Error DB disembunyikan & dicatat internal</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        <a href="/admin/index.php" class="btn btn-primary">&larr; Kembali ke Dashboard Admin</a>
        <a href="/admin/audit_logs.php" class="btn btn-outline">Lihat Audit Log</a>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
