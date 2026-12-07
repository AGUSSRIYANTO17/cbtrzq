-- Migrasi v5 (manual, opsional). Aplikasi menjalankan ini otomatis lewat core/Migrator.php.
-- 1) Kolom kategori soal TKA (abaikan error "Duplicate column name" bila sudah ada):
ALTER TABLE questions ADD COLUMN category_labels TEXT NULL;
-- 2) Tabel E-Learning: impor juga berkas database/elearning.sql
