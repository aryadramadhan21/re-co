<?php
require __DIR__.'/../config/database.php';
require __DIR__.'/../includes/functions.php';
require_admin();

$id = (int)($_GET['id'] ?? 0);

$s = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$s->execute([$id]);
$p = $s->fetch();

if (!$p) {
    exit('Produk tidak ditemukan.');
}

$msg = '';
$msgType = 'danger';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $category = $_POST['category'] ?? '';
    $price = (float)($_POST['price'] ?? 0);
    $description = trim($_POST['description'] ?? '');

    $imagePath = $p['image'];
    $newImagePath = null;

    if (
        $name === '' ||
        $price < 0 ||
        !in_array($category, ['Kaos', 'Kemeja', 'Hoodie'], true)
    ) {
        $msg = 'Data produk tidak valid.';

    } else {

        // PROSES UPLOAD FOTO BARU
        if (
            isset($_FILES['image']) &&
            $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
        ) {

            if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
                $msg = 'Foto gagal diunggah.';

            } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {
                $msg = 'Ukuran foto maksimal 5 MB.';

            } else {

                $tmpFile = $_FILES['image']['tmp_name'];
                $imageInfo = @getimagesize($tmpFile);

                $allowedTypes = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp'
                ];

                if (
                    $imageInfo === false ||
                    !isset($allowedTypes[$imageInfo['mime']])
                ) {
                    $msg = 'Format foto harus JPG, PNG, atau WEBP.';

                } else {

                    $uploadDir = __DIR__.'/../assets/uploads/';

                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }

                    $fileName = bin2hex(random_bytes(12))
                        .'.'.$allowedTypes[$imageInfo['mime']];

                    $destination = $uploadDir.$fileName;

                    if (move_uploaded_file($tmpFile, $destination)) {
                        $newImagePath = 'assets/uploads/'.$fileName;
                        $imagePath = $newImagePath;
                    } else {
                        $msg = 'Foto gagal disimpan. Periksa folder uploads.';
                    }
                }
            }
        }

        // SIMPAN PERUBAHAN PRODUK
        if ($msg === '') {

            try {
                $u = $pdo->prepare("
                    UPDATE products
                    SET name = ?, category = ?, price = ?,
                        description = ?, image = ?
                    WHERE id = ?
                ");

                $u->execute([
                    $name,
                    $category,
                    $price,
                    $description,
                    $imagePath,
                    $id
                ]);

                // HAPUS FOTO LAMA SETELAH FOTO BARU BERHASIL DISIMPAN
                if (
                    $newImagePath &&
                    !empty($p['image']) &&
                    $p['image'] !== $newImagePath
                ) {
                    $oldFile = __DIR__.'/../'.$p['image'];

                    if (is_file($oldFile)) {
                        unlink($oldFile);
                    }
                }

                header('Location: products.php?updated=1');
                exit;

            } catch (Throwable $e) {

                // HAPUS FOTO BARU JIKA UPDATE DATABASE GAGAL
                if ($newImagePath) {
                    $newFile = __DIR__.'/../'.$newImagePath;

                    if (is_file($newFile)) {
                        unlink($newFile);
                    }
                }

                $msg = 'Gagal menyimpan perubahan produk.';
            }
        }
    }
}
?>

<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">

<title>Edit Produk — RE &co</title>

<link rel="stylesheet" href="../assets/css/style.css">

<style>
.edit-product-card {
    max-width: 850px;
}

.current-photo {
    width: 190px;
    height: 190px;
    border-radius: 12px;
    border: 1px solid #eee;
    background: #f3f3ef;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    margin: 12px 0;
    color: #888;
}

.current-photo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.upload-box {
    background: #f8f9f5;
    border: 1px dashed #c8ef58;
    padding: 16px;
    border-radius: 9px;
    margin-top: 10px;
}

.upload-box input {
    width: 100%;
    background: white;
}

.preview-photo {
    display: none;
    margin-top: 12px;
}

.preview-photo img {
    width: 190px;
    height: 190px;
    object-fit: cover;
    border-radius: 12px;
    border: 1px solid #ddd;
}

.edit-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-top: 20px;
}
</style>
</head>

<body>

<?php include __DIR__.'/../includes/nav.php'; ?>

<div class="admin-shell">

<?php include __DIR__.'/_nav.php'; ?>

<main class="admin-main">

    <div class="admin-head">
        <div>
            <div class="admin-kicker">INVENTORY / CATALOG</div>
            <h1 class="admin-title">Edit Produk</h1>
            <p class="admin-sub">
                Ubah informasi dan foto produk RE &co.
            </p>
        </div>
    </div>

    <?php if ($msg): ?>
        <div class="admin-card">
            <span class="admin-pill danger">
                <?=e($msg)?>
            </span>
        </div>
    <?php endif; ?>

    <section class="admin-card edit-product-card">

        <form
            method="post"
            enctype="multipart/form-data"
            class="admin-form"
        >

            <label>Nama Produk</label>
            <input
                type="text"
                name="name"
                value="<?=e($p['name'])?>"
                required
            >

            <label>Kategori</label>
            <select name="category" required>
                <?php foreach (['Kaos','Kemeja','Hoodie'] as $c): ?>
                    <option
                        value="<?=$c?>"
                        <?=$p['category'] === $c ? 'selected' : ''?>
                    >
                        <?=$c?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Harga Produk</label>
            <input
                type="number"
                name="price"
                min="0"
                value="<?=e($p['price'])?>"
                required
            >

            <label>Deskripsi Produk</label>
            <textarea
                name="description"
                rows="4"
            ><?=e($p['description'])?></textarea>

            <label>Foto Produk Saat Ini</label>

            <div class="current-photo">
                <?php if (!empty($p['image'])): ?>
                    <img
                        src="../<?=e($p['image'])?>"
                        alt="<?=e($p['name'])?>"
                    >
                <?php else: ?>
                    Belum ada foto
                <?php endif; ?>
            </div>

            <label>Ganti Foto Produk</label>

            <div class="upload-box">

                <input
                    type="file"
                    name="image"
                    id="image"
                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                >

                <p class="muted">
                    Format JPG, PNG, atau WEBP. Maksimal 5 MB.
                    Kosongkan jika tidak ingin mengganti foto.
                </p>

                <div class="preview-photo" id="preview">
                    <p class="muted">Preview foto baru:</p>
                    <img id="previewImage" src="" alt="Preview foto">
                </div>

            </div>

            <div class="edit-actions">

                <button type="submit" class="admin-btn">
                    Simpan Perubahan
                </button>

                <a href="products.php" class="admin-btn secondary">
                    Batal
                </a>

            </div>

        </form>

    </section>

</main>
</div>

<script>
document.getElementById('image').addEventListener('change', function(event) {
    const file = event.target.files[0];
    const preview = document.getElementById('preview');
    const previewImage = document.getElementById('previewImage');

    if (file) {
        previewImage.src = URL.createObjectURL(file);
        preview.style.display = 'block';
    } else {
        preview.style.display = 'none';
        previewImage.src = '';
    }
});
</script>

</body>
</html>