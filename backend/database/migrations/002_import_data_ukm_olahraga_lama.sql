-- ============================================================================
-- MIGRATION 002: Menyalin data anggota & akun dari database lama `ukm_olahraga`
--                ke database aplikasi `sim_ukm_olahraga`
-- Dibuat: 2026-12-02
--
-- SIFAT AMAN:
--   * Database sumber `ukm_olahraga` HANYA DIBACA (SELECT). Tidak ada
--     UPDATE/DELETE/ALTER/DROP pada database lama.
--   * Di database tujuan hanya INSERT IGNORE (aman dijalankan ulang;
--     baris yang sudah ada berdasarkan kode/npm/email/username dilewati).
--   * Jalankan SETELAH 001_create_sim_ukm_olahraga.sql.
--
-- PEMETAAN KOLOM (lama -> baru):
--   anggota.id                 -> (id baru otomatis), kode_anggota = 'AGT-LAMA-<id 3 digit>'
--   anggota.nama/nama_lengkap  -> nama_lengkap
--   anggota.no_telp/telepon    -> no_hp ('-' jika kosong)
--   anggota.divisi_id          -> id_divisi  (dipetakan berdasarkan nama divisi)
--   anggota.jabatan_id         -> id_jabatan (dipetakan berdasarkan nama jabatan)
--   anggota.foto               -> foto_profil
--   anggota.status             -> status_keanggotaan ('Aktif' -> 'Aktif', 'Tidak Aktif' -> 'Non-Aktif')
--   users.nama                 -> nama_lengkap
--   users.anggota_id           -> id_anggota (dicocokkan lewat NPM)
--   users.status               -> status_akun ('Tidak Aktif' -> 'Non-Aktif')
--   Akun yang username/email-nya bentrok dengan akun bawaan diberi akhiran
--   '_lama' (contoh: admin -> admin_lama). Password (hash bcrypt) tetap sama.
-- ============================================================================

USE `sim_ukm_olahraga`;

-- ----------------------------------------------------------------------------
-- 1. Tabel bantu pemetaan divisi lama -> kode divisi baru
-- ----------------------------------------------------------------------------
DROP TEMPORARY TABLE IF EXISTS `tmp_map_divisi`;
CREATE TEMPORARY TABLE `tmp_map_divisi` (
  `old_id` INT PRIMARY KEY,
  `kode_divisi` VARCHAR(20) NOT NULL
);

-- Divisi lama yang padanannya sudah ada di database baru
INSERT INTO `tmp_map_divisi` (`old_id`, `kode_divisi`)
SELECT d.`id`,
       CASE LOWER(TRIM(d.`nama_divisi`))
         WHEN 'futsal'     THEN 'DIV-FUTSAL'
         WHEN 'basket'     THEN 'DIV-BASKET'
         WHEN 'voli'       THEN 'DIV-VOLI'
         WHEN 'badminton'  THEN 'DIV-BADMINTON'
         WHEN 'tenis meja' THEN 'DIV-TENISMEJA'
         ELSE CONCAT('DIV-LAMA-', LPAD(d.`id`, 3, '0'))
       END
FROM `ukm_olahraga`.`divisi` d;

-- Divisi lama yang belum ada padanannya ditambahkan sebagai divisi baru
INSERT IGNORE INTO `divisi` (`kode_divisi`, `nama_divisi`, `deskripsi`, `created_at`)
SELECT m.`kode_divisi`, d.`nama_divisi`, d.`deskripsi`, d.`created_at`
FROM `ukm_olahraga`.`divisi` d
JOIN `tmp_map_divisi` m ON m.`old_id` = d.`id`
WHERE m.`kode_divisi` LIKE 'DIV-LAMA-%';

-- ----------------------------------------------------------------------------
-- 2. Tabel bantu pemetaan jabatan lama -> id jabatan baru
-- ----------------------------------------------------------------------------
DROP TEMPORARY TABLE IF EXISTS `tmp_map_jabatan`;
CREATE TEMPORARY TABLE `tmp_map_jabatan` (
  `old_id` INT PRIMARY KEY,
  `nama_jabatan_baru` VARCHAR(100) NOT NULL
);

INSERT INTO `tmp_map_jabatan` (`old_id`, `nama_jabatan_baru`)
SELECT j.`id`,
       CASE LOWER(TRIM(j.`nama_jabatan`))
         WHEN 'ketua umum'         THEN 'Ketua Umum'
         WHEN 'wakil ketua'        THEN 'Wakil Ketua Umum'
         WHEN 'sekretaris'         THEN 'Sekretaris Umum'
         WHEN 'bendahara'          THEN 'Bendahara Umum'
         WHEN 'koordinator divisi' THEN 'Koordinator Divisi'
         WHEN 'anggota aktif'      THEN 'Anggota Aktif'
         ELSE j.`nama_jabatan`
       END
FROM `ukm_olahraga`.`jabatan` j;

-- Jabatan lama yang belum ada di database baru ditambahkan
INSERT INTO `jabatan` (`nama_jabatan`, `level_urutan`, `deskripsi`, `created_at`)
SELECT m.`nama_jabatan_baru`, COALESCE(j.`level`, 10), j.`deskripsi`, j.`created_at`
FROM `ukm_olahraga`.`jabatan` j
JOIN `tmp_map_jabatan` m ON m.`old_id` = j.`id`
WHERE NOT EXISTS (SELECT 1 FROM `jabatan` x WHERE x.`nama_jabatan` = m.`nama_jabatan_baru`);

-- ----------------------------------------------------------------------------
-- 3. Salin anggota
-- ----------------------------------------------------------------------------
INSERT IGNORE INTO `anggota`
  (`kode_anggota`, `npm`, `nama_lengkap`, `email`, `no_hp`, `id_divisi`, `id_jabatan`,
   `angkatan`, `alamat`, `foto_profil`, `status_keanggotaan`, `created_at`)
SELECT
  CONCAT('AGT-LAMA-', LPAD(a.`id`, 3, '0')),
  a.`npm`,
  COALESCE(NULLIF(TRIM(a.`nama_lengkap`), ''), a.`nama`),
  a.`email`,
  COALESCE(NULLIF(TRIM(a.`no_telp`), ''), NULLIF(TRIM(a.`telepon`), ''), '-'),
  (SELECT d.`id_divisi` FROM `divisi` d JOIN `tmp_map_divisi` md ON md.`kode_divisi` = d.`kode_divisi` WHERE md.`old_id` = a.`divisi_id` LIMIT 1),
  (SELECT jb.`id_jabatan` FROM `jabatan` jb JOIN `tmp_map_jabatan` mj ON mj.`nama_jabatan_baru` = jb.`nama_jabatan` WHERE mj.`old_id` = a.`jabatan_id` ORDER BY jb.`id_jabatan` LIMIT 1),
  CAST(a.`angkatan` AS UNSIGNED),
  a.`alamat`,
  a.`foto`,
  CASE a.`status` WHEN 'Aktif' THEN 'Aktif' ELSE 'Non-Aktif' END,
  a.`created_at`
FROM `ukm_olahraga`.`anggota` a
ORDER BY a.`id`;

-- ----------------------------------------------------------------------------
-- 4. Salin akun pengguna (users)
-- ----------------------------------------------------------------------------
INSERT IGNORE INTO `users`
  (`username`, `email`, `password`, `nama_lengkap`, `role`, `id_anggota`, `status_akun`, `created_at`)
SELECT
  CASE WHEN EXISTS (SELECT 1 FROM `users` x WHERE x.`username` = u.`username` OR x.`email` = u.`email`)
       THEN CONCAT(u.`username`, '_lama') ELSE u.`username` END,
  CASE WHEN EXISTS (SELECT 1 FROM `users` x WHERE x.`username` = u.`username` OR x.`email` = u.`email`)
       THEN CONCAT(SUBSTRING_INDEX(u.`email`, '@', 1), '_lama@', SUBSTRING_INDEX(u.`email`, '@', -1))
       ELSE u.`email` END,
  u.`password`,
  COALESCE(NULLIF(TRIM(u.`nama`), ''), u.`username`),
  u.`role`,
  (SELECT na.`id_anggota` FROM `anggota` na JOIN `ukm_olahraga`.`anggota` oa ON oa.`npm` = na.`npm` WHERE oa.`id` = u.`anggota_id` LIMIT 1),
  CASE u.`status` WHEN 'Aktif' THEN 'Aktif' ELSE 'Non-Aktif' END,
  u.`created_at`
FROM `ukm_olahraga`.`users` u
-- Lewati akun yang sudah pernah disalin (nama sama/berakhiran _lama dengan hash password identik)
WHERE NOT EXISTS (
  SELECT 1 FROM `users` x
  WHERE x.`username` IN (u.`username`, CONCAT(u.`username`, '_lama'))
    AND x.`password` = u.`password`
)
ORDER BY u.`id`;

DROP TEMPORARY TABLE IF EXISTS `tmp_map_divisi`;
DROP TEMPORARY TABLE IF EXISTS `tmp_map_jabatan`;
