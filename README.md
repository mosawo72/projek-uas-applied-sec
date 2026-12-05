# Torta Shop — Toko Penjualan dan Pembelian Kue

Aplikasi web e-commerce dan manajemen toko kue yang dibangun menggunakan **PHP Native (Modern PDO)** dengan mematuhi **Guideline OWASP Top 10:2025**.

---

## Panduan Menjalankan Aplikasi

Aplikasi menggunakan server bawaan PHP (Built-in Web Server) dengan `router.php` untuk memblokir akses langsung ke file sensitif (`/database`, `/includes`, dll.):

1. Pastikan Anda berada di direktori proyek ini.
2. Jalankan perintah:
   ```bash
   C:\xampp\php\php.exe -S 127.0.0.1:8000 router.php
   ```
   *(atau cukup `php -S 127.0.0.1:8000 router.php` jika PHP sudah terdaftar di PATH lingkungan Anda).*
3. Buka browser dan akses: http://127.0.0.1:8000

---

## Akun Login Bawaan (Demo)

| Role / Peran | Alamat Email | Kata Sandi | Deskripsi Hak Akses |
| :--- | :--- | :--- | :--- |
| **Administrator** | `admin@torta.id` | `Admin12345678!` | Akses Penuh: Master User (Ubah Role), Audit Log, Tambah Barang, Tambah Kategori, PO Pemasok, Laporan PDF. |
| **Pegawai** | `pegawai@torta.id` | `Pegawai12345678!` | Akses Toko: Tambah Barang, Tambah Kategori, Pembelian/PO, Konfirmasi Pembayaran Kasir, Laporan PDF. |
| **Customer** | `customer@torta.id` | `Customer12345678!` | Akses Pelanggan: Belanja Katalog, Keranjang, Checkout Pemesanan, Riwayat dan Batalkan Pesanan. |

*(Anda juga dapat mendaftarkan akun baru langsung via menu Daftar di pojok kanan atas).*

---

## Struktur Folder Proyek

```text
d:\Projek applied security\
|-- admin/                            # Panel Khusus Administrator dan Pegawai
|   |-- audit_logs.php                # Audit Log dan Peringatan Keamanan (Admin Only)
|   |-- categories.php                # Tambah Kategori
|   |-- export_pdf.php                # Download Laporan PDF (FPDF Library)
|   |-- index.php                     # Dashboard dan Operasional Kasir
|   |-- products.php                  # Tambah Barang (CRUD dan Upload Foto)
|   |-- purchases.php                 # Pembelian ke Pemasok / Supplier (PO)
|   |-- report.php                    # Laporan Penjualan (Cetak PDF)
|   `-- users.php                     # Master User dan Pengaturan Role (Admin Only)
|-- assets/                           # CSS, JS, Gambar Statis
|   |-- css/style.css                 # Desain modern dan media print cetak PDF
|   |-- js/main.js                    # Skrip interaksi UI CSP-compliant
|   `-- img/                          # Aset gambar kue dan banner
|-- database/                         # Skema Database dan Proteksi HTTP
|   |-- .htaccess                     # Blokir akses HTTP langsung ke file SQLite
|   |-- schema.sql                    # Skema SQLite / SQL
|   `-- torta.sqlite                  # Berkas database runtime SQLite
|-- docs/                             # Folder Catatan dan Dokumentasi
|-- includes/                         # Modul dan Fungsi Inti (Security dan DB)
|   |-- .htaccess                     # Blokir akses HTTP langsung ke modul internal
|   |-- auth.php                      # RBAC, Sinkronisasi Sesi DB, Verifikasi Role
|   |-- db.php                        # Koneksi Database PDO (Anti SQLi)
|   |-- footer.php                    # Layout Footer
|   |-- fpdf/                         # Library Resmi FPDF v1.86 (tanpa folder demo)
|   |-- header.php                    # Layout Header dan Navbar Navigasi
|   `-- security.php                  # CSRF, XSS filter, Brute-Force Rate Limiter
|-- uploads/                          # Folder Upload Foto Barang dan Avatar
|   `-- .htaccess                     # Proteksi pencegahan eksekusi PHP (A08:2025)
|-- cart.php                          # Keranjang Belanja
|-- checkout.php                      # Checkout dan Pemesanan Kue
|-- config.php                        # Konfigurasi Aplikasi, Global Exception Handler, CSP
|-- debug.php                         # Ringkasan Status Server dan Indikator OWASP 2025
|-- index.php                         # Beranda dan Katalog Kue Unggulan
|-- login.php                         # Halaman Masuk
|-- logout.php                        # Keluar Sesi via POST + CSRF
|-- orders.php                        # Riwayat Pesanan Customer dan Pembatalan
|-- product_detail.php                # Rincian Produk dan Masuk Keranjang
|-- products.php                      # Katalog Lengkap dan Filter Kategori
|-- profile.php                       # Profil Pengguna dan Ganti Sandi Aman
|-- register.php                      # Pendaftaran Akun (Password Policy 12-128 char)
|-- router.php                        # Router Keamanan untuk PHP Built-in Server
|-- search.php                        # Pencarian Barang Bebas SQLi
|-- upload_avatar.php                 # Handler Unggah Foto Profil
`-- README.md                         # Dokumentasi Proyek
```

---

## Matriks Kepatuhan OWASP Top 10:2025

1. **A01:2025 - Broken Access Control:**
   - Role-Based Access Control (RBAC) via `require_admin()` dan `require_staff()` dengan sinkronisasi ulang role/status aktif langsung ke database pada setiap request (`sync_auth_session()`).
   - Pencegahan IDOR / BOLA pada `orders.php` (`WHERE id = ? AND user_id = ?`).
   - Perlindungan CSRF (`verify_csrf_token` dengan `hash_equals`) pada seluruh formulir mutasi termasuk `logout.php` (`POST`).
   - Pemblokiran akses langsung ke `/database/`, `/includes/`, dan file non-publik lewat `router.php` dan `.htaccess`.

2. **A02:2025 - Security Misconfiguration:**
   - Security Headers lengkap di `config.php`: `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: no-referrer`, `Permissions-Policy`, serta `Content-Security-Policy` ketat (`script-src 'self'; style-src 'self'` tanpa `'unsafe-inline'`).
   - `display_errors = 0` dan `log_errors = 1`.

3. **A03:2025 - Software Supply Chain Failures:**
   - Minim dependensi pihak ketiga (zero composer/npm bloat).
   - Library PDF terverifikasi menggunakan FPDF v1.86 (`includes/fpdf/fpdf.php`, SHA-256: `BC39714B133821300D5DB438F5B33C8586F650A6BEB21FED93375C4CB6A16739`), dengan folder `tutorial/`, `doc/`, dan `makefont/` dihapus.

4. **A04:2025 - Cryptographic Failures:**
   - Password di-hash menggunakan `PASSWORD_BCRYPT` dan diverifikasi via `password_verify()`.
   - Token CSRF & nama file upload dibuat menggunakan CSPRNG `random_bytes()`.
   - Session Cookie dikonfigurasi `HttpOnly`, `use_strict_mode`, `SameSite=Strict`, serta `Secure` otomatis aktif pada HTTPS.

5. **A05:2025 - Injection:**
   - Seluruh query database menggunakan **PDO Parameterized Prepared Statements**.
   - Seluruh output string di-escape menggunakan helper `e()` (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`) untuk mencegah XSS.

6. **A06:2025 - Insecure Design:**
   - Transaksi stok atomik (`beginTransaction()`, `commit()`, `rollBack()`) pada checkout, pembatalan pesanan, dan penerimaan PO.
   - Penolakan kuantitas nol/negatif di keranjang belanja (`cart.php`) serta pembatasan rate limit pada login dan registrasi.

7. **A07:2025 - Authentication Failures:**
   - Kebijakan kata sandi 12–128 karakter saat registrasi dan ganti sandi.
   - Wajib verifikasi kata sandi saat ini ketika mengubah password di `profile.php`, disertai `session_regenerate_id(true)`.

8. **A08:2025 - Software or Data Integrity Failures:**
   - Validasi upload gambar menggunakan `finfo` (MIME asli), `getimagesize()` (struktur & dimensi maks 4096px), whitelist ekstensi, pengacakan nama file, serta proteksi `uploads/.htaccess` (`php_flag engine off`).

9. **A09:2025 - Security Logging and Alerting Failures:**
   - Pencatatan terpusat ke tabel `audit_logs` mencakup login sukses/gagal, registrasi, `ACCESS_DENIED_403`, `CSRF_FAILED`, perubahan password/role, pesanan, dan PO.
   - Halaman pemantauan dan peringatan insiden keamanan tersedia untuk Administrator di `/admin/audit_logs.php`.

10. **A10:2025 - Mishandling of Exceptional Conditions:**
    - Global Exception Handler (`set_exception_handler`) di `config.php` memastikan kegagalan tak terduga bersifat *fail-closed* tanpa menampilkan stack trace atau informasi teknis SQLite ke pengguna.
    - Penanganan `try/catch (PDOException)` pada operasi database serta validasi input format tanggal (`valid_date()`).
