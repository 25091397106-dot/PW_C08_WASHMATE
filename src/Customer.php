<?php
namespace WashMate;
use PDO;
use InvalidArgumentException;

final class Customer {
    public function __construct(private PDO $db) {}
    public function register(array $data): void {
        $username=trim($data['username']??'');
        $name=trim($data['nama']??'');
        $phone=trim($data['telepon']??'');
        $password=$data['password']??'';
        $confirmation=$data['password_confirmation']??'';
        if(!preg_match('/^[A-Za-z0-9_]{3,50}$/',$username) || strlen($name)<2 || strlen($name)>100
            || !preg_match('/^[0-9]{10,15}$/',$phone) || strlen($password)<8 || strlen($password)>72
            || $password!==$confirmation) {
            throw new InvalidArgumentException('Periksa username, nama, nomor HP, serta konfirmasi password. Password minimal 8 karakter.');
        }
        $s=$this->db->prepare('SELECT id FROM pelanggan WHERE username=?');
        $s->execute([$username]);
        if($s->fetch())throw new InvalidArgumentException('Username sudah digunakan. Pilih yang lain.');
        $s=$this->db->prepare('INSERT INTO pelanggan (username,nama,telepon,password) VALUES (?,?,?,?)');
        $s->execute([$username,$name,$phone,password_hash($password,PASSWORD_DEFAULT)]);
    }
    public function login(string $username,string $password): bool {
        $s=$this->db->prepare('SELECT * FROM pelanggan WHERE username=?');
        $s->execute([$username]);$row=$s->fetch();
        if(!$row || !password_verify($password,$row['password']))return false;
        session_regenerate_id(true);
        unset($_SESSION['admin_id'],$_SESSION['admin_name']);
        $_SESSION['customer_id']=(int)$row['id'];
        $_SESSION['customer_name']=$row['nama'];
        return true;
    }
    public function current(): ?array {
        if(!isset($_SESSION['customer_id']))return null;
        $s=$this->db->prepare('SELECT id,username,nama,telepon FROM pelanggan WHERE id=?');
        $s->execute([(int)$_SESSION['customer_id']]);
        $row=$s->fetch();
        if(!$row){$this->logout();return null;}
        return $row;
    }
    public function logout(): void {
        unset($_SESSION['customer_id'],$_SESSION['customer_name']);
        session_regenerate_id(true);
    }
    public function updateProfile(int $id, array $data): void {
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
        'UPDATE pelanggan SET nama=?, telepon=? WHERE id=?'
    );

    $s->execute([$name, $phone, $id]);

    if (
        isset($_SESSION['customer_id']) &&
        (int)$_SESSION['customer_id'] === $id
    ) {
        $_SESSION['customer_name'] = $name;
    }
}

public function changePassword(int $id, array $data): void {
    $oldPassword = $data['password_lama'] ?? '';
    $newPassword = $data['password_baru'] ?? '';
    $confirmation = $data['konfirmasi'] ?? '';

    $s = $this->db->prepare(
        'SELECT password FROM pelanggan WHERE id=?'
    );

    $s->execute([$id]);
    $user = $s->fetch();

    if (!$user || !password_verify($oldPassword, $user['password'])) {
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
        'UPDATE pelanggan SET password=? WHERE id=?'
    );

    $s->execute([
        password_hash($newPassword, PASSWORD_DEFAULT),
        $id
    ]);

    session_regenerate_id(true);
}
}
