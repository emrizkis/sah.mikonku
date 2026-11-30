# Panduan Deploy ke Hostinger via GitHub (Paling Praktis!)

Deploy lewat **GitHub Integration** di Hostinger hPanel hanya butuh beberapa menit, dan setiap kali ada perubahan kode di masa depan Anda cukup `git push` lalu klik **Deploy**.

---

## Langkah 1 — Push Kode ke GitHub (dari Lokal)

Pastikan aset Tailwind terbaru sudah terkompilasi (`public/build/` sekarang ikut di-commit ke Git supaya Hostinger tidak perlu Node.js):

```bash
make npm-build
git add .
git commit -m "Ready for Hostinger production deploy"
git push origin main
```

---

## Langkah 2 — Bersihkan `public_html` di Hostinger (Hanya Pertama Kali)

Sebelum menghubungkan Git di Hostinger:
1. Buka **File Manager** di hPanel.
2. Hapus file/folder percobaan sebelumnya di `public_html/` (mis. `default.php`, `create_storage_link.php`, atau folder `sah_mikonku` jika tadi sempat dibuat) agar `public_html` benar-benar kosong untuk clone Git pertama kali.
   *(Hostinger mewajibkan folder target kosong saat pertama kali konek Git).*

---

## Langkah 3 — Hubungkan GitHub di Hostinger hPanel

1. Buka **hPanel → Tingkat lanjut (Advanced) → Git** (atau klik tombol **Deploy / Git** di File Manager).
2. Pilih **GitHub**, pilih repository **`sah.mikonku`**, branch **`main`**.
3. **Install Path**: biarkan **kosong** (otomatis deploy ke `public_html/`).
4. Klik **Buat (Create)** lalu klik **Deploy**.
   - Root `.htaccess` otomatis melindungi `.env`, `app/`, `vendor/`, `storage/`, `.git` dari akses publik, me-redirect `www.mikonku.com` → `https://mikonku.com`, dan meneruskan `mikonku.com` ke `public/`.
   - Folder `sah/` di repo otomatis melayani `sah.mikonku.com` (`/public_html/sah`).

---

## Langkah 4 — Buat File `.env` di `public_html/`

1. Di File Manager (`public_html/`), buat file baru bernama **`.env`** (atau upload file lokal `dist/.env.production.ready` lalu rename jadi `.env`).
2. Pastikan isinya sudah sesuai database Hostinger Anda (`u921870322_sah_mikonku`, `DB_HOST=localhost`, `APP_ENV=production`, `APP_DEBUG=false`, `ADMIN_DOMAIN=mikonku.com`, `INVITATION_DOMAIN=sah.mikonku.com`, `APP_SCHEME=https`, `SESSION_SECURE_COOKIE=true`).

---

## Langkah 5 — Jalankan 1 Perintah Setup di Terminal Hostinger

Buka **Web Terminal** (ikon **`>_`** di File Manager hPanel, atau via SSH), lalu jalankan tepat 1 perintah ini:

```bash
cd ~/domains/mikonku.com/public_html && bash scripts/hostinger-post-deploy.sh
```

Script tersebut otomatis menjalankan:
1. `composer install --no-dev --optimize-autoloader`
2. Membuat symlink `public/storage` **dan** `sah/storage`
3. `php artisan migrate --force`
4. `config:cache`, `route:cache`, `view:cache`

> Jika database tadi belum sempat terisi data seeder, jalankan sekali saja di terminal yang sama:
> ```bash
> php8.3 artisan db:seed --force
> ```

---

## Langkah 6 — Cek Versi PHP & Uji Live

1. Di **hPanel → Tingkat lanjut → Konfigurasi PHP**: pilih **PHP 8.3**, `upload_max_filesize = 25M`, `post_max_size = 30M`.
2. Buka **`https://mikonku.com`** → login (`admin@mikonku.com` / `password123`) → **segera ganti password Super Admin** di menu **Kelola Akun**!
3. Jika musik MP3 belum terpasang (karena folder `docs/` tidak ikut ke Git), upload `lagu.mp3` langsung lewat **Admin → Kelola Undangan → Edit / Upload → Musik Latar**!
4. Buka **`https://sah.mikonku.com/?to=Bapak+Budi`** untuk cek tampilan undangan & musik.

---

## Cara Update di Masa Depan (Cuma 2 Langkah!)

1. Di lokal:
   ```bash
   make npm-build   # hanya jika ada perubahan CSS/Blade Tailwind
   git add . && git commit -m "Update fitur" && git push origin main
   ```
2. Di Hostinger hPanel: klik **Deploy** (atau aktifkan **Auto Deployment Webhook**), lalu jalankan `bash scripts/hostinger-post-deploy.sh` jika ada migrasi baru atau perubahan paket Composer.
