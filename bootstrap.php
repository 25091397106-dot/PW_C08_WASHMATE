<?php
declare(strict_types=1);
if(session_status()!==PHP_SESSION_ACTIVE){
    session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off']);
    session_start();
}
date_default_timezone_set('Asia/Jakarta');
// Memuat class PHP secara langsung.
require_once __DIR__.'/src/Database.php';
require_once __DIR__.'/src/Service.php';
require_once __DIR__.'/src/Order.php';
require_once __DIR__.'/src/Auth.php';
require_once __DIR__.'/src/Customer.php';
$config=require __DIR__.'/config.php';
function e($value): string { return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8'); }
function rupiah($value): string { return 'Rp'.number_format((float)$value,0,',','.'); }
function csrf(): string { return $_SESSION['csrf']??=bin2hex(random_bytes(32)); }
function checkCsrf(): void {
    if(!hash_equals(csrf(),(string)($_POST['csrf']??''))) throw new InvalidArgumentException('Sesi formulir tidak valid. Muat ulang halaman.');
}
function redirect(string $url): void { header('Location: '.$url); exit; }
function jsonResponse(array $data,int $code=200): void { http_response_code($code);header('Content-Type: application/json; charset=utf-8');echo json_encode($data);exit; }
try {
    $db=\WashMate\Database::connect($config);
    $services=new \WashMate\Service($db);
    $orders=new \WashMate\Order($db,$services);
    $auth=new \WashMate\Auth($db);
    $customers=new \WashMate\Customer($db);
} catch(Throwable $ex) {
    error_log($ex->getMessage());
    http_response_code(503);
    exit('Database belum siap. Impor washmate.sql, aktifkan MySQL, dan periksa config.php.');
}
