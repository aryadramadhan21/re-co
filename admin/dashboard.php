<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/functions.php';
require_admin();

// Ringkasan penjualan hari ini
$today = $pdo->query("
    SELECT
        COALESCE(SUM(total), 0) AS total,
        COUNT(*) AS jumlah
    FROM orders
    WHERE DATE(created_at) = CURDATE()
    AND status <> 'dibatalkan'
")->fetch();

// Total produk aktif
$totalProduk = $pdo->query("
    SELECT COUNT(*) FROM products WHERE active = 1
")->fetchColumn();

// Stok menipis
$stokMenipis = $pdo->query("
    SELECT COUNT(*) FROM product_variants WHERE stock <= 5
")->fetchColumn();

// Penjualan 7 hari terakhir
$penjualan = $pdo->query("
    SELECT
        DATE(created_at) AS tanggal,
        COUNT(*) AS transaksi,
        COALESCE(SUM(total), 0) AS total
    FROM orders
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    AND status <> 'dibatalkan'
    GROUP BY DATE(created_at)
    ORDER BY tanggal DESC
")->fetchAll();

// Transaksi terbaru
$transaksi = $pdo->query("
    SELECT o.*, u.name AS pelanggan
    FROM orders o
    JOIN users u ON u.id = o.user_id
    ORDER BY o.created_at DESC
    LIMIT 5
")->fetchAll();

// Kategori produk
$kategori = $pdo->query("
    SELECT category, COUNT(*) AS jumlah
    FROM products
    WHERE active = 1
    GROUP BY category
")->fetchAll();

function statusLabel($status) {
    $label = [
        'menunggu_pembayaran' => 'Menunggu pembayaran',
        'diproses' => 'Diproses',
        'dikirim' => 'Dikirim',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan'
    ];

    return $label[$status] ?? ucfirst($status);
}

$currentPage = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dashboard Admin | RE &co</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f7f8f4;
    color: #20231f;
}

a {
    text-decoration: none;
    color: inherit;
}

.admin-layout {
    display: flex;
    min-height: 100vh;
}

/* SIDEBAR */
.sidebar {
    width: 245px;
    min-width: 245px;
    background: #fff;
    border-right: 1px solid #e9e9e4;
    padding: 28px 20px;
    display: flex;
    flex-direction: column;
    flex-shrink: 0;
}

.logo {
    font-size: 23px;
    font-weight: 800;
    margin-bottom: 38px;
}

.logo span {
    display: inline-block;
    background: #c8ef58;
    padding: 7px 9px;
    margin-right: 5px;
    border-radius: 5px;
}

.menu {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.menu a {
    display: block;
    padding: 13px 14px;
    border-radius: 8px;
    color: #62665e;
    font-size: 13px;
    transition: .2s;
}

.menu a:hover,
.menu a.active {
    background: #edf3df;
    color: #26351f;
    font-weight: bold;
}

.logout {
    margin-top: 35px;
    color: #a34d43 !important;
}

/* MAIN */
.main {
    flex: 1;
    min-width: 0;
    padding: 38px 42px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 32px;
    gap: 15px;
}

.eyebrow {
    color: #89947a;
    font-size: 10px;
    font-weight: bold;
    letter-spacing: 1.5px;
}

h1 {
    font-size: 30px;
    margin: 8px 0;
    letter-spacing: -1px;
}

.subtitle {
    color: #92958d;
    font-size: 13px;
    margin: 0;
}

.admin-tag {
    background: #eaf2d8;
    padding: 9px 15px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
}

/* STATISTIK */
.stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    margin-bottom: 25px;
}

.stat-card {
    background: #fff;
    border: 1px solid #e9eae4;
    border-radius: 12px;
    padding: 22px;
}

.stat-card small {
    color: #92958d;
    font-size: 11px;
}

.stat-card h2 {
    font-size: 25px;
    margin: 13px 0 7px;
}

.stat-card p {
    color: #82976c;
    font-size: 11px;
    margin: 0;
}

/* KONTEN */
.content-grid {
    display: grid;
    grid-template-columns: 1.5fr 1fr;
    gap: 18px;
    margin-bottom: 20px;
}

.card {
    background: #fff;
    border: 1px solid #e9eae4;
    border-radius: 12px;
    padding: 22px;
    margin-bottom: 20px;
    min-width: 0;
}

.card h3 {
    font-size: 15px;
    margin: 0 0 20px;
}

/* TABEL */
.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th {
    color: #999c93;
    font-size: 10px;
    letter-spacing: .7px;
    text-align: left;
    padding: 13px 10px;
    border-bottom: 1px solid #eeeeea;
}

td {
    font-size: 12px;
    padding: 15px 10px;
    border-bottom: 1px solid #f0f0ed;
    color: #555950;
}

tr:last-child td {
    border-bottom: none;
}

.pill {
    display: inline-block;
    background: #eaf3df;
    color: #68844f;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 10px;
}

.pill.warn {
    background: #fff0d9;
    color: #a87932;
}

.pill.danger {
    background: #fbe8e5;
    color: #a94d43;
}

.category-row {
    display: flex;
    justify-content: space-between;
    padding: 14px 0;
    border-bottom: 1px solid #eee;
    font-size: 12px;
}

.category-row:last-child {
    border-bottom: 0;
}

.category-row span {
    color: #777b72;
}

.empty {
    color: #999;
    font-size: 12px;
    padding: 20px 0;
}

/* RESPONSIVE */
@media(max-width: 1000px) {
    .stats {
        grid-template-columns: repeat(2, 1fr);
    }

    .content-grid {
        grid-template-columns: 1fr;
    }

    .main {
        padding: 25px;
    }
}

@media(max-width: 650px) {
    .admin-layout {
        display: block;
    }

    .sidebar {
        width: 100%;
        min-width: 0;
        padding: 18px;
    }

    .logo {
        margin-bottom: 15px;
    }

    .menu {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 4px;
    }

    .logout {
        margin-top: 5px;
    }

    .stats {
        grid-template-columns: 1fr 1fr;
        gap: 9px;
    }

    .stat-card {
        padding: 14px;
    }

    .stat-card h2 {
        font-size: 19px;
    }

    .main {
        padding: 20px 14px;
    }
}
</style>
</head>

<body>

<div class="admin-layout">

    <aside class="sidebar">

        <div class="logo">
            <span>RE</span> &co
        </div>

        <nav class="menu">

            <a class="active" href="dashboard.php">
                ▦ &nbsp; Dashboard
            </a>

            <a href="products.php">
                □ &nbsp; Produk
            </a>

            <a href="stock.php">
                ▤ &nbsp; Manajemen Stok
            </a>

            <a href="orders.php">
                ▣ &nbsp; Pesanan
            </a>

            <a href="customers.php">
                ♙ &nbsp; Pelanggan
            </a>

            <a href="users.php">
                ♧ &nbsp; Pengguna
            </a>

            <a href="reports.php">
                ▤ &nbsp; Laporan
            </a>

            <a class="logout" href="../auth/logout.php">
                ↪ &nbsp; Keluar
            </a>

        </nav>

    </aside>

    <main class="main">

        <div class="topbar">
            <div>
                <div class="eyebrow">OVERVIEW / RE &co</div>

                <h1>Dashboard</h1>

                <p class="subtitle">
                    Selamat datang kembali, Admin. Berikut ringkasan toko hari ini.
                </p>
            </div>

            <div class="admin-tag">ADMIN PANEL</div>
        </div>

        <div class="stats">

            <div class="stat-card">
                <small>Penjualan Hari Ini</small>
                <h2><?= rupiah($today['total']) ?></h2>
                <p>Total penjualan hari ini</p>
            </div>

            <div class="stat-card">
                <small>Transaksi Hari Ini</small>
                <h2><?= number_format($today['jumlah']) ?></h2>
                <p>Pesanan tercatat</p>
            </div>

            <div class="stat-card">
                <small>Total Produk</small>
                <h2><?= number_format($totalProduk) ?></h2>
                <p>Produk aktif</p>
            </div>

            <div class="stat-card">
                <small>Stok Menipis</small>
                <h2><?= number_format($stokMenipis) ?></h2>
                <p>Varian perlu diperiksa</p>
            </div>

        </div>

        <div class="content-grid">

            <section class="card">
                <h3>Ringkasan Penjualan 7 Hari Terakhir</h3>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>HARI</th>
                                <th>TRANSAKSI</th>
                                <th>TOTAL PENJUALAN</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php if (count($penjualan) > 0): ?>

                                <?php foreach ($penjualan as $p): ?>
                                    <tr>
                                        <td>
                                            <?= date('d M Y', strtotime($p['tanggal'])) ?>
                                        </td>

                                        <td><?= $p['transaksi'] ?></td>

                                        <td>
                                            <strong><?= rupiah($p['total']) ?></strong>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="3" class="empty">
                                        Belum ada penjualan.
                                    </td>
                                </tr>

                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="card">
                <h3>Informasi Kategori Produk</h3>

                <?php if (count($kategori) > 0): ?>

                    <?php foreach ($kategori as $k): ?>
                        <div class="category-row">
                            <span><?= e($k['category']) ?></span>
                            <strong><?= $k['jumlah'] ?> produk</strong>
                        </div>
                    <?php endforeach; ?>

                <?php else: ?>

                    <p class="empty">Belum ada kategori produk.</p>

                <?php endif; ?>

            </section>

        </div>

        <section class="card">

            <h3>Transaksi Terbaru</h3>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>NO. INVOICE</th>
                            <th>PELANGGAN</th>
                            <th>TANGGAL</th>
                            <th>TOTAL</th>
                            <th>STATUS</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (count($transaksi) > 0): ?>

                            <?php foreach ($transaksi as $o): ?>
                                <tr>
                                    <td>
                                        #INV-<?= str_pad($o['id'], 4, '0', STR_PAD_LEFT) ?>
                                    </td>

                                    <td><?= e($o['pelanggan']) ?></td>

                                    <td>
                                        <?= date('d M Y', strtotime($o['created_at'])) ?>
                                    </td>

                                    <td>
                                        <strong><?= rupiah($o['total']) ?></strong>
                                    </td>

                                    <td>
                                        <span class="pill <?= $o['status'] === 'menunggu_pembayaran' ? 'warn' : ($o['status'] === 'dibatalkan' ? 'danger' : '') ?>">
                                            <?= e(statusLabel($o['status'])) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="5" class="empty">
                                    Belum ada transaksi.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>
                </table>
            </div>

        </section>

    </main>

</div>

</body>
</html>