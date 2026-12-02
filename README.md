# BJFIN - Sistem Pelaporan Keuangan BUMDes Kuala Alam

BJFIN adalah aplikasi berbasis Laravel untuk pencatatan transaksi, validasi laporan, pengelolaan unit usaha, dan penyusunan laporan keuangan BUMDes Kuala Alam. Sistem menggunakan pendekatan guided-input agar pengguna memilih transaksi melalui form yang terstruktur, lalu menghasilkan pencatatan berpasangan sesuai prinsip akuntansi SAK ETAP.

## Fitur Utama

- **Dashboard eksekutif** untuk ringkasan aset, pendapatan, beban, dan status transaksi.
- **Pencatatan guided-input** untuk kas masuk, kas keluar, dan transaksi unit usaha.
- **Jurnal berpasangan** dengan chart of accounts dan unit usaha yang terpisah.
- **Alur validasi** oleh bendahara umum sebelum transaksi dinyatakan disetujui.
- **Pengelolaan unit usaha**: USP, wifi, perkebunan, dan kantor pusat.
- **Pengelolaan master data** untuk akun, unit, pengguna, dan entri unit.
- **Laporan keuangan SAK ETAP**, termasuk jurnal umum, buku besar, neraca lajur, laba rugi, dan neraca.
- **Ekspor laporan Excel** menggunakan format template BUMDes.
- **Persetujuan laporan** oleh direktur beserta hash tanda tangan digital.
- **Verifikasi laporan publik** melalui QR code atau tautan API.
- **Autentikasi** melalui Laravel Breeze, login sosial, dan 2FA berbasis Google 2FA.
- **REST API** dengan Laravel Sanctum untuk integrasi aplikasi lain.
- **Bahasa Indonesia dan Inggris** melalui pengalih bahasa aplikasi.

## Peran Pengguna

| Peran | Hak utama |
|---|---|
| `direktur` | Menyetujui laporan keuangan |
| `bendahara_umum` | Memvalidasi transaksi, mengelola kas pusat, laporan, dan master data |
| `bendahara_unit` | Melakukan pencatatan pada unit usaha yang ditugaskan |
| `kepala_unit` | Mengakses informasi unit usaha |
| `pengawas` | Memantau aktivitas dan laporan |

## Teknologi

- PHP 8.2 atau 8.3
- Laravel 11 atau 12
- Laravel Breeze
- Laravel Sanctum
- Laravel Socialite
- Google 2FA
- Vite 8
- Tailwind CSS 3
- Alpine.js
- MySQL/MariaDB atau SQLite
- PhpSpreadsheet
- PHPUnit

## Persyaratan

- PHP 8.2 atau lebih baru
- Composer
- Node.js dan npm
- MySQL/MariaDB untuk konfigurasi default
- Ekstensi PHP umum Laravel, termasuk `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, dan `xml`

Untuk Windows, Laragon atau XAMPP dapat digunakan sebagai lingkungan pengembangan lokal.

## Instalasi

### 1. Clone dan masuk ke direktori proyek

```bash
git clone https://github.com/Azmi2511/bjfin.git
cd bjfin
```

### 2. Install dependency

```bash
composer install
npm install
```

### 3. Buat file environment

```bash
cp .env.example .env
```

Untuk PowerShell:

```powershell
Copy-Item .env.example .env
```

### 4. Generate application key

```bash
php artisan key:generate
```

### 5. Konfigurasi database

Buat database MySQL, misalnya `bumdes_kuala_alam`, lalu sesuaikan nilai berikut di `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=bumdes_kuala_alam
DB_USERNAME=root
DB_PASSWORD=
```

Alternatif untuk SQLite:

```dotenv
DB_CONNECTION=sqlite
# Kosongkan DB_DATABASE agar Laravel menggunakan database/database.sqlite
```

Pastikan file `database/database.sqlite` tersedia.

### 6. Jalankan migrasi dan seeder

```bash
php artisan migrate:fresh --seed
```

> **Peringatan:** `migrate:fresh` menghapus semua tabel dan data database. Jalankan seeder hanya pada database development atau bila data lama memang ingin diganti.

Seeder membuat akun demo, unit usaha, bagan akun, saldo awal, dan data transaksi contoh dari arsip JSON/Excel.

### 7. Buat storage link

```bash
php artisan storage:link
```

### 8. Jalankan aplikasi

Terminal 1:

```bash
npm run dev
```

Terminal 2:

```bash
php artisan serve
```

Buka `http://127.0.0.1:8000`.

## Akun Demo

Password semua akun demo adalah `password123`.

| Peran | Email |
|---|---|
| Direktur | `direktur@kualaalam.desa.id` |
| Bendahara umum | `bendahara.umum@kualaalam.desa.id` |
| Bendahara USP | `bendahara.usp@kualaalam.desa.id` |
| Bendahara wifi | `bendahara.wifi@kualaalam.desa.id` |
| Bendahara kebun | `bendahara.kebun@kualaalam.desa.id` |

Ganti semua password demo sebelum aplikasi digunakan secara produksi.

## Konfigurasi Opsional

### Login sosial

Tambahkan credential provider yang digunakan:

```dotenv
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI=http://127.0.0.1:8000/auth/google/callback

GITHUB_CLIENT_ID=
GITHUB_CLIENT_SECRET=
GITHUB_REDIRECT_URI=http://127.0.0.1:8000/auth/github/callback
```

Nilai `GOOGLE_REDIRECT_URI` dan `GITHUB_REDIRECT_URI` harus terdaftar pada masing-masing provider OAuth.

### Email

Untuk reset password dan verifikasi email, konfigurasi mailer sesuai kebutuhan:

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=
MAIL_PORT=587
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=no-reply@kualaalam.desa.id
MAIL_FROM_NAME="BUMDes Kuala Alam"
```

## Perintah Pengembangan

```bash
# Jalankan server Laravel
php artisan serve

# Jalankan Vite untuk aset frontend
npm run dev

# Bangun aset untuk produksi
npm run build

# Jalankan seluruh test
php artisan test

# Jalankan test tertentu
php artisan test --compact --filter=BumdesWorkflowTest

# Periksa route aplikasi
php artisan route:list
```

## Struktur Utama

```text
app/
├── Http/Controllers/   # Controller web dan API
├── Models/             # Model Eloquent
└── Services/           # Logika akuntansi, transaksi, validasi, dan laporan
database/
├── migrations/         # Struktur database
└── seeders/            # Data awal dan seeder transaksi
resources/
├── js/                 # JavaScript dan Alpine.js
├── css/                # Tailwind CSS
└── views/              # Blade template
routes/
├── web.php             # Route aplikasi web
└── api.php             # Route REST API
tests/
└── Feature/            # Pengujian alur aplikasi
storage/app/templates/ # Template laporan Excel
```

## API

API tersedia di prefix `/api`. Autentikasi login menggunakan Sanctum.

Kelompok endpoint utama:

- `/api/auth/*` - login, profil, dan logout
- `/api/master/*` - unit, akun, entri, dan ringkasan dashboard
- `/api/transactions/*` - pencatatan dan riwayat transaksi
- `/api/validation/*` - antrean serta persetujuan transaksi
- `/api/accounting/*` - jurnal, buku besar, neraca lajur, laba rugi, dan neraca
- `/api/reports/*` - pengajuan, persetujuan, verifikasi, dan ekspor laporan
- `/api/notifications/*` - notifikasi status transaksi

Endpoint verifikasi publik tersedia di `/api/reports/{id}/verify-public`.

## Testing

Pengujian menggunakan PHPUnit melalui Laravel Test:

```bash
php artisan test
```

Sebelum menjalankan test database, sesuaikan konfigurasi database test pada `phpunit.xml` dan pastikan database dapat diakses oleh pengguna lokal.

## Deployment Ringkas

1. Jalankan `composer install --no-dev --optimize-autoloader`.
2. Jalankan `npm install && npm run build`.
3. Siapkan `.env` dengan `APP_ENV=production` dan `APP_DEBUG=false`.
4. Jalankan `php artisan key:generate`.
5. Jalankan `php artisan migrate --force`.
6. Jalankan `php artisan storage:link`.
7. Jalankan `php artisan optimize`.
8. Pastikan direktori `storage` dan `bootstrap/cache` dapat ditulis oleh web server.

## Lisensi

Proyek menggunakan lisensi MIT sesuai deklarasi pada `composer.json`.
