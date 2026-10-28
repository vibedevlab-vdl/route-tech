# Panduan Hosting Gratis RouteTech (Free Hosting Deployment Guide)

Panduan ini menjelaskan cara mempublikasikan (*deploy*) website **RouteTech** ke layanan hosting gratis agar bisa diakses oleh siapa saja di internet secara online 24/7 dengan protokol aman HTTPS.

---

## Pilihan Layanan Free Hosting Terbaik

RouteTech dibuat dengan standar native PHP 8.2 dan mendukung dua driver database (MySQL & SQLite). Anda dapat memilih salah satu dari metode hosting gratis berikut:

| Layanan Hosting | Tipe | Database | Kelebihan |
| :--- | :--- | :--- | :--- |
| **1. InfinityFree** *(Sangat Direkomendasikan)* | cPanel / Web Hosting Tradisional | MySQL + phpMyAdmin Gratis | Unlimited bandwidth, ada phpMyAdmin langsung, tanpa kartu kredit, subdomain gratis. |
| **2. Render.com** | Modern Cloud Platform | SQLite (Otomatis) / MySQL | Deploy otomatis dari GitHub via Dockerfile, HTTPS otomatis, performa kencang. |
| **3. Alwaysdata** | Developer Cloud PaaS | MySQL / SQLite | Mendukung SSH/SFTP, PHP 8.2 native, server di Eropa. |

---

## METODE 1: Deploy ke InfinityFree (Paling Mudah & Ada phpMyAdmin)

InfinityFree adalah penyedia web hosting PHP & MySQL gratis paling populer di dunia.

### Langkah 1: Daftar Akun
1. Buka situs [InfinityFree](https://www.infinityfree.com/) dan klik **Register Now**.
2. Masukkan email dan password Anda, lalu verifikasi email yang masuk.

### Langkah 2: Buat Subdomain Gratis
1. Di dashboard InfinityFree, klik **Create Account**.
2. Pilih opsi **Free Subdomain** (contoh nama: `routetech.infinityfreeapp.com` atau `studio-av.rf.gd`).
3. Klik **Create Account**.

### Langkah 3: Upload File Website
1. Di dashboard akun Anda, klik tombol **Control Panel** (cPanel).
2. Cari menu **Online File Manager** (atau gunakan aplikasi FTP seperti FileZilla).
3. Masuk ke dalam folder **`htdocs/`**.
4. Upload semua file dan folder proyek RouteTech ke dalam folder `htdocs/`.
   *(Tips: Anda bisa mengompres seluruh file proyek RouteTech menjadi satu file `.zip`, lalu ekstrak langsung di File Manager InfinityFree).*

### Langkah 4: Setup Database MySQL di phpMyAdmin InfinityFree
1. Di Control Panel InfinityFree, klik menu **MySQL Databases**.
2. Buat database baru (misal: `routetech_db`). Catat detail:
   * **MySQL Hostname** (contoh: `sql123.infinityfree.com`)
   * **MySQL Database Name** (contoh: `if0_12345678_routetech_db`)
   * **MySQL Username** (contoh: `if0_12345678`)
   * **MySQL Password** (password cPanel Anda)
3. Klik tombol **phpMyAdmin** di samping nama database.
4. Di phpMyAdmin, klik tab **Import**, pilih file `database/routetech.sql` dari proyek RouteTech, lalu klik **Go**. Semua tabel, 68 alat katalog pasar, dan 5 template studio akan otomatis ter-import.

### Langkah 5: Hubungkan Konfigurasi Database
1. Di File Manager, buka file `app/config.php` di dalam `htdocs/`.
2. Ubah baris MySQL dengan kredensial yang Anda catat di Langkah 4:
   ```php
   'mysql' => [
       'host' => 'sql123.infinityfree.com', // Ganti dengan Hostname Anda
       'port' => 3306,
       'database' => 'if0_12345678_routetech_db', // Ganti dengan nama database Anda
       'username' => 'if0_12345678', // Ganti dengan username Anda
       'password' => 'password_anda', // Ganti dengan password Anda
   ],
   ```
3. Simpan file `app/config.php`.
4. Buka subdomain Anda di browser: `https://routetech.infinityfreeapp.com/`. RouteTech sudah online dan siap digunakan!

---

## METODE 2: Deploy ke Render.com (Auto Deploy via GitHub)

Jika Anda ingin website ter-update otomatis setiap kali melakukan `git push`, Render.com adalah pilihan cloud container gratis terbaik. Proyek ini sudah dilengkapi dengan [`Dockerfile`](file:///Applications/XAMPP/xamppfiles/htdocs/route-tech/Dockerfile) resmi.

### Langkah 1: Push Proyek ke GitHub
1. Pastikan seluruh kode RouteTech di-push ke repositori GitHub pribadi Anda:
   ```bash
   git remote add origin https://github.com/username-anda/route-tech.git
   git branch -M main
   git push -u origin main
   ```

### Langkah 2: Hubungkan ke Render
1. Buka [Render.com](https://render.com/) dan daftar menggunakan akun GitHub Anda.
2. Di dashboard Render, klik **New +** $\rightarrow$ pilih **Web Service**.
3. Pilih repositori GitHub `route-tech` Anda, lalu klik **Connect**.

### Langkah 3: Pengaturan Deploy
1. Beri nama service (misal: `routetech-studio`).
2. Region: Pilih yang terdekat (misal: Singapore atau Frankfurt).
3. Environment: Render akan otomatis mendeteksi **Docker**.
4. Instance Type: Pilih **Free** (0.5 CPU, 512 MB RAM).
5. Klik **Create Web Service**.

### Langkah 4: Selesai!
Render akan otomatis membangun container PHP 8.2 Apache dan menjalankan RouteTech dengan database SQLite tanpa perlu setup server database tambahan. Dalam 2 menit, website Anda aktif di URL:
`https://routetech-studio.onrender.com`

---

## METODE 3: Alwaysdata (Alternatif Cloud PaaS)

1. Daftar di [Alwaysdata](https://www.alwaysdata.com/) (Gratis 100 MB).
2. Di menu **Web** $\rightarrow$ **Sites**, buat site baru:
   * Type: PHP
   * Version: PHP 8.2
   * Working directory: `/www`
3. Upload file via SFTP atau Git.
4. Buat database MySQL di menu **Databases** $\rightarrow$ **MySQL**, import `database/routetech.sql`.
5. Update `app/config.php`.

---

## Troubleshooting & Tips Penting

1. **Izin Folder Data (*Writable Permission*):**
   * Di hosting Linux, pastikan folder data pribadi berada di luar `htdocs` atau dapat ditulis oleh web server (`chmod 775`).
2. **Akun Admin Pertama:**
   * Di instalasi baru, siapapun yang pertama kali mendaftar (*register*) otomatis menjadi **Administrator** sistem RouteTech.
3. **SSL / HTTPS:**
   * InfinityFree dan Render menyediakan sertifikat SSL gratis (*Let's Encrypt*). Pastikan selalu mengakses website dengan awalan `https://`.
