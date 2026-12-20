<?php
namespace WashMate;
use PDO;
use InvalidArgumentException;

final class Service
{
    public function __construct(private PDO $db) {}

    public function all(bool $activeOnly = false): array
    {
        return $this->db->query(
            'SELECT * FROM layanan' .
            ($activeOnly ? ' WHERE aktif=1' : '') .
            ' ORDER BY id'
        )->fetchAll();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare(
            'SELECT * FROM layanan WHERE id=?'
        );

        $s->execute([$id]);

        return $s->fetch() ?: null;
    }

    public function save(array $data): void
    {
        $id = (int)($data['id'] ?? 0);
        $name = trim($data['nama'] ?? '');
        $desc = trim($data['deskripsi'] ?? '');

        $rate = filter_var(
            $data['tarif'] ?? $data['harga'] ?? null,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                    'max_range' => 1000000
                ]
            ]
        );

        $active = isset($data['aktif']) ? 1 : 0;

        if (
            strlen($name) < 2 ||
            strlen($name) > 100 ||
            strlen($desc) > 255 ||
            $rate === false
        ) {
            throw new InvalidArgumentException(
                'Data layanan tidak valid.'
            );
        }

        if ($id > 0) {
            $s = $this->db->prepare(
                'UPDATE layanan
                 SET nama=?, deskripsi=?, harga=?, aktif=?
                 WHERE id=?'
            );

            $s->execute([
                $name,
                $desc,
                $rate,
                $active,
                $id
            ]);

        } else {
            $kode = 'SRV-' . strtoupper(
                bin2hex(random_bytes(4))
            );

            $s = $this->db->prepare(
                'INSERT INTO layanan
                (kode, nama, harga, deskripsi, aktif)
                VALUES (?, ?, ?, ?, ?)'
            );

            $s->execute([
                $kode,
                $name,
                $rate,
                $desc,
                $active
            ]);
        }
    }
}
