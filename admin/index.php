<?php
require dirname(__DIR__).'/bootstrap.php';
use WashMate\Order;
$page=$_GET['page']??'dashboard';
$nav=['dashboard'=>'Dashboard','pesanan'=>'Kelola pesanan','layanan'=>'Kelola layanan','pelanggan'=>'Data pelanggan'];
if(!isset($nav[$page]))$page='dashboard';
$error='';
if(!$auth->loggedIn()) redirect('../login.php?role=admin');
if($_SERVER['REQUEST_METHOD']==='POST'){
    try{
        checkCsrf();
        $action=$_POST['action']??'';
        if(!$auth->loggedIn()) throw new InvalidArgumentException('Silakan masuk dahulu.');
        if($action==='logout'){$auth->logout();unset($_SESSION['csrf']);redirect('../login.php');}
        if($action==='update_order'){$orders->update((int)($_POST['id']??0),$_POST);$_SESSION['flash']='Pesanan berhasil diperbarui.';redirect('?page=pesanan');}
        if($action==='save_service'){$services->save($_POST);$_SESSION['flash']='Layanan berhasil disimpan.';redirect('?page=layanan');}
        throw new InvalidArgumentException('Aksi tidak valid.');
    }catch(InvalidArgumentException $ex){$error=$ex->getMessage();}
    catch(Throwable $ex){error_log($ex->getMessage());$error='Data tidak dapat disimpan. Pastikan nama layanan atau username belum digunakan.';}
}
$flash=$_SESSION['flash']??'';unset($_SESSION['flash']);
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin · WashMate</title><link rel="stylesheet" href="../assets/style.css"></head>
<body class="admin-body"><div class="admin-shell">
<aside class="sidebar"><a class="brand" href="?page=dashboard"><span class="brand-icon">w<span>.</span></span> WashMate.</a><span class="sidebar-label">MENU ADMIN</span><nav><?php foreach($nav as $key=>$label):?><a href="?page=<?=e($key)?>" class="<?=$page===$key?'active':''?>"><span><?= ['dashboard'=>'▦','pesanan'=>'▤','layanan'=>'✳','pelanggan'=>'♙'][$key] ?></span><?=e($label)?></a><?php endforeach;?></nav><div class="sidebar-bottom"><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="logout"><button class="logout" type="submit">↪ Keluar</button></form></div></aside>
<main class="admin-main"><header class="admin-top"><div><span class="eyebrow">WashMate / <?=e($nav[$page])?></span><h1><?=e($nav[$page])?></h1></div><div class="profile"><span class="avatar"><?=e(strtoupper(substr($_SESSION['admin_name'],0,1)))?></span><div><strong><?=e($_SESSION['admin_name'])?></strong><small>Administrator</small></div></div></header>
<?php if($flash):?><div class="notice"><?=e($flash)?></div><?php endif;?><?php if($error):?><div class="error"><?=e($error)?></div><?php endif;?>
<?php if($page==='dashboard'): $stats=$orders->stats();$recent=array_slice($orders->all(),0,5);?>
<p class="muted">Ringkasan operasional laundry dan pembayaran.</p><div class="stats">
<article><span class="stat-icon">▤</span><small>Total pesanan</small><strong><?=e($stats['total'])?></strong></article>
<article><span class="stat-icon">◷</span><small>Dalam proses</small><strong><?=e($stats['proses'])?></strong></article>
<article><span class="stat-icon">✓</span><small>Pesanan selesai</small><strong><?=e($stats['selesai'])?></strong></article>
<article><span class="stat-icon">Rp</span><small>Tagihan lunas</small><strong><?=rupiah($stats['pendapatan'])?></strong></article></div>
<section class="panel admin-panel"><div class="section-title"><h2>Pesanan terbaru</h2><a class="text-link" href="?page=pesanan">Lihat semua ↗</a></div><div class="table-wrap"><table><thead><tr><th>Kode</th><th>Pelanggan</th><th>Layanan</th><th>Tagihan</th><th>Status</th></tr></thead><tbody><?php foreach($recent as $row):?><tr><td class="mono"><?=e($row['kode_pesanan'])?></td><td><?=e($row['nama'])?></td><td><?=e($row['layanan'])?></td><td><?=rupiah($row['total'])?></td><td><span class="pill <?= $row['status']==='Pesanan selesai'?'paid':'' ?>"><?=e($row['status'])?></span></td></tr><?php endforeach;?><?php if(!$recent):?><tr><td colspan="5" class="empty">Belum ada pesanan. Pesanan pelanggan akan tampil di sini.</td></tr><?php endif;?></tbody></table></div></section>
<?php elseif($page==='pesanan'):
$search=trim($_GET['q']??'');$status=$_GET['status']??'';$rows=$orders->all($search,$status);?>
<section class="panel admin-panel"><div class="section-title"><div><h2>Daftar pesanan</h2><p class="muted"><?=count($rows)?> pesanan ditemukan</p></div></div>
<form class="filter-bar" method="get"><input type="hidden" name="page" value="pesanan"><input name="q" placeholder="Cari kode, nama, nomor HP" value="<?=e($search)?>" aria-label="Cari pesanan"><select name="status" aria-label="Filter status"><option value="">Semua status</option><?php foreach(Order::STATUS as $step):?><option <?=$status===$step?'selected':''?>><?=e($step)?></option><?php endforeach;?></select><button class="btn btn-small">Cari</button><a class="text-link" href="?page=pesanan">Reset</a></form>
<div class="table-wrap"><table><thead><tr><th>Pesanan</th><th>Pelanggan</th><th>Tagihan</th><th>Status</th><th>Aksi</th></tr></thead><tbody><?php foreach($rows as $row):?>
<tr><td><strong class="mono"><?=e($row['kode_pesanan'])?></strong><small><?=e($row['layanan'])?> · <?=e($row['berat'])?> kg</small><small><?=e($row['dibuat_at'])?></small></td><td><strong><?=e($row['nama'])?></strong><small><?=e($row['telepon'])?></small><small><?=$row['jemput']?'Antar-jemput':'Datang ke toko'?></small></td><td><strong><?=rupiah($row['total'])?></strong><small><?=e(strtoupper($row['pembayaran']))?></small><span class="pill <?=$row['status_bayar']==='Lunas'?'paid':'unpaid'?>"><?=e($row['status_bayar'])?></span></td><td><span class="pill <?=$row['status']==='Pesanan selesai'?'paid':''?>"><?=e($row['status'])?></span></td><td><details class="order-details"><summary class="btn btn-small btn-outline">Kelola</summary><form class="form-grid detail-form" method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="update_order"><input type="hidden" name="id" value="<?=e($row['id'])?>"><?php if($row['jemput']):?><p><strong>Alamat:</strong> <?=e($row['alamat'])?></p><?php endif;?><label>Berat aktual (kg)<input type="number" name="berat" min="0.1" max="999" step="0.1" required value="<?=e($row['berat'])?>"></label><label>Status laundry<select name="status"><?php foreach(Order::STATUS as $step):?><option <?=$row['status']===$step?'selected':''?>><?=e($step)?></option><?php endforeach;?></select></label><label>Status pembayaran<select name="status_bayar"><?php foreach(['Belum bayar','Lunas'] as $s):?><option <?=$row['status_bayar']===$s?'selected':''?>><?=e($s)?></option><?php endforeach;?></select></label><button class="btn btn-small">Simpan perubahan</button></form></details></td></tr><?php endforeach;?>
<?php if(!$rows):?><tr><td colspan="5" class="empty">Tidak ada pesanan yang cocok.</td></tr><?php endif;?></tbody></table></div></section>
<?php elseif($page==='layanan'):?>
<section class="panel admin-panel"><h2>Tambah layanan</h2><form method="post" class="service-form"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="save_service"><label>Nama layanan<input name="nama" required maxlength="100"></label><label>Deskripsi<input name="deskripsi" maxlength="255"></label><label>Tarif per kg<input type="number" name="tarif" min="1" max="1000000" required></label><label class="check"><input type="checkbox" name="aktif" checked> Aktif</label><button class="btn btn-small">Tambah</button></form></section><section class="panel admin-panel"><h2>Daftar layanan</h2><div class="service-admin-grid"><?php foreach($services->all() as $service):?><form class="service-editor form-grid" method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="save_service"><input type="hidden" name="id" value="<?=e($service['id'])?>"><span class="pill <?=$service['aktif']?'paid':'unpaid'?>"><?=$service['aktif']?'Aktif':'Nonaktif'?></span><label>Nama<input name="nama" value="<?=e($service['nama'])?>" required maxlength="100"></label><label>Deskripsi<textarea name="deskripsi" maxlength="255" rows="2"><?=e($service['deskripsi'])?></textarea></label><label>Tarif per kg<input name="tarif" type="number" min="1" max="1000000" value="<?=e($service['tarif'])?>" required></label><label class="check"><input type="checkbox" name="aktif" <?=$service['aktif']?'checked':''?>> Tampilkan layanan</label><button class="btn btn-small btn-outline">Simpan</button></form><?php endforeach;?></div></section>
<?php else:$customers=$orders->customers();?>
<section class="panel admin-panel"><h2>Data pelanggan</h2><p class="muted">Daftar akun pelanggan yang telah terdaftar di WashMate.</p><div class="table-wrap"><table><thead><tr><th>Nama / username</th><th>Nomor HP</th><th>Jumlah pesanan</th><th>Total tagihan</th><th>Pesanan terakhir</th></tr></thead><tbody><?php foreach($customers as $row):?><tr><td><?=e($row['nama'])?><small>@<?=e($row['username'])?></small></td><td><?=e($row['telepon'])?></td><td><?=e($row['jumlah'])?></td><td><?=rupiah($row['total'])?></td><td><?=e($row['terakhir']??'—')?></td></tr><?php endforeach;?><?php if(!$customers):?><tr><td colspan="5" class="empty">Belum ada data pelanggan.</td></tr><?php endif;?></tbody></table></div></section>
<?php endif;?>
</main></div></body></html>
