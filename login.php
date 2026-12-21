<?php

require __DIR__ . '/bootstrap.php';

// Mengalihkan pengguna yang sudah login
if ($auth->loggedIn()) {
    redirect('admin/');
}

if ($customers->current()) {
    redirect('index.php');
}

// Menentukan jenis akun dan mode autentikasi
$role = ($_GET['role'] ?? 'customer') === 'admin'
    ? 'admin'
    : 'customer';

$register = $role === 'customer'
    && ($_GET['mode'] ?? '') === 'register';

$setup = $role === 'admin'
    && !$auth->hasAdmin();

$error = '';

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

// Memproses formulir login dan registrasi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {
        checkCsrf();

        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        // Membuat akun admin pertama
        if ($setup) {

            if ($password !== ($_POST['password_confirmation'] ?? '')) {
                throw new InvalidArgumentException(
                    'Konfirmasi password tidak cocok.'
                );
            }

            $auth->setup($username, $password);

            $_SESSION['flash'] =
                'Akun admin berhasil dibuat. Masuk menggunakan username dan password tadi.';

            redirect('login.php?role=admin');
        }

        // Registrasi pelanggan baru
        if ($register) {

            $customers->register($_POST);

            $_SESSION['flash'] =
                'Akun pelanggan berhasil dibuat. Silakan masuk.';

            redirect('login.php');
        }

        // Membatasi percobaan login
        if (time() < ($_SESSION['login_after'] ?? 0)) {
            throw new InvalidArgumentException(
                'Tunggu beberapa detik sebelum mencoba lagi.'
            );
        }

        // Memproses login sesuai jenis akun
        $valid = $role === 'admin'
            ? $auth->login($username, $password)
            : $customers->login($username, $password);

        if (!$valid) {

            $_SESSION['login_after'] = time() + 2;

            throw new InvalidArgumentException(
                'Username atau password salah.'
            );
        }

        redirect($role === 'admin' ? 'admin/' : 'index.php');

    } catch (InvalidArgumentException $ex) {

        $error = $ex->getMessage();

    } catch (Throwable $ex) {

        error_log($ex->getMessage());

        $error = 'Tidak dapat memproses akun. Periksa database atau gunakan username lain.';
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">

    <meta name="viewport"
          content="width=device-width,initial-scale=1">

    <title>Masuk · WashMate</title>

    <link rel="stylesheet" href="assets/style.css">
</head>

<body class="login-body">

    <main class="login-shell login-shell-role">

        <!-- Bagian ilustrasi login -->

        <section class="login-visual">

            <a class="brand" href="login.php">
                <span class="brand-icon">w<span>.</span></span>
                WashMate.
            </a>

            <img src="img/mesin cuci.png"
                 alt="Mesin cuci WashMate berwarna sage green">

            <h2>
                Cucian beres.<br>
                Hari lebih santai.
            </h2>

            <p>
                Layanan laundry praktis, dari pemesanan hingga selesai.
            </p>

        </section>

        <!-- Bagian formulir login dan registrasi -->

        <section class="login-panel">

            <span class="eyebrow">
                Selamat datang di WashMate
            </span>

            <h1>
                <?= $register
                    ? 'Buat akun pelanggan'
                    : ($setup
                        ? 'Buat akun admin'
                        : 'Masuk ke akunmu') ?>
            </h1>

            <p>
                <?= $register
                    ? 'Daftar untuk memesan dan melacak laundry.'
                    : ($setup
                        ? 'Buat akun administrator untuk pengaturan pertama.'
                        : 'Pilih jenis akun untuk melanjutkan.') ?>
            </p>

            <!-- Pilihan jenis akun -->

            <nav class="role-tabs" aria-label="Pilih jenis akun">

                <a href="login.php"
                   class="<?= $role === 'customer' ? 'selected' : '' ?>"
                   <?= $role === 'customer' ? 'aria-current="page"' : '' ?>>
                    Pelanggan
                </a>

                <a href="login.php?role=admin"
                   class="<?= $role === 'admin' ? 'selected' : '' ?>"
                   <?= $role === 'admin' ? 'aria-current="page"' : '' ?>>
                    Admin
                </a>

            </nav>

            <!-- Notifikasi berhasil dan kesalahan -->

            <?php if ($flash): ?>

                <div class="notice">
                    <?= e($flash) ?>
                </div>

            <?php endif; ?>

            <?php if ($error): ?>

                <div class="error" role="alert">
                    <?= e($error) ?>
                </div>

            <?php endif; ?>

            <!-- Formulir autentikasi -->

            <form method="post" class="form-grid">

                <input type="hidden"
                       name="csrf"
                       value="<?= e(csrf()) ?>">

                <?php if ($register): ?>

                    <label>
                        Nama lengkap

                        <input name="nama"
                               required
                               minlength="2"
                               maxlength="100"
                               autocomplete="name"
                               value="<?= e($_POST['nama'] ?? '') ?>">
                    </label>

                    <label>
                        Nomor HP

                        <input name="telepon"
                               type="tel"
                               required
                               pattern="[0-9]{10,15}"
                               autocomplete="tel"
                               value="<?= e($_POST['telepon'] ?? '') ?>"
                               placeholder="08xxxxxxxxxx">
                    </label>

                <?php endif; ?>

                <label>
                    Username

                    <input name="username"
                           required
                           maxlength="50"
                           <?= ($register || $setup)
                               ? 'pattern="[A-Za-z0-9_]{3,50}" minlength="3"'
                               : '' ?>
                           autocomplete="username"
                           value="<?= e($_POST['username'] ?? '') ?>">
                </label>

                <label>
                    Password

                    <input name="password"
                           type="password"
                           required
                           <?= ($register || $setup)
                               ? 'minlength="8" maxlength="72" autocomplete="new-password"'
                               : 'autocomplete="current-password"' ?>>
                </label>

                <?php if ($register || $setup): ?>

                    <label>
                        Konfirmasi password

                        <input name="password_confirmation"
                               type="password"
                               required
                               minlength="8"
                               maxlength="72"
                               autocomplete="new-password">
                    </label>

                <?php endif; ?>

                <button type="submit" class="btn">

                    <?= $register
                        ? 'Daftar akun'
                        : ($setup
                            ? 'Buat akun admin'
                            : 'Masuk sebagai ' . (
                                $role === 'admin'
                                    ? 'admin'
                                    : 'pelanggan'
                            )) ?>

                </button>

            </form>

            <!-- Navigasi login dan registrasi pelanggan -->

            <?php if ($role === 'customer'): ?>

                <p class="auth-choice">

                    <?= $register
                        ? 'Sudah punya akun?'
                        : 'Belum punya akun?' ?>

                    <a class="text-link"
                       href="<?= $register
                           ? 'login.php'
                           : 'login.php?mode=register' ?>">

                        <?= $register
                            ? 'Masuk'
                            : 'Daftar sekarang' ?>

                    </a>

                </p>

            <?php endif; ?>

        </section>

    </main>

</body>

</html>