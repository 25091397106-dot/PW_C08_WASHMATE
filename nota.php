<?php
require __DIR__ . '/bootstrap.php';

$isAdmin = $auth->loggedIn();
$customer = $customers->current();

if (!$isAdmin && !$customer) {
    redirect('login.php');
}

$kode = is_string($_GET['kode'] ?? null)
    ? trim($_GET['kode']) : '';

$sql = 'SELECT * FROM pesanan WHERE kode_pesanan = ?';
$params = [$kode];

if (!$isAdmin) {
    $sql .= ' AND pelanggan_id = ?';
    $params[] = $customer['id'];
}

$stmt = $db->prepare($sql);
$stmt->execute($params);
$nota = $stmt->fetch();

if (!$nota) {
    http_response_code(404);
    exit('Pesanan tidak ditemukan.');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nota WashMate</title>

    <link rel="stylesheet" href="assets/style.css">
</head>

<body>

    <div class="nota">

        <div class="nota-header">
            <h1>WashMate.</h1>
            <p>Nota Pesanan Laundry</p>
            <br>
            <strong><?= e($nota['kode_pesanan']) ?></strong>
            <p><?= e($nota['dibuat_at']) ?></p>
        </div>

        <table>

            <tr>
                <td>Nama pelanggan</td>
                <td><?= e($nota['nama']) ?></td>
            </tr>

            <tr>
                <td>Layanan</td>
                <td><?= e($nota['layanan']) ?></td>
            </tr>

            <tr>
                <td>Berat laundry</td>
                <td><?= e($nota['berat']) ?> kg</td>
            </tr>

            <tr>
                <td>Antar-jemput</td>
                <td><?= $nota['jemput'] ? 'Ya' : 'Tidak' ?></td>
            </tr>

            <tr>
                <td>Pembayaran</td>
                <td><?= e(strtoupper($nota['pembayaran'])) ?></td>
            </tr>

            <tr>
                <td>Status pembayaran</td>
                <td><?= e($nota['status_bayar'] ?? 'Belum diketahui') ?></td>
            </tr>

            <tr>
                <td>Status laundry</td>
                <td><?= e($nota['status']) ?></td>
            </tr>

        </table>

        <div class="total-nota">
            <strong>Total Tagihan</strong>
            <h2><?= rupiah($nota['total']) ?></h2>
        </div>

        <p style="text-align:center;">
            Terima kasih telah menggunakan WashMate!
        </p>

        <br>

        <div class="actions no-print">

            <button class="btn" onclick="window.print()">
                Cetak Nota
            </button>

            <a class="btn btn-outline"
               href="<?= $isAdmin
                   ? 'admin/index.php?page=pesanan'
                   : 'index.php?page=history' ?>">
                Kembali
            </a>

        </div>

    </div>

</body>
</html>