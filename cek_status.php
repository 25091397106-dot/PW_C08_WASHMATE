<?php

require __DIR__ . '/bootstrap.php';

// Memeriksa apakah pelanggan sudah login
$customer = $customers->current();

if (!$customer) {
    jsonResponse([
        'berhasil' => false,
        'pesan' => 'Silakan login sebagai pelanggan.'
    ], 401);
}

// Mencari pesanan berdasarkan kode dan ID pelanggan
$row = $orders->track(
    (string) ($_GET['kode'] ?? ''),
    (int) $customer['id']
);

// Menampilkan pesan apabila pesanan tidak ditemukan
if (!$row) {
    jsonResponse([
        'berhasil' => false,
        'pesan' => 'Kode pesanan tidak ditemukan.'
    ], 404);
}

// Mengirim data pesanan dan tahapan status laundry
jsonResponse([
    'berhasil' => true,
    'pesanan' => $row,
    'tahapan' => \WashMate\Order::STATUS
]);