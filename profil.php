<?php
require __DIR__ . '/bootstrap.php';

$customer = $customers->current();

if (!$customer) {
    redirect('login.php');
}

$error = '';
$pesan = $_SESSION['pesan_profil'] ?? '';

unset($_SESSION['pesan_profil']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        checkCsrf();

        $action = $_POST['action'] ?? '';

        if ($action === 'profil') {
            $customers->updateProfile(
                (int) $customer['id'],
                $_POST
            );

            $_SESSION['pesan_profil'] =
                'Profil berhasil diperbarui.';
        } elseif ($action === 'password') {
            $customers->changePassword(
                (int) $customer['id'],
                $_POST
            );

            $_SESSION['pesan_profil'] =
                'Password berhasil diubah.';
        } else {
            throw new InvalidArgumentException(
                'Aksi tidak valid.'
            );
        }

        redirect('profil.php');

    } catch (InvalidArgumentException $ex) {
        $error = $ex->getMessage();
    } catch (Throwable $ex) {
        error_log($ex->getMessage());
        $error = 'Perubahan gagal disimpan.';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Profil Pelanggan - WashMate</title>

    <link rel="stylesheet" href="assets/style.css">
</head>

<body>

<main class="site-main">

    <a href="index.php" class="text-link">
        ← Kembali ke Beranda
    </a>

    <div class="page-heading">
        <h1>Profil Saya</h1>
        <p>Kelola informasi akun WashMate kamu.</p>
    </div>

    <?php if ($pesan): ?>
        <div class="notice">
            <?= e($pesan) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <div class="form-layout">

        <section class="panel">

            <h2>Informasi Akun</h2>

            <form method="POST" class="form-grid">

                <input type="hidden"
                       name="csrf"
                       value="<?= e(csrf()) ?>">

                <input type="hidden"
                       name="action"
                       value="profil">

                <label>
                    Username

                    <input type="text"
                           value="<?= e($customer['username']) ?>"
                           readonly>
                </label>

                <label>
                    Nama Lengkap

                    <input type="text"
                           name="nama"
                           maxlength="100"
                           value="<?= e($customer['nama']) ?>"
                           required>
                </label>

                <label>
                    Nomor HP

                    <input type="tel"
                           name="telepon"
                           pattern="[0-9]{10,15}"
                           value="<?= e($customer['telepon']) ?>"
                           required>
                </label>

                <button type="submit" class="btn">
                    Simpan Perubahan
                </button>

            </form>

        </section>

        <section class="panel">

            <h2>Ubah Password</h2>

            <form method="POST" class="form-grid">

                <input type="hidden"
                       name="csrf"
                       value="<?= e(csrf()) ?>">

                <input type="hidden"
                       name="action"
                       value="password">

                <label>
                    Password Lama

                    <input type="password"
                           name="password_lama"
                           required>
                </label>

                <label>
                    Password Baru

                    <input type="password"
                           name="password_baru"
                           minlength="8"
                           maxlength="72"
                           required>
                </label>

                <label>
                    Konfirmasi Password Baru

                    <input type="password"
                           name="konfirmasi"
                           minlength="8"
                           required>
                </label>

                <button type="submit" class="btn">
                    Ubah Password
                </button>

            </form>

        </section>

    </div>

</main>

</body>
</html>