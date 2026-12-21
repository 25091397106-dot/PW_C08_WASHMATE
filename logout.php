<?php

require __DIR__ . '/bootstrap.php';

// Memastikan proses logout menggunakan metode POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}

// Memeriksa keamanan token CSRF
try {
    checkCsrf();

} catch (InvalidArgumentException $ex) {
    http_response_code(403);
    exit('Sesi tidak valid.');
}

// Mengeluarkan admin jika sedang login
if ($auth->loggedIn()) {
    $auth->logout();
}

// Mengeluarkan pelanggan dari sistem
$customers->logout();

// Menghapus token CSRF dari sesi
unset($_SESSION['csrf']);

// Mengarahkan pengguna kembali ke halaman login
redirect('login.php');