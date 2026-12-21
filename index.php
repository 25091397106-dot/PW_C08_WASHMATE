<?php
require __DIR__ . '/bootstrap.php';

if ($auth->loggedIn()) {
    redirect('admin/');
}

$customer = $customers->current();
if (!$customer) {
    redirect('login.php');
}

$page = $_GET['page'] ?? 'home';
$pages = [
    'home' => 'Beranda',
    'layanan' => 'Layanan & harga',
    'pesan' => 'Pesan laundry',
    'status' => 'Cek status',
    'history' => 'Riwayat',
    'jadwal' => 'Jadwal buka',
    'cs' => 'CS Center'
];

if (!isset($pages[$page])) {
    $page = 'home';
}

$catalog = $services->all(true);
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= e($pages[$page]) ?> · WashMate</title>
    <link rel="stylesheet" href="assets/style.css">
    <script src="assets/script.js" defer></script>
</head>
<body>
    <header class="site-header">
        <div class="nav-wrap">
            <a class="brand" href="index.php"><span class="brand-icon">w<span></span></span> WashMate<span class="brand-dot"></span></a>
            <button class="menu-toggle" type="button" aria-label="Buka menu" aria-expanded="false">☰</button>

            <nav class="site-nav" aria-label="Navigasi utama">
                <?php foreach ($pages as $key => $label): ?>
                    <a href="index.php?page=<?= e($key) ?>" <?= $page === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
                <?php endforeach; ?>
            </nav>

            <div class="customer-account">
                <span class="customer-name" title="<?= e($customer['nama']) ?>">Halo, <?= e($customer['nama']) ?></span>
                <a href="profil.php" class="btn btn-small btn-outline">Profil</a>
                <form method="post" action="logout.php">
                    <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
                    <button class="btn btn-small btn-outline" type="submit">Logout</button>
                </form>
            </div>
        </div>
    </header>

    <main class="site-main">
        <?php if ($page === 'home'): ?>
            <section class="hero">
                <div class="hero-copy">
                    <span class="eyebrow"><span class="dot"></span> Laundry mudah setiap hari</span>
                    <h1>Cucian beres<br>Hari lebih <em>santai</em></h1>
                    <p>WashMate membantu merawat pakaianmu tanpa repot Pilih layanan, pesan online, dan pantau cucianmu kapan sajas</p>
                    <div class="actions">
                        <a href="?page=pesan" class="btn">Pesan sekarang <span>↗</span></a>
                        <a href="?page=layanan" class="btn btn-outline">Lihat layanan</a>
                    </div>
                    <div class="hero-note">✓ Pesan dari akunmu &nbsp; · &nbsp; ✓ Antar-jemput tersedia</div>
                </div>

                <div class="hero-visual">
                    <div class="hero-ring"></div>
                    <img src="img/mesin cuci.png" alt="Mesin cuci WashMate berwarna sage green">
                    <div class="hero-price">
                        <span class="mini-icon">✳</span>
                        <div>
                            <small>Harga mulai dari</small>
                            <strong><?= rupiah($catalog ? min(array_column($catalog, 'tarif')) : 0) ?> <small>/ kg</small></strong>
                        </div>
                    </div>
                    <div class="hero-label">Bersih Rapi Wangi</div>
                </div>
            </section>

            <section class="quick-strip">
                <div>
                    <span class="mini-icon">▣</span>
                    <div>
                        <strong>Pesan online</strong>
                        <small>Praktis, tanpa antre</small>
                    </div>
                </div>
                <div>
                    <span class="mini-icon">⌂</span>
                    <div>
                        <strong>Antar-jemput</strong>
                        <small>Tambahan Rp5.000</small>
                    </div>
                </div>
                <div>
                    <span class="mini-icon">✓</span>
                    <div>
                        <strong>Status transparan</strong>
                        <small>Pantau dengan kode pesanan</small>
                    </div>
                </div>
            </section>

            <section class="section">
                <div class="section-title">
                    <div>
                        <span class="eyebrow">Layanan kami</span>
                        <h2>Pakaian bersih, sesuai kebutuhan</h2>
                    </div>
                    <a href="?page=layanan" class="text-link">Lihat semua layanan ↗</a>
                </div>
                <div class="cards">
                    <?php foreach ($catalog as $i => $service): ?>
                        <article class="service-card">
                            <span class="service-icon"><?= ['✳', '◉', '▤'][$i % 3] ?></span>
                            <h3><?= e($service['nama']) ?></h3>
                            <p><?= e($service['deskripsi']) ?></p>
                            <div class="price"><?= rupiah($service['tarif']) ?><span> / kg</span></div>
                            <a class="text-link" href="?page=pesan&amp;service=<?= e($service['id']) ?>">Pilih layanan ↗</a>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="hours-banner">
                <div>
                    <span class="eyebrow">Jam operasional</span>
                    <h2>Kami siap membantu setiap harissss</h2>
                </div>
                <div>
                    <small>Senin – Jumat</small>
                    <strong>08.00 – 21.30 WIB</strong>
                </div>
                <div>
                    <small>Sabtu – Minggu</small>
                    <strong>09.30 – 20.30 WIB</strong>
                </div>
                <?php if ($config['whatsapp']): ?>
                    <a class="btn" href="https://wa.me/<?= e($config['whatsapp']) ?>" target="_blank" rel="noopener">Chat WhatsApp</a>
                <?php endif; ?>
            </section>

        <?php elseif ($page === 'layanan'): ?>
            <div class="page-heading">
                <span class="eyebrow">Pilihan laundry</span>
                <h1>Layanan & harga</h1>
                <p>Hitung perkiraan biaya berdasarkan layanan dan berat pakaianmu</p>
            </div>

            <div class="cards">
                <?php foreach ($catalog as $i => $service): ?>
                    <article class="service-card">
                        <span class="service-icon"><?= ['✳', '◉', '▤'][$i % 3] ?></span>
                        <h3><?= e($service['nama']) ?></h3>
                        <p><?= e($service['deskripsi']) ?></p>
                        <div class="price"><?= rupiah($service['tarif']) ?><span> / kg</span></div>
                        <a class="text-link" href="?page=pesan&amp;service=<?= e($service['id']) ?>">Pesan ↗</a>
                    </article>
                <?php endforeach; ?>
            </div>

            <div class="form-layout section">
                <section class="panel">
                    <h2>Kalkulator biaya</h2>
                    <form id="kalkulator" class="form-grid">
                        <label>
                            Layanan
                            <select name="layanan" required>
                                <option value="">Pilih layanan</option>
                                <?php foreach ($catalog as $service): ?>
                                    <option value="<?= e($service['id']) ?>" data-rate="<?= e($service['tarif']) ?>"><?= e($service['nama']) ?> — <?= rupiah($service['tarif']) ?>/kg</option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>
                            Perkiraan berat (kg)
                            <input name="berat" type="number" min="0.1" max="999" step="0.1" value="3" required>
                        </label>
                        <label class="check"><input type="checkbox" name="jemput"> Antar-jemput (+Rp5.000)</label>
                        <div class="estimate">
                            <small>Estimasi biaya</small>
                            <strong data-estimate>Rp0</strong>
                        </div>
                        <button class="btn" type="submit">Hitung biaya</button>
                        <p class="muted">Biaya akhir mengikuti hasil penimbangan petugas</p>
                    </form>
                </section>
                <aside class="illustration-panel">
                    <img src="img/mesin digunakan.png" alt="Ilustrasi proses mencuci">
                    <h3>Pilih layanan yang paling pas</h3>
                </aside>
            </div>

        <?php elseif ($page === 'pesan'): ?>
            <div class="page-heading">
                <span class="eyebrow">Pemesanan online</span>
                <h1>Pesan laundry</h1>
                <p>Pilih layanan yang kamu perlukan Data pelanggan mengikuti akunmu</p>
            </div>

            <div class="form-layout">
                <section class="panel">
                    <form id="form-pesanan" action="proses.php" method="post" class="form-grid">
                        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
                        <div class="fields-two">
                            <label>
                                Nama pelanggan
                                <input name="nama" value="<?= e($customer['nama']) ?>" readonly>
                            </label>
                            <label>
                                Nomor HP
                                <input name="telepon" type="tel" value="<?= e($customer['telepon']) ?>" readonly>
                            </label>
                        </div>
                        <label>
                            Layanan
                            <select name="layanan" required>
                                <option value="">Pilih layanan</option>
                                <?php foreach ($catalog as $service): ?>
                                    <option data-rate="<?= e($service['tarif']) ?>" value="<?= e($service['id']) ?>" <?= ((int) ($_GET['service'] ?? 0) === (int) $service['id']) ? 'selected' : '' ?>><?= e($service['nama']) ?> — <?= rupiah($service['tarif']) ?>/kg</option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>
                            Perkiraan berat (kg)
                            <input name="berat" type="number" min="0.1" max="999" step="0.1" required placeholder="Contoh: 3">
                        </label>
                        <label class="check"><input type="checkbox" name="jemput" value="1"> Antar-jemput (+Rp5.000)</label>
                        <label id="bagian-alamat" hidden>
                            Alamat penjemputan
                            <textarea name="alamat" rows="3" maxlength="500" placeholder="Alamat lengkap"></textarea>
                        </label>
                        <label>
                            Metode pembayaran
                            <select name="pembayaran">
                                <option value="tunai">Tunai</option>
                                <option value="qris">QRIS (simulasi)</option>
                            </select>
                        </label>
                        <div class="estimate">
                            <small>Estimasi biaya</small>
                            <strong data-estimate>Rp0</strong>
                        </div>
                        <p class="muted">Nominal akhir disesuaikan setelah penimbangan</p>
                        <button class="btn" type="submit" <?= !$catalog ? 'disabled' : '' ?>>Buat pesanan ↗</button>
                        <div data-message role="status"></div>
                    </form>
                    <div id="hasil-pesanan" class="result" hidden aria-live="polite"></div>
                </section>
                <aside class="illustration-panel">
                    <img src="img/kurir washmate.png" alt="Kurir WashMate siap menjemput laundry">
                    <h3>Laundry tanpa repot</h3>
                    <p>Simpan kode pesanan untuk melacak cucianmu</p>
                </aside>
            </div>

        <?php elseif ($page === 'status'): ?>
            <div class="page-heading">
                <span class="eyebrow">Pelacakan</span>
                <h1>Cek status pesanan</h1>
                <p>Masukkan kode yang kamu dapat setelah melakukan pemesanan</p>
            </div>

            <div class="form-layout">
                <section class="panel">
                    <form id="cek-status" class="form-grid">
                        <label>
                            Kode pesanan
                            <input name="kode" maxlength="20" required placeholder="WM..." value="<?= e($_GET['kode'] ?? '') ?>">
                        </label>
                        <button class="btn">Cek status</button>
                    </form>
                    <div id="hasil-status" class="result" hidden aria-live="polite"></div>
                </section>
                <aside class="illustration-panel">
                    <img src="img/laundry cek.png" alt="Keranjang laundry">
                    <h3>Pantau setiap proses</h3>
                    <p>Mulai dari pesanan diterima hingga siap diambil</p>
                </aside>
            </div>

        <?php elseif ($page === 'history'): ?>
            <?php $history = $orders->history((int) $customer['id']); ?>
            <div class="page-heading">
                <span class="eyebrow">Akun pelanggan</span>
                <h1>Riwayat pesanan</h1>
                <p>Seluruh pesanan atas nama <?= e($customer['nama']) ?></p>
            </div>

            <section class="panel">
                <div class="section-title">
                    <div>
                        <h2>Pesanan saya</h2>
                        <p class="muted"><?= count($history) ?> pesanan</p>
                    </div>
                    <a class="btn" href="?page=pesan">Pesan baru</a>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Kode / tanggal</th>
                                <th>Layanan</th>
                                <th>Total</th>
                                <th>Pembayaran</th>
                                <th>Status laundry</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($history as $row): ?>
                                <tr>

                                    <td>
                                        <strong class="mono">
                                            <?= e($row['kode_pesanan']) ?>
                                        </strong>

                                        <small>
                                            <?= e($row['dibuat_at']) ?>
                                        </small>
                                    </td>

                                    <td>
                                        <?= e($row['layanan']) ?>

                                        <small>
                                            <?= e($row['berat']) ?> kg
                                        </small>
                                    </td>

                                    <td>
                                        <?= rupiah($row['total']) ?>
                                    </td>

                                    <td>
                                        <span class="pill <?= $row['status_bayar'] === 'Lunas'
                                            ? 'paid' : 'unpaid' ?>">

                                            <?= e($row['status_bayar']) ?>

                                        </span>
                                    </td>

                                    <td>
                                        <span class="pill <?= in_array(
                                            strtolower(trim($row['status'])),
                                            ['selesai', 'pesanan selesai'],
                                            true
                                        ) ? 'paid' : '' ?>">

                                            <?= e($row['status']) ?>

                                        </span>
                                    </td>

                                    <td>

                                        <a class="text-link"
                                        href="?page=status&amp;kode=<?= e(rawurlencode($row['kode_pesanan'])) ?>">
                                            Detail ↗
                                        </a>

                                        <a class="text-link"
                                        href="nota.php?kode=<?= e(rawurlencode($row['kode_pesanan'])) ?>">
                                            Cetak Nota
                                        </a>

                                        <?php if (in_array(
                                            strtolower(trim($row['status'])),
                                            ['selesai', 'pesanan selesai'],
                                            true
                                        )): ?>

                                            <a class="text-link"
                                            href="ulasan.php?kode=<?= e(rawurlencode($row['kode_pesanan'])) ?>">
                                                Ulasan
                                            </a>

                                        <?php endif; ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>
                            <?php if (!$history): ?>
                                <tr><td colspan="6" class="empty">Belum ada pesanan Buat pesanan pertamamu</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php elseif ($page === 'cs'): ?>

    <div class="page-heading">
        <span class="eyebrow">Pusat bantuan pelanggan</span>
        <h1>CS Center</h1>
        <p>Butuh bantuan? Kami siap membantu kamu</p>
    </div>

    <div class="form-layout">
        <div class="form-grid">

            <section class="panel">
                <h2>Hubungi Customer Service</h2>
                <p>Sampaikan pertanyaan atau keluhan mengenai laundry kamu</p>

                <?php if (!empty($config['whatsapp'])): ?>
                    <p>+<?= e($config['whatsapp']) ?></p>
                    <a class="btn"
                       href="https://wa.me/<?= e($config['whatsapp']) ?>"
                       target="_blank"
                       rel="noopener">
                        Chat WhatsApp
                    </a>
                <?php else: ?>
                    <p>Kontak WhatsApp belum tersedia</p>
                <?php endif; ?>
            </section>

            <section class="panel">
                <h2>Pertanyaan Umum</h2>

                <div class="form-grid">
                    <details>
                        <summary>Bagaimana cara cek status laundry?</summary>
                        <p>Buka menu Cek Status dan masukkan kode pesanan</p>
                    </details>

                    <details>
                        <summary>Berapa biaya antar-jemput?</summary>
                        <p>Biaya tambahan antar-jemput sebesar Rp5.000</p>
                    </details>

                    <details>
                        <summary>Apa saja metode pembayaran?</summary>
                        <p>Tersedia pembayaran tunai dan QRIS (simulasi)</p>
                    </details>

                    <details>
                        <summary>Bagaimana cara menyampaikan keluhan?</summary>
                        <p>Hubungi CS melalui WhatsApp dan sertakan kode pesanan</p>
                    </details>
                </div>
            </section>
        </div>

        <aside class="illustration-panel">
            <img src="img/customer service.png" alt="Customer Service WashMate">
            <h3>Kami siap membantu!</h3>
            <p>Kepuasan pelanggan adalah prioritas kami</p>
        </aside>
    </div>
        <?php else: ?>
            <div class="page-heading">
                <span class="eyebrow">Jadwal buka</span>
                <h1>WashMate buka setiap hari</h1>
                <p>Datang atau pesan laundry sesuai jam operasional berikut</p>
            </div>
            <div class="form-layout">
                <div class="form-grid">
                    <article class="panel schedule">
                        <span class="service-icon">◷</span>
                        <h3>Senin – Jumat</h3>
                        <div class="price">08.00 – 21.30 <span>WIB</span></div>
                    </article>
                    <article class="panel schedule">
                        <span class="service-icon">◷</span>
                        <h3>Sabtu & Minggu</h3>
                        <div class="price">09.30 – 20.30 <span>WIB</span></div>
                    </article>
                    <?php if ($config['whatsapp']): ?>
                        <article class="panel">
                            <h3>Call center</h3>
                            <p>+<?= e($config['whatsapp']) ?></p>
                            <a class="btn" href="https://wa.me/<?= e($config['whatsapp']) ?>" target="_blank" rel="noopener">Chat WhatsApp</a>
                        </article>
                    <?php endif; ?>
                </div>
                <aside class="illustration-panel">
                    <img src="img/toko washmate.png" alt="Toko WashMate">
                    <h3>Sampai bertemu di WashMate!</h3>
                </aside>
            </div>
        <?php endif; ?>
    </main>

    <footer class="site-footer">
        <div>
            <a class="brand" href="index.php">WashMate<span class="brand-dot"></span></a>
            <p>Teman baik pakaianmu</p>
        </div>
        <span>© <?= date('Y') ?> WashMate · Proyek Pemrograman Web</span>
        <a class="text-link" href="?page=history">Riwayat pesanan ↗</a>
    </footer>
</body>
</html>