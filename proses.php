<?php
require __DIR__.'/bootstrap.php';
if($_SERVER['REQUEST_METHOD']!=='POST') jsonResponse(['berhasil'=>false,'pesan'=>'Metode tidak diizinkan.'],405);
$customer=$customers->current();
if(!$customer) jsonResponse(['berhasil'=>false,'pesan'=>'Silakan login sebagai pelanggan.'],401);
try { checkCsrf(); jsonResponse(['berhasil'=>true]+$orders->create($_POST,$customer),201); }
catch(InvalidArgumentException $ex){jsonResponse(['berhasil'=>false,'pesan'=>$ex->getMessage()],422);}
catch(Throwable $ex){error_log($ex->getMessage());jsonResponse(['berhasil'=>false,'pesan'=>'Pesanan tidak dapat disimpan. Coba lagi.'],500);}
