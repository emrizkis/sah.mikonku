# Panduan Deploy ke Hostinger Shared Hosting (hPanel)

Aplikasi ini dirancang dengan **single codebase multi-domain**:
- **`mikonku.com`** → Admin Panel (kelola undangan, upload gambar/audio MP3, daftar tamu, moderasi & export Excel RSVP)
- **`sah.mikonku.com`** → Undangan Pernikahan Publik (`sah.mikonku.com/` untuk undangan utama & `sah.mikonku.com/{slug}?to=Nama+Tamu`)

---

## 1. Persiapan Build Sebelum Upload (di Lokal via Podman)

Hostinger Shared Hosting tidak menjalankan Node.js, sehingga aset Tailwind/Vite harus di-build terlebih dahulu di lokal:

```bash
make npm-build
```

Pastikan folder `public/build/` ter-generate dengan file `manifest.json` dan aset CSS/JS.

---

## 2. Struktur Folder yang Direkomendasikan di Hostinger

Jangan letakkan file `.env`, `app/`, `vendor/` langsung di dalam `public_html` agar aman. Gunakan struktur berikut di home directory akun Hostinger (`/home/uXXXXXXXXX/`):

```text
/home/uXXXXXXXXX/
├── sah_mikonku/                 <-- seluruh source code Laravel (tanpa folder docs/ & docker/)
│   ├── app/
│   ├── bootstrap/
│   ├── config/
│   ├── database/
│   ├── public/                  <-- isinya dipindahkan/symlink ke public_html
│   ├── resources/
│   ├── routes/
│   ├── storage/
│   ├── vendor/
│   └── .env
└── domains/
    └── mikonku.com/
        └── public_html/         <-- Document Root untuk mikonku.com & sah.mikonku.com
```

### Langkah Setup Subdomain `sah.mikonku.com` di hPanel
1. Buka **hPanel → Domains → Subdomains**.
2. Buat subdomain **`sah`** untuk domain **`mikonku.com`**.
3. Centang **Custom folder for subdomain** dan arahkan **persis ke folder yang sama** dengan domain utama:
   `domains/mikonku.com/public_html`
   > Dengan mengarahkan kedua domain ke `public_html` yang sama, Laravel secara otomatis memisahkan route berdasarkan `ADMIN_DOMAIN` dan `INVITATION_DOMAIN`!
4. Aktifkan **SSL (HTTPS)** untuk kedua domain (`mikonku.com` dan `sah.mikonku.com`).
5. Pastikan versi PHP di **hPanel → Advanced → PHP Configuration** diset ke **PHP 8.3** (ekstensi aktif: `pdo_mysql`, `mbstring`, `fileinfo`, `gd`, `zip`, `xml`, `intl`, `openssl`).

---

## 3. Setup `public_html/index.php` dan Storage Symlink

1. Salin seluruh isi folder `sah_mikonku/public/` (termasuk `.htaccess` dan `build/`) ke `domains/mikonku.com/public_html/`.
2. Edit `domains/mikonku.com/public_html/index.php`, sesuaikan path menuju folder aplikasi Laravel:

```php
// Ganti __DIR__.'/../...' menjadi path ke folder sah_mikonku
if (file_exists($maintenance = __DIR__.'/../../../sah_mikonku/storage/framework/maintenance.php')) {
    require $maintenance;
}

require __DIR__.'/../../../sah_mikonku/vendor/autoload.php';

$app = require_once __DIR__.'/../../../sah_mikonku/bootstrap/app.php';
```

3. Buat symlink `storage` melalui **SSH Hostinger** agar file upload (gambar & MP3) dapat diakses oleh kedua domain:

```bash
ln -s /home/uXXXXXXXXX/sah_mikonku/storage/app/public /home/uXXXXXXXXX/domains/mikonku.com/public_html/storage
```

---

## 4. Konfigurasi `.env` Production di Hostinger

Buat database MySQL di **hPanel → Databases → Management**, lalu isi `/home/uXXXXXXXXX/sah_mikonku/.env`:

```dotenv
APP_NAME="Sah Mikonku"
APP_ENV=production
APP_KEY=base64:ISI_DENGAN_HASIL_PHP_ARTISAN_KEY_GENERATE
APP_DEBUG=false
APP_URL=https://mikonku.com
APP_SCHEME=https
APP_PORT=
APP_TIMEZONE=Asia/Jakarta

ADMIN_DOMAIN=mikonku.com
INVITATION_DOMAIN=sah.mikonku.com

APP_LOCALE=id
APP_FALLBACK_LOCALE=id

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=uXXXXXXXXX_sah_mikonku
DB_USERNAME=uXXXXXXXXX_mikonku
DB_PASSWORD=PASSWORD_DB_KUAT

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=true

FILESYSTEM_DISK=local
WEDDING_UPLOAD_DISK=public
CACHE_STORE=database
QUEUE_CONNECTION=database
```

---

## 5. Migrasi, Seeding & Optimasi via SSH

```bash
cd /home/uXXXXXXXXX/sah_mikonku

# Install dependensi production (tanpa dev packages)
composer install --no-dev --optimize-autoloader

# Jalankan migrasi & seeder akun admin + sample undangan
php artisan migrate --force
php artisan db:seed --force

# Optimasi cache Laravel untuk performa Shared Hosting
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

> **PENTING KEAMANAN:** Segera ubah password akun default `admin@mikonku.com` (`password123`) setelah login pertama kali atau buat akun admin baru melalui `php artisan tinker`!
