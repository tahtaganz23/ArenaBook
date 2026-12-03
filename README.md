# ArenaBook — Sistem Reservasi Lapangan Olahraga & Jadwal Open Sparring

[![Laravel](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=flat&logo=laravel)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.4%2B-777BB4?style=flat&logo=php)](https://www.php.net)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-4.x-38BDF8?style=flat&logo=tailwindcss)](https://tailwindcss.com)
[![Alpine.js](https://img.shields.io/badge/Alpine.js-3.x-8BC0D0?style=flat&logo=alpinedotjs)](https://alpinejs.dev)
[![Vite](https://img.shields.io/badge/Vite-7.x-646CFF?style=flat&logo=vite)](https://vite.dev)
[![Database](https://img.shields.io/badge/Database-MySQL%20%7C%20SQLite-4479A1?style=flat&logo=mysql)](https://www.mysql.com)
[![Tests](https://img.shields.io/badge/Tests-PHPUnit-success?style=flat&logo=githubactions)](tests)

---

## 1. Informasi Aplikasi

**ArenaBook** adalah aplikasi web untuk mencari dan memesan lapangan olahraga serta mengatur jadwal Open Sparring. Pemain dapat melihat venue dan ketersediaan slot, mengirim bukti pembayaran, lalu mencari lawan bermain. Pemilik venue mengelola lapangan dan jadwal, sementara admin meninjau venue dan memoderasi aktivitas.

### Latar Belakang & Tujuan

Pemesanan lapangan dan pencarian lawan sering dilakukan melalui percakapan yang terpisah-pisah. Informasi ketersediaan slot, harga, dan status pembayaran dapat sulit dilacak, sementara pemesanan pada waktu yang sama berisiko bentrok.

ArenaBook menyediakan alur terpadu untuk:

1. Menemukan venue, lapangan, harga, dan slot yang tersedia.
2. Memesan slot dan mengurangi risiko pemesanan ganda.
3. Mengirim serta memverifikasi bukti pembayaran.
4. Membuat atau mengikuti jadwal Open Sparring.
5. Mengelola venue, jadwal operasional, pembayaran, dan moderasi berdasarkan peran pengguna.

### Sasaran Pengguna

- **Pemain** yang ingin memesan lapangan atau mencari lawan sparring.
- **Pemilik venue** yang mengelola venue, lapangan, jadwal, dan pembayaran.
- **Admin** yang meninjau venue, mengelola status akun, dan memoderasi Open Sparring.

---

## 2. Fitur Utama Aplikasi

### A. Autentikasi, Profil & Notifikasi

- Registrasi dan login pemain atau pemilik venue.
- Pengelolaan profil dan notifikasi dalam aplikasi.
- Hak akses dibedakan berdasarkan peran pemain, pemilik venue, dan admin.

### B. Pencarian Venue & Slot Lapangan

- Daftar serta detail venue dan lapangan olahraga.
- Filter berdasarkan cabang olahraga, kota, tanggal, atau nama venue.
- Informasi jam operasional, harga reguler, harga jam sibuk, dan ketersediaan slot.
- Halaman publik untuk daftar venue dan jadwal Open Sparring.

### C. Booking & Pembayaran

- Pemain memilih lapangan, tanggal, dan slot waktu untuk membuat booking.
- Booking menahan slot selama batas waktu pembayaran 60 menit.
- Transaksi database dan constraint unik pada `booking_slots` membantu mencegah double-booking.
- Pemain mengunggah bukti pembayaran; pemilik venue memverifikasi atau menolak bukti tersebut.
- Pemain dapat melihat receipt, membatalkan booking sesuai aturan, dan memberi ulasan setelah booking selesai.

### D. Open Sparring

- Pemain dapat membuat Open Sparring dari booking yang telah terkonfirmasi.
- Pemain lain dapat menelusuri jadwal dan mengajukan tim untuk menjadi lawan.
- Pembuat sparring dapat menerima atau menolak permintaan.
- Sparring terkait booking ditutup saat booking selesai.

### E. Dasbor Pemilik Venue

- Ringkasan booking, pendapatan, dan okupansi.
- Pendaftaran serta pengelolaan venue dan lapangan.
- Pengaturan jam operasional dan pemblokiran slot.
- Verifikasi atau penolakan bukti pembayaran.

### F. Panel Admin

- Ringkasan aktivitas aplikasi.
- Persetujuan atau penolakan pendaftaran venue.
- Pengelolaan status aktif akun pengguna.
- Moderasi Open Sparring.

### G. Siklus Booking Otomatis

- Booking yang belum dibayar kedaluwarsa setelah 60 menit.
- Booking terkonfirmasi dapat ditandai selesai setelah waktu bermain berlalu.
- Scheduler menutup sparring yang terkait booking selesai.

---

## 3. Teknologi yang Digunakan

| Komponen | Teknologi | Keterangan |
|---|---|---|
| **Framework Backend** | [Laravel 13](https://laravel.com) | Routing, controller, Eloquent ORM, autentikasi, dan validasi |
| **Bahasa Pemrograman** | [PHP 8.4+](https://www.php.net) | Versi lingkungan pengembangan yang digunakan untuk proyek |
| **Basis Data** | MySQL atau SQLite | Dipilih dan dikonfigurasi melalui `.env` |
| **Template Engine** | [Blade](https://laravel.com/docs/blade) | Template halaman dan komponen antarmuka |
| **Styling** | [Tailwind CSS 4](https://tailwindcss.com) | Styling berbasis utility |
| **Interaktivitas UI** | [Alpine.js 3](https://alpinejs.dev) | Interaksi antarmuka ringan |
| **Build Tool** | [Vite 7](https://vite.dev) | Pengembangan dan kompilasi aset frontend |
| **Package Manager** | Composer & NPM | Dependensi PHP dan JavaScript |
| **Pengujian** | PHPUnit melalui Laravel Test Runner | Unit test dan feature test |
| **Version Control** | Git & GitHub | Repository proyek: [tahtaganz23/sawitpromax](https://github.com/tahtaganz23/sawitpromax) |

---

## 4. Struktur Direktori Proyek

Ringkasan struktur utama ArenaBook:

```text
ArenaBook/
├── app/
│   ├── Console/Commands/
│   │   └── MaintainBookingLifecycle.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/
│   │   │   ├── Owner/
│   │   │   └── Player/
│   │   ├── Middleware/
│   │   └── Requests/
│   ├── Models/                 # User, Venue, Court, Booking, Payment, Sparring, dll.
│   ├── Notifications/          # Notifikasi database ArenaBook
│   ├── Policies/               # Otorisasi berdasarkan peran dan kepemilikan
│   └── Services/               # Aturan booking, pembayaran, venue, dan sparring
├── bootstrap/
│   └── app.php                 # Konfigurasi aplikasi dan middleware
├── database/
│   ├── factories/
│   ├── migrations/             # Skema pengguna, venue, booking, pembayaran, dll.
│   └── seeders/                # Data contoh untuk pengembangan/demo
├── resources/
│   ├── css/
│   ├── js/
│   └── views/
│       ├── admin/
│       ├── auth/
│       ├── components/
│       ├── layouts/
│       ├── owner/
│       ├── player/
│       └── public/
├── routes/
│   ├── console.php             # Jadwal Laravel Scheduler
│   └── web.php                 # Route aplikasi web
├── tests/
│   ├── Feature/                # Pengujian alur aplikasi dan otorisasi
│   └── Unit/
├── package.json
└── composer.json
```

---

## 5. Panduan Instalasi

### Prasyarat Sistem

- **PHP 8.4.1 atau lebih baru** dan ekstensi PHP yang dibutuhkan Laravel.
- **Composer 2.x**.
- **Node.js dan NPM**.
- **MySQL** atau **SQLite**.
- **Git**.

### Langkah-Langkah Instalasi

#### 1. Clone Repository

Jalankan perintah berikut di PowerShell:

```powershell
git clone https://github.com/tahtaganz23/sawitpromax.git
Set-Location sawitpromax
```

#### 2. Install Dependensi PHP & Siapkan Environment

```powershell
Copy-Item .env.example .env
composer install
php artisan key:generate
```

Jika file `.env` sudah tersedia, jangan menimpanya; periksa dan gunakan konfigurasi yang ada.

#### 3. Konfigurasi Basis Data

Buat database kosong, lalu sesuaikan koneksi pada `.env`. Contoh untuk MySQL:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=arenabook
DB_USERNAME=root
DB_PASSWORD=
```

Jika menggunakan SQLite, pilih `DB_CONNECTION=sqlite` dan pastikan file database SQLite tersedia sesuai konfigurasi Laravel.

#### 4. Migrasi & Data Demo

Untuk instalasi lokal baru, buat tabel dan isi data contoh:

```powershell
php artisan migrate --seed
```

Seeder menyediakan akun demo, venue, lapangan, booking, dan data contoh lainnya. Jalankan seeder hanya pada database pengembangan atau demo.

#### 5. Install Dependensi Frontend & Siapkan Storage

```powershell
npm install
php artisan storage:link
npm run build
```

---

## 6. Menjalankan Aplikasi

Untuk pengembangan lokal, jalankan server Laravel dan Vite pada terminal terpisah.

**Terminal 1 — server Laravel:**

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

**Terminal 2 — Vite:**

```powershell
npm run dev
```

Buka aplikasi di **[http://127.0.0.1:8000](http://127.0.0.1:8000)**.

> **Catatan Windows:** `composer run dev` menjalankan beberapa proses sekaligus, termasuk Laravel Pail. Jika perintah tersebut gagal karena ekstensi `pcntl` tidak tersedia, jalankan server Laravel dan Vite secara terpisah seperti di atas.

---

## 7. Akun Demo Lokal

Setelah menjalankan seeder, akun contoh berikut dapat digunakan:

| Peran | Email | Password |
|---|---|---|
| Pemain | `player1@arenabook.test` | `password` |
| Pemilik Venue | `owner1@arenabook.test` | `password` |
| Admin | `admin@arenabook.test` | `password` |

Pada lingkungan `local` atau `testing`, gunakan tombol **Demo Pemain**, **Demo Pemilik Venue**, atau **Demo Admin** untuk berpindah peran tanpa login ulang. Kredensial ini hanya untuk demo lokal dan tidak boleh digunakan di produksi.

---

## 8. Alur Penggunaan Sistem

### A. Pemain: Booking & Pembayaran

1. Daftar sebagai pemain atau masuk dengan akun demo pemain.
2. Cari venue berdasarkan olahraga, kota, tanggal, atau nama venue.
3. Buka detail venue, pilih lapangan serta slot waktu yang tersedia, kemudian buat booking.
4. Unggah bukti pembayaran dalam 60 menit. Booking menunggu verifikasi pemilik venue.
5. Setelah pemilik memverifikasi pembayaran, booking menjadi terkonfirmasi. Pemain dapat melihat receipt dan, setelah jadwal selesai, memberi ulasan.
6. Jika bukti pembayaran ditolak, baca alasannya lalu unggah bukti yang benar.

### B. Pemain: Open Sparring

1. Buat Open Sparring dari booking yang sudah terkonfirmasi.
2. Isi level permainan, jumlah pemain, informasi tim, dan pembagian biaya bila diperlukan.
3. Pemain lain melihat daftar sparring dan mengajukan timnya.
4. Pembuat sparring menerima atau menolak pengajuan lawan.

### C. Pemilik Venue

1. Daftar atau masuk sebagai pemilik venue.
2. Daftarkan venue dan lapangan, lalu atur jam operasional. Venue baru menunggu persetujuan admin.
3. Kelola jadwal, blokir slot yang tidak tersedia, serta pantau booking dan laporan.
4. Tinjau bukti pembayaran pemain dan setujui atau tolak dengan alasan.

### D. Admin

1. Masuk ke panel admin untuk melihat ringkasan aktivitas.
2. Tinjau pengajuan venue dan setujui atau tolak.
3. Kelola status akun pengguna dan moderasi posting Open Sparring.

---

## 9. Pengujian Otomatis

Jalankan seluruh unit test dan feature test dengan:

```powershell
php artisan test
```

Pengujian feature mencakup autentikasi dan profil, halaman publik dan booking, workspace pemain, serta dasbor pemilik dan admin.

Pemeriksaan tambahan:

```powershell
npm run build
vendor\bin\pint --test
```

---

## 10. Scheduler, Penyimpanan & Keamanan

### Laravel Scheduler

Untuk menjalankan tugas pemeliharaan booking selama pengembangan, buka terminal terpisah:

```powershell
php artisan schedule:work
```

Scheduler menjalankan `arenabook:maintain-bookings` setiap menit dan mencegah eksekusi yang tumpang tindih. Di produksi, konfigurasi Laravel Scheduler pada host sesuai dokumentasi Laravel.

### Penyimpanan & Kontrol Keamanan

- Bukti pembayaran dan foto venue disimpan pada disk `private`, menggunakan nama file acak, dan disajikan melalui endpoint yang memeriksa hak akses.
- Endpoint penyajian file mengirim header `X-Content-Type-Options: nosniff`.
- Bukti pembayaran divalidasi sebagai JPG/PNG dengan batas ukuran 2 MB.
- Form web memakai proteksi CSRF dan validasi request dilakukan di sisi server.
- Workspace dilindungi autentikasi, middleware peran, dan Policy sesuai kepemilikan resource.
- Constraint unik pada `booking_slots` membantu mencegah slot yang sama dipesan lebih dari sekali.
- `storage:link` digunakan untuk file pada disk `public`; bukti pembayaran dan foto venue privat tidak disajikan melalui tautan publik.

---

## 11. Lisensi

ArenaBook menggunakan lisensi [MIT](LICENSE).
