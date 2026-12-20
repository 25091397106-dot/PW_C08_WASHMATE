<?php
require __DIR__.'/bootstrap.php';
$customer=$customers->current();
if(!$customer) jsonResponse(['berhasil'=>false,'pesan'=>'Silakan login sebagai pelanggan.'],401);
$row=$orders->track((string)($_GET['kode']??''),(int)$customer['id']);
if(!$row) jsonResponse(['berhasil'=>false,'pesan'=>'Kode pesanan tidak ditemukan.'],404);
jsonResponse(['berhasil'=>true,'pesanan'=>$row,'tahapan'=>\WashMate\Order::STATUS]);
