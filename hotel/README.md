# Sistem Informasi Hotel (PHP + MySQL)

## Cara menjalankan
1. Install XAMPP / Laragon (PHP 8.1+, MySQL/MariaDB).
2. Salin folder `hotel` ke `htdocs` (XAMPP) atau `www` (Laragon).
3. Buka phpMyAdmin → Import `database.sql` (otomatis membuat database `hotel_db`).
4. Sesuaikan kredensial DB di `config.php` bila perlu.
5. Buka `http://localhost/hotel/` .

## Akun demo (password: `password123`)
| Username    | Role        | Akses ringkas                                   |
|-------------|-------------|-------------------------------------------------|
| admin       | Admin       | Semua fitur + pengguna + kelola RBAC            |
| resepsionis | Resepsionis | Tamu (C/R/U), Reservasi (C/R/U), Kamar (R)      |
| manajer     | Manajer     | Kamar (C/R/U), Tamu (R), Reservasi (R), User (R)|

## Fitur CRUD
Kamar, Tamu, Reservasi, Pengguna, dan Role (RBAC).

## Cara kerja RBAC
- Tabel: `roles`, `permissions`, `role_permissions`, `users.role_id`.
- Format permission: `modul.aksi` (mis. `rooms.delete`).
- `can('kode')` dipakai untuk menampilkan/menyembunyikan menu & tombol.
- `require_perm('kode')` dipakai di server untuk menolak akses (HTTP 403).
- Admin dapat menambah role baru dan mencentang permission lewat menu **Role & Akses**.
  Perubahan berlaku langsung karena permission dibaca dari DB tiap request.
