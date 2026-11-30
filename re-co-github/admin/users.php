<?php require __DIR__.'/../config/database.php'; require __DIR__.'/../includes/functions.php'; require_admin(); ?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Pengguna Sistem — RE &co</title><link rel="stylesheet" href="../assets/css/style.css"></head><body>
<?php include __DIR__.'/../includes/nav.php'; ?><div class="admin-shell"><?php include '_nav.php'; ?><main class="admin-main">
<div class="admin-head"><div><div class="admin-kicker">USER ACCESS MANAGEMENT</div><h1 class="admin-title">Pengguna Sistem</h1><p class="admin-sub">Kelola akun dan hak akses pengguna sistem RE &co.</p></div></div>
<?php
$msg='';
if($_SERVER['REQUEST_METHOD']==='POST'){$id=(int)$_POST['id'];$role=$_POST['role'];if(in_array($role,['admin','owner','customer'],true)&&$id!=$_SESSION['user']['id']){$pdo->prepare("UPDATE users SET role=? WHERE id=?")->execute([$role,$id]);$msg='Hak akses berhasil diperbarui.';}}
$users=$pdo->query("SELECT id,name,email,role,created_at FROM users ORDER BY created_at DESC")->fetchAll();
?>
<?php if($msg):?><p class="admin-pill"><?=e($msg)?></p><?php endif;?>
<section class="admin-card"><h3>Hak akses pengguna sistem</h3><table class="admin-table"><tr><th>NAMA</th><th>EMAIL / USERNAME</th><th>PERAN</th><th>STATUS</th><th>AKSI</th></tr><?php foreach($users as $u):?><tr><td><?=e($u['name'])?></td><td><?=e($u['email'])?></td><td><form method="post" class="admin-actions"><input type="hidden" name="id" value="<?=$u['id']?>"><select name="role"><option value="customer" <?=$u['role']==='customer'?'selected':''?>>Customer</option><option value="admin" <?=$u['role']==='admin'?'selected':''?>>Admin</option><option value="owner" <?=$u['role']==='owner'?'selected':''?>>Owner</option></select><button class="admin-btn secondary">Simpan</button></form></td><td><span class="admin-pill">Aktif</span></td><td><?=date('d M Y',strtotime($u['created_at']))?></td></tr><?php endforeach;?></table><p class="muted">Akun yang sedang digunakan tidak dapat mengubah perannya sendiri dari halaman ini.</p></section>
</main></div></body></html>