<?php

if (!isset($auth) || !$auth->loggedIn()) {
    http_response_code(403);
    exit;
}

$hari = ($_GET['hari'] ?? '') === '30' ? 30 : 7;

$awal = new DateTimeImmutable('today');
$awal = $awal->modify('-' . ($hari - 1) . ' days');

$stmt = $db->prepare("
    SELECT layanan,
           COUNT(*) AS jumlah,
           SUM(
               CASE
                   WHEN status_bayar = 'Lunas' THEN total
                   ELSE 0
               END
           ) AS pendapatan
    FROM pesanan
    WHERE dibuat_at >= ?
    AND dibuat_at < ?
    GROUP BY layanan
    ORDER BY pendapatan DESC
");

$stmt->execute([
    $awal->format('Y-m-d'),
    date('Y-m-d', strtotime('+1 day'))
]);

$data = $stmt->fetchAll();

$total = array_sum(array_column($data, 'pendapatan'));

$warna = [
    '#245C43',
    '#7DB68D',
    '#D5B876',
    '#9CB9BE',
    '#A1A0C5'
];

$bagian = [];
$posisi = 0;

foreach ($data as $i => $row) {

    $persen = $total > 0
        ? ($row['pendapatan'] / $total) * 100
        : 0;

    if ($persen > 0) {

        $akhir = $posisi + $persen;
        $color = $warna[$i % count($warna)];

        $bagian[] = $color . ' '
            . number_format($posisi, 5, '.', '') . '% '
            . number_format($akhir, 5, '.', '') . '%';

        $posisi = $akhir;
    }
}

$gradient = $total > 0
    ? 'conic-gradient(' . implode(', ', $bagian) . ')'
    : '#e8eee6';

?>

<style>

.grafik-layout {
    display: grid;
    grid-template-columns: 1.3fr 1fr;
    gap: 20px;
    margin: 20px 0;
}

.grafik-panel {
    min-width: 0;
    margin-bottom: 0;
}

.grafik-filter {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}

.grafik-filter select {
    width: auto;
}

.donut-chart {
    width: min(250px, 100%);
    aspect-ratio: 1;
    border-radius: 50%;
    margin: 25px auto;
    display: grid;
    place-items: center;
}

.donut-center {
    width: 66%;
    aspect-ratio: 1;
    background: white;
    border-radius: 50%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
}

.donut-center strong {
    color: #174536;
    font-size: 18px;
}

.donut-legend {
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    gap: 15px;
}

.legend-item {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 13px;
}

.legend-color {
    width: 12px;
    height: 12px;
    border-radius: 50%;
}

@media (max-width: 900px) {
    .grafik-layout {
        grid-template-columns: 1fr;
    }
}

</style>

<form method="get" class="grafik-filter">

    <input type="hidden" name="page" value="dashboard">

    <select name="hari">
        <option value="7" <?= $hari === 7 ? 'selected' : '' ?>>
            7 Hari Terakhir
        </option>

        <option value="30" <?= $hari === 30 ? 'selected' : '' ?>>
            30 Hari Terakhir
        </option>
    </select>

    <button class="btn btn-small">
        Tampilkan
    </button>

</form>

<div class="grafik-layout">

    <!-- TABEL PENDAPATAN -->

    <section class="panel admin-panel grafik-panel">

        <h2>Ringkasan Layanan</h2>
        <p class="muted">
            Jumlah pesanan dan pendapatan per layanan
        </p>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>Layanan</th>
                        <th>Pesanan</th>
                        <th>Pendapatan</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($data as $row): ?>

                        <tr>
                            <td><?= e($row['layanan']) ?></td>
                            <td><?= e($row['jumlah']) ?></td>
                            <td><?= rupiah($row['pendapatan']) ?></td>
                        </tr>

                    <?php endforeach; ?>

                    <?php if (!$data): ?>
                        <tr>
                            <td colspan="3" class="empty">
                                Belum ada pesanan.
                            </td>
                        </tr>
                    <?php endif; ?>

                    <tr>
                        <td><strong>Total</strong></td>

                        <td>
                            <strong>
                                <?= array_sum(array_column($data, 'jumlah')) ?>
                            </strong>
                        </td>

                        <td>
                            <strong><?= rupiah($total) ?></strong>
                        </td>
                    </tr>

                </tbody>

            </table>

        </div>

    </section>

    <!-- GRAFIK DONAT -->

    <section class="panel admin-panel grafik-panel">

        <h2>Komposisi Pendapatan</h2>

        <p class="muted">
            Berdasarkan jenis layanan laundry
        </p>

        <div class="donut-chart"
             style="background:<?= e($gradient) ?>">

            <div class="donut-center">

                <small>Total Lunas</small>

                <strong><?= rupiah($total) ?></strong>

            </div>

        </div>

        <div class="donut-legend">

            <?php foreach ($data as $i => $row): ?>

                <div class="legend-item">

                    <span class="legend-color"
                          style="background:<?= e($warna[$i % count($warna)]) ?>">
                    </span>

                    <?= e($row['layanan']) ?>:
                    <?= rupiah($row['pendapatan']) ?>

                </div>

            <?php endforeach; ?>

        </div>

        <?php if ($total <= 0): ?>
            <p class="muted" style="text-align:center;">
                Belum ada pendapatan lunas pada periode ini.
            </p>
        <?php endif; ?>

    </section>

</div>