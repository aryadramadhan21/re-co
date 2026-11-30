<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Panel | RE &co</title>
<style>
*{box-sizing:border-box}
body{margin:0;background:#f7f8f4;color:#20231f;font-family:Arial,sans-serif}
header{background:#fff;border-bottom:1px solid #e8e9e3;padding:22px 7%;display:flex;justify-content:space-between;align-items:center}
.logo{font-size:24px;font-weight:800}
.logo span{background:#c8ef58;padding:7px 10px;border-radius:5px}
header small{color:#777;font-size:12px}
main{max-width:1100px;margin:55px auto;padding:0 25px}
.eyebrow{font-size:11px;letter-spacing:2px;color:#82936c;font-weight:bold}
h1{font-size:32px;margin:10px 0}
.subtitle{color:#85877f;font-size:14px;margin-bottom:35px}
.section-title{font-size:15px;margin-bottom:17px}
.menu-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:17px}
.menu-card{background:#fff;border:1px solid #e8e9e3;border-radius:13px;padding:25px;text-decoration:none;color:#222;transition:.2s}
.menu-card:hover{border-color:#b7d84f;transform:translateY(-3px);box-shadow:0 8px 22px #0000000b}
.menu-icon{width:43px;height:43px;background:#eff5df;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:20px;margin-bottom:20px}
.menu-card h3{font-size:16px;margin:0 0 9px}
.menu-card p{font-size:12px;color:#85877f;line-height:1.6;margin:0 0 20px}
.open{font-size:12px;font-weight:bold;color:#718d35}
.bottom{margin-top:35px;padding:20px;background:#202c23;color:#fff;border-radius:12px;display:flex;justify-content:space-between;align-items:center}
.bottom p{font-size:12px;color:#c4c9c0;margin:5px 0 0}
.bottom a{background:#c8ef58;color:#20231f;padding:11px 16px;border-radius:7px;text-decoration:none;font-size:12px;font-weight:bold}
@media(max-width:750px){.menu-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:480px){.menu-grid{grid-template-columns:1fr}header{padding:18px}main{margin:35px auto}}
</style>
</head>
<body>

<header>
    <div class="logo"><span>RE</span> &co</div>
    <small>ADMINISTRATION PANEL</small>
</header>

<main>
    <div class="eyebrow">RE &co / ADMINISTRATION</div>
    <h1>Menu Utama Admin</h1>
    <p class="subtitle">Selamat datang. Silakan pilih halaman yang ingin Anda kelola.</p>

    <h3 class="section-title">Manajemen Toko</h3>

    <div class="menu-grid">

        <a class="menu-card" href="dashboard.php">
            <div class="menu-icon">▦</div>
            <h3>Dashboard</h3>
            <p>Lihat ringkasan penjualan dan aktivitas toko.</p>
            <div class="open">Buka halaman →</div>
        </a>

        <a class="menu-card" href="products.php">
            <div class="menu-icon">♧</div>
            <h3>Manajemen Produk</h3>
            <p>Tambah, ubah, dan kelola produk kaos, kemeja, serta hoodie.</p>
            <div class="open">Buka halaman →</div>
        </a>

        <a class="menu-card" href="stock.php">
            <div class="menu-icon">▤</div>
            <h3>Manajemen Stok</h3>
            <p>Pantau stok produk, stok masuk, dan stok keluar.</p>
            <div class="open">Buka halaman →</div>
        </a>

        <a class="menu-card" href="orders.php">
            <div class="menu-icon">▣</div>
            <h3>Pesanan</h3>
            <p>Periksa pesanan pelanggan dan proses pembayaran QRIS.</p>
            <div class="open">Buka halaman →</div>
        </a>

        <a class="menu-card" href="customers.php">
            <div class="menu-icon">♙</div>
            <h3>Data Pelanggan</h3>
            <p>Lihat informasi dan riwayat pembelian pelanggan.</p>
            <div class="open">Buka halaman →</div>
        </a>

        <a class="menu-card" href="users.php">
            <div class="menu-icon">♧</div>
            <h3>Pengguna</h3>
            <p>Kelola akun dan hak akses pengguna sistem.</p>
            <div class="open">Buka halaman →</div>
        </a>

        <a class="menu-card" href="reports.php">
            <div class="menu-icon">▥</div>
            <h3>Laporan</h3>
            <p>Lihat laporan penjualan dan informasi persediaan.</p>
            <div class="open">Buka halaman →</div>
        </a>

    </div>

    <div class="bottom">
        <div>
            <strong>RE &co — Online Store</strong>
            <p>Admin Management System</p>
        </div>
        <a href="../">Lihat Toko →</a>
    </div>
</main>

</body>
</html>