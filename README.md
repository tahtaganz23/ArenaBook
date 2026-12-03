# ArenaBook

ArenaBook adalah aplikasi Laravel untuk reservasi lapangan olahraga dan pencarian lawan Open Sparring. Pemain dapat mencari venue dan slot, mengelola booking serta pembayaran, dan membuat jadwal sparring. Pemilik venue mengelola lapangan dan jadwal; admin meninjau venue, akun, dan postingan sparring.

## Teknologi

- PHP 8.4.1+
- Laravel 13
- Blade, Tailwind CSS v4, Alpine.js, dan Vite
- MySQL atau SQLite, dikonfigurasi melalui `.env`

## Menjalankan Secara Lokal

1. Pasang dependency PHP dan buat konfigurasi lingkungan:

   ```powershell
   Copy-Item .env.example .env
   composer install
   php artisan key:generate
   ```

2. Atur koneksi database di `.env`. Buat database kosong terlebih dahulu; nilai `DB_DATABASE` pada `.env.example` adalah contoh dan perlu disesuaikan dengan database lokal.

3. Migrasikan skema dan, bila diperlukan untuk demo lokal, isi data contoh:

   ```powershell
   php artisan migrate --seed
   ```

4. Pasang dependency frontend dan buat tautan untuk file pada disk publik:

   ```powershell
   npm install
   php artisan storage:link
   npm run build
   ```

5. Jalankan aplikasi:

   ```powershell
   composer run dev
   ```

   Perintah tersebut menjalankan server Laravel, worker antrean, log, dan Vite. Untuk menjalankan proses terpisah, gunakan `php artisan serve` dan `npm run dev`.

### Akun Demo Lokal

`php artisan db:seed` membuat akun contoh untuk admin, pemilik venue, dan pemain. Dalam lingkungan `local` atau `testing`, tombol demo pada aplikasi dapat digunakan untuk beralih peran. Akun seed memakai password `password`; akun ini hanya untuk demo lokal dan tidak boleh digunakan di produksi.

## Fitur

- **Publik:** daftar dan detail venue, filter olahraga/kota, jadwal slot, dan daftar Open Sparring.
- **Autentikasi dan profil:** registrasi pemain atau pemilik, pengelolaan profil, serta notifikasi.
- **Workspace pemain:** booking, unggah bukti pembayaran, pembatalan sesuai aturan, receipt, ulasan, dan pembuatan atau pengajuan Open Sparring.
- **Dasbor pemilik:** laporan booking, pendapatan dan okupansi; pendaftaran serta pengelolaan venue/lapangan; jam operasional; blokir slot; dan verifikasi pembayaran.
- **Panel admin:** statistik, persetujuan venue, pengelolaan status akun, dan moderasi Open Sparring.
- **Siklus booking otomatis:** booking yang belum dibayar kedaluwarsa setelah 60 menit; booking terkonfirmasi diselesaikan setelah jadwal berakhir dan sparring terkait ditutup.

Data aplikasi disimpan dan diakses melalui database Laravel/Eloquent. Seeder hanya menyediakan data contoh untuk pengembangan dan demo.

## File dan Keamanan

- Bukti pembayaran dan foto venue disimpan pada disk `private`, lalu disajikan melalui endpoint yang memeriksa hak akses.
- Endpoint file mengirim header `X-Content-Type-Options: nosniff`.
- Operasi booking menggunakan transaksi database dan constraint unik pada `booking_slots` untuk mencegah slot dipesan ganda.
- Aksi pemilik dan admin dilindungi middleware peran, Form Request, dan Policy.
- `storage:link` menautkan file pada disk `public` untuk aset seperti avatar; bukti pembayaran dan foto venue privat tidak disajikan lewat tautan publik.

## Scheduler

Jalankan scheduler worker saat pengembangan menggunakan terminal terpisah:

```powershell
php artisan schedule:work
```

Scheduler menjalankan `arenabook:maintain-bookings` setiap menit dan mencegah eksekusi yang tumpang tindih. Di produksi, aktifkan Laravel Scheduler pada host sesuai dokumentasi deployment Laravel.

## Perintah Pengembangan

| Perintah | Kegunaan |
| --- | --- |
| `composer run dev` | Menjalankan server, queue worker, log, dan Vite |
| `php artisan migrate --seed` | Menjalankan migrasi dan seeder |
| `php artisan test` | Menjalankan unit dan feature tests |
| `npm run build` | Membuat aset frontend produksi |
| `vendor\bin\pint --test` | Memeriksa format kode PHP |
| `php artisan schedule:work` | Menjalankan scheduler worker |

## Struktur Utama

- `app/Models` — model dan relasi Eloquent.
- `app/Http/Controllers` dan `app/Http/Requests` — alur HTTP dan validasi request.
- `app/Policies` — otorisasi berbasis kepemilikan dan peran.
- `app/Services` — aturan bisnis booking, pembayaran, manajemen venue, dan siklus jadwal.
- `app/Notifications` — notifikasi database ArenaBook.
- `resources/views` — halaman Blade.
- `routes/web.php` dan `routes/console.php` — rute aplikasi dan jadwal Artisan.
- `tests/Feature` — pengujian alur aplikasi.
