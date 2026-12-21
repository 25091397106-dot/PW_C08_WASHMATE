<?php

require __DIR__ . '/bootstrap.php';

// Memastikan pemesanan menggunakan metode POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse([
        'berhasil' => false,
        'pesan' => 'Metode tidak diizinkan.'
    ], 405);
}

// Memeriksa apakah pelanggan sudah login
$customer = $customers->current();

if (!$customer) {
    jsonResponse([
        'berhasil' => false,
        'pesan' => 'Silakan login sebagai pelanggan.'
    ], 401);
}

// Memproses pemesanan laundry
try {
    checkCsrf();

    $pesanan = $orders->create($_POST, $customer);

    jsonResponse([
        'berhasil' => true
    ] + $pesanan, 201);

} catch (InvalidArgumentException $ex) {

    // Menampilkan pesan jika data pesanan tidak valid
    jsonResponse([
        'berhasil' => false,
        'pesan' => $ex->getMessage()
    ], 422);

} catch (Throwable $ex) {

    // Mencatat kesalahan sistem
    error_log($ex->getMessage());

    jsonResponse([
        'berhasil' => false,
        'pesan' => 'Pesanan tidak dapat disimpan. Coba lagi.'
    ], 500);
}