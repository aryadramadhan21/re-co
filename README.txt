RE &co - Website toko pakaian online RE &co PHP Native + MySQL

Kelompok 2 
Femas Nuraditya (202343500431)
Arya Dwi Ramadhan (202343500410)
Elsa Nurfadilah (202343500461)

PERSIAPAN
1. Install XAMPP dan VS Code.
2. Extract folder re-co ke C:\xampp\htdocs\ sehingga alamat folder menjadi C:\xampp\htdocs\re-co.
3. Buka XAMPP Control Panel, klik Start pada Apache dan MySQL.
4. Buka http://localhost/phpmyadmin
5. Pilih tab Import, pilih file database/reco_db.sql, lalu klik Import/Go.
6. Buka http://localhost/re-co/

BUAT AKUN ADMIN
1. Daftar akun lewat http://localhost/re-co/auth/register.php
2. Buka phpMyAdmin > database reco_db > tabel users.
3. Edit role akun yang dibuat dari customer menjadi admin (atau owner).
4. Logout, lalu login kembali. Admin bisa membuka http://localhost/re-co/admin/dashboard.php

CATATAN PENTING
- Koneksi database default XAMPP: host localhost, user root, password kosong.
  Jika MySQL Anda memakai password, ubah config/database.php.
- QRIS pada starter ini belum terhubung ke payment gateway. Masukkan gambar QRIS resmi toko dan lakukan verifikasi pembayaran secara manual sebelum pesanan diproses.
- Fitur ini adalah fondasi awal. Belum termasuk upload foto produk, edit produk lengkap, bukti pembayaran, ongkir, notifikasi, dan integrasi kurir.
- Untuk keamanan produksi, tambahkan CSRF protection, validasi lebih ketat, HTTPS, dan pengelolaan stok transaksi yang lebih lengkap.

ADMIN PANEL
Setelah login dengan akun role admin/owner, buka http://localhost/re-co/admin/dashboard.php.
Menu Admin: Dashboard, Produk, Manajemen Stok, Pelanggan, Pengguna, dan Laporan.
