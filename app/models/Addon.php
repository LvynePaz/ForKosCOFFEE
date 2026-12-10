<?php
/**
 * Model Addon
 * Arsitektur: MVC - Model Layer
 * Dokumen SDD: Bab 4.1 & Bab 4.3 (Tabel addon)
 */

require_once dirname(__DIR__) . '/config/Database.php';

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
}
