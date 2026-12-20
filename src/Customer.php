<?php
namespace WashMate;

use PDO;
use InvalidArgumentException;

final class Customer
{
    public function __construct(private PDO $db) {}

    public function register(array $data): void
    {
        $email = trim($data['username'] ?? '');
        $name = trim($data['nama'] ?? '');
        $phone = trim($data['telepon'] ?? '');
        $password = $data['password'] ?? '';
        $confirmation = $data['password_confirmation'] ?? '';

        if (
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($email) > 254 ||
            strlen($name) < 2 ||
            strlen($name) > 100 ||
            !preg_match('/^[0-9]{10,15}$/', $phone) ||
            strlen($password) < 8 ||
            strlen($password) > 72 ||
            $password !== $confirmation
        ) {
            throw new InvalidArgumentException(
                'Periksa email, nama, nomor HP, dan konfirmasi password.'
            );
        }

        $s = $this->db->prepare(
            'SELECT id FROM users WHERE email = ?'
        );
        $s->execute([$email]);

        if ($s->fetch()) {
            throw new InvalidArgumentException(
                'Email sudah digunakan.'
            );
        }

        $s = $this->db->prepare(
            'INSERT INTO users (nama, email, telepon, password, role)
             VALUES (?, ?, ?, ?, ?)'
        );

        $s->execute([
            $name,
            $email,
            $phone,
            password_hash($password, PASSWORD_DEFAULT),
            'pelanggan'
        ]);
    }

    public function login(string $username, string $password): bool
    {
        $email = trim($username);

        $s = $this->db->prepare(
            "SELECT * FROM users
             WHERE email = ? AND role = 'pelanggan'"
        );

        $s->execute([$email]);
        $row = $s->fetch();

        if (!$row || !password_verify($password, $row['password'])) {
            return false;
        }

        session_regenerate_id(true);

        unset($_SESSION['admin_id'], $_SESSION['admin_name']);

        $_SESSION['customer_id'] = (int)$row['id'];
        $_SESSION['customer_name'] = $row['nama'];

        return true;
    }

    public function current(): ?array
    {
        if (!isset($_SESSION['customer_id'])) {
            return null;
        }

        $s = $this->db->prepare(
            'SELECT id, email, nama, telepon
             FROM users WHERE id = ? AND role = ?'
        );

        $s->execute([
            (int)$_SESSION['customer_id'],
            'pelanggan'
        ]);

        $row = $s->fetch();

        if (!$row) {
            $this->logout();
            return null;
        }

        return $row;
    }

    public function logout(): void
    {
        unset(
            $_SESSION['customer_id'],
            $_SESSION['customer_name']
        );

        session_regenerate_id(true);
    }

    public function updateProfile(int $id, array $data): void
    {
        $name = trim($data['nama'] ?? '');
        $phone = trim($data['telepon'] ?? '');

        if (
            strlen($name) < 2 ||
            strlen($name) > 100 ||
            !preg_match('/^[0-9]{10,15}$/', $phone)
        ) {
            throw new InvalidArgumentException(
                'Nama atau nomor HP tidak valid.'
            );
        }

        $s = $this->db->prepare(
            "UPDATE users
             SET nama = ?, telepon = ?
             WHERE id = ? AND role = 'pelanggan'"
        );

        $s->execute([$name, $phone, $id]);

        if (
            isset($_SESSION['customer_id']) &&
            (int)$_SESSION['customer_id'] === $id
        ) {
            $_SESSION['customer_name'] = $name;
        }
    }

    public function changePassword(int $id, array $data): void
    {
        $oldPassword = $data['password_lama'] ?? '';
        $newPassword = $data['password_baru'] ?? '';
        $confirmation = $data['konfirmasi'] ?? '';

        $s = $this->db->prepare(
            "SELECT password FROM users
             WHERE id = ? AND role = 'pelanggan'"
        );

        $s->execute([$id]);
        $user = $s->fetch();

        if (
            !$user ||
            !password_verify($oldPassword, $user['password'])
        ) {
            throw new InvalidArgumentException(
                'Password lama tidak sesuai.'
            );
        }

        if (
            strlen($newPassword) < 8 ||
            strlen($newPassword) > 72 ||
            $newPassword !== $confirmation
        ) {
            throw new InvalidArgumentException(
                'Password baru minimal 8 karakter dan konfirmasi harus sesuai.'
            );
        }

        $s = $this->db->prepare(
            "UPDATE users SET password = ?
             WHERE id = ? AND role = 'pelanggan'"
        );

        $s->execute([
            password_hash($newPassword, PASSWORD_DEFAULT),
            $id
        ]);

        session_regenerate_id(true);
    }
}
