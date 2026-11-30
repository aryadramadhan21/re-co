<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/functions.php';

$id = (int)($_GET['id'] ?? 0);

$s = $pdo->prepare("
    SELECT * FROM products
    WHERE id = ? AND active = 1
");
$s->execute([$id]);
$p = $s->fetch();

if (!$p) {
    http_response_code(404);
    exit('Produk tidak ditemukan.');
}

$v = $pdo->prepare("
    SELECT * FROM product_variants
    WHERE product_id = ? AND stock > 0
    ORDER BY color, size
");
$v->execute([$id]);
$variants = $v->fetchAll();

if (!$variants) {
    exit('Stok produk sedang kosong.');
}

// Kelompokkan varian berdasarkan warna
$colors = [];

foreach ($variants as $variant) {
    $color = $variant['color'];

    if (!isset($colors[$color])) {
        $colors[$color] = [];
    }

    $colors[$color][] = $variant;
}

// Cari foto berdasarkan ID produk dan nama warna
$colorImages = [];

$variantFolder = __DIR__ . '/../assets/uploads/variants/';

foreach (glob($variantFolder . $id . '_*') ?: [] as $file) {
    $filename = pathinfo($file, PATHINFO_FILENAME);
    $colorName = substr($filename, strlen($id) + 1);

    $colorImages[$colorName] = '../assets/uploads/variants/' . basename($file);
}

$mainImage = !empty($p['image'])
    ? '../' . $p['image']
    : '';

$firstColor = array_key_first($colors);
$firstVariant = $colors[$firstColor][0];

$firstSlug = strtolower(trim($firstColor));
$firstSlug = preg_replace('/[^a-z0-9]+/', '_', $firstSlug);
$firstImage = $colorImages[$firstSlug] ?? $mainImage;

function productColorCode($color) {
    $colors = [
        'hitam' => '#171717',
        'black' => '#171717',
        'putih' => '#ffffff',
        'white' => '#ffffff',
        'navy' => '#172b4d',
        'biru' => '#244b83',
        'merah' => '#bd3434',
        'abu-abu' => '#929292',
        'grey' => '#929292',
        'gray' => '#929292',
        'cream' => '#e8d8b8',
        'coklat' => '#805333',
    ];

    $key = strtolower(trim($color));
    return $colors[$key] ?? '#777777';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($p['name']) ?> | RE &co</title>

<link rel="stylesheet" href="../assets/css/style.css">

<style>
body {
    background: #fff;
    color: #20231f;
}

.product-detail {
    max-width: 1180px;
    margin: 55px auto;
    padding: 0 30px;
}

.breadcrumb {
    font-size: 12px;
    color: #92958d;
    margin-bottom: 35px;
}

.breadcrumb a {
    color: #777;
    text-decoration: none;
}

.detail-grid {
    display: grid;
    grid-template-columns: 1.05fr 1fr;
    gap: 65px;
    align-items: start;
}

.detail-photo {
    width: 100%;
    height: 520px;
    background: #f0f0eb;
    border-radius: 3px;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
}

.detail-photo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.detail-photo .no-image {
    color: #999;
}

.detail-category {
    color: #92958d;
    font-size: 12px;
    margin-bottom: 12px;
}

.detail-name {
    font-size: 34px;
    font-weight: 800;
    margin: 0 0 12px;
    letter-spacing: -1px;
}

.detail-price {
    font-size: 23px;
    font-weight: 800;
    margin-bottom: 15px;
}

.detail-description {
    color: #777b72;
    line-height: 1.7;
    font-size: 14px;
    margin-bottom: 30px;
}

.option-title {
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1px;
    margin: 23px 0 14px;
}

.color-options,
.size-options {
    display: flex;
    align-items: center;
    gap: 13px;
    flex-wrap: wrap;
}

.color-choice {
    width: 29px;
    height: 29px;
    border-radius: 50%;
    border: 2px solid #ddd;
    cursor: pointer;
    padding: 0;
    outline: 2px solid transparent;
    outline-offset: 3px;
}

.color-choice.active {
    outline-color: #c8ef58;
}

.size-choice {
    min-width: 48px;
    height: 42px;
    padding: 0 13px;
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 5px;
    cursor: pointer;
    font-weight: 600;
}

.size-choice.active {
    background: #20231f;
    border-color: #20231f;
    color: #fff;
}

.size-choice:disabled {
    opacity: .3;
    cursor: not-allowed;
    text-decoration: line-through;
}

.quantity-box {
    margin-top: 25px;
}

.quantity-box label {
    display: block;
    font-size: 11px;
    font-weight: 800;
    margin-bottom: 10px;
}

.quantity-box input {
    width: 90px;
    height: 42px;
    border: 1px solid #ddd;
    border-radius: 5px;
    padding: 8px;
}

.add-cart {
    width: 100%;
    margin-top: 25px;
    padding: 17px;
    border: none;
    border-radius: 5px;
    background: #c8ef58;
    color: #20231f;
    font-size: 14px;
    font-weight: 800;
    cursor: pointer;
}

.add-cart:hover {
    background: #b8df43;
}

.stock-info {
    color: #92958d;
    font-size: 12px;
    margin-top: 15px;
}

@media(max-width: 750px) {
    .detail-grid {
        grid-template-columns: 1fr;
        gap: 30px;
    }

    .detail-photo {
        height: 390px;
    }

    .detail-name {
        font-size: 27px;
    }

    .product-detail {
        margin: 30px auto;
        padding: 0 18px;
    }
}
</style>
</head>

<body>

<?php include __DIR__ . '/../includes/nav.php'; ?>

<main class="product-detail">

    <div class="breadcrumb">
        <a href="../index.php">Beranda</a>
        &nbsp; › &nbsp;
        <a href="../index.php">Koleksi</a>
        &nbsp; › &nbsp;
        <?= e($p['name']) ?>
    </div>

    <div class="detail-grid">

        <!-- FOTO PRODUK -->
        <div class="detail-photo">
            <?php if ($firstImage): ?>
                <img
                    id="productImage"
                    src="<?= e($firstImage) ?>"
                    alt="<?= e($p['name']) ?>"
                >
            <?php else: ?>
                <div class="no-image">Foto produk belum tersedia</div>
            <?php endif; ?>
        </div>

        <!-- INFORMASI PRODUK -->
        <div class="detail-info">

            <div class="detail-category">
                RE &co BASIC COLLECTION
            </div>

            <h1 class="detail-name">
                <?= e($p['name']) ?>
            </h1>

            <div class="detail-price">
                <?= rupiah($p['price']) ?>
            </div>

            <p class="detail-description">
                <?= e($p['description']) ?>
            </p>

            <form action="cart.php" method="post" id="productForm">

                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">

                <input
                    type="hidden"
                    name="variant_id"
                    id="variantId"
                    value="<?= (int)$firstVariant['id'] ?>"
                >

                <!-- PILIH WARNA -->
                <div class="option-title">PILIH WARNA</div>

                <div class="color-options">

                    <?php foreach ($colors as $color => $colorVariants): ?>

                        <?php
                        $slug = strtolower(trim($color));
                        $slug = preg_replace('/[^a-z0-9]+/', '_', $slug);
                        $image = $colorImages[$slug] ?? $mainImage;
                        ?>

                        <button
                            type="button"
                            class="color-choice <?= $color === $firstColor ? 'active' : '' ?>"
                            style="background:<?= e(productColorCode($color)) ?>;"
                            data-color="<?= e($color) ?>"
                            data-image="<?= e($image) ?>"
                            aria-label="<?= e($color) ?>"
                            title="<?= e($color) ?>"
                        ></button>

                    <?php endforeach; ?>

                </div>

                <div id="selectedColor" class="stock-info">
                    <?= e($firstColor) ?>
                </div>

                <!-- PILIH UKURAN -->
                <div class="option-title">PILIH UKURAN</div>

                <div class="size-options" id="sizeOptions"></div>

                <!-- JUMLAH -->
                <div class="quantity-box">
                    <label>JUMLAH</label>

                    <input
                        type="number"
                        name="qty"
                        id="quantity"
                        min="1"
                        value="1"
                        required
                    >
                </div>

                <button type="submit" class="add-cart">
                    + Tambahkan ke keranjang
                </button>

                <div class="stock-info" id="stockInfo"></div>

            </form>

        </div>

    </div>

</main>

<script>
const variants = <?= json_encode($variants, JSON_UNESCAPED_UNICODE) ?>;

const colorButtons = document.querySelectorAll('.color-choice');
const sizeOptions = document.getElementById('sizeOptions');
const variantId = document.getElementById('variantId');
const productImage = document.getElementById('productImage');
const selectedColor = document.getElementById('selectedColor');
const stockInfo = document.getElementById('stockInfo');
const quantity = document.getElementById('quantity');

let currentColor = <?= json_encode($firstColor) ?>;
let currentVariant = null;

function chooseColor(color, image) {
    currentColor = color;

    colorButtons.forEach(button => {
        button.classList.toggle(
            'active',
            button.dataset.color === color
        );
    });

    selectedColor.textContent = color;

    if (productImage && image) {
        productImage.src = image;
    }

    renderSizes();
}

function renderSizes() {
    sizeOptions.innerHTML = '';

    const available = variants.filter(v => v.color === currentColor);

    available.forEach(v => {
        const button = document.createElement('button');

        button.type = 'button';
        button.className = 'size-choice';
        button.textContent = v.size;
        button.disabled = Number(v.stock) <= 0;

        button.addEventListener('click', () => {
            document.querySelectorAll('.size-choice').forEach(b => {
                b.classList.remove('active');
            });

            button.classList.add('active');

            currentVariant = v;
            variantId.value = v.id;

            quantity.value = 1;
            quantity.max = v.stock;

            stockInfo.textContent = 'Stok tersedia: ' + v.stock + ' unit';
        });

        sizeOptions.appendChild(button);
    });

    const firstAvailable = available.find(v => Number(v.stock) > 0);

    if (firstAvailable) {
        const firstButton = [...sizeOptions.children].find(
            b => b.textContent === firstAvailable.size
        );

        if (firstButton) firstButton.click();
    } else {
        currentVariant = null;
        stockInfo.textContent = 'Stok warna ini sedang habis.';
    }
}

colorButtons.forEach(button => {
    button.addEventListener('click', () => {
        chooseColor(button.dataset.color, button.dataset.image);
    });
});

quantity.addEventListener('change', () => {
    if (!currentVariant) return;

    let value = parseInt(quantity.value) || 1;

    value = Math.max(1, Math.min(value, Number(currentVariant.stock)));

    quantity.value = value;
});

document.getElementById('productForm').addEventListener('submit', function(e) {
    if (!currentVariant) {
        e.preventDefault();
        alert('Pilih warna dan ukuran yang tersedia terlebih dahulu.');
    }
});

renderSizes();
</script>

</body>
</html>