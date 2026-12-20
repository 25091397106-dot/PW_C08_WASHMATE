<?php
namespace WashMate;
use PDO;
use InvalidArgumentException;
final class Auth {
    public function __construct(private PDO $db) {}
    public function hasAdmin(): bool
{
    $s = $this->db->query(
        "SELECT 1 FROM users
         WHERE role = 'admin'
         LIMIT 1"
    );

    return (bool)$s->fetchColumn();
}
    public function login(
    string $username,
    string $password
): bool {
    $email = trim($username);

    $s = $this->db->prepare(
        "SELECT * FROM users
         WHERE email = ? AND role = 'admin'"
    );

    $s->execute([$email]);
    $row = $s->fetch();

    if (
        !$row ||
        !password_verify($password, $row['password'])
    ) {
        return false;
    }

    session_regenerate_id(true);

    unset(
        $_SESSION['customer_id'],
        $_SESSION['customer_name']
    );

    $_SESSION['admin_id'] = $row['id'];
    $_SESSION['admin_name'] = $row['nama'];

    return true;
}
    public function logout(): void { unset($_SESSION['admin_id'],$_SESSION['admin_name']); session_regenerate_id(true); }
    public function loggedIn(): bool { return isset($_SESSION['admin_id']); }
}
