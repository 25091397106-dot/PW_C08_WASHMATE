<?php

namespace WashMate;

use PDO;
use InvalidArgumentException;

final class Auth
{
    public function __construct(private PDO $db)
    {
    }

    // Memeriksa apakah akun admin sudah tersedia
    public function hasAdmin(): bool
    {
        return (bool) $this->db
            ->query('SELECT 1 FROM admin LIMIT 1')
            ->fetchColumn();
    }

    // Membuat akun admin pertama
    public function setup(string $username, string $password): void
    {
        if ($this->hasAdmin()) {
            throw new InvalidArgumentException(
                'Akun admin sudah dibuat.'
            );
        }

        if (
            !preg_match('/^[A-Za-z0-9_]{3,50}$/', $username)
            || strlen($password) < 8
            || strlen($password) > 72
        ) {
            throw new InvalidArgumentException(
                'Username 3–50 karakter (huruf, angka, atau garis bawah); password 8–72 karakter.'
            );
        }

        $stmt = $this->db->prepare(
            'INSERT INTO admin (id, username, password)
             VALUES (1, ?, ?)'
        );

        $stmt->execute([
            $username,
            password_hash($password, PASSWORD_DEFAULT)
        ]);
    }

    // Memproses login admin
    public function login(string $username, string $password): bool
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM admin WHERE username = ?'
        );

        $stmt->execute([$username]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($password, $row['password'])) {
            return false;
        }

        session_regenerate_id(true);

        unset(
            $_SESSION['customer_id'],
            $_SESSION['customer_name']
        );

        $_SESSION['admin_id'] = $row['id'];
        $_SESSION['admin_name'] = $row['username'];

        return true;
    }

    // Mengeluarkan admin dari sistem
    public function logout(): void
    {
        unset(
            $_SESSION['admin_id'],
            $_SESSION['admin_name']
        );

        session_regenerate_id(true);
    }

    // Memeriksa status login admin
    public function loggedIn(): bool
    {
        return isset($_SESSION['admin_id']);
    }
}