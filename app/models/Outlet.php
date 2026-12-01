<?php
/**
 * Model Outlet
 * Arsitektur: MVC - Model Layer
 * Dokumen SDD: Bab 4.1 & Bab 4.3 (Tabel outlet)
 */

require_once dirname(__DIR__) . '/config/Database.php';

class Outlet {
    private PDO $db;

    public function __construct(?PDO $dbConnection = null) {
        $this->db = $dbConnection ?? Database::getConnection();
    }

    /**
     * Mengambil seluruh data cabang outlet dari database
     */
    public function findAll(): array {
        $stmt = $this->db->query(
            "SELECT id_outlet, slug, nama_outlet, lokasi, jarak, jam_buka, estimasi 
             FROM outlet 
             ORDER BY id_outlet ASC"
        );
        return $stmt->fetchAll();
    }

    /**
     * Mencari outlet berdasarkan id_outlet (int) atau slug (string seperti 'gc', 'batu_ampar')
     */
    public function findByIdentifier(int|string|null $identifier = null): array {
        $outlets = $this->findAll();

        if ($identifier !== null && $identifier !== '') {
            foreach ($outlets as $outlet) {
                if ((string)$outlet['id_outlet'] === (string)$identifier || $outlet['slug'] === (string)$identifier) {
                    return $outlet;
                }
            }
        }

        if (!empty($outlets)) {
            return $outlets[0];
        }

        throw new RuntimeException('Data outlet belum tersedia di database.');
    }
}
