<?php

if (!isset($auth) || !$auth->loggedIn()) {
    http_response_code(403);
    exit;
}

$reviews = $db->query("
    SELECT ulasan.*, pesanan.nama,
           pesanan.kode_pesanan, pesanan.layanan
    FROM ulasan
    JOIN pesanan ON ulasan.pesanan_id = pesanan.id
    ORDER BY ulasan.dibuat_at DESC
")->fetchAll();

$jumlah = count($reviews);

$rata = $jumlah > 0
    ? array_sum(array_column($reviews, 'rating')) / $jumlah
    : 0;
?>

<section class="panel admin-panel">

    <h2>Ulasan Pelanggan</h2>

    <div class="stats">

        <article>
            <small>Total Ulasan</small>
            <strong><?= $jumlah ?></strong>
        </article>

        <article>
            <small>Rata-rata Rating</small>
            <strong><?= number_format($rata, 1) ?> / 5</strong>
        </article>

    </div>

    <div class="table-wrap">

        <table>
            <thead>
                <tr>
                    <th>Kode Pesanan</th>
                    <th>Pelanggan</th>
                    <th>Rating</th>
                    <th>Ulasan</th>
                    <th>Tanggal</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($reviews as $row): ?>

                    <tr>
                        <td><?= e($row['kode_pesanan']) ?></td>

                        <td><?= e($row['nama']) ?></td>

                        <td style="color:#c99b35;">
                            <?= str_repeat('★', (int) $row['rating']) ?>
                        </td>

                        <td><?= e($row['komentar']) ?></td>

                        <td><?= e($row['dibuat_at']) ?></td>
                    </tr>

                <?php endforeach; ?>

                <?php if (!$reviews): ?>
                    <tr>
                        <td colspan="5">Belum ada ulasan.</td>
                    </tr>
                <?php endif; ?>

            </tbody>

        </table>

    </div>

</section>