# Struktur Proyek SIM UKM Olahraga Polinela

Proyek ini menggunakan PHP Native dan MySQL/MariaDB (`sim_ukm_olahraga`) dengan pemisahan direktori utama sebagai berikut:

```text
project_semhas-main/
├── backend/
│   ├── config/
│   │   └── database.php          # Koneksi PDO, auto-migrasi, BASE_URL, dan helper global
│   ├── database/
│   │   ├── database.sql          # Dump skema database referensi
│   │   ├── migrations/           # Skrip migrasi skema & data
│   │   └── legacy/               # Arsip SQL versi lama (non-aktif)
│   └── helpers/                  # Logika bisnis & helper domain (SPT, Latihan Rutin, Proker/LPJ, Struktur)
├── docs/
│   └── STRUKTUR_PROYEK.md        # Dokumentasi arsitektur direktori
├── frontend/
│   ├── admin/                    # Modul & halaman manajemen Admin/Pengurus
│   ├── anggota/                  # Portal & layanan Anggota UKM
│   ├── assets/                   # Aset statis terpisah (css/, js/, img/)
│   ├── auth/                     # Autentikasi (login, logout, middleware auth_check)
│   ├── includes/                 # Komponen layout bersama (header, navbar, sidebar, footer)
│   ├── uploads/                  # Direktori unggahan pengguna (anggota, dokumentasi, prestasi, lpj)
│   ├── index.php                 # Halaman portal publik utama
│   ├── login.php                 # Redirect ke auth/login.php
│   └── logout.php                # Redirect ke auth/logout.php
├── .htaccess                     # Rewrite URL bersih ke frontend/ & proteksi folder backend/
├── .gitignore
├── JALANKAN_WEB.bat              # Launcher otomatis Apache + MySQL XAMPP
└── README.md
```

## Catatan Routing Apache (`.htaccess`)
- Akses ke `/` atau `/admin/dashboard.php` tetap memakai URL bersih tanpa perlu menulis `/frontend/` di browser.
- Permintaan ke `backend/`, `docs/`, `.gitignore`, `JALANKAN_WEB.bat`, dan `README.md` diblokir oleh `.htaccess` demi keamanan.
- Apabila dijalankan memakai PHP Built-in Server secara manual, gunakan document root `frontend/`:
  `php -S localhost:8000 -t frontend`
