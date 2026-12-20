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
    public function updateProfile(int $id, array $data): void
    {
        $nama = trim($data['nama'] ?? '');
        $telepon = trim($data['telepon'] ?? '');

        if (
            strlen($nama) < 2 ||
            strlen($nama) > 100 ||
            !preg_match('/^[0-9]{10,15}$/', $telepon)
        ) {
            throw new \InvalidArgumentException(
                'Data profil tidak valid.'
            );
        }

        $sql = $this->db->prepare(
            'UPDATE pelanggan
            SET nama = ?, telepon = ?
            WHERE id = ?'
        );

        $sql->execute([$nama, $telepon, $id]);

        $_SESSION['customer_name'] = $nama;
    }
    public function changePassword(int $id, array $data): void
    {
        $passwordLama = $data['password_lama'] ?? '';
        $passwordBaru = $data['password_baru'] ?? '';
        $konfirmasi = $data['konfirmasi'] ?? '';
        $sql = $this->db->prepare(
            'SELECT password FROM pelanggan WHERE id = ?'
        );
        $sql->execute([$id]);
        $user = $sql->fetch();
        if (!$user || !password_verify($passwordLama, $user['password'])) {
            throw new \InvalidArgumentException(
                'Password lama tidak sesuai.'
            );
        }
        if (
            strlen($passwordBaru) < 8 ||
            strlen($passwordBaru) > 72 ||
            $passwordBaru !== $konfirmasi
        ) {
            throw new \InvalidArgumentException(
                'Password baru atau konfirmasi tidak valid.'
            );
        }
        $sql = $this->db->prepare(
            'UPDATE pelanggan SET password = ? WHERE id = ?'
        );
        $sql->execute([
            password_hash($passwordBaru, PASSWORD_DEFAULT),
            $id
        ]);
        session_regenerate_id(true);
    }
}