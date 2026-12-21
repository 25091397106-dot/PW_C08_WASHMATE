<?php
require __DIR__ . '/bootstrap.php';

if ($auth->loggedIn()) {
    redirect('admin/');
}

$customer = $customers->current();

if (!$customer) {
    redirect('login.php');
}

$kode = trim($_GET['kode'] ?? '');

$stmt = $db->prepare(
    'SELECT * FROM pesanan
     WHERE kode_pesanan = ? AND pelanggan_id = ?'
);

$stmt->execute([$kode, $customer['id']]);
$pesanan = $stmt->fetch();

if (!$pesanan) {
    http_response_code(404);
    exit('Pesanan tidak ditemukan.');
}

$selesai = in_array(
    strtolower(trim($pesanan['status'])),
    ['selesai', 'pesanan selesai'],
    true
);

$stmt = $db->prepare(
    'SELECT * FROM ulasan WHERE pesanan_id = ?'
);

$stmt->execute([$pesanan['id']]);
$ulasan = $stmt->fetch();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        checkCsrf();

        if (!$selesai || $ulasan) {
            throw new InvalidArgumentException(
                'Pesanan belum selesai atau sudah diulas.'
            );
        }

        $rating = filter_var(
            $_POST['rating'] ?? null,
            FILTER_VALIDATE_INT
        );

        $komentar = trim($_POST['komentar'] ?? '');

        if (!$rating || $rating < 1 || $rating > 5
            || strlen($komentar) > 500) {

            throw new InvalidArgumentException(
                'Rating tidak valid atau komentar terlalu panjang.'
            );
        }

        $stmt = $db->prepare(
            "INSERT INTO ulasan
                (pesanan_id, rating, komentar)
             SELECT id, ?, ? FROM pesanan
             WHERE id = ? AND pelanggan_id = ?
             AND LOWER(TRIM(status))
                 IN ('selesai', 'pesanan selesai')"
        );

        $stmt->execute([
            $rating,
            $komentar,
            $pesanan['id'],
            $customer['id']
        ]);

        if ($stmt->rowCount() !== 1) {
            throw new InvalidArgumentException(
                'Pesanan tidak dapat diberi ulasan.'
            );
        }

        redirect('ulasan.php?kode=' . rawurlencode($kode));

    } catch (InvalidArgumentException $ex) {

        $error = $ex->getMessage();

    } catch (Throwable $ex) {

        error_log($ex->getMessage());
        $error = 'Ulasan gagal disimpan atau sudah pernah dikirim.';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ulasan WashMate</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>

<main class="site-main" style="max-width:700px;margin:40px auto;">

    <div class="page-heading">
        <h1>Rating dan Ulasan</h1>
        <p>Bagaimana pengalaman laundry kamu?</p>
    </div>

    <section class="panel form-grid">

        <p>Kode pesanan: <strong><?= e($kode) ?></strong></p>

        <?php if ($error): ?>
            <div class="error"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if ($ulasan): ?>

            <h2>Terima kasih atas ulasanmu!</h2>

            <h2 style="color:#c99b35;">
                <?= str_repeat('★', (int) $ulasan['rating']) ?>
            </h2>

            <p><?= e($ulasan['komentar']) ?></p>

        <?php elseif ($selesai): ?>

            <form method="post" class="form-grid">

                <input type="hidden" name="csrf"
                       value="<?= e(csrf()) ?>">

                <label>Berikan Rating

                    <select name="rating" required>
                        <option value="">Pilih rating</option>
                        <option value="5">★★★★★ Sangat puas</option>
                        <option value="4">★★★★ Puas</option>
                        <option value="3">★★★ Cukup</option>
                        <option value="2">★★ Kurang puas</option>
                        <option value="1">★ Tidak puas</option>
                    </select>

                </label>

                <label>Ulasan kamu
                    <textarea name="komentar"
                              rows="5"
                              maxlength="500"
                              placeholder="Ceritakan pengalamanmu...">
                    </textarea>
                </label>

                <button class="btn" type="submit">
                    Kirim Ulasan
                </button>

            </form>

        <?php else: ?>

            <p>Ulasan hanya dapat diberikan setelah pesanan selesai.</p>

        <?php endif; ?>

        <a class="btn btn-outline" href="index.php?page=history">
            Kembali ke Riwayat
        </a>

    </section>

</main>

</body>
</html>