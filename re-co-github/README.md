# 👕 RE &co — Toko Pakaian Online

> Website e-commerce pakaian (kaos, kemeja, hoodie) berbasis **PHP Native + MySQL**, lengkap dengan katalog produk, keranjang, checkout, pembayaran QRIS (simulasi), dan panel admin untuk mengelola produk, stok, pesanan, serta laporan penjualan.

![PHP](https://img.shields.io/badge/PHP-Native-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-Database-4479A1?logo=mysql&logoColor=white)
![XAMPP](https://img.shields.io/badge/Server-XAMPP-FB7A24?logo=xampp&logoColor=white)

## 📌 Tentang Project

**RE &co** adalah website toko pakaian dengan konsep *everyday essentials*. Pelanggan dapat menjelajahi produk, memilih warna dan ukuran, lalu memesan dan membayar lewat QRIS. Pemilik/admin toko dapat mengelola seluruh operasional toko dari satu panel admin.

- **Mata Kuliah:** *(isi nama mata kuliah)*
- **Dosen Pengampu:** *(isi nama dosen)*
- **Kelompok:** *(isi nama/nomor kelompok)*

## 🖼️ Tampilan Website

> Simpan screenshot di folder `screenshots/`, lalu sesuaikan nama file di bawah.

| Beranda | Detail Produk |
|---|---|
| ![Beranda](screenshots/beranda.png) | ![Detail Produk](screenshots/produk.png) |

| Checkout & Pembayaran | Dashboard Admin |
|---|---|
| ![Pembayaran](screenshots/pembayaran.png) | ![Dashboard](screenshots/dashboard.png) |

## ✨ Fitur Utama

### 🛍️ Sisi Pelanggan
- Registrasi dan login akun (password dienkripsi dengan `password_hash`)
- Katalog produk dengan **pencarian** (kaos, kemeja, hoodie)
- Detail produk dengan pilihan **warna dan ukuran** (hanya varian yang stoknya tersedia), serta foto sesuai warna
- **Keranjang belanja** dengan jumlah otomatis dibatasi sesuai stok
- **Checkout** dengan alamat pengiriman dan nomor telepon
- **Pembayaran QRIS** (simulasi) dengan status verifikasi
- Riwayat **pesanan saya** beserta status pembayaran dan pengiriman

### 🧑‍💼 Sisi Admin / Owner
- **Dashboard**: ringkasan penjualan 7 hari terakhir, informasi kategori produk, dan transaksi terbaru
- **Manajemen produk**: tambah produk, edit produk, dan upload foto (maksimal 5 MB)
- **Manajemen stok**: catat stok masuk/keluar, edit, dan hapus, lengkap dengan riwayat pergerakan stok
- **Manajemen pesanan**: ubah status pesanan (`menunggu_pembayaran`, `diproses`, `dikirim`, `selesai`, `dibatalkan`)
  - Pembayaran otomatis berstatus *terverifikasi* saat pesanan diproses
  - Stok otomatis **dikembalikan** saat pesanan dibatalkan
- **Data pelanggan** dengan pencarian nama, email, atau telepon
- **Pengguna sistem**: atur peran (`customer`, `admin`, `owner`)
- **Laporan penjualan** dengan filter bulanan, rincian per kategori, dan tombol cetak/simpan PDF

### 🔒 Keamanan yang Sudah Diterapkan
- Prepared statement (PDO) untuk mencegah SQL Injection
- Output di-escape dengan `htmlspecialchars` untuk mencegah XSS
- Pembatasan akses halaman admin berdasarkan peran
- Transaksi database saat checkout agar stok tidak berkurang sebagian

## 🛠️ Teknologi yang Digunakan

| Kategori | Teknologi |
|---|---|
| Bahasa | PHP (Native), HTML, CSS |
| Database | MySQL (akses lewat PDO) |
| Server lokal | XAMPP (Apache + MySQL) |
| Tools | VS Code, phpMyAdmin, Git, GitHub |

## 📁 Struktur Folder

```
re-co/
├── index.php                 # Halaman beranda & katalog
├── auth/
│   ├── login.php
│   ├── register.php
│   └── logout.php
├── customer/
│   ├── product.php           # Detail produk
│   ├── cart.php              # Keranjang
│   ├── checkout.php          # Checkout
│   ├── payment.php           # Pembayaran QRIS (simulasi)
│   └── orders.php            # Riwayat pesanan
├── admin/
│   ├── index.php             # Menu utama admin
│   ├── dashboard.php
│   ├── products.php
│   ├── product_edit.php
│   ├── stock.php
│   ├── orders.php
│   ├── customers.php
│   ├── users.php
│   ├── reports.php
│   └── _nav.php
├── config/
│   └── database.php          # Koneksi database
├── includes/
│   ├── functions.php         # Fungsi bantu (e, rupiah, require_admin, dll.)
│   └── nav.php               # Navigasi
├── database/
│   └── reco_db.sql           # Skema & data awal database
├── assets/
│   ├── css/style.css
│   └── uploads/              # Foto produk
│       └── variants/         # Foto per warna (format: idproduk_warna.png)
└── README.md
```

## 🗄️ Struktur Database

Database: `reco_db`

| Tabel | Fungsi |
|---|---|
| `users` | Data akun (peran: customer, admin, owner) |
| `products` | Data produk (kategori: Kaos, Kemeja, Hoodie) |
| `product_variants` | Varian warna, ukuran, dan stok per produk |
| `orders` | Data pesanan dan statusnya |
| `order_items` | Rincian item di setiap pesanan |
| `payments` | Status pembayaran QRIS per pesanan |
| `stock_movements` | Riwayat stok masuk, keluar, dan penyesuaian |

## ⚙️ Cara Instalasi dan Menjalankan

### Prasyarat
- [XAMPP](https://www.apachefriends.org/) (Apache + MySQL + PHP)
- Browser (Chrome/Firefox/Edge)
- VS Code (opsional)

### Langkah-langkah

1. **Clone repository** ke folder `htdocs` XAMPP:
   ```bash
   cd C:\xampp\htdocs
   git clone https://github.com/username-anda/re-co.git
   ```
   > ⚠️ Nama folder harus **`re-co`**, karena beberapa link di project memakai alamat `/re-co/`.

2. **Jalankan XAMPP** — klik **Start** pada **Apache** dan **MySQL**.

3. **Import database**
   - Buka http://localhost/phpmyadmin
   - Pilih tab **Import**, pilih file `database/reco_db.sql`, lalu klik **Go**
   - Database `reco_db` beserta data produk awal akan terbuat otomatis.

4. **Cek konfigurasi database** di `config/database.php`. Bawaan XAMPP:
   ```php
   $host = 'localhost';
   $db   = 'reco_db';
   $user = 'root';
   $pass = '';
   ```
   Ubah `$pass` jika MySQL Anda memakai password.

5. **Buka website** di http://localhost/re-co/

### 🔑 Membuat Akun Admin

Akun admin tidak disediakan secara bawaan. Cara membuatnya:

1. Daftar akun baru di http://localhost/re-co/auth/register.php
2. Buka phpMyAdmin → database `reco_db` → tabel `users`
3. Ubah kolom `role` pada akun tersebut dari `customer` menjadi `admin` (atau `owner`)
4. Logout, lalu login kembali. Anda akan langsung diarahkan ke http://localhost/re-co/admin/dashboard.php

### 🖼️ Foto Produk per Warna

Foto yang tampil sesuai warna di halaman detail produk dibaca dari folder `assets/uploads/variants/` dengan format nama:

```
{id_produk}_{warna}.png     contoh: 1_hitam.png, 2_navy.png, 3_putih.png
```

## 📝 Catatan Penting

- **QRIS bersifat simulasi** dan belum terhubung ke payment gateway. Kode QR yang tampil hanya untuk demo dan tidak dapat dipindai.
- Estimasi keuntungan di laporan masih bernilai Rp 0 karena HPP (harga pokok) belum diatur.
- Untuk penggunaan produksi, disarankan menambahkan proteksi CSRF, validasi lebih ketat, HTTPS, serta fitur ongkos kirim dan integrasi kurir.

## 🚀 Rencana Pengembangan

- [ ] Integrasi payment gateway QRIS sungguhan
- [ ] Upload bukti pembayaran
- [ ] Ongkos kirim dan integrasi kurir
- [ ] Notifikasi pesanan (email/WhatsApp)
- [ ] Pengaturan HPP untuk hitung keuntungan
- [ ] Proteksi CSRF

## 👥 Anggota Kelompok

| No | Nama | NIM | Peran/Kontribusi | GitHub |
|---|---|---|---|---|
| 1 | *(Nama Anggota 1)* | *(NIM)* | *(mis. Ketua, Backend)* | [@username1](https://github.com/username1) |
| 2 | *(Nama Anggota 2)* | *(NIM)* | *(mis. Frontend)* | [@username2](https://github.com/username2) |
| 3 | *(Nama Anggota 3)* | *(NIM)* | *(mis. Database)* | [@username3](https://github.com/username3) |
| 4 | *(Nama Anggota 4)* | *(NIM)* | *(mis. Dokumentasi/Testing)* | [@username4](https://github.com/username4) |

## 📄 Lisensi

Project ini dibuat untuk keperluan tugas perkuliahan.

---

⭐ Jika project ini bermanfaat, jangan lupa beri bintang di repository ini!
