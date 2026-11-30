<?php
require __DIR__.'/../config/database.php';
require __DIR__.'/../includes/functions.php';
require_admin();

$msg = '';
$msgType = 'success';

function stockMessage($message, $type = 'success') {
    return [$message, $type];
}

// PROSES TAMBAH, EDIT, HAPUS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {

        // TAMBAH STOK
        if ($action === 'add') {
            $vid = (int)($_POST['variant_id'] ?? 0);
            $qty = (int)($_POST['qty'] ?? 0);
            $type = $_POST['movement'] ?? '';
            $note = trim($_POST['note'] ?? '');

            if ($vid <= 0 || $qty <= 0 ||
                !in_array($type, ['masuk', 'keluar'], true)) {
                throw new Exception('Data stok tidak valid.');
            }

            $pdo->beginTransaction();

            $s = $pdo->prepare(
                "SELECT stock FROM product_variants WHERE id=? FOR UPDATE"
            );
            $s->execute([$vid]);
            $variant = $s->fetch();

            if (!$variant) {
                throw new Exception('Varian produk tidak ditemukan.');
            }

            $delta = $type === 'masuk' ? $qty : -$qty;

            if ((int)$variant['stock'] + $delta < 0) {
                throw new Exception('Stok tidak mencukupi.');
            }

            $s = $pdo->prepare(
                "UPDATE product_variants SET stock=stock+? WHERE id=?"
            );
            $s->execute([$delta, $vid]);

            $s = $pdo->prepare(
                "INSERT INTO stock_movements
                (variant_id, movement, qty, note)
                VALUES (?, ?, ?, ?)"
            );
            $s->execute([$vid, $type, $qty, $note]);

            $pdo->commit();
            $msg = 'Pergerakan stok berhasil ditambahkan.';
        }

        // EDIT RIWAYAT
        elseif ($action === 'edit') {
            $id = (int)($_POST['movement_id'] ?? 0);
            $newVid = (int)($_POST['variant_id'] ?? 0);
            $newQty = (int)($_POST['qty'] ?? 0);
            $newType = $_POST['movement'] ?? '';
            $newNote = trim($_POST['note'] ?? '');

            if ($id <= 0 || $newVid <= 0 || $newQty <= 0 ||
                !in_array($newType, ['masuk', 'keluar'], true)) {
                throw new Exception('Data edit tidak valid.');
            }

            $pdo->beginTransaction();

            $s = $pdo->prepare(
                "SELECT * FROM stock_movements WHERE id=? FOR UPDATE"
            );
            $s->execute([$id]);
            $old = $s->fetch();

            if (!$old) {
                throw new Exception('Riwayat tidak ditemukan.');
            }

            $oldVid = (int)$old['variant_id'];
            $oldDelta = $old['movement'] === 'masuk'
                ? (int)$old['qty']
                : -(int)$old['qty'];

            $newDelta = $newType === 'masuk'
                ? $newQty
                : -$newQty;

            // Kunci kedua varian agar stok tidak berubah bersamaan
            $ids = array_unique([$oldVid, $newVid]);
            sort($ids);

            $stocks = [];
            $lock = $pdo->prepare(
                "SELECT id, stock FROM product_variants WHERE id=? FOR UPDATE"
            );

            foreach ($ids as $variantId) {
                $lock->execute([$variantId]);
                $row = $lock->fetch();

                if (!$row) {
                    throw new Exception('Varian produk tidak ditemukan.');
                }

                $stocks[$variantId] = (int)$row['stock'];
            }

            // Kembalikan efek riwayat lama, lalu terapkan efek baru
            $resultOld = $stocks[$oldVid] - $oldDelta;

            if ($resultOld < 0) {
                throw new Exception(
                    'Stok tidak cukup untuk mengoreksi riwayat lama.'
                );
            }

            if ($oldVid === $newVid) {
                $finalStock = $resultOld + $newDelta;

                if ($finalStock < 0) {
                    throw new Exception('Stok tidak mencukupi untuk perubahan ini.');
                }

                $update = $pdo->prepare(
                    "UPDATE product_variants SET stock=? WHERE id=?"
                );
                $update->execute([$finalStock, $oldVid]);

            } else {
                $finalNew = $stocks[$newVid] + $newDelta;

                if ($finalNew < 0) {
                    throw new Exception('Stok varian baru tidak mencukupi.');
                }

                $update = $pdo->prepare(
                    "UPDATE product_variants SET stock=? WHERE id=?"
                );
                $update->execute([$resultOld, $oldVid]);
                $update->execute([$finalNew, $newVid]);
            }

            $updateLog = $pdo->prepare(
                "UPDATE stock_movements
                 SET variant_id=?, movement=?, qty=?, note=?
                 WHERE id=?"
            );
            $updateLog->execute([
                $newVid, $newType, $newQty, $newNote, $id
            ]);

            $pdo->commit();
            $msg = 'Riwayat berhasil diedit dan stok disesuaikan.';
        }

        // HAPUS SATU RIWAYAT
        elseif ($action === 'delete') {
            $id = (int)($_POST['movement_id'] ?? 0);

            $pdo->beginTransaction();

            $s = $pdo->prepare(
                "SELECT * FROM stock_movements WHERE id=? FOR UPDATE"
            );
            $s->execute([$id]);
            $log = $s->fetch();

            if (!$log) {
                throw new Exception('Riwayat tidak ditemukan.');
            }

            $vid = (int)$log['variant_id'];
            $delta = $log['movement'] === 'masuk'
                ? (int)$log['qty']
                : -(int)$log['qty'];

            $s = $pdo->prepare(
                "SELECT stock FROM product_variants WHERE id=? FOR UPDATE"
            );
            $s->execute([$vid]);
            $variant = $s->fetch();

            if (!$variant) {
                throw new Exception('Varian produk tidak ditemukan.');
            }

            // Membatalkan efek transaksi yang dihapus
            $newStock = (int)$variant['stock'] - $delta;

            if ($newStock < 0) {
                throw new Exception(
                    'Tidak bisa menghapus riwayat ini karena stok sudah terpakai. Koreksi stok terlebih dahulu.'
                );
            }

            $s = $pdo->prepare(
                "UPDATE product_variants SET stock=? WHERE id=?"
            );
            $s->execute([$newStock, $vid]);

            $s = $pdo->prepare(
                "DELETE FROM stock_movements WHERE id=?"
            );
            $s->execute([$id]);

            $pdo->commit();
            $msg = 'Riwayat dihapus dan stok telah disesuaikan.';
        }

        // HAPUS SEMUA RIWAYAT
        elseif ($action === 'delete_all') {
            $pdo->beginTransaction();

            // Stok saat ini sengaja tidak diubah
            $pdo->exec("DELETE FROM stock_movements");

            $pdo->commit();
            $msg = 'Semua riwayat berhasil dihapus. Jumlah stok tetap.';
        }

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $msg = $e->getMessage();
        $msgType = 'danger';
    }
}

// DATA VARIAN
$variants = $pdo->query("
    SELECT pv.*, p.name, p.category
    FROM product_variants pv
    JOIN products p ON p.id=pv.product_id
    WHERE p.active=1
    ORDER BY p.name, pv.color, pv.size
")->fetchAll();

// DATA EDIT
$editLog = null;

if (isset($_GET['edit'])) {
    $s = $pdo->prepare(
        "SELECT * FROM stock_movements WHERE id=?"
    );
    $s->execute([(int)$_GET['edit']]);
    $editLog = $s->fetch();

    if (!$editLog) {
        $msg = 'Riwayat yang ingin diedit tidak ditemukan.';
        $msgType = 'danger';
    }
}

// RIWAYAT
$logs = $pdo->query("
    SELECT sm.*, p.name, pv.color, pv.size
    FROM stock_movements sm
    JOIN product_variants pv ON pv.id=sm.variant_id
    JOIN products p ON p.id=pv.product_id
    ORDER BY sm.created_at DESC, sm.id DESC
    LIMIT 100
")->fetchAll();

$totalStock = $pdo->query("
    SELECT COALESCE(SUM(pv.stock),0)
    FROM product_variants pv
    JOIN products p ON p.id=pv.product_id
    WHERE p.active=1
")->fetchColumn();

$lowStock = $pdo->query("
    SELECT COUNT(*)
    FROM product_variants pv
    JOIN products p ON p.id=pv.product_id
    WHERE p.active=1 AND pv.stock<=5
")->fetchColumn();

$stockIn = $pdo->query("
    SELECT COALESCE(SUM(qty),0)
    FROM stock_movements
    WHERE movement='masuk'
    AND MONTH(created_at)=MONTH(CURRENT_DATE())
    AND YEAR(created_at)=YEAR(CURRENT_DATE())
")->fetchColumn();

$stockOut = $pdo->query("
    SELECT COALESCE(SUM(qty),0)
    FROM stock_movements
    WHERE movement='keluar'
    AND MONTH(created_at)=MONTH(CURRENT_DATE())
    AND YEAR(created_at)=YEAR(CURRENT_DATE())
")->fetchColumn();

?>

<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Manajemen Stok — RE &co</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<?php include __DIR__.'/../includes/nav.php'; ?>

<div class="admin-shell">
<?php include __DIR__.'/_nav.php'; ?>

<main class="admin-main">

<div class="admin-head">
    <div>
        <div class="admin-kicker">INVENTORY / STOCK CONTROL</div>
        <h1 class="admin-title">Manajemen Stok</h1>
        <p class="admin-sub">
            Kelola persediaan dan riwayat pergerakan stok toko.
        </p>
    </div>
</div>

<?php if ($msg): ?>
<div class="admin-card">
    <span class="admin-pill <?=$msgType === 'danger' ? 'danger' : ''?>">
        <?=e($msg)?>
    </span>
</div>
<?php endif; ?>

<div class="admin-stats">
    <div class="admin-stat">
        <small>Total Unit Stok</small>
        <strong><?=number_format((int)$totalStock)?></strong>
        <em>Seluruh produk aktif</em>
    </div>

    <div class="admin-stat">
        <small>Stok Masuk</small>
        <strong>+<?=number_format((int)$stockIn)?></strong>
        <em>Bulan ini</em>
    </div>

    <div class="admin-stat">
        <small>Stok Keluar</small>
        <strong>-<?=number_format((int)$stockOut)?></strong>
        <em>Bulan ini</em>
    </div>

    <div class="admin-stat">
        <small>Stok Menipis</small>
        <strong><?=number_format((int)$lowStock)?></strong>
        <em><span class="admin-pill warn">Perlu restock</span></em>
    </div>
</div>

<section class="admin-card">
    <h3>Daftar Stok Produk</h3>
    <p class="admin-sub">Persediaan berdasarkan ukuran dan warna.</p>

    <table class="admin-table">
        <thead>
            <tr>
                <th>PRODUK</th>
                <th>KATEGORI</th>
                <th>UKURAN</th>
                <th>WARNA</th>
                <th>STOK</th>
                <th>STATUS</th>
            </tr>
        </thead>
        <tbody>
        <?php if (!$variants): ?>
            <tr><td colspan="6">Belum ada varian produk.</td></tr>
        <?php else: ?>
            <?php foreach ($variants as $v): ?>
            <tr>
                <td><strong><?=e($v['name'])?></strong></td>
                <td><?=e($v['category'])?></td>
                <td><?=e($v['size'])?></td>
                <td><?=e($v['color'])?></td>
                <td><?=number_format((int)$v['stock'])?> unit</td>
                <td>
                    <?php if ($v['stock'] <= 5): ?>
                        <span class="admin-pill danger">Menipis</span>
                    <?php else: ?>
                        <span class="admin-pill">Aman</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</section>

<section class="admin-card">
    <h3>Catat Stok Masuk / Keluar</h3>
    <p class="admin-sub">Tambahkan pergerakan persediaan produk.</p>

    <?php if ($variants): ?>
    <form method="post" class="admin-form">
        <input type="hidden" name="action" value="add">

        <div class="fields">
            <div>
                <label>Produk / Varian</label>
                <select name="variant_id" required>
                    <?php foreach ($variants as $v): ?>
                    <option value="<?=$v['id']?>">
                        <?=e($v['name'])?> -
                        <?=e($v['color'])?> /
                        <?=e($v['size'])?> (Stok: <?=$v['stock']?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label>Jenis Pergerakan</label>
                <select name="movement" required>
                    <option value="masuk">Stok Masuk</option>
                    <option value="keluar">Stok Keluar</option>
                </select>
            </div>

            <div>
                <label>Jumlah Unit</label>
                <input type="number" name="qty" min="1" required>
            </div>
        </div>

        <label>Sumber / Catatan</label>
        <input name="note" placeholder="Contoh: Pembelian dari supplier">

        <p>
            <button class="admin-btn" type="submit">
                + Simpan Pergerakan Stok
            </button>
        </p>
    </form>
    <?php else: ?>
        <p class="muted">Belum ada varian produk aktif.</p>
    <?php endif; ?>
</section>

<?php if ($editLog): ?>
<section class="admin-card" id="edit">
    <div class="admin-head">
        <div>
            <h3>Edit Riwayat Stok</h3>
            <p class="admin-sub">
                Perubahan akan otomatis disesuaikan dengan jumlah stok.
            </p>
        </div>
        <a class="admin-btn secondary" href="stock.php">Batal</a>
    </div>

    <form method="post" class="admin-form">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="movement_id" value="<?=$editLog['id']?>">

        <div class="fields">
            <div>
                <label>Produk / Varian</label>
                <select name="variant_id" required>
                    <?php foreach ($variants as $v): ?>
                    <option value="<?=$v['id']?>"
                        <?=$editLog['variant_id'] == $v['id'] ? 'selected' : ''?>>
                        <?=e($v['name'])?> -
                        <?=e($v['color'])?> / <?=e($v['size'])?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label>Jenis Pergerakan</label>
                <select name="movement" required>
                    <option value="masuk" <?=$editLog['movement']==='masuk'?'selected':''?>>
                        Stok Masuk
                    </option>
                    <option value="keluar" <?=$editLog['movement']==='keluar'?'selected':''?>>
                        Stok Keluar
                    </option>
                </select>
            </div>

            <div>
                <label>Jumlah Unit</label>
                <input type="number" name="qty" min="1"
                    value="<?=$editLog['qty']?>" required>
            </div>
        </div>

        <label>Sumber / Catatan</label>
        <input name="note" value="<?=e($editLog['note'] ?? '')?>">

        <p>
            <button class="admin-btn" type="submit">Simpan Perubahan</button>
        </p>
    </form>
</section>
<?php endif; ?>

<section class="admin-card">
    <div class="admin-head">
        <div>
            <h3>Riwayat Pergerakan Stok</h3>
            <p class="admin-sub">Menampilkan 100 aktivitas terbaru.</p>
        </div>

        <form method="post"
              onsubmit="return confirm('Yakin ingin menghapus SEMUA riwayat stok? Jumlah stok saat ini tidak akan berubah.')">
            <input type="hidden" name="action" value="delete_all">
            <button type="submit" class="admin-btn"
                    style="background:#fbe9e6;color:#b45b50">
                Hapus Semua Riwayat
            </button>
        </form>
    </div>

    <table class="admin-table">
        <thead>
            <tr>
                <th>TANGGAL</th>
                <th>PRODUK</th>
                <th>VARIAN</th>
                <th>JENIS</th>
                <th>JUMLAH</th>
                <th>CATATAN</th>
                <th>AKSI</th>
            </tr>
        </thead>
        <tbody>
        <?php if (!$logs): ?>
            <tr><td colspan="7">Belum ada riwayat pergerakan stok.</td></tr>
        <?php else: ?>
            <?php foreach ($logs as $l): ?>
            <tr>
                <td><?=date('d M Y H:i', strtotime($l['created_at']))?></td>
                <td><?=e($l['name'])?></td>
                <td><?=e($l['color'])?> / <?=e($l['size'])?></td>
                <td>
                    <?php if ($l['movement'] === 'masuk'): ?>
                        <span class="admin-pill">Stok Masuk</span>
                    <?php else: ?>
                        <span class="admin-pill warn">Stok Keluar</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?=$l['movement']==='masuk'?'+':'-'?>
                    <?=number_format((int)$l['qty'])?>
                </td>
                <td><?=e($l['note'] ?? '-')?></td>
                <td>
                    <div class="admin-actions">
                        <a class="admin-btn secondary"
                           href="stock.php?edit=<?=$l['id']?>#edit">
                            Edit
                        </a>

                        <form method="post"
                              onsubmit="return confirm('Hapus riwayat ini dan sesuaikan stok?')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="movement_id" value="<?=$l['id']?>">
                            <button type="submit" class="admin-btn"
                                    style="background:#fbe9e6;color:#b45b50">
                                Hapus
                            </button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</section>

</main>
</div>
</body>
</html>