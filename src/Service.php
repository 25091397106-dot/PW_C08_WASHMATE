<?php

namespace WashMate;

use PDO;
use InvalidArgumentException;

final class Service
{
    public function __construct(private PDO $db)
    {
    }

    // Menampilkan seluruh layanan atau hanya layanan aktif
    public function all(bool $activeOnly = false): array
    {
        $sql = 'SELECT * FROM layanan';

        if ($activeOnly) {
            $sql .= ' WHERE aktif = 1';
        }

        $sql .= ' ORDER BY id';

        return $this->db->query($sql)->fetchAll();
    }

    // Mencari layanan berdasarkan ID
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM layanan WHERE id = ?'
        );

        $stmt->execute([$id]);

        return $stmt->fetch() ?: null;
    }

    // Menambah atau memperbarui data layanan
    public function save(array $data): void
    {
        $id = (int) ($data['id'] ?? 0);
        $name = trim($data['nama'] ?? '');
        $desc = trim($data['deskripsi'] ?? '');

        $rate = filter_var(
            $data['tarif'] ?? null,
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
            strlen($name) < 2
            || strlen($name) > 100
            || strlen($desc) > 255
            || !$rate
        ) {
            throw new InvalidArgumentException(
                'Data layanan tidak valid.'
            );
        }

        if ($id) {

            // Memperbarui layanan yang sudah ada
            $stmt = $this->db->prepare(
                'UPDATE layanan
                 SET nama = ?, deskripsi = ?, tarif = ?, aktif = ?
                 WHERE id = ?'
            );

            $stmt->execute([
                $name,
                $desc,
                $rate,
                $active,
                $id
            ]);

        } else {

            // Menambahkan layanan baru
            $stmt = $this->db->prepare(
                'INSERT INTO layanan (nama, deskripsi, tarif, aktif)
                 VALUES (?, ?, ?, ?)'
            );

            $stmt->execute([
                $name,
                $desc,
                $rate,
                $active
            ]);
        }
    }
}