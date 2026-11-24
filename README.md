# Perpustakaan Azam

Sistem informasi perpustakaan berbasis Laravel dengan tiga peran pengguna (Admin, VVIP, Pengguna), katalog buku, sirkulasi peminjaman/pengembalian, denda otomatis, verifikasi pembayaran, laporan, dan log aktivitas. Tampilan menggunakan tema **Dark Luxury Library** (burgundy, emas, dan krem) dengan Tailwind CSS, Lucide Icons, dan Chart.js.

## 1. Fitur Utama

### Autentikasi & Keamanan
- Login menggunakan **username + email + password**.
- Password di-hash dengan bcrypt/Argon2 melalui `Hash` Laravel.
- Proteksi CSRF pada seluruh form, rate limiting login (5 percobaan/60 detik), dan pesan error yang aman.
- Remember me, logout aman (session invalidate + regenerate token), serta toggle visibilitas password.
- Middleware `active` memaksa logout akun yang dinonaktifkan.

### Hak Akses
- **ADMIN**: kelola kategori, buku, anggota, peminjaman, pengembalian, buku hilang, denda, reservasi, verifikasi pembayaran, laporan, ekspor CSV, dan log aktivitas.
- **VVIP**: katalog, peminjaman maksimal **5 buku aktif**, durasi **7 hari**, denda keterlambatan **dibebaskan**, tetap wajib ganti rugi buku hilang.
- **PENGGUNA**: katalog, peminjaman maksimal **2 buku aktif**, durasi **7 hari**, denda keterlambatan **Rp3.000/hari**, wajib ganti rugi buku hilang.
- Otorisasi diterapkan di server melalui middleware `role`, Policy, Gate, dan Form Request (bukan hanya menyembunyikan menu).

### Katalog & Buku
- 26 kategori dan 61 buku contoh dengan metadata/ISBN terverifikasi Open Library.
- Tampilan katalog grid/list, pencarian, filter kategori/ketersediaan, dan paginasi.
- CRUD buku lengkap dengan validasi ISBN, stok, harga, sampul, status, serta soft delete.
- Lookup metadata ISBN melalui Open Library (utama) dan Google Books (fallback), dengan validasi ISBN-10/ISBN-13.
- Sampul dapat berupa URL Open Library, unggahan lokal, atau fallback inisial judul.

### Sirkulasi
- Peminjaman langsung aktif (tanpa antrean persetujuan), stok dikunci dengan `lockForUpdate` di dalam `DB::transaction`.
- Pencegahan stok habis, peminjaman buku yang sama dua kali, dan pelanggaran kuota.
- Pengembalian memulihkan stok; buku hilang mengurangi stok koleksi dan membuat denda ganti rugi dari `price_snapshot`.
- Header `loans` + `loan_items` (satu transaksi saat ini berisi satu item; skema mendukung banyak item).
- Kode transaksi otomatis `PJM-YYYYMMDD-XXXXX`.
- Anggota dapat mereservasi buku yang stoknya habis; reservasi aktif dihitung dalam kuota, dapat dibatalkan anggota/admin, dipenuhi otomatis saat buku dikembalikan, ditahan untuk pemilik reservasi (anggota lain tidak bisa meminjam salinan tersebut), dan anggota menerima notifikasi in-app. Saat pemilik meminjam, reservasi diklaim otomatis. Admin dapat melihat dan membersihkan reservasi kedaluwarsa.

### Denda & Pembayaran
- Denda keterlambatan dihitung di backend dengan zona waktu `Asia/Jakarta`: `hari terlambat × Rp3.000`, dibebaskan untuk VVIP.
- Denda berjalan ditampilkan dinamis dan **tidak** dipersistensi saat halaman dibuka; denda baru disimpan saat pengembalian/buku hilang.
- Ganti rugi buku hilang = harga snapshot saat dipinjam.
- Anggota mengajukan pembayaran transfer (wajib bukti) atau tunai; admin memverifikasi/menolak.
- Status denda: `unpaid`, `pending`, `paid`.

### Dashboard, Laporan & Audit
- Dashboard berbeda per peran, kartu statistik, grafik Chart.js, daftar pinjaman aktif, dan peringatan jatuh tempo.
- Laporan rentang tanggal: total transaksi, status, denda, kategori populer, buku terpopuler, tren 6 bulan, dan ekspor CSV.
- Log aktivitas login/logout, CRUD, peminjaman, pengembalian, buku hilang, dan verifikasi pembayaran.
- Halaman error khusus 403, 404, 419, 429, 500, dan 503.

## 2. Teknologi

- PHP 8.3, Laravel 13
- MySQL 8 (Laragon)
- Blade, Tailwind CSS v4, JavaScript (vanilla)
- Lucide Icons, Chart.js
- Eloquent, migration, seeder, factory
- PHPUnit / Laravel Test (SQLite in-memory untuk pengujian)

## 3. Menjalankan di Laragon (Windows)

1. Jalankan Laragon, pastikan **Apache/Nginx** dan **MySQL** aktif.
2. Buka terminal di folder proyek:

```powershell
cd C:\laragon\www\perpustakaan.Az
```

3. Salin konfigurasi environment jika belum ada, lalu sesuaikan:

```powershell
copy .env.example .env
php artisan key:generate
```

4. Pastikan konfigurasi database pada `.env`:

```env
APP_URL=http://perpustakaan.az
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=perpustakaan_azam
DB_USERNAME=root
DB_PASSWORD=
FILESYSTEM_DISK=public
```

5. Buat database kosong bernama `perpustakaan_azam` melalui HeidiSQL/phpMyAdmin atau:

```powershell
& 'C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysql.exe' -u root -e "CREATE DATABASE IF NOT EXISTS perpustakaan_azam CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

6. Jalankan migrasi + seeder, lalu tautkan storage:

```powershell
php artisan migrate:fresh --seed
php artisan storage:link
```

7. Build aset frontend:

```powershell
npm install
npm.cmd run build
```

8. Akses aplikasi melalui `http://perpustakaan.az` (virtual host Laragon) atau:

```powershell
php artisan serve
```

## 4. Akun Demo

| Peran | Username | Email | Password |
|---|---|---|---|
| Admin | `admin` | `admin@perpustakaan-azam.test` | `Admin#2026` |
| VVIP | `vvip` | `vvip@perpustakaan-azam.test` | `Vvip#2026` |
| Pengguna | `pengguna` | `pengguna@perpustakaan-azam.test` | `Pengguna#2026` |

Seeder juga membuat akun tambahan (`nadia`, `rizky`, `salsabila`) untuk data demonstrasi pinjaman dan denda.

## 5. Struktur Tabel

| Tabel | Kolom Penting | Fungsi |
|---|---|---|
| `users` | `name`, `username`, `email`, `password`, `role`, `status`, `avatar_path`, `phone`, `address`, `last_login_at` | Akun admin/VVIP/pengguna |
| `categories` | `name`, `slug`, `description` | 26 kategori koleksi |
| `books` | `category_id`, `title`, `slug`, `author`, `isbn`, `publisher`, `publish_year`, `price`, `stock`, `available_stock`, `cover_url`, `description`, `reference_url`, `status`, `deleted_at` | Koleksi buku |
| `loans` | `code`, `user_id`, `borrowed_at`, `due_at`, `returned_at`, `status`, `notes`, `processed_by` | Header transaksi peminjaman |
| `loan_items` | `loan_id`, `book_id`, `title_snapshot`, `price_snapshot`, `status`, `returned_at` | Rincian buku per transaksi |
| `fines` | `user_id`, `loan_id`, `loan_item_id`, `type`, `days_late`, `amount`, `status`, `paid_at`, `verified_by`, `notes` | Denda keterlambatan/ganti rugi |
| `notifications` | `id`, `type`, `notifiable_type`, `notifiable_id`, `data`, `read_at` | Notifikasi pengingat & pembayaran |
| `fine_payments` | `fine_id`, `user_id`, `amount`, `method`, `gateway`, `reference`, `payload`, `proof_path`, `status`, `verified_by`, `verified_at`, `notes` | Pengajuan & verifikasi pembayaran |
| `book_reservations` | `user_id`, `book_id`, `reserved_at`, `expires_at`, `status`, `fulfilled_at`, `notes` | Antrian reservasi buku yang stoknya habis |
| `activity_logs` | `user_id`, `action`, `description`, `subject_type`, `subject_id`, `ip_address`, `user_agent` | Jejak audit |

Constraint penting:
- `books.isbn` unik, `loans.code` unik, `loan_items(loan_id, book_id)` unik, `fines(loan_item_id, type)` unik, `book_reservations(user_id, book_id, status)` unik.
- Foreign key `books.category_id` memakai `restrictOnDelete`; buku memakai soft delete agar riwayat transaksi tetap utuh.
- `loans.user_id` cascade, `processed_by`/`verified_by` null on delete.

## 6. Aturan Bisnis

- Durasi pinjam: 7 hari sejak `borrowed_at`.
- Kuota aktif: Admin 99, VVIP 5, Pengguna 2.
- Denda terlambat: `hari × Rp3.000` (VVIP: Rp0).
- Buku hilang: denda sebesar `price_snapshot`; stok total dan stok tersedia disesuaikan.
- Satu transaksi peminjaman dapat berisi hingga 10 buku sekaligus; stok dikunci `lockForUpdate` dalam `DB::transaction`.
- Reservasi hanya untuk buku aktif yang stok tersedia habis; reservasi aktif/siap diambil dihitung terhadap kuota pinjaman, kedaluwarsa 7 hari, dipenuhi otomatis saat ada salinan kembali, ditahan untuk pemilik reservasi, dan diklaim otomatis saat pemilik meminjam.
- Pembayaran transfer wajib menyertakan bukti (JPG/PNG/WEBP/PDF maks. 2 MB); tunai tidak wajib.
- Pembayaran online melalui gateway sandbox (mode demo) dengan verifikasi tanda tangan HMAC di webhook; status lunas diperbarui otomatis.
- Verifikasi admin mengubah denda menjadi `paid`; penolakan mengembalikan denda ke `unpaid`.
- Notifikasi jatuh tempo dan terlambat dikirim via perintah jadwal `loans:notify-due` (database channel; channel mail dapat ditambahkan).

## 7. Pengujian

Perintah:

```powershell
php artisan test
```

Hasil terakhir:

```text
Tests:    100 passed (363 assertions)
Duration: ±4,5 detik
```

Cakupan pengujian:
- Login sukses/gagal, validasi field, akun nonaktif, rate limiting, logout, hashing password.
- Pembatasan role dan cross-member access (403), middleware akun aktif.
- CRUD kategori & buku, validasi ISBN/stok/harga, ISBN lookup (HTTP fake), katalog.
- Peminjaman multi-buku dalam satu transaksi, kuota, stok habis, buku ganda, pengembalian, stok pulih.
- Keterlambatan & denda Rp3.000/hari, pembebasan VVIP, buku hilang & ganti rugi.
- Pengajuan pembayaran (transfer/tunai/online gateway), verifikasi/penolakan admin, webhook gateway, larangan verifikasi non-admin, tidak dapat diselesaikan dua kali.
- CRUD anggota, proteksi akun sendiri, profil & ganti password, impor/ekspor anggota CSV.
- Impor/ekspor buku CSV dan impor/ekspor anggota CSV.
- Reservasi buku tidak tersedia, pembatalan anggota/admin, pemenuhan otomatis saat pengembalian, penahanan untuk pemilik reservasi, klaim otomatis saat pemilik meminjam, kedaluwarsa hold, dan halaman admin reservasi.
- Dashboard, laporan, ekspor CSV, dan log aktivitas.
- Notifikasi pengingat jatuh tempo/terlambat, notifikasi reservasi terpenuhi, halaman pusat notifikasi, dan tandai dibaca.
- Pemindai barcode ISBN di katalog dan form buku.
- Unit test perhitungan denda dan kuota pinjam.

Smoke test manual pada MySQL asli juga dilakukan: seluruh halaman utama Admin/VVIP/Pengguna merespons 200, akses lintas anggota 403, peminjaman multi-buku menurunkan stok, dan pengembalian memulihkan stok.

## 8. Perintah Berguna

```powershell
php artisan migrate:fresh --seed   # reset + isi data demo
php artisan db:seed                # isi ulang data demo
php artisan storage:link           # tautkan storage publik
php artisan optimize:clear         # bersihkan cache config/route/view
npm.cmd run dev                    # aset mode pengembangan
npm.cmd run build                  # aset produksi
php artisan test                   # jalankan seluruh tes
php artisan schedule:run           # jalankan jadwal (pengingat jatuh tempo) secara manual
php artisan loans:notify-due       # kirim pengingat jatuh tempo & terlambat (sync)
php artisan loans:notify-due --queue  # dilemukan ke queue worker (async)
php artisan reservations:expire-stale # tandai reservasi kedaluwarsa
php artisan queue:work             # jalankan queue worker untuk notifikasi async
```

## 9. Catatan & Fitur Belum Selesai

- Google Books sempat mengembalikan HTTP 429 saat pengembangan; karena itu metadata seeder disematkan dan diverifikasi melalui Open Library. Lookup live tetap mencoba Open Library lalu Google Books.
- Notifikasi saat ini menggunakan channel database (in-app). Channel email dapat ditambahkan melalui `config/library.php` (isi `LIBRARY_NOTIFICATION_CHANNELS=database,mail`) dan mailer yang dikonfigurasi.
- Belum ada payment gateway produksi resmi; gateway sandbox hanya untuk demonstrasi alur otomatis.
- Belum ada impor/ekspor peminjaman atau laporan massal (buku dan anggota sudah mendukung CSV).
- Konfigurasi deployment produksi (queue worker sebagai layanan, scheduler otomatis via cron, backup) belum disiapkan. Jadwal sudah didefinisikan di `routes/console.php`.

### Setup Cron Scheduler (Production)

Tambahkan entri berikut ke crontab server (`crontab -e`) untuk menjalankan scheduler setiap menit:

```cron
* * * * * cd /path/to/perpustakaan.Az && php artisan schedule:run >> /dev/null 2>&1
```

Jalankan queue worker sebagai layanan (contoh dengan systemd atau supervisor):

```bash
php artisan queue:work --queue=notifications --tries=3
```

Untuk development di Laragon, jalankan queue worker secara manual di terminal terpisah:

```powershell
php artisan queue:listen --queue=notifications
```
