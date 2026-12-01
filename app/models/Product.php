<?php
/**
 * Model Product (Katalog Produk & Kustomisasi)
 * Arsitektur: MVC - Model Layer
 * Dokumen SDD: Bab 4.1 & Bab 4.3 (Tabel produk)
 */

require_once dirname(__DIR__) . '/config/Database.php';
require_once __DIR__ . '/Outlet.php';

class Product {
    private PDO $db;
    private Outlet $outletModel;

    public function __construct(?PDO $dbConnection = null, ?Outlet $outletModel = null) {
        $this->db = $dbConnection ?? Database::getConnection();
        $this->outletModel = $outletModel ?? new Outlet($this->db);
    }

    /**
     * Mengambil daftar produk dari tabel `produk` berdasarkan outlet, kategori, dan kata kunci
     */
    public function getCatalog(
        int|string $outletIdentifier = 'gc',
        string $category = 'Semua',
        string $keyword = ''
    ): array {
        $outlet = $this->outletModel->findByIdentifier($outletIdentifier);
        $idOutlet = (int)$outlet['id_outlet'];

        $sql = "SELECT id_produk, id_outlet, nama_produk, kategori, deskripsi, harga, stok 
                FROM produk 
                WHERE id_outlet = :id_outlet";
        $params = [':id_outlet' => $idOutlet];

        if ($category !== '' && strcasecmp($category, 'Semua') !== 0) {
            $sql .= " AND LOWER(kategori) = LOWER(:kategori)";
            $params[':kategori'] = trim($category);
        }

        if (trim($keyword) !== '') {
            $sql .= " AND (nama_produk LIKE :kw1 OR deskripsi LIKE :kw2)";
            $kw = '%' . trim($keyword) . '%';
            $params[':kw1'] = $kw;
            $params[':kw2'] = $kw;
        }

        $sql .= " ORDER BY id_produk ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $result = [];
        foreach ($rows as $r) {
            $result[] = [
                'id'        => (int)$r['id_produk'],
                'id_produk' => (int)$r['id_produk'],
                'id_outlet' => (int)$r['id_outlet'],
                'nama'      => $r['nama_produk'],
                'deskripsi' => $r['deskripsi'] ?: 'Racikan spesial ForKos Coffee',
                'harga'     => (int)$r['harga'],
                'kategori'  => $r['kategori'] ?: 'Kopi',
                'stok'      => (int)$r['stok'],
                'gambar'    => 'assets/img/kopi.png'
            ];
        }

        return $result;
    }

    /**
     * Mengambil satu produk berdasarkan id_produk
     */
    public function findById(int $idProduk): ?array {
        $stmt = $this->db->prepare(
            "SELECT id_produk, id_outlet, nama_produk, kategori, deskripsi, harga, stok 
             FROM produk 
             WHERE id_produk = :id 
             LIMIT 1"
        );
        $stmt->execute([':id' => $idProduk]);
        $r = $stmt->fetch();

        if (!$r) {
            return null;
        }

        return [
            'id'        => (int)$r['id_produk'],
            'id_produk' => (int)$r['id_produk'],
            'id_outlet' => (int)$r['id_outlet'],
            'nama'      => $r['nama_produk'],
            'deskripsi' => $r['deskripsi'] ?: 'Racikan spesial ForKos Coffee',
            'harga'     => (int)$r['harga'],
            'kategori'  => $r['kategori'] ?: 'Kopi',
            'stok'      => (int)$r['stok'],
            'gambar'    => 'assets/img/kopi.png'
        ];
    }

    /**
     * Mengambil daftar kategori unik yang tersedia
     */
    public function getCategories(): array {
        return ['Semua', 'Kopi', 'Non-Kopi', 'Makanan', 'Snack'];
    }
}
