# AntiKudetUnimal (Laravel)

Portal berita kegiatan UKM, Himpunan, dan BEM Universitas Malikussaleh.

## Peran
| Peran | Login? | Bisa apa |
|---|---|---|
| **Viewer** (pengunjung) | Tidak | Hanya membaca berita & web. Tanpa notifikasi. Boleh mendaftar jadi user kapan saja. |
| **User** (mahasiswa) | Ya, email `@unimal.ac.id` / `@mhs.unimal.ac.id` | Dashboard UKM / Himpunan / BEM: lihat berita, ajukan berita ke admin, lihat status (Diproses / Diterima / Ditolak), terima notifikasi. |
| **Admin** | **Ya, dengan username + password** | Login di `/login` (isi username). Panel `/admin`: lihat pengajuan, edit, setujui (langsung tayang) atau tolak, kelola berita. |

## Instalasi
```bash
composer install
composer require minishlink/web-push     # WAJIB untuk Web Push (notifikasi saat web ditutup)
cp .env.example .env && php artisan key:generate
# isi DB + SMTP di .env
php artisan push:vapid --tulis           # buat kunci VAPID
php artisan migrate:fresh --seed         # PERHATIAN: menghapus data lama
php artisan storage:link
php artisan serve
php artisan schedule:work                # penjadwal (arsip otomatis, pengingat, bersih-bersih akun)
```
Produksi: ganti `schedule:work` dengan cron `* * * * * php /path/artisan schedule:run`.
Web Push/Service Worker butuh **HTTPS** (kecuali `localhost`). PHP butuh ekstensi `openssl`, `mbstring`, `curl`, dan `gmp` atau `bcmath`.

## Mode lokal tanpa email (development)
Di `.env` isi `APP_ENV=local` dan `AUTO_VERIFIKASI_EMAIL=true`: mahasiswa langsung terverifikasi saat daftar, dan akun lama yang belum terverifikasi otomatis terverifikasi saat login. Di produksi (`APP_ENV` selain `local`) pengaturan ini diabaikan, jadi verifikasi email tetap wajib.

## Email asli
Daftar hanya diterima untuk domain kampus (dicocokkan persis), lalu **wajib klik tautan verifikasi** yang dikirim ke inbox. Akun yang tidak diverifikasi dihapus otomatis setelah 48 jam (`akun:bersihkan`). Di produksi isi SMTP asli di `.env` (`MAIL_MAILER=smtp`...).

## Login admin (username + password)
Admin dan mahasiswa memakai **satu halaman login: `/login`**. Kolom pertama diisi **email kampus** (mahasiswa) atau **username** (admin, tanpa tanda `@`). Admin otomatis diarahkan ke `/admin`, mahasiswa ke `/dashboard`. Sesi admin terpisah dari sesi mahasiswa, dan akun mahasiswa tidak bisa masuk ke panel admin. Alamat lama `/admin/login` otomatis diarahkan ke `/login`.

**Akun admin pertama** dibuat oleh `php artisan migrate:fresh --seed` dari `.env`:
```
ADMIN_USERNAME=admin
ADMIN_PASSWORD=isi-password-kuat-minimal-10-karakter
```
Jika `ADMIN_PASSWORD` dikosongkan, password acak dibuat dan **ditampilkan sekali** di layar saat seeding (catat langsung).

**Tambah admin / ganti password / lupa password:**
```bash
php artisan admin:buat namaadmin                 # password ditanya dengan aman
php artisan admin:buat namaadmin --nama="Budi"   # sekaligus mengisi nama
```
Jika username sudah ada, perintah ini mengganti passwordnya (token API lama ikut dicabut). Username: 3-50 karakter huruf kecil/angka/titik/minus/garis bawah.

**Keamanan:** salah password lebih dari 10x per menit diblokir sementara. Pagar tambahan opsional di `.env`: `ADMIN_IP_DIIZINKAN=1.2.3.4` (admin hanya bisa login dari IP itu). Di produksi pakai HTTPS.

**API admin:** `POST /api/admin/login` (`username`, `password`) mengembalikan `token`. Kirim di header `Authorization: Bearer <token>` ke `/api/admin/...`. `POST /api/admin/logout` mencabut token.

## Berita & arsip
Berita hanya tampil bila `status=tayang` **dan** tanggal+jam acara belum lewat. `berita:arsipkan` jalan tiap menit untuk mengarsipkan yang sudah lewat.

## Notifikasi
Pengingat H-7 s/d hari-H (atur di `config/antikudet.php`) dikirim tiap 07:00 WIB lewat Web Push + database, plus notifikasi berita baru dan hasil review pengajuan. Login memakai "remember me" otomatis, sesi 7 hari.

## Tes
`php artisan test`
