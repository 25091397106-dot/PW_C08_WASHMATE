<?php

namespace WashMate;

use PDO;
use InvalidArgumentException;

final class Order
{
    public const STATUS = [
        'Pesanan diterima',
        'Menunggu antrean',
        'Sedang dicuci',
        'Sedang disetrika',
        'Siap diambil / diantar',
        'Pesanan selesai'
    ];

    public const PICKUP_FEE = 5000;

    public function __construct(private PDO $db, private Service $services)
    {
    }

    // Membuat pesanan baru.
    public function create(array $data, array $customer): array
    {
        $name = $customer['nama'];
        $phone = $customer['telepon'];
        $service = $this->services->find((int) ($data['layanan'] ?? 0));
        $weight = filter_var($data['berat'] ?? null, FILTER_VALIDATE_FLOAT);
        $pickup = isset($data['jemput']) ? 1 : 0;
        $address = $pickup ? trim($data['alamat'] ?? '') : '';
        $payment = $data['pembayaran'] ?? '';

        if (
            strlen($name) < 2 || strlen($name) > 100
            || !preg_match('/^[0-9]{10,15}$/', $phone)
            || !$service || !$service['aktif']
            || $weight === false || $weight < 0.1 || $weight > 999
            || abs($weight * 10 - round($weight * 10)) > 0.00001
            || ($pickup && (!$address || strlen($address) > 500))
            || !in_array($payment, ['tunai', 'qris'], true)
        ) {
            throw new InvalidArgumentException('Periksa kembali data pesanan.');
        }

        $total = (int) round(
            (int) $service['tarif'] * $weight
            + ($pickup ? self::PICKUP_FEE : 0)
        );

        $code = 'WM' . strtoupper(bin2hex(random_bytes(5)));

        $stmt = $this->db->prepare(
            'INSERT INTO pesanan (
                pelanggan_id, kode_pesanan, nama, telepon,
                layanan_id, layanan, tarif, berat, jemput,
                alamat, pembayaran, total
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $stmt->execute([
            $customer['id'],
            $code,
            $name,
            $phone,
            $service['id'],
            $service['nama'],
            $service['tarif'],
            $weight,
            $pickup,
            $address,
            $payment,
            $total
        ]);

        return [
            'kode' => $code,
            'total' => $total,
            'pembayaran' => $payment
        ];
    }

    // Melacak status pesanan pelanggan.
    public function track(string $code, int $customerId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT kode_pesanan, layanan, status
             FROM pesanan
             WHERE kode_pesanan = ? AND pelanggan_id = ?'
        );

        $stmt->execute([strtoupper(trim($code)), $customerId]);

        return $stmt->fetch() ?: null;
    }

    // Menampilkan, mencari, dan memfilter pesanan.
    public function all(
        string $search = '',
        string $status = '',
        array $filter = []
    ): array {
        $q = 'SELECT * FROM pesanan WHERE 1=1';
        $args = [];

        if ($search !== '') {
            $q .= ' AND (kode_pesanan LIKE ?
                    OR nama LIKE ? OR telepon LIKE ?)';

            $like = '%' . $search . '%';
            $args = [$like, $like, $like];
        }

        if ($status !== '') {
            $q .= ' AND status = ?';
            $args[] = $status;
        }

        foreach (['layanan', 'status_bayar', 'pembayaran'] as $kolom) {
            if (!empty($filter[$kolom])) {
                $q .= " AND $kolom = ?";
                $args[] = $filter[$kolom];
            }
        }

        if (!empty($filter['mulai'])) {
            $q .= ' AND DATE(dibuat_at) >= ?';
            $args[] = $filter['mulai'];
        }

        if (!empty($filter['akhir'])) {
            $q .= ' AND DATE(dibuat_at) <= ?';
            $args[] = $filter['akhir'];
        }

        $stmt = $this->db->prepare($q . ' ORDER BY id DESC');
        $stmt->execute($args);

        return $stmt->fetchAll();
    }

    // Memperbarui berat, tagihan, dan status pesanan.
    public function update(int $id, array $data): void
    {
        $status = $data['status'] ?? '';
        $payment = $data['status_bayar'] ?? '';
        $weight = filter_var($data['berat'] ?? null, FILTER_VALIDATE_FLOAT);

        if (
            $id < 1
            || !in_array($status, self::STATUS, true)
            || !in_array($payment, ['Belum bayar', 'Lunas'], true)
            || $weight === false || $weight < 0.1 || $weight > 999
            || abs($weight * 10 - round($weight * 10)) > 0.00001
        ) {
            throw new InvalidArgumentException('Data perubahan tidak valid.');
        }

        $stmt = $this->db->prepare(
            'UPDATE pesanan
             SET berat = ?,
                 total = ROUND(tarif * ? + IF(jemput = 1, 5000, 0)),
                 status = ?,
                 status_bayar = ?
             WHERE id = ?'
        );

        $stmt->execute([$weight, $weight, $status, $payment, $id]);
    }

    // Mengambil ringkasan statistik dashboard admin.
    public function stats(): array
    {
        return $this->db->query(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(status NOT IN (
                        'Pesanan selesai', 'Siap diambil / diantar'
                    )), 0) AS proses,
                    COALESCE(SUM(status = 'Pesanan selesai'), 0) AS selesai,
                    COALESCE(SUM(IF(status_bayar = 'Lunas', total, 0)), 0) AS pendapatan
             FROM pesanan"
        )->fetch();
    }

    // Menampilkan riwayat pesanan milik pelanggan.
    public function history(int $customerId): array
    {
        $stmt = $this->db->prepare(
            'SELECT kode_pesanan, layanan, berat, total,
                    status, status_bayar, dibuat_at
             FROM pesanan
             WHERE pelanggan_id = ?
             ORDER BY id DESC'
        );

        $stmt->execute([$customerId]);

        return $stmt->fetchAll();
    }

    // Mengambil daftar pelanggan dan ringkasan pesanannya.
    public function customers(): array
    {
        return $this->db->query(
            'SELECT p.nama, p.telepon, p.username,
                    COUNT(o.id) AS jumlah,
                    COALESCE(SUM(o.total), 0) AS total,
                    MAX(o.dibuat_at) AS terakhir
             FROM pelanggan p
             LEFT JOIN pesanan o ON p.id = o.pelanggan_id
             GROUP BY p.id, p.nama, p.telepon, p.username
             ORDER BY p.id DESC'
        )->fetchAll();
    }
}
