<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/functions.php';
require_admin();

$msg = '';
$msgType = 'success';

// TAMBAH PRODUK + UPLOAD FOTO
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'add') {

    $name = trim($_POST['name'] ?? '');
    $category = $_POST['category'] ?? 'Kaos';
    $price = (float)($_POST['price'] ?? 0);
    $description = trim($_POST['description'] ?? '');

    $imagePath = null;

    if ($name === '' || $price < 0 || !in_array($category, ['Kaos', 'Kemeja', 'Hoodie'], true)) {
        $msg = 'Data produk tidak valid.';
        $msgType = 'danger';
    } else {

        // PROSES FOTO
        if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {

            if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
                $msg = 'Foto gagal diunggah. Coba pilih foto lagi.';
                $msgType = 'danger';
            } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {
                $msg = 'Ukuran foto maksimal 5 MB.';
                $msgType = 'danger';
            } else {

                $tmpFile = $_FILES['image']['tmp_name'];
                $imageInfo = @getimagesize($tmpFile);

                if ($imageInfo === false) {
                    $msg = 'File harus berupa gambar yang valid.';
                    $msgType = 'danger';
                } else {

                    $mime = $imageInfo['mime'];

                    $allowedTypes = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp'
                    ];

                    if (!isset($allowedTypes[$mime])) {
                        $msg = 'Format foto harus JPG, PNG, atau WEBP.';
                        $msgType = 'danger';
                    } else {

                        $uploadDir = __DIR__ . '/../assets/uploads/';

                        if (!is_dir($uploadDir)) {
                            mkdir($uploadDir, 0755, true);
                        }

                        $fileName = bin2hex(random_bytes(12)) . '.' . $allowedTypes[$mime];
                        $destination = $uploadDir . $fileName;

                        if (move_uploaded_file($tmpFile, $destination)) {
                            $imagePath = 'assets/uploads/' . $fileName;
                        } else {
                            $msg = 'Foto gagal disimpan. Periksa folder uploads.';
                            $msgType = 'danger';
                        }
                    }
                }
            }
        }

        // SIMPAN PRODUK
        if ($msgType === 'success') {

            try {
                $s = $pdo->prepare("
                    INSERT INTO products
                    (name, category, price, description, image)
                    VALUES (?, ?, ?, ?, ?)
                ");

                $s->execute([
                    $name,
                    $category,
                    $price,
                    $description,
                    $imagePath
                ]);

                header('Location: products.php?added=1');
                exit;

            } catch (Throwable $e) {
                if ($imagePath && file_exists(__DIR__ . '/../' . $imagePath)) {
                    unlink(__DIR__ . '/../' . $imagePath);
                }

                $msg = 'Produk gagal disimpan. Pastikan kolom image tersedia di database.';
                $msgType = 'danger';
            }
        }
    }
}

if (isset($_GET['added'])) {
    $msg = 'Produk berhasil ditambahkan.';
}

// NONAKTIFKAN PRODUK
if (isset($_GET['off'])) {
    $id = (int)$_GET['off'];

    $s = $pdo->prepare("UPDATE products SET active = 0 WHERE id = ?");
    $s->execute([$id]);

    header('Location: products.php');
    exit;
}

// PENCARIAN DAN FILTER
$q = trim($_GET['q'] ?? '');
$categoryFilter = trim($_GET['category'] ?? '');

$sql = "
    SELECT p.*, COALESCE(SUM(v.stock), 0) AS stock
    FROM products p
    LEFT JOIN product_variants v ON v.product_id = p.id
    WHERE p.active = 1
";

$args = [];

if ($q !== '') {
    $sql .= " AND (p.name LIKE ? OR p.category LIKE ?)";
    $args[] = "%$q%";
    $args[] = "%$q%";
}

if ($categoryFilter !== '') {
    $sql .= " AND p.category = ?";
    $args[] = $categoryFilter;
}

$sql .= " GROUP BY p.id ORDER BY p.id DESC";

$s = $pdo->prepare($sql);
$s->execute($args);
$products = $s->fetchAll();

$totalProducts = count($products);
$totalStock = 0;

foreach ($products as $p) {
    $totalStock += (int)$p['stock'];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manajemen Produk | RE &co</title>
<link rel="stylesheet" href="../assets/css/style.css">

<style>
.admin-products {
    display:grid;
    grid-template-columns:repeat(3,minmax(0,1fr));
    gap:18px;
    margin:18px 0 25px;
}

.admin-product-photo {
    height:210px;
    background:#f0f0eb;
    display:flex;
    align-items:center;
    justify-content:center;
    overflow:hidden;
    color:#888;
}

.admin-product-photo img {
    width:100%;
    height:100%;
    object-fit:cover;
}

.admin-product-info {
    padding:16px;
}

.admin-product-info h4 {
    font-size:15px;
    margin:8px 0;
}

.product-price {
    font-size:15px;
    font-weight:800;
    margin:10px 0;
}

.product-toolbar {
    display:flex;
    justify-content:space-between;
    align-items:center;
    flex-wrap:wrap;
    gap:15px;
    margin:22px 0 16px;
}

.product-summary {
    display:grid;
    grid-template-columns:repeat(2,minmax(0,1fr));
    gap:14px;
    margin:20px 0;
}

.product-empty {
    padding:35px;
    text-align:center;
    background:#fff;
    border:1px dashed #ddd;
    border-radius:12px;
    grid-column:1/-1;
}

.upload-box {
    background:#f8f9f5;
    border:1px dashed #c8ef58;
    padding:16px;
    border-radius:9px;
    margin-top:10px;
}

.upload-box input {
    width:100%;
    background:white;
}

@media(max-width:900px) {
    .admin-products {
        grid-template-columns:repeat(2,minmax(0,1fr));
    }
}

@media(max-width:560px) {
    .admin-products,
    .product-summary {
        grid-template-columns:1fr;
    }
}
</style>
</head>

<body>

<div class="admin-shell">

<?php include __DIR__ . '/_nav.php'; ?>

<main class="admin-main">

<div class="admin-head">
    <div>
        <div class="admin-kicker">INVENTORY / CATALOG</div>
        <h1 class="admin-title">Manajemen Produk</h1>
        <p class="admin-sub">Kelola katalog, harga, foto, dan produk RE &co.</p>
    </div>

    <a href="#tambah-produk" class="admin-btn">+ Tambah Produk</a>
</div>

<?php if ($msg): ?>
<div class="admin-card">
    <span class="admin-pill <?=$msgType === 'danger' ? 'danger' : ''?>">
        <?=e($msg)?>
    </span>
</div>
<?php endif; ?>

<div class="product-summary">

    <div class="admin-stat">
        <small>PRODUK AKTIF</small>
        <strong><?=$totalProducts?></strong>
        <em>Produk dalam katalog</em>
    </div>

    <div class="admin-stat">
        <small>TOTAL STOK</small>
        <strong><?=number_format($totalStock, 0, ',', '.')?></strong>
        <em>Unit tersedia</em>
    </div>

</div>

<div class="product-toolbar">

    <div>
        <h3 style="margin:0;font-size:16px;">Daftar Produk</h3>
        <p class="admin-sub">Semua produk yang tersedia di toko.</p>
    </div>

    <form class="admin-filter" method="get">

        <input
            type="text"
            name="q"
            value="<?=e($q)?>"
            placeholder="Cari nama produk..."
        >

        <select name="category">
            <option value="">Semua kategori</option>
            <option value="Kaos" <?=$categoryFilter === 'Kaos' ? 'selected' : ''?>>Kaos</option>
            <option value="Kemeja" <?=$categoryFilter === 'Kemeja' ? 'selected' : ''?>>Kemeja</option>
            <option value="Hoodie" <?=$categoryFilter === 'Hoodie' ? 'selected' : ''?>>Hoodie</option>
        </select>

        <button type="submit" class="admin-btn secondary">Cari</button>

    </form>

</div>

<section class="admin-products">

<?php if ($products): ?>

    <?php foreach ($products as $p): ?>

    <article class="admin-product">

        <div class="admin-product-photo">

            <?php if (!empty($p['image'])): ?>
                <img
                    src="../<?=e($p['image'])?>"
                    alt="<?=e($p['name'])?>"
                >
            <?php else: ?>
                Foto Produk
            <?php endif; ?>

        </div>

        <div class="admin-product-info">

            <small>
                <?=e(strtoupper($p['category']))?>
                · SKU-<?=str_pad($p['id'], 3, '0', STR_PAD_LEFT)?>
            </small>

            <h4><?=e($p['name'])?></h4>

            <div class="product-price"><?=rupiah($p['price'])?></div>

            <p class="muted">
                <?=number_format($p['stock'], 0, ',', '.')?> unit tersedia
            </p>

            <div class="admin-actions">

                <a class="admin-btn" href="product_edit.php?id=<?=(int)$p['id']?>">
                    Edit Produk
                </a>

                <a
                    class="admin-btn secondary"
                    href="?off=<?=(int)$p['id']?>"
                    onclick="return confirm('Yakin ingin menonaktifkan produk ini?')"
                >
                    Nonaktifkan
                </a>

            </div>

        </div>

    </article>

    <?php endforeach; ?>

<?php else: ?>

    <div class="product-empty">
        <h3>Produk tidak ditemukan</h3>
        <p>Coba ubah kata pencarian atau kategori.</p>
    </div>

<?php endif; ?>

</section>

<section class="admin-card" id="tambah-produk">

    <h3>Tambah Produk Baru</h3>

    <form method="post" enctype="multipart/form-data" class="admin-form">

        <input type="hidden" name="form_action" value="add">

        <div class="fields">

            <div>
                <label>Nama Produk</label>
                <input
                    type="text"
                    name="name"
                    placeholder="Contoh: Kaos Polos Essential"
                    required
                >
            </div>

            <div>
                <label>Kategori</label>
                <select name="category" required>
                    <option value="Kaos">Kaos</option>
                    <option value="Kemeja">Kemeja</option>
                    <option value="Hoodie">Hoodie</option>
                </select>
            </div>

            <div>
                <label>Harga Produk</label>
                <input
                    type="number"
                    name="price"
                    min="0"
                    placeholder="175000"
                    required
                >
            </div>

        </div>

        <label>Deskripsi Produk</label>
        <textarea
            name="description"
            rows="3"
            placeholder="Masukkan deskripsi produk..."
        ></textarea>

        <label>Foto Produk</label>

        <div class="upload-box">
            <input
                type="file"
                name="image"
                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
            >
            <p class="muted">Format JPG, PNG, atau WEBP. Maksimal 5 MB.</p>
        </div>

        <p>
            <button type="submit" class="admin-btn">
                + Simpan Produk
            </button>
        </p>

    </form>

</section>

<section class="admin-card">

    <h3>Ringkasan Produk</h3>

    <div style="overflow-x:auto;">

        <table class="admin-table">

            <thead>
                <tr>
                    <th>PRODUK</th>
                    <th>KATEGORI</th>
                    <th>HARGA</th>
                    <th>STOK</th>
                    <th>STATUS</th>
                </tr>
            </thead>

            <tbody>

            <?php foreach ($products as $p): ?>
                <tr>
                    <td><strong><?=e($p['name'])?></strong></td>
                    <td><?=e($p['category'])?></td>
                    <td><?=rupiah($p['price'])?></td>
                    <td><?=number_format($p['stock'], 0, ',', '.')?></td>
                    <td><span class="admin-pill">Aktif</span></td>
                </tr>
            <?php endforeach; ?>

            </tbody>

        </table>

    </div>

</section>

</main>
</div>

</body>
</html>