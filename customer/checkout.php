<?php
require __DIR__.'/../config/database.php';
require __DIR__.'/../includes/functions.php';
require_login();

if (empty($_SESSION['cart'])) {
    header('Location: cart.php');
    exit;
}

$ids = array_keys($_SESSION['cart']);
$in = implode(',', array_fill(0, count($ids), '?'));

$s = $pdo->prepare("
    SELECT pv.*, p.name, p.price
    FROM product_variants pv
    JOIN products p ON p.id = pv.product_id
    WHERE pv.id IN ($in)
");
$s->execute($ids);
$items = $s->fetchAll();

$total = 0;
foreach ($items as $it) {
    $total += $it['price'] * $_SESSION['cart'][$it['id']];
}

$error = '';
$address = '';
$phone = $_SESSION['user']['phone'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $address = trim($_POST['address'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    if ($address === '') {
        $error = 'Alamat pengiriman wajib diisi.';
    } elseif ($phone === '') {
        $error = 'Nomor telepon wajib diisi.';
    } else {
        try {
            $pdo->beginTransaction();

            // Simpan nomor telepon bersama alamat pengiriman
            $fullAddress = "No. Telepon: " . $phone . "\nAlamat: " . $address;

            $o = $pdo->prepare("
                INSERT INTO orders (user_id, total, address, status)
                VALUES (?, ?, ?, 'menunggu_pembayaran')
            ");

            $o->execute([
                $_SESSION['user']['id'],
                $total,
                $fullAddress
            ]);

            $orderId = $pdo->lastInsertId();

            $oi = $pdo->prepare("
                INSERT INTO order_items
                (order_id, variant_id, product_name, color, size, qty, price)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            $up = $pdo->prepare("
                UPDATE product_variants
                SET stock = stock - ?
                WHERE id = ? AND stock >= ?
            ");

            foreach ($items as $it) {
                $qty = (int)$_SESSION['cart'][$it['id']];

                $up->execute([
                    $qty,
                    $it['id'],
                    $qty
                ]);

                if ($up->rowCount() !== 1) {
                    throw new Exception(
                        'Stok tidak mencukupi untuk ' . $it['name']
                    );
                }

                $oi->execute([
                    $orderId,
                    $it['id'],
                    $it['name'],
                    $it['color'],
                    $it['size'],
                    $qty,
                    $it['price']
                ]);
            }

            // Pembayaran QRIS manual
            $payment = $pdo->prepare("
                INSERT INTO payments (order_id, method, status)
                VALUES (?, 'QRIS', 'menunggu_verifikasi')
            ");

            $payment->execute([$orderId]);

            $pdo->commit();

            unset($_SESSION['cart']);

            header("Location: payment.php?id=" . $orderId);
            exit;

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Checkout | RE &co</title>
<link rel="stylesheet" href="../assets/css/style.css">

<style>
body {
    background: #fff;
    color: #20231f;
}

.checkout-page {
    max-width: 1180px;
    margin: 45px auto;
    padding: 0 30px;
}

.checkout-steps {
    display: flex;
    gap: 12px;
    align-items: center;
    margin-bottom: 40px;
    font-size: 11px;
    color: #a0a39a;
}

.checkout-steps .active {
    color: #20231f;
    font-weight: 800;
}

.checkout-steps .line {
    width: 35px;
    height: 1px;
    background: #ddd;
}

.checkout-layout {
    display: grid;
    grid-template-columns: 1.4fr .85fr;
    gap: 65px;
    align-items: start;
}

.checkout-kicker {
    font-size: 10px;
    color: #92958d;
    font-weight: bold;
    letter-spacing: 2px;
    margin-bottom: 9px;
}

.checkout-title {
    font-size: 34px;
    margin: 0 0 8px;
    font-weight: 800;
}

.checkout-subtitle {
    font-size: 13px;
    color: #92958d;
    margin-bottom: 35px;
}

.checkout-section {
    margin-bottom: 35px;
}

.checkout-section h3 {
    font-size: 16px;
    margin-bottom: 22px;
}

.customer-info {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.checkout-field {
    margin-bottom: 19px;
}

.checkout-field label {
    display: block;
    font-size: 11px;
    font-weight: bold;
    color: #777b72;
    margin-bottom: 9px;
}

.checkout-field input,
.checkout-field textarea {
    width: 100%;
    padding: 13px;
    border: 1px solid #e3e4dd;
    border-radius: 4px;
    font-family: inherit;
    font-size: 13px;
    outline: none;
    background: #fff;
    box-sizing: border-box;
}

.checkout-field input:focus,
.checkout-field textarea:focus {
    border-color: #a8ca4d;
}

.checkout-field textarea {
    resize: vertical;
    min-height: 100px;
}

.readonly-info {
    background: #f7f8f4 !important;
    color: #777b72;
}

.payment-option {
    border: 1px solid #c8ef58;
    background: #f9fced;
    border-radius: 6px;
    padding: 18px;
    display: flex;
    gap: 13px;
    align-items: center;
}

.payment-dot {
    width: 10px;
    height: 10px;
    background: #83ad35;
    border-radius: 50%;
    flex-shrink: 0;
}

.payment-option strong {
    font-size: 13px;
}

.payment-option p {
    color: #85877f;
    font-size: 11px;
    margin: 5px 0 0;
}

.order-summary {
    padding: 25px;
    background: #fafbf7;
    border-radius: 7px;
    position: sticky;
    top: 25px;
}

.order-summary h3 {
    font-size: 16px;
    margin: 0 0 25px;
}

.order-item {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    padding: 15px 0;
    border-bottom: 1px solid #e9eae4;
}

.order-item-name {
    font-size: 12px;
    font-weight: bold;
}

.order-item-detail {
    font-size: 11px;
    color: #92958d;
    margin-top: 6px;
    line-height: 1.7;
}

.order-item-price {
    font-size: 12px;
    font-weight: bold;
    white-space: nowrap;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    font-size: 12px;
    color: #777b72;
    margin-top: 18px;
}

.summary-total {
    display: flex;
    justify-content: space-between;
    border-top: 1px solid #deded8;
    padding-top: 20px;
    margin-top: 20px;
    font-size: 16px;
    font-weight: 800;
}

.submit-btn {
    width: 100%;
    border: 0;
    border-radius: 5px;
    padding: 16px;
    margin-top: 25px;
    background: #c8ef58;
    color: #20231f;
    font-size: 13px;
    font-weight: 800;
    cursor: pointer;
}

.submit-btn:hover {
    background: #b8df43;
}

.checkout-note {
    color: #92958d;
    font-size: 10px;
    line-height: 1.6;
    text-align: center;
    margin-top: 13px;
}

.error-message {
    background: #fff0ed;
    color: #a34d43;
    padding: 13px;
    border-radius: 5px;
    font-size: 12px;
    margin-bottom: 20px;
}

@media(max-width: 800px) {
    .checkout-layout {
        grid-template-columns: 1fr;
        gap: 30px;
    }

    .order-summary {
        position: static;
    }
}

@media(max-width: 500px) {
    .checkout-page {
        padding: 0 16px;
        margin: 25px auto;
    }

    .checkout-title {
        font-size: 28px;
    }

    .customer-info {
        grid-template-columns: 1fr;
        gap: 0;
    }

    .checkout-steps {
        font-size: 9px;
        gap: 7px;
    }

    .checkout-steps .line {
        width: 15px;
    }
}
</style>
</head>

<body>

<?php include __DIR__.'/../includes/nav.php'; ?>

<main class="checkout-page">

    <div class="checkout-steps">
        <span>01 Keranjang</span>
        <span class="line"></span>
        <span class="active">02 Checkout</span>
        <span class="line"></span>
        <span>03 Selesai</span>
    </div>

    <div class="checkout-layout">

        <!-- INFORMASI PELANGGAN -->
        <section>

            <div class="checkout-kicker">CHECKOUT / 02</div>

            <h1 class="checkout-title">Selesaikan Pesanan</h1>

            <p class="checkout-subtitle">
                Lengkapi informasi pelanggan dan metode pembayaran.
            </p>

            <?php if ($error): ?>
                <div class="error-message">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <form method="post">

                <div class="checkout-section">

                    <h3>Informasi pelanggan</h3>

                    <div class="customer-info">

                        <div class="checkout-field">
                            <label>Nama lengkap</label>
                            <input
                                type="text"
                                value="<?= e($_SESSION['user']['name']) ?>"
                                readonly
                                class="readonly-info"
                            >
                        </div>

                        <div class="checkout-field">
                            <label>Nomor telepon</label>
                            <input
                                type="tel"
                                name="phone"
                                placeholder="08xxxxxxxxxx"
                                value="<?= e($phone) ?>"
                                required
                            >
                        </div>

                    </div>

                    <div class="checkout-field">
                        <label>Alamat pengiriman</label>
                        <textarea
                            name="address"
                            placeholder="Masukkan alamat lengkap..."
                            required
                        ><?= e($address) ?></textarea>
                    </div>

                </div>

                <div class="checkout-section">

                    <h3>Metode pembayaran</h3>

                    <div class="payment-option">
                        <span class="payment-dot"></span>
                        <div>
                            <strong>QRIS</strong>
                            <p>
                                Pembayaran dilakukan melalui QRIS.
                                Admin akan memberikan instruksi pembayaran.
                            </p>
                        </div>
                    </div>

                </div>

                <button type="submit" class="submit-btn">
                    Buat Pesanan
                </button>

            </form>

        </section>

        <!-- RINGKASAN PESANAN -->
        <aside class="order-summary">

            <h3>Ringkasan pesanan</h3>

            <?php foreach ($items as $it): ?>

                <?php
                $qty = (int)$_SESSION['cart'][$it['id']];
                $subtotal = $it['price'] * $qty;
                ?>

                <div class="order-item">

                    <div>
                        <div class="order-item-name">
                            <?= e($it['name']) ?>
                        </div>

                        <div class="order-item-detail">
                            <?= e($it['color']) ?> /
                            <?= e($it['size']) ?><br>
                            Jumlah: <?= $qty ?>
                        </div>
                    </div>

                    <div class="order-item-price">
                        <?= rupiah($subtotal) ?>
                    </div>

                </div>

            <?php endforeach; ?>

            <div class="summary-row">
                <span>Subtotal</span>
                <span><?= rupiah($total) ?></span>
            </div>

            <div class="summary-total">
                <span>Total</span>
                <span><?= rupiah($total) ?></span>
            </div>

            <p class="checkout-note">
                Pembayaran akan dilakukan melalui QRIS setelah
                pesanan berhasil dibuat.
            </p>

        </aside>

    </div>

</main>

</body>
</html>