<?php
require __DIR__.'/bootstrap.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('Metode tidak diizinkan.');}
try { checkCsrf(); }
catch(InvalidArgumentException $ex){http_response_code(403);exit('Sesi tidak valid.');}
if($auth->loggedIn())$auth->logout();
$customers->logout();
unset($_SESSION['csrf']);
redirect('login.php');
