<?php
$currentPage = basename($_SERVER['PHP_SELF']);

$items = [
    ['name' => 'Dashboard', 'url' => 'dashboard.php', 'icon' => '▦'],
    ['name' => 'Produk', 'url' => 'products.php', 'icon' => '▣'],
    ['name' => 'Manajemen Stok', 'url' => 'stock.php', 'icon' => '▤'],
    ['name' => 'Pesanan', 'url' => 'orders.php', 'icon' => '▣'],
    ['name' => 'Pelanggan', 'url' => 'customers.php', 'icon' => '♙'],
    ['name' => 'Pengguna', 'url' => 'users.php', 'icon' => '♧'],
    ['name' => 'Laporan', 'url' => 'reports.php', 'icon' => '▤'],
];
?>

<style>
.admin-sidebar {
    width:250px;
    min-width:250px;
    background:#fff;
    border-right:1px solid #eee;
    padding:28px 20px;
    min-height:100%;
    box-sizing:border-box;
}

.admin-sidebar-brand {
    display:flex;
    align-items:center;
    gap:10px;
    font-size:23px;
    font-weight:800;
    color:#222;
    margin-bottom:38px;
}

.admin-sidebar-brand span {
    background:#d5f000;
    padding:5px 9px;
    border-radius:5px;
}

.admin-sidebar a {
    display:flex;
    align-items:center;
    gap:13px;
    padding:13px 14px;
    margin-bottom:5px;
    color:#555;
    text-decoration:none;
    border-radius:9px;
    font-size:14px;
    transition:.2s;
}

.admin-sidebar a:hover {
    background:#f5f6ef;
    color:#222;
}

.admin-sidebar a.active {
    background:#f3f6df;
    color:#222;
    font-weight:700;
    border:1px solid #e2edaa;
}

.admin-sidebar-icon {
    width:20px;
    text-align:center;
}

.admin-sidebar-logout {
    margin-top:35px;
    border-top:1px solid #eee;
    padding-top:15px;
}

@media(max-width:760px) {
    .admin-sidebar {
        width:100%;
        min-width:0;
        min-height:auto;
        border-right:none;
        border-bottom:1px solid #eee;
    }
}
</style>

<aside class="admin-sidebar">

    <div class="admin-sidebar-brand">
        <span>RE</span> &co
    </div>

    <?php foreach ($items as $item): ?>
        <a
            href="<?= htmlspecialchars($item['url']) ?>"
            class="<?= $currentPage === $item['url'] ? 'active' : '' ?>"
        >
            <span class="admin-sidebar-icon">
                <?= htmlspecialchars($item['icon']) ?>
            </span>

            <span><?= htmlspecialchars($item['name']) ?></span>
        </a>
    <?php endforeach; ?>

    <div class="admin-sidebar-logout">
        <a href="../auth/logout.php">
            <span class="admin-sidebar-icon">↪</span>
            <span>Keluar</span>
        </a>
    </div>

</aside>