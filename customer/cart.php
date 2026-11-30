<?php
require __DIR__.'/../config/database.php';
require __DIR__.'/../includes/functions.php';

// Tambah produk ke keranjang
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    $vid = (int)$_POST['variant_id'];
    $qty = max(1, (int)$_POST['qty']);

    $s = $pdo->prepare("SELECT stock FROM product_variants WHERE id=?");
    $s->execute([$vid]);
    $v = $s->fetch();

    if ($v && $v['stock'] > 0) {
        $_SESSION['cart'][$vid] = min(
            (int)$v['stock'],
            ($_SESSION['cart'][$vid] ?? 0) + $qty
        );
    }

    header('Location: cart.php');
    exit;
}

// Hapus produk
if (isset($_GET['remove'])) {
    unset($_SESSION['cart'][(int)$_GET['remove']]);
    header('Location: cart.php');
    exit;
}

// Ambil data keranjang
$items = [];
$total = 0;

if (!empty($_SESSION['cart'])) {
    $ids = array_keys($_SESSION['cart']);
    $in = implode(',', array_fill(0, count($ids), '?'));

    $s = $pdo->prepare("
        SELECT
            pv.*,
            p.id AS product_id,
            p.name,
            p.price,
            p.image
        FROM product_variants pv
        JOIN products p ON p.id = pv.product_id
        WHERE pv.id IN ($in)
    ");

    $s->execute($ids);
    $items = $s->fetchAll();
}

// Fungsi foto sesuai warna varian
function cartProductImage($item) {
    $slug = strtolower(trim($item['color']));
    $slug = preg_replace('/[^a-z0-9]+/', '_', $slug);

    $folder = __DIR__ . '/../assets/uploads/variants/';
    $extensions = ['png', 'jpg', 'jpeg', 'webp'];

    foreach ($extensions as $ext) {
        $filename = $item['product_id'] . '_' . $slug . '.' . $ext;
        $path = $folder . $filename;

        if (file_exists($path)) {
            return '../assets/uploads/variants/' . $filename;
        }
    }

    if (!empty($item['image'])) {
        return '../' . $item['image'];
    }

    return '';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Keranjang Belanja | RE &co</title>
<link rel="stylesheet" href="../assets/css/style.css">

<style>
body {
    background: #fff;
    color: #20231f;
}

.cart-page {
    max-width: 1180px;
    margin: 55px auto;
    padding: 0 30px;
}

.cart-kicker {
    font-size: 11px;
    color: #92958d;
    letter-spacing: 2px;
    font-weight: bold;
    margin-bottom: 10px;
}

.cart-title {
    font-size: 34px;
    font-weight: 800;
    margin: 0 0 8px;
}

.cart-subtitle {
    color: #92958d;
    font-size: 13px;
    margin-bottom: 35px;
}

.cart-layout {
    display: grid;
    grid-template-columns: 1.6fr .8fr;
    gap: 55px;
    align-items: start;
}

.cart-heading {
    font-size: 15px;
    font-weight: 800;
    margin-bottom: 22px;
}

.cart-item {
    display: grid;
    grid-template-columns: 125px 1fr auto;
    gap: 22px;
    align-items: center;
    padding: 20px 0;
    border-bottom: 1px solid #ededed;
}

.cart-image {
    width: 125px;
    height: 145px;
    background: #f1f1ed;
    overflow: hidden;
    border-radius: 3px;
}

.cart-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.cart-no-image {
    width: 100%;
    height: 100%;
    display: flex;
    justify-content: center;
    align-items: center;
    color: #999;
    font-size: 11px;
}

.cart-name {
    font-size: 15px;
    font-weight: 800;
    margin-bottom: 9px;
}

.cart-variant {
    font-size: 12px;
    color: #85877f;
    margin-bottom: 7px;
}

.cart-quantity {
    font-size: 12px;
    color: #85877f;
}

.cart-price {
    font-size: 14px;
    font-weight: 800;
    white-space: nowrap;
    text-align: right;
}

.cart-remove {
    display: inline-block;
    font-size: 11px;
    color: #a34d43;
    margin-top: 12px;
    text-decoration: none;
}

.cart-summary {
    background: #f8f9f5;
    padding: 25px;
    border-radius: 8px;
    position: sticky;
    top: 25px;
}

.summary-title {
    font-size: 16px;
    font-weight: 800;
    margin-bottom: 22px;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    font-size: 12px;
    color: #777b72;
    margin-bottom: 15px;
}

.summary-total {
    border-top: 1px solid #deded8;
    padding-top: 18px;
    margin-top: 20px;
    display: flex;
    justify-content: space-between;
    font-size: 16px;
    font-weight: 800;
}

.checkout-btn {
    display: block;
    width: 100%;
    text-align: center;
    background: #c8ef58;
    color: #20231f;
    padding: 16px;
    border-radius: 5px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 800;
    margin-top: 25px;
}

.checkout-btn:hover {
    background: #b8df43;
}

.continue-shopping {
    display: inline-block;
    color: #777b72;
    font-size: 12px;
    margin-top: 25px;
    text-decoration: none;
}

.empty-cart {
    padding: 50px 20px;
    text-align: center;
    background: #f8f9f5;
    border-radius: 8px;
    color: #777b72;
}

.empty-cart a {
    color: #20231f;
    font-weight: bold;
}

@media(max-width: 800px) {
    .cart-layout {
        grid-template-columns: 1fr;
        gap: 30px;
    }

    .cart-summary {
        position: static;
    }
}

@media(max-width: 500px) {
    .cart-page {
        padding: 0 16px;
        margin: 30px auto;
    }

    .cart-item {
        grid-template-columns: 90px 1fr;
        gap: 13px;
    }

    .cart-image {
        width: 90px;
        height: 110px;
    }

    .cart-price {
        grid-column: 2;
        text-align: left;
    }
}
</style>
</head>

<body>

<?php include __DIR__.'/../includes/nav.php'; ?>

<main class="cart-page">

    <div class="cart-kicker">YOUR BAG</div>
    <h1 class="cart-title">Keranjang Belanja</h1>
    <p class="cart-subtitle">
        Periksa kembali produk pilihan kamu sebelum checkout.
    </p>

    <?php if (!$items): ?>

        <div class="empty-cart">
            <h3>Keranjang kamu masih kosong.</h3>
            <p>Yuk, pilih produk favorit kamu!</p>
            <a href="../index.php">Lihat koleksi →</a>
        </div>

    <?php else: ?>

        <div class="cart-layout">

            <!-- DAFTAR PRODUK -->
            <section>

                <div class="cart-heading">
                    Produk Pilihan (<?= count($items) ?>)
                </div>

                <?php foreach ($items as $it): ?>

                    <?php
                    $qty = (int)$_SESSION['cart'][$it['id']];
                    $subtotal = $qty * $it['price'];
                    $total += $subtotal;
                    $image = cartProductImage($it);
                    ?>

                    <div class="cart-item">

                        <div class="cart-image">
                            <?php if ($image): ?>
                                <img
                                    src="<?= e($image) ?>"
                                    alt="<?= e($it['name']) ?>"
                                >
                            <?php else: ?>
                                <div class="cart-no-image">
                                    Foto produk
                                </div>
                            <?php endif; ?>
                        </div>

                        <div>
                            <div class="cart-name">
                                <?= e($it['name']) ?>
                            </div>

                            <div class="cart-variant">
                                <?= e($it['color']) ?> /
                                <?= e($it['size']) ?>
                            </div>

                            <div class="cart-quantity">
                                Jumlah: <?= $qty ?>
                            </div>

                            <a
                                class="cart-remove"
                                href="?remove=<?= (int)$it['id'] ?>"
                                onclick="return confirm('Hapus produk ini dari keranjang?')"
                            >
                                Hapus
                            </a>
                        </div>

                        <div class="cart-price">
                            <?= rupiah($subtotal) ?>
                        </div>

                    </div>

                <?php endforeach; ?>

                <a class="continue-shopping" href="../index.php">
                    ← Lanjut Belanja
                </a>

            </section>

            <!-- RINGKASAN BELANJA -->
            <aside class="cart-summary">

                <div class="summary-title">
                    Ringkasan Belanja
                </div>

                <div class="summary-row">
                    <span>Subtotal (<?= count($items) ?> produk)</span>
                    <span><?= rupiah($total) ?></span>
                </div>

                <div class="summary-row">
                    <span>Pengiriman</span>
                    <span>Dihitung selanjutnya</span>
                </div>

                <div class="summary-total">
                    <span>Total</span>
                    <span><?= rupiah($total) ?></span>
                </div>

                <a class="checkout-btn" href="checkout.php">
                    Lanjut Checkout →
                </a>

            </aside>

        </div>

    <?php endif; ?>

</main>

</body>
</html>