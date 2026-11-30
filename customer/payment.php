<?php
require __DIR__.'/../config/database.php';
require __DIR__.'/../includes/functions.php';
require_login();

$id = (int)($_GET['id'] ?? 0);

$s = $pdo->prepare("
    SELECT o.*, p.status AS payment_status
    FROM orders o
    JOIN payments p ON p.order_id = o.id
    WHERE o.id = ? AND o.user_id = ?
");
$s->execute([$id, $_SESSION['user']['id']]);
$o = $s->fetch();

if (!$o) {
    exit('Pesanan tidak ditemukan.');
}
?>

<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pembayaran QRIS | RE &co</title>
<link rel="stylesheet" href="../assets/css/style.css">

<style>
.payment-wrap {
    max-width: 650px;
    margin: 45px auto;
    padding: 20px;
}

.payment-card {
    background: white;
    border-radius: 16px;
    padding: 35px;
    box-shadow: 0 5px 25px rgba(0,0,0,.06);
    text-align: center;
}

.payment-title {
    font-size: 28px;
    margin-bottom: 8px;
}

.payment-amount {
    font-size: 27px;
    font-weight: 800;
    margin: 20px 0;
}

.qris-box {
    max-width: 300px;
    margin: 25px auto;
    padding: 20px;
    border: 1px solid #e5e5e5;
    border-radius: 14px;
    background: #fafafa;
}

.qris-logo {
    font-size: 19px;
    font-weight: 800;
    margin-bottom: 15px;
}

.qris-logo span {
    background: #d5f000;
    padding: 3px 7px;
}

.qr-placeholder {
    width: 210px;
    height: 210px;
    margin: auto;
    background: white;
    border: 8px solid white;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
}

.qr-placeholder svg {
    width: 100%;
    height: 100%;
}

.simulation-label {
    display: inline-block;
    background: #fff2cc;
    color: #8a6200;
    padding: 7px 13px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
    margin-top: 15px;
}

.payment-note {
    background: #f5f6ef;
    padding: 14px;
    border-radius: 9px;
    font-size: 13px;
    color: #666;
    line-height: 1.6;
    margin: 20px 0;
}

.payment-status {
    margin: 20px 0;
}

@media(max-width:500px) {
    .payment-card {
        padding: 22px 15px;
    }
}
</style>
</head>

<body>

<?php include __DIR__.'/../includes/nav.php'; ?>

<main class="wrap payment-wrap">

<div class="payment-card">

    <h1 class="payment-title">Pembayaran QRIS</h1>

    <p>Pesanan #<?=$o['id']?></p>

    <div class="payment-amount">
        <?=rupiah($o['total'])?>
    </div>

    <div class="qris-box">

        <div class="qris-logo">
            <span>RE</span> &co
        </div>

        <div class="qr-placeholder">
            <svg viewBox="0 0 210 210"
                 xmlns="http://www.w3.org/2000/svg">

                <rect width="210" height="210" fill="white"/>

                <defs>
                    <pattern id="qrpattern"
                             width="20" height="20"
                             patternUnits="userSpaceOnUse">
                        <rect width="10" height="10" fill="#111"/>
                        <rect x="10" y="10" width="10" height="10" fill="#111"/>
                    </pattern>
                </defs>

                <rect x="0" y="0" width="210" height="210"
                      fill="url(#qrpattern)"/>

                <rect x="10" y="10" width="55" height="55" fill="white"/>
                <rect x="17" y="17" width="41" height="41" fill="#111"/>
                <rect x="24" y="24" width="27" height="27" fill="white"/>

                <rect x="145" y="10" width="55" height="55" fill="white"/>
                <rect x="152" y="17" width="41" height="41" fill="#111"/>
                <rect x="159" y="24" width="27" height="27" fill="white"/>

                <rect x="10" y="145" width="55" height="55" fill="white"/>
                <rect x="17" y="152" width="41" height="41" fill="#111"/>
                <rect x="24" y="159" width="27" height="27" fill="white"/>

                <rect x="80" y="80" width="50" height="50" fill="white"/>
                <text x="105" y="101" font-size="12"
                      text-anchor="middle" fill="#111"
                      font-weight="bold">DEMO</text>
                <text x="105" y="116" font-size="10"
                      text-anchor="middle" fill="#111">QRIS</text>

            </svg>
        </div>

        <div class="simulation-label">
            QRIS SIMULASI
        </div>

        <p style="font-size:12px;color:#777;margin-top:12px">
            RE &co — Pembayaran Demo
        </p>

    </div>

    <div class="payment-note">
        <strong>Informasi Pembayaran</strong><br>
        Ini merupakan QRIS simulasi untuk demonstrasi sistem
        RE &co. Kode ini tidak dapat dipindai dan tidak menerima
        pembayaran sungguhan.
    </div>

    <div class="payment-status">
        Status pembayaran:
        <strong><?=e($o['payment_status'])?></strong>
    </div>

    <p class="muted">
        Pembayaran simulasi akan diperiksa dan diverifikasi
        melalui halaman admin.
    </p>

    <a href="orders.php" class="btn">Lihat Pesanan</a>

</div>
</main>

</body>
</html>