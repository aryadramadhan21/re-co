<?php
require __DIR__.'/../config/database.php';
require __DIR__.'/../includes/functions.php';
require_admin();

$msg = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';

    $allowed = [
        'menunggu_pembayaran',
        'diproses',
        'dikirim',
        'selesai',
        'dibatalkan'
    ];

    if ($id <= 0 || !in_array($status, $allowed, true)) {
        $error = 'Data pesanan tidak valid.';
    } else {
        try {
            $pdo->beginTransaction();

            // Kunci pesanan agar tidak diproses dua kali
            $s = $pdo->prepare(
                "SELECT status FROM orders WHERE id=? FOR UPDATE"
            );
            $s->execute([$id]);
            $order = $s->fetch();

            if (!$order) {
                throw new Exception('Pesanan tidak ditemukan.');
            }

            $oldStatus = $order['status'];

            // Jika pesanan dibatalkan, kembalikan stok
            if ($status === 'dibatalkan' && $oldStatus !== 'dibatalkan') {

                $items = $pdo->prepare(
                    "SELECT id, variant_id, qty
                     FROM order_items
                     WHERE order_id=?"
                );
                $items->execute([$id]);

                foreach ($items->fetchAll() as $item) {

                    // Cegah pengembalian stok dua kali
                    $note = "Retur pembatalan pesanan #$id item #".$item['id'];

                    $check = $pdo->prepare(
                        "SELECT id FROM stock_movements
                         WHERE variant_id=? AND note=? LIMIT 1"
                    );
                    $check->execute([
                        $item['variant_id'],
                        $note
                    ]);

                    if (!$check->fetch()) {

                        $updateStock = $pdo->prepare(
                            "UPDATE product_variants
                             SET stock = stock + ?
                             WHERE id = ?"
                        );
                        $updateStock->execute([
                            $item['qty'],
                            $item['variant_id']
                        ]);

                        $movement = $pdo->prepare(
                            "INSERT INTO stock_movements
                             (variant_id, movement, qty, note)
                             VALUES (?, 'masuk', ?, ?)"
                        );
                        $movement->execute([
                            $item['variant_id'],
                            $item['qty'],
                            $note
                        ]);
                    }
                }
            }

            // Perbarui status pesanan
            $update = $pdo->prepare(
                "UPDATE orders SET status=? WHERE id=?"
            );
            $update->execute([$status, $id]);

            // Verifikasi pembayaran ketika pesanan diproses
            if ($status === 'diproses') {
                $payment = $pdo->prepare(
                    "UPDATE payments
                     SET status='terverifikasi'
                     WHERE order_id=?"
                );
                $payment->execute([$id]);
            }

            $pdo->commit();
            $msg = 'Status pesanan berhasil diperbarui.';

            if ($status === 'dibatalkan') {
                $msg .= ' Stok produk telah dikembalikan.';
            }

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $e->getMessage();
        }
    }
}

$orders = $pdo->query(
    "SELECT o.*, u.name, p.status AS payment_status
     FROM orders o
     JOIN users u ON u.id=o.user_id
     LEFT JOIN payments p ON p.order_id=o.id
     ORDER BY o.created_at DESC"
)->fetchAll();

?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Pesanan — RE &co</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<?php include __DIR__.'/../includes/nav.php'; ?>

<div class="admin-shell">
<?php include '_nav.php'; ?>

<main class="admin-main">

<div class="admin-head">
    <div>
        <div class="admin-kicker">ORDER MANAGEMENT</div>
        <h1 class="admin-title">Pesanan & Pembayaran</h1>
        <p class="admin-sub">
            Kelola pesanan pelanggan dan verifikasi pembayaran.
        </p>
    </div>
</div>

<?php if ($msg): ?>
    <p class="admin-pill"><?=e($msg)?></p>
<?php endif; ?>

<?php if ($error): ?>
    <p class="admin-pill danger"><?=e($error)?></p>
<?php endif; ?>

<section class="admin-card">
<h3>Daftar Pesanan</h3>

<table class="admin-table">
<thead>
<tr>
    <th>INVOICE</th>
    <th>PELANGGAN</th>
    <th>TANGGAL</th>
    <th>TOTAL</th>
    <th>PEMBAYARAN</th>
    <th>STATUS PESANAN</th>
    <th>UBAH STATUS</th>
</tr>
</thead>

<tbody>
<?php foreach ($orders as $o): ?>
<tr>
    <td>#INV-<?=$o['id']?></td>

    <td><?=e($o['name'])?></td>

    <td><?=date('d M Y', strtotime($o['created_at']))?></td>

    <td><?=rupiah($o['total'])?></td>

    <td><?=e($o['payment_status'] ?? 'Belum ada')?></td>

    <td>
        <span class="admin-pill">
            <?=e($o['status'])?>
        </span>
    </td>

    <td>
        <form method="post" class="admin-actions">
            <input type="hidden" name="id" value="<?=$o['id']?>">

            <select name="status" required>
                <?php
                $statuses = [
                    'menunggu_pembayaran' => 'Menunggu pembayaran',
                    'diproses' => 'Diproses',
                    'dikirim' => 'Dikirim',
                    'selesai' => 'Selesai',
                    'dibatalkan' => 'Dibatalkan'
                ];
                foreach ($statuses as $value => $label):
                ?>
                <option value="<?=e($value)?>"
                    <?=$o['status'] === $value ? 'selected' : ''?>>
                    <?=e($label)?>
                </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="admin-btn">
                Update
            </button>
        </form>
    </td>
</tr>
<?php endforeach; ?>

<?php if (!$orders): ?>
<tr>
    <td colspan="7">Belum ada pesanan.</td>
</tr>
<?php endif; ?>
</tbody>
</table>
</section>

</main>
</div>
</body>
</html>