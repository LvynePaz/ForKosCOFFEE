<?php
/**
 * Model Addon
 * Arsitektur: MVC - Model Layer
 * Dokumen SDD: Bab 4.1 & Bab 4.3 (Tabel addon)
 */

require_once dirname(__DIR__) . '/core/Database.php';

class Addon {
    private PDO $db;

    public function __construct(?PDO $dbConnection = null) {
        $this->db = $dbConnection ?? Database::getConnection();
    }

    /**
     * Mengambil seluruh opsi kustomisasi / add-on dari database
     */
    public function findAll(): array {
        $stmt = $this->db->query("SELECT id_addon, nama_addon, harga_tambahan FROM addon ORDER BY id_addon ASC");
        return $stmt->fetchAll();
    }

    /**
     * Mengambil satu add-on berdasarkan ID
     */
    public function findById(int $idAddon): ?array {
        $stmt = $this->db->prepare("SELECT id_addon, nama_addon, harga_tambahan FROM addon WHERE id_addon = :id LIMIT 1");
        $stmt->execute([':id' => $idAddon]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Mengambil beberapa add-on sekaligus berdasarkan daftar ID (urutan sesuai id_addon)
     */
    public function findByIds(array $ids): array {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids), fn(int $v): bool => $v > 0)));
        if (empty($cleanIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
        $stmt = $this->db->prepare(
            "SELECT id_addon, nama_addon, harga_tambahan FROM addon WHERE id_addon IN ($placeholders) ORDER BY id_addon ASC"
        );
        $stmt->execute($cleanIds);
        return $stmt->fetchAll();
    }

    /**
     * Menghitung total biaya tambahan berdasar label kustomisasi dari tabel `addon`
     */
    public function sumExtraByKustomisasi(string $kustomisasi): int {
        $normalized = str_replace([' • ', '•'], ', ', trim($kustomisasi));
        if ($normalized === '') {
            return 0;
        }

        $total = 0;
        foreach ($this->findAll() as $ad) {
            $extra = (int)($ad['harga_tambahan'] ?? 0);
            if ($extra <= 0) {
                continue;
            }
            $name = str_replace([' • ', '•'], ', ', trim((string)$ad['nama_addon']));
            if ($name !== '' && stripos($normalized, $name) !== false) {
                $total += $extra;
            }
        }

        return $total;
    }
}
