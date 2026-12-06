# RouteTech

Aplikasi perencanaan perangkat **AV, audio, streaming, dan jaringan** berbasis web dengan editor **2D & 3D Workspace**, *Bill of Materials*, *Budget & Packing List*, dan ekspor dokumen (PDF, XLSX, CSV, SVG, DXF, PNG, JSON, QR).  
Backend menggunakan **PHP 8.2 native + PDO (MySQL/MariaDB)**, CSS, dan JavaScript browser (Three.js & QR generator lokal) — **tanpa React, Next.js, Composer, Node server, atau proses build**.

---

## Cara Install di Localhost (XAMPP & phpMyAdmin)

### Persyaratan
- **XAMPP** (PHP 8.1+ / 8.2+ & MySQL / MariaDB) — mendukung **macOS** dan **Windows**
- Browser modern (Chrome, Safari, Firefox, Edge)

### Langkah 1 — Clone / Salin Project ke `htdocs`
Pindahkan atau clone repositori ini ke folder `htdocs` milik XAMPP:

- **macOS:**
  ```bash
  cd /Applications/XAMPP/xamppfiles/htdocs
  git clone https://github.com/vibedevlab-vdl/route-tech.git
  ```
- **Windows:**
  ```bash
  cd C:\xampp\htdocs
  git clone https://github.com/vibedevlab-vdl/route-tech.git
  ```

### Langkah 2 — Jalankan Apache & MySQL
1. Buka **XAMPP Control Panel** (atau XAMPP Manager di macOS).
2. Klik **Start** pada **Apache** dan **MySQL**.

### Langkah 3 — Import Database di phpMyAdmin
Tersedia dua pilihan file SQL di folder `database/`:
- **`database/routetech_db.sql`** *(Direkomendasikan)* — Dump lengkap database `routetech_db` (berisi struktur tabel, katalog perangkat lengkap, template, dan data awal).
- **`database/schema.sql`** — Hanya struktur tabel kosong (untuk instalasi benar-benar baru dari nol).

#### Cara Import via phpMyAdmin (GUI):
1. Buka **http://localhost/phpmyadmin/** di browser.
2. Klik tab **Import** (atau buat database baru bernama `routetech_db` dengan collation `utf8mb4_unicode_ci`, lalu pilih database tersebut dan klik **Import**).
3. Klik **Choose File**, lalu pilih:
   - `database/routetech_db.sql` *(otomatis membuat & menggunakan database `routetech_db`)*, **atau**
   - `database/schema.sql` *(jika ingin database kosong — buat dulu database `routetech_db` sebelum import)*.
4. Klik tombol **Import / Go** di bagian bawah dan tunggu hingga muncul pesan sukses.

#### Alternatif Import via Terminal (CLI):
- **macOS:**
  ```bash
  /Applications/XAMPP/xamppfiles/bin/mysql -u root < /Applications/XAMPP/xamppfiles/htdocs/route-tech/database/routetech_db.sql
  ```
- **Windows (Command Prompt):**
  ```cmd
  C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\route-tech\database\routetech_db.sql
  ```

### Langkah 4 — Cek Konfigurasi Database (Opsional)
Secara default, `app/config.php` sudah dikonfigurasi untuk XAMPP standar:
- **Host:** `127.0.0.1` (port `3306`)
- **Database:** `routetech_db`
- **User:** `root`
- **Password:** *(kosong)*

Jika MySQL XAMPP kamu memakai password atau nama database berbeda, ubah langsung di `app/config.php` atau set environment variable di bawah.

### Langkah 5 — Akses Aplikasi
1. Buka **http://localhost/route-tech/** di browser.
2. Jika memakai `schema.sql` (database kosong), daftar akun baru terlebih dahulu — akun pertama otomatis menjadi **Administrator**.
3. Jika memakai `routetech_db.sql`, katalog dan data proyek sudah langsung tersedia.

---

## Detail Konfigurasi & Environment Variable

Instalasi yang sedang digunakan memakai database MySQL `routetech_db`. Jangan mengimpor ulang dump database ke instalasi yang sudah berisi data pengguna aktif.

Konfigurasi terdapat pada `app/config.php`; variabel lingkungan yang didukung:

| Variabel | Fungsi |
| --- | --- |
| `ROUTETECH_DB_DRIVER` | `mysql` (default), atau `sqlite` jika dipilih secara eksplisit |
| `ROUTETECH_DB_HOST`, `ROUTETECH_DB_PORT` | Alamat server MySQL |
| `ROUTETECH_DB_NAME`, `ROUTETECH_DB_USER`, `ROUTETECH_DB_PASS` | Database dan akun koneksi |
| `ROUTETECH_DB_SOCKET` | Socket MySQL alternatif lokal |
| `ROUTETECH_DATA_DIR` | Direktori absolut di luar document root untuk sesi, unggahan, dan SQLite bila dipilih |

Direktori data lokal berada di `/Applications/XAMPP/xamppfiles/var/route-tech`. Proses Apache harus dapat menulis direktori ini. Mengubah direktori data tidak mengubah jenis database. Bila MySQL tidak tersedia, API mengembalikan HTTP 503; aplikasi tidak berpindah ke database lain.

## Alur kerja

- **Header & pencarian:** tekan `⌘ K` atau `Ctrl K` untuk mencari perangkat, proyek, dan template. Kolom kosong menyediakan tautan cepat; panah atas/bawah memilih hasil dan Escape menutupnya. Menu ponsel mendukung keyboard dan pengembalian fokus. Pengaturan sidebar dan pengurangan gerakan tersimpan pada browser.
- **Projects:** buat proyek kosong atau dari template, ubah nama, duplikasi, dan impor JSON.
- **Equipment Library:** cari perangkat, periksa port, buat definisi pribadi, atau kelola katalog bersama sebagai admin. Seluruh 68 equipment bawaan memiliki gambar ilustrasi lokal; gambar unggahan tetap diprioritaskan. Unggahan gambar raster dan GLB tersedia. [Catatan gambar equipment](docs/equipment-images-2026-10-31.md).
- **Workspace penuh:** saat membuka atau membuat proyek, editor 2D/3D memenuhi viewport browser. Tombol **Workspace** membuka panel **Project**, **Equipment**, **Inspector**, **Connections**, dan **Menu**. Tutup panel dengan tombol silang atau Escape. Pada desktop, panel berada di samping kanvas; pada ponsel menjadi overlay. Pilih perangkat/kabel di kanvas, lalu buka Workspace untuk melihat Inspector. `⌘ K` / `Ctrl K` membuka pencarian Equipment.
- **Routing Designer:** tarik perangkat, hubungkan port, ubah nominal panjang kabel, gunakan undo/redo. Penyimpanan otomatis memakai pemeriksaan revisi untuk mencegah penimpaan dari tab lain.
- **3D Workspace:** atur posisi dan rotasi dalam meter. Posisi 2D dan 3D tetap terpisah pada graph proyek yang sama. Aktifkan Labels bila diperlukan.
- **Workspace → Project → Tools:** tinjau kompatibilitas berdasarkan data port, pilih draft koneksi, catat estimasi rute kabel, atau simpan susunan rak. Tinggi U harus dimasukkan; tumpang tindih dan posisi di luar rak ditolak.
- **Bill of Materials:** daftar berasal dari instance perangkat dan kabel. Tab Budget menyimpan mata uang, harga satuan, biaya kerja, dan pajak yang diisi pengguna. Tab Packing List menyimpan case, status packed, berat satuan, dan catatan.
- **Documents:** JSON, CSV, XLSX, PDF, SVG, DXF, PNG; snapshot PNG 3D dari editor. Budget dan packing memiliki CSV tersendiri. Budget dan label QR dapat dicetak atau disimpan sebagai PDF melalui browser.

Harga kosong berarti belum diisi; nol berarti tanpa biaya. Budget tidak memiliki total final sampai seluruh biaya dan pajak diisi. Bobot hanya menggunakan input pengguna; berat case dan kemasan tidak termasuk. QR menyimpan ID proyek dan kabel, bukan URL publik proyek pribadi.

## Login Google

Integrasi Google Identity Services tersedia, tetapi membutuhkan OAuth Client ID jenis Web application milik Anda. Buka **Admin & Catalog → Site identity & Authentication** untuk menyimpan Client ID. Origin lokal Google Cloud: `http://localhost` (tanpa `/route-tech/`). Client Secret tidak diperlukan. Kosong berarti login Google dinonaktifkan.

Panduan lengkap: [Konfigurasi login Google](docs/google-sign-in-setup.md), juga tersedia di [Help Center lokal](http://localhost/route-tech/?page=help#google-sign-in). Akun lokal dengan email sama memerlukan konfirmasi password RouteTech sebelum dihubungkan; ID pengguna dan proyek tetap dipertahankan.

## Batas kemampuan

Geometri bawaan, posisi port, serta spesifikasi katalog merupakan data perencanaan yang perlu diverifikasi. Katalog lama mungkin masih memuat estimasi komersial tanpa sumber; data tersebut tidak dipakai otomatis untuk anggaran atau packing. Administrator dapat memperbarui data dan mencatat sumbernya.

Estimasi rute memakai pusat perangkat, waypoint, dan tambahan 15%; nominal panjang kabel tidak ditimpa. Connection Preview hanya ilustrasi jalur dan interupsi. Tidak ada pemantauan ping perangkat, uptime, AI model, simulasi failover, perhitungan termal, atau sertifikasi instalasi. Collaboration langsung dan riwayat revisi lintas sesi belum tersedia. DXF merupakan skematik 2D, bukan denah arsitektur berskala.

## Verifikasi pengembangan

Gunakan PHP XAMPP. `-n` menghindari konfigurasi ekstensi CLI lama pada PC ini.

```sh
/Applications/XAMPP/xamppfiles/bin/php -n tests/google_auth.php
/Applications/XAMPP/xamppfiles/bin/php -n tests/domain.php
/Applications/XAMPP/xamppfiles/bin/php -n tests/domain_exports.php
/Applications/XAMPP/xamppfiles/bin/php -n tests/planning.php
/Applications/XAMPP/xamppfiles/bin/php -n tests/http_security.php
/Applications/XAMPP/xamppfiles/bin/php -n tests/mysql_verification.php
ROUTETECH_TEST_MYSQL=1 /Applications/XAMPP/xamppfiles/bin/php -n tests/http_security.php
```

Tes HTTP menggunakan direktori sementara; mode MySQL membuat database acak khusus tes lalu menghapusnya. Tes MySQL membutuhkan izin membuat database. Tidak ada akun tes yang dibuat di database aplikasi.

Tes browser opsional memakai Playwright, Chrome, dan jsQR yang dipasang **di luar project**, hanya sebagai alat pengembangan:

```sh
node tests/planning.mjs
PLAYWRIGHT_PATH=/absolute/path/to/playwright/index.mjs \
JSQR_PATH=/absolute/path/to/jsqr/dist/jsQR.js \
node tests/browser.mjs
PLAYWRIGHT_PATH=/absolute/path/to/playwright/index.mjs node tests/header.mjs
PLAYWRIGHT_PATH=/absolute/path/to/playwright/index.mjs node tests/google_browser.mjs
PLAYWRIGHT_PATH=/absolute/path/to/playwright/index.mjs \
AXE_PATH=/absolute/path/to/axe-core/axe.min.js node tests/ui_audit.mjs
```

Browser test memulai PHP XAMPP dengan database terisolasi, kemudian memeriksa alur UI, persistensi, QR, ekspor, dan layout. Hasil tersimpan di `tests/artifacts/` yang tidak dilacak Git dan ditolak dari akses Apache.

Audit UI memakai axe-core dan Playwright di luar project. Mencakup seluruh sepuluh halaman, dialog/formulir, keyboard, panel editor ponsel, ukuran 320/390/1440 px, dan cetak BOM/label. Hasil kolaborasi dengan Agy CLI: [Audit UI 30 Oktober](docs/audit-ui-2026-10-30.md). Editor 2D/3D memakai satu tombol Workspace untuk semua panel pendukung. Pemeriksaan khusus: `tests/workspace_focus.mjs`, dengan dependensi Playwright/axe yang sama. Perilaku dan hasil integrasi: [Workspace penuh 31 Oktober](docs/workspace-focus-2026-10-31.md). BOM juga mendukung cetak langsung melalui browser.

Tes header mengakses Apache lokal sebagai tamu, tanpa menulis data aplikasi; mencakup pencarian, keyboard, menu ponsel, preferensi browser, dan layout 320–1440 piksel. Atur `ROUTETECH_URL` bila URL instalasi berbeda. Keputusan UI hasil kolaborasi Codex/Agy dicatat di `docs/superpowers/plans/2026-10-29-homepage-polish.md`.

Tes Google memakai kunci RSA sementara serta simulasi layanan Google di browser, dengan API PHP, sesi, dan database terisolasi yang nyata. Login ke penyedia Google sungguhan tetap perlu diuji setelah OAuth Client ID tersedia. Library PHP-JWT disimpan di `app/vendor/php-jwt/` bersama lisensi dan catatan versi; tidak memerlukan Composer saat aplikasi berjalan.

Keterangan audit: [docs/audit-2026-10-28.md](docs/audit-2026-10-28.md). Lisensi dependency: Three.js di `assets/vendor/three/`; [Nayuki QR Code Generator v1.8.0](https://www.nayuki.io/page/qr-code-generator-library) berlisensi MIT, header lisensi dipertahankan pada `assets/vendor/qrcodegen.js`.
