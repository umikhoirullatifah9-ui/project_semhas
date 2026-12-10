# Sistem Informasi Manajemen UKM Olahraga Berbasis Web
**Proyek Mandiri — Program Studi Manajemen Informatika, Jurusan Teknologi Informasi, Politeknik Negeri Lampung (2026)**

## Tim Penyusun
1. **Desty Angelina** (24781038) — *Perencanaan / Analisis Kebutuhan*
2. **Fajri Kurniawan** (24781040) — *Implementasi / Programming*
3. **Jonatan Danang Eka Saputra Turnip** (24781044) — *Desain Sistem / UI*
4. **Umi Khoirullatifah** (24781060) — *Database & Penyusunan Laporan*

---

## Cara Menjalankan di XAMPP
1. Pastikan **Apache** dan **MySQL** pada aplikasi **XAMPP Control Panel** sudah berstatus **Running (Hijau)**.
2. Letakkan folder proyek ini di `C:\xampp\htdocs\project_semhas-main` (atau folder lain di dalam `htdocs`).
3. Buka browser dan akses:
   `http://localhost/project_semhas-main/`
4. **Otomatisasi Database**: Saat halaman pertama kali dibuka, `config/database.php` akan otomatis terhubung ke database `sim_ukm_olahraga` (dan membuat skema awal dari `database/migrations/001_create_sim_ukm_olahraga.sql` jika belum ada).
   *(Jika ingin mengimpor manual via phpMyAdmin, buat database `sim_ukm_olahraga` lalu import file `database/migrations/001_create_sim_ukm_olahraga.sql`).*

## Struktur Direktori
- `backend/` — konfigurasi database (`backend/config/database.php`), skrip SQL & migrasi (`backend/database/`), serta logika helper (`backend/helpers/`).
- `frontend/` — portal publik, halaman Admin & Anggota, komponen layout (`frontend/includes/`), aset statis CSS/JS/gambar (`frontend/assets/`), autentikasi, dan unggahan (`frontend/uploads/`).
- `docs/` — dokumentasi arsitektur proyek ([`STRUKTUR_PROYEK.md`](docs/STRUKTUR_PROYEK.md)).
- `.htaccess` — rewrite otomatis Apache XAMPP dari URL root ke `frontend/` serta proteksi akses langsung ke `backend/`.

## Akun Login Sistem
| Role Pengguna | Username / NPM | Password | Hak Akses |
| :--- | :--- | :--- | :--- |
| **Admin / Pengurus** | `admin` atau `24781038` / `24781040` / `24781044` / `24781060` | `123456` | Kelola Anggota, Divisi, Jabatan, Kegiatan, Absensi, Prestasi, Dokumentasi, Cetak Laporan |
| **Anggota UKM** | `25781009` (atau NPM anggota lainnya) | `123456` | Lihat Kartu Anggota, Jadwal Latihan Divisi, dan Riwayat Kehadiran Pribadi |

