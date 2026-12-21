<?php

declare(strict_types=1);

// Memulai sesi dengan pengaturan keamanan cookie
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS'])
            && $_SERVER['HTTPS'] !== 'off'
    ]);

    session_start();
}

// Mengatur zona waktu aplikasi
date_default_timezone_set('Asia/Jakarta');

// Memuat class PHP secara langsung
require_once __DIR__ . '/src/Database.php';
require_once __DIR__ . '/src/Service.php';
require_once __DIR__ . '/src/Order.php';
require_once __DIR__ . '/src/Auth.php';
require_once __DIR__ . '/src/Customer.php';

// Memuat konfigurasi database
$config = require __DIR__ . '/config.php';

// Mengamankan data yang ditampilkan pada halaman HTML
function e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Mengubah nominal menjadi format rupiah
function rupiah($value): string
{
    return 'Rp' . number_format((float) $value, 0, ',', '.');
}

// Membuat token CSRF
function csrf(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

// Memeriksa keamanan token formulir
function checkCsrf(): void
{
    if (!hash_equals(csrf(), (string) ($_POST['csrf'] ?? ''))) {
        throw new InvalidArgumentException(
            'Sesi formulir tidak valid. Muat ulang halaman.'
        );
    }
}

// Mengalihkan pengguna ke halaman lain
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

// Mengirim respons dalam format JSON
function jsonResponse(array $data, int $code = 200): void
{
    http_response_code($code);

    header('Content-Type: application/json; charset=utf-8');

    echo json_encode($data);
    exit;
}

// Membuat koneksi database dan inisialisasi objek
try {
    $db = \WashMate\Database::connect($config);

    $services = new \WashMate\Service($db);
    $orders = new \WashMate\Order($db, $services);
    $auth = new \WashMate\Auth($db);
    $customers = new \WashMate\Customer($db);

} catch (Throwable $ex) {

    error_log($ex->getMessage());

    http_response_code(503);

    exit(
        'Database belum siap. Impor washmate.sql, aktifkan MySQL, dan periksa config.php.'
    );
}