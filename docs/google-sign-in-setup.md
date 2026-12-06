# Mengaktifkan login Google di RouteTech

Integrasi sudah tersedia di backend PHP native dan form login. **Login Google belum aktif sampai Anda memasukkan OAuth Client ID milik project Google Cloud Anda.** Login email/kata sandi tetap bisa digunakan. Client Secret tidak diperlukan untuk alur ini.

## 1. Buat OAuth Client ID

1. Buka [Google Auth Platform](https://console.cloud.google.com/auth/overview), lalu pilih atau buat project untuk RouteTech.
2. Pada **Branding**, isi nama aplikasi `RouteTech`, email dukungan, dan email kontak pengembang Anda.
3. Pada **Audience**, pilih **External** jika login akan digunakan oleh akun Google pribadi. `Internal` hanya untuk pengguna organisasi Google Workspace yang bersangkutan. Jika project berstatus Testing, tambahkan akun yang akan mencoba login sebagai test user.
4. Untuk autentikasi ini, cakupan dasar `openid`, `email`, dan `profile` sudah cukup. Aplikasi tidak meminta akses Gmail, Drive, atau Calendar.
5. Buka **Clients → Create client**, pilih **Web application**, dan beri nama seperti `RouteTech Local XAMPP`.
6. Tambahkan **Authorized JavaScript origins** berikut:

   ```text
   http://localhost
   ```

   Origin tidak memuat path `/route-tech/`. Jika Apache memakai port khusus, tambahkan origin dengan port yang benar, misalnya `http://localhost:8080`. Gunakan alamat `localhost` saat menguji aplikasi ini.

7. **Authorized redirect URIs boleh kosong** untuk implementasi RouteTech ini: tombol Google memakai popup dan callback JavaScript, lalu credential dikirim ke API PHP melalui POST.
8. Klik Create, kemudian salin **Client ID**, misalnya `123456789-abcdef.apps.googleusercontent.com`. Jangan menyalin Client Secret ke RouteTech.

Rujukan: [panduan setup Google Identity Services](https://developers.google.com/identity/gsi/web/guides/get-google-api-clientid).

## 2. Simpan di RouteTech

1. Jalankan Apache dan MySQL XAMPP, lalu buka [RouteTech lokal](http://localhost/route-tech/).
2. Masuk memakai akun administrator RouteTech melalui email/kata sandi. Pada instalasi baru, akun pertama yang didaftarkan menjadi administrator.
3. Buka **Admin & Catalog → Site identity & Authentication**.
4. Tempel Client ID pada kolom **Google OAuth Client ID**, lalu klik **Save Google Client ID**.
5. Keluar dari akun RouteTech, buka form login lagi, lalu gunakan tombol resmi **Continue with Google**.

Client ID disimpan di database dan dapat diedit oleh administrator. Nilainya adalah pengenal aplikasi publik, bukan password. Kosongkan field dan simpan untuk menonaktifkan login Google.

Alternatif pengelolaan server: set `ROUTETECH_GOOGLE_CLIENT_ID` pada lingkungan Apache. Variabel ini mengalahkan pengaturan database; edit dari lingkungan server jika digunakan. `GOOGLE_CLIENT_ID` didukung sebagai alias lama. Tidak perlu mengubah kode aplikasi atau menjalankan build.

## 3. Perilaku akun

- Akun Google baru dibuat sebagai pengguna RouteTech; pengguna pertama pada instalasi kosong mengikuti aturan administrator pertama yang sama dengan pendaftaran email.
- Bila email sudah terdaftar di RouteTech, aplikasi meminta **kata sandi RouteTech** sekali untuk menghubungkan Google. Kata sandi Google hanya dimasukkan di halaman milik Google.
- Pengaitan mempertahankan ID pengguna, peran, proyek, dan perangkat pribadi yang sudah ada.
- Setelah terhubung, identitas Google menggunakan `sub` yang stabil, bukan hanya alamat email. Perubahan email Google tidak memindahkan kepemilikan proyek.
- Identitas dari mode percobaan lama tidak dipercaya otomatis. Sistem hanya memakai tabel `google_identities` yang diisi setelah validasi Google dan, untuk akun yang sudah ada, konfirmasi kata sandi.
- Membatalkan popup tidak membuat akun dan tidak mengubah sesi. Login email tetap tersedia bila Google tidak bisa dihubungi.

## Bila login belum berhasil

| Pesan/gejala | Pemeriksaan |
| --- | --- |
| Google sign-in is not available yet | Simpan Client ID yang benar lewat akun administrator. Pastikan PHP memiliki ekstensi OpenSSL dan cURL. |
| Origin tidak diizinkan / `origin_mismatch` | Cocokkan `http://localhost` dan port dengan Authorized JavaScript origins. Jangan masukkan path aplikasi. Pengaturan Google dapat memerlukan waktu untuk diterapkan. |
| Tombol tidak selesai dimuat | Periksa internet, pembatasan browser, atau pemblokir yang menghalangi `accounts.google.com/gsi/client`; gunakan Retry. |
| Popup tidak muncul | Izinkan popup untuk localhost dan coba lagi. |
| Google verification temporarily unavailable | Periksa koneksi HTTPS PHP ke `www.googleapis.com` serta trust store sertifikat XAMPP. Jangan menonaktifkan validasi TLS. |
| Confirm your RouteTech password | Email sudah memiliki akun lokal; masukkan password akun RouteTech yang sama. |
| Google sign-in expired | Mulai ulang proses agar mendapat challenge baru. |

Untuk domain publik, gunakan HTTPS dan tambahkan origin domain sebenarnya pada Google Cloud. Lengkapi branding, halaman kebijakan privasi, audience, serta persyaratan publikasi yang diminta Google untuk project tersebut.

## Catatan implementasi dan pengujian

PHP memverifikasi signature RS256, issuer, audience, masa berlaku, status email, serta nonce sesi yang hanya boleh dipakai sekali. Sertifikat publik Google disimpan di direktori data privat mengikuti TTL, dengan timeout dan batas ukuran; kegagalan verifikasi tidak pernah berubah menjadi login percobaan. Endpoint POST memakai proteksi CSRF RouteTech. Token dan kata sandi tidak disimpan dalam log atau database.

Validasi signature menggunakan [PHP-JWT v7.2.1](https://github.com/googleapis/php-jwt/releases/tag/v7.2.1) yang disertakan lokal beserta lisensinya, tanpa Composer runtime. [Dokumentasi verifikasi Google](https://developers.google.com/identity/gsi/web/guides/verify-google-id-token) menjelaskan klaim yang diperiksa.

Tes otomatis menggunakan kunci RSA buatan tes, database sementara, dan simulasi batas layanan Google untuk UI. Tes ini tidak membuktikan konfigurasi Google Cloud atau login akun Google sungguhan. Pengujian tersebut baru dapat dilakukan setelah Client ID tersedia dan akun dipilih melalui Google.
