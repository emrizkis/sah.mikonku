# Sah Mikonku — Aplikasi Undangan Pernikahan Multi-Domain (Laravel + PHP 8.3 + MySQL + Podman)

Aplikasi undangan pernikahan digital berbasis **Laravel (PHP 8.3 + MySQL)** dengan arsitektur **SOLID & Industry Standard**, dirancang untuk berjalan di **Hostinger Shared Hosting** dengan pemisahan dua domain dalam satu codebase:

- **Admin Panel (`mikonku.com`)**: Login admin, manajemen multi-undangan, upload gambar latar / foto mempelai / logo bank / musik MP3, konfigurasi warna tema, jadwal acara, daftar turut mengundang, rekening transfer, manajemen daftar tamu + generator link WhatsApp (`?to=Nama`), moderasi RSVP, dan export rekap RSVP ke **Excel (`.xlsx`)**.
- **Undangan Publik (`sah.mikonku.com`)**: Tampilan undangan elegan (glassmorphism, animated background, cover screen, musik latar, countdown timer, Google Maps embed, modal transfer bank + copy rekening, serta form RSVP & ucapan live ke MySQL). Mendukung undangan utama di root (`/`) dan multi-undangan via slug (`/{slug}?to=Nama+Tamu`).

---

## Quick Start (Development via Podman — Tanpa Perlu PHP/MySQL/Node di Host)

Pastikan Podman machine sedang berjalan (`podman machine start`), lalu jalankan:

```bash
# 1. Build image PHP 8.3 & jalankan container (PHP-FPM 8.3, Nginx, MySQL 8.0)
make up

# 2. Jalankan migrasi & seeder data awal (termasuk sample Rizki & Aurelia + lagu.mp3)
make fresh

# 3. Build aset Tailwind CSS / Vite (via container Node 22)
make npm-install
make npm-build
```

### Akses Lokal
Browser modern otomatis me-resolve `*.localhost` ke `127.0.0.1` tanpa perlu edit `/etc/hosts`:
- **Admin Panel**: http://mikonku.localhost:8080
  - Email default: `admin@mikonku.com`
  - Password default: `password123`
- **Undangan Publik (Utama)**: http://sah.mikonku.localhost:8080/?to=Bapak+Budi+Santoso
- **Undangan Publik (Slug)**: http://sah.mikonku.localhost:8080/rizki-aurelia?to=Tamu+Undangan
- **MySQL**: `127.0.0.1:3307` (`db: sah_mikonku`, `user: mikonku`, `password: secret`)

### Perintah Bantuan (`Makefile`)
- `make up` / `make down` / `make status` — kontrol container Podman
- `make test` — jalankan seluruh PHPUnit Unit & Feature tests
- `make artisan cmd="route:list"` — jalankan perintah Artisan di dalam container PHP 8.3
- `make composer cmd="install"` — jalankan Composer di dalam container PHP 8.3
- `make npm-build` — kompilasi ulang aset frontend via Node 22 container

---

## Arsitektur SOLID

- **Contracts (`app/Contracts/`)**: `InvitationRepositoryContract`, `RsvpRepositoryContract`, `GuestRepositoryContract`, `MediaStorageContract`, `RsvpExporterContract` (ISP & DIP)
- **DTOs (`app/DTOs/`)**: PHP 8.3 `readonly` classes (`RsvpSubmissionData`, `RsvpSummaryData`, `GuestData`)
- **Enums (`app/Enums/`)**: `InvitationStatus`, `AttendanceStatus`
- **Repositories (`app/Repositories/`)**: `EloquentInvitationRepository`, `EloquentRsvpRepository`, `EloquentGuestRepository`
- **Services (`app/Services/`)**: `InvitationService`, `RsvpService`, `GuestService`, `MediaStorageService`, `InvitationUrlBuilder`, `RsvpXlsxExporter` (SRP & OCP)
- **Validation & Security**: Dedicated Form Requests (`app/Http/Requests/`), `EnsureUserIsAdmin` middleware, `InvitationPolicy`, rate limiting pada endpoint RSVP & Login, serta sanitasi XSS.

---

## Deployment ke Hostinger Shared Hosting

Lihat panduan lengkap langkah demi langkah di [DEPLOY_HOSTINGER.md](DEPLOY_HOSTINGER.md).
