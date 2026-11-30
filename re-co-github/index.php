<?php
require __DIR__.'/config/database.php'; require __DIR__.'/includes/functions.php';
$q = trim($_GET['q'] ?? '');
$sql = "SELECT * FROM products WHERE active=1";
$params=[];
if ($q !== '') { $sql .= " AND (name LIKE ? OR description LIKE ?)"; $params=["%$q%","%$q%"]; }
$sql .= " ORDER BY created_at DESC";
$stmt=$pdo->prepare($sql); $stmt->execute($params); $products=$stmt->fetchAll();
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>RE &co — Everyday essentials</title><link rel="stylesheet" href="assets/css/style.css"></head><body>
<?php include 'includes/nav.php'; ?>
<main class="wrap">
<section class="hero"><div><div class="eyebrow">NEW SEASON / 2026</div><h1>Everyday essentials,<br>made better.</h1><p>Pilihan pakaian simpel dengan material nyaman dan desain yang mudah dipadukan untuk aktivitas sehari-hari.</p><a class="btn" href="#koleksi">Jelajahi koleksi →</a></div><div class="hero-mark">RE &co</div></section>
<h2 class="section-title" id="koleksi">Temukan koleksi</h2>
<form method="get" style="margin-bottom:18px"><input name="q" value="<?=e($q)?>" placeholder="Cari kaos, kemeja, hoodie..." style="padding:12px;width:min(360px,100%);border:1px solid #ddd;border-radius:7px"> <button class="btn">Cari</button></form>
<div class="grid"><?php foreach($products as $p): ?><a class="product" href="customer/product.php?id=<?=$p['id']?>"><div class="product-img"><?php if($p['image']): ?><img src="<?=e($p['image'])?>" alt="<?=e($p['name'])?>"><?php else: ?>Foto produk<?php endif; ?></div><div class="product-info"><h3><?=e($p['name'])?></h3><div class="muted"><?=e($p['category'])?></div><div class="price"><?=rupiah($p['price'])?></div></div></a><?php endforeach; ?></div>
</main></body></html>
