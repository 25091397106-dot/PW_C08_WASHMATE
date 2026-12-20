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

    public function __construct(
        private PDO $db,
        private Service $services
    ) {}

    public function create(array $data, array $customer): array
    {
        $name = $customer['nama'];
        $phone = $customer['telepon'];

        $service = $this->services->find(
            (int)($data['layanan'] ?? 0)
        );

        $weight = filter_var(
            $data['berat'] ?? null,
            FILTER_VALIDATE_FLOAT
        );

        $pickup = isset($data['jemput']) ? 1 : 0;
        $address = $pickup ? trim($data['alamat'] ?? '') : '';
        $payment = $data['pembayaran'] ?? '';

        if (
            strlen($name) < 2 ||
            strlen($name) > 100 ||
            !preg_match('/^[0-9]{10,15}$/', $phone) ||
            !$service ||
            !$service['aktif'] ||
            $weight === false ||
            $weight < 0.1 ||
            $weight > 999 ||
            abs($weight * 10 - round($weight * 10)) > 0.00001 ||
            ($pickup && (!$address || strlen($address) > 500)) ||
            !in_array($payment, ['tunai', 'qris'], true)
        ) {
            throw new InvalidArgumentException(
                'Periksa kembali data pesanan.'
            );
        }

        $total = (int)round(
            (int)$service['harga'] * $weight +
            ($pickup ? self::PICKUP_FEE : 0)
        );

        $code = 'WM' . strtoupper(bin2hex(random_bytes(5)));

        $stmt = $this->db->prepare(
            'INSERT INTO pesanan
            (user_id, kode_pesanan, nama, telepon, layanan,
             berat, jemput, alamat, pembayaran, total)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $stmt->execute([
            $customer['id'],
            $code,
            $name,
            $phone,
            $service['nama'],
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

    public function track(string $code, int $customerId): ?array
    {
        $s = $this->db->prepare(
            'SELECT kode_pesanan, layanan, status
             FROM pesanan
             WHERE kode_pesanan = ? AND user_id = ?'
        );

        $s->execute([
            strtoupper(trim($code)),
            $customerId
        ]);

        return $s->fetch() ?: null;
    }

    public function all(
        string $search = '',
        string $status = ''
    ): array {
        $q = 'SELECT * FROM pesanan WHERE 1=1';
        $args = [];

        if ($search !== '') {
            $q .= ' AND (
                kode_pesanan LIKE ? OR
                nama LIKE ? OR
                telepon LIKE ?
            )';

            $like = '%' . $search . '%';
            $args = [$like, $like, $like];
        }

        if (in_array($status, self::STATUS, true)) {
            $q .= ' AND status = ?';
            $args[] = $status;
        }

        $s = $this->db->prepare(
            $q . ' ORDER BY id DESC'
        );

        $s->execute($args);

        return $s->fetchAll();
    }

    public function update(int $id, array $data): void
    {
        $status = $data['status'] ?? '';

        $weight = filter_var(
            $data['berat'] ?? null,
            FILTER_VALIDATE_FLOAT
        );

        if (
            $id < 1 ||
            !in_array($status, self::STATUS, true) ||
            $weight === false ||
            $weight < 0.1 ||
            $weight > 999 ||
            abs($weight * 10 - round($weight * 10)) > 0.00001
        ) {
            throw new InvalidArgumentException(
                'Data perubahan tidak valid.'
            );
        }

        $s = $this->db->prepare(
            'UPDATE pesanan
             SET berat = ?,
                 total = ROUND(
                     (SELECT harga FROM layanan
                      WHERE nama = pesanan.layanan
                      LIMIT 1) * ? +
                     IF(jemput = 1, 5000, 0)
                 ),
                 status = ?
             WHERE id = ?'
        );

        $s->execute([
            $weight,
            $weight,
            $status,
            $id
        ]);
    }

    public function stats(): array
    {
        return $this->db->query(
            "SELECT
                COUNT(*) AS total,
                COALESCE(
                    SUM(status NOT IN (
                        'Pesanan selesai',
                        'Siap diambil / diantar'
                    )), 0
                ) AS proses,
                COALESCE(
                    SUM(status = 'Pesanan selesai'), 0
                ) AS selesai,
                COALESCE(
                    SUM(
                        CASE
                            WHEN status = 'Pesanan selesai'
                            THEN total
                            ELSE 0
                        END
                    ), 0
                ) AS pendapatan
             FROM pesanan"
        )->fetch();
    }

    
public function history(int $customerId): array
{
    $s = $this->db->prepare(
        'SELECT
            kode_pesanan,
            layanan,
            berat,
            total,
            status,
            pembayaran,
            status_bayar,
            created_at
         FROM pesanan
         WHERE user_id = ?
         ORDER BY id DESC'
    );

    $s->execute([$customerId]);

    return $s->fetchAll();
}


    public function customers(): array
    {
        return $this->db->query(
            "SELECT
                u.nama,
                u.telepon,
                u.email,
                COUNT(p.id) AS jumlah,
                COALESCE(SUM(p.total), 0) AS total,
                MAX(p.created_at) AS terakhir
             FROM users u
             LEFT JOIN pesanan p ON u.id = p.user_id
             WHERE u.role = 'pelanggan'
             GROUP BY u.id, u.nama, u.telepon, u.email
             ORDER BY u.id DESC"
        )->fetchAll();
    }
}
