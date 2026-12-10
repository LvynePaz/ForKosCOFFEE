<?php
/**
 * Model Cart (Keranjang Belanja)
 * Arsitektur: MVC - Model Layer
 * Dokumen SDD: Bab 4.1 & Bab 4.3 (Tabel keranjang & item_keranjang)
 */

require_once dirname(__DIR__) . '/config/Database.php';
require_once __DIR__ . '/Product.php';

class Cart {
    private const DEFAULT_KUSTOMISASI = 'Reguler • Gula Normal • Tanpa topping';

    private PDO $db;
    private Product $productModel;

    public function __construct(?PDO $dbConnection = null, ?Product $productModel = null) {
        $this->db           = $dbConnection ?? Database::getConnection();
        $this->productModel = $productModel ?? new Product($this->db);
    }

    /**
     * Mengambil atau membuat record keranjang milik pengguna di tabel `keranjang`
     */
    public function getOrCreateCartId(int $userId): int {
        $stmt = $this->db->prepare("SELECT id_keranjang FROM keranjang WHERE id_pengguna = :uid LIMIT 1");
        $stmt->execute([':uid' => $userId]);
        $row = $stmt->fetch();

        if ($row) {
            return (int)$row['id_keranjang'];
        }

        $insert = $this->db->prepare("INSERT INTO keranjang (id_pengguna) VALUES (:uid)");
        $insert->execute([':uid' => $userId]);
        return (int)$this->db->lastInsertId();
    }

    /**
     * Mengambil seluruh item di keranjang pengguna dari DB (sekaligus sinkronisasi ke $_SESSION['cart'])
     */
    public function getItems(int $userId): array {
        $cartId = $this->getOrCreateCartId($userId);

        $sql = "SELECT ik.id_item, ik.id_produk, ik.kuantitas, ik.subtotal, ik.kustomisasi,
                       p.nama_produk, p.harga AS harga_produk, p.kategori, p.id_outlet
                FROM item_keranjang ik
                JOIN produk p ON p.id_produk = ik.id_produk
                WHERE ik.id_keranjang = :cid
                ORDER BY ik.id_item ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':cid' => $cartId]);
        $rows = $stmt->fetchAll();

        $items = [];
        foreach ($rows as $r) {
            $unitPrice = (int)$r['harga_produk'];
            $qty       = max(1, (int)$r['kuantitas']);
            $itemId    = (int)$r['id_item'];

            $items[$itemId] = [
                'id'          => $itemId,
                'id_item'     => $itemId,
                'id_produk'   => (int)$r['id_produk'],
                'id_outlet'   => (int)$r['id_outlet'],
                'nama'        => $r['nama_produk'],
                'harga'       => $unitPrice,
                'kategori'    => $r['kategori'] ?: 'Kopi',
                'gambar'      => 'assets/img/kopi.png',
                'quantity'    => $qty,
                'subtotal'    => $unitPrice * $qty,
                'kustomisasi' => $r['kustomisasi'] ?: self::DEFAULT_KUSTOMISASI
            ];
        }

        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
        $_SESSION['cart'] = $items;

        return $items;
    }

    /**
     * Menambahkan item produk ke tabel `item_keranjang`
     */
    public function addItem(int $userId, int $productId, int $qty = 1): bool {
        $product = $this->productModel->findById($productId);
        if (!$product) {
            return false;
        }

        $unitPrice = (int)$product['harga'];
        $qty       = max(1, $qty);
        $cartId    = $this->getOrCreateCartId($userId);

        $check = $this->db->prepare(
            "SELECT id_item, kuantitas FROM item_keranjang 
             WHERE id_keranjang = :cid AND id_produk = :pid LIMIT 1"
        );
        $check->execute([':cid' => $cartId, ':pid' => $productId]);
        $existing = $check->fetch();

        if ($existing) {
            $newQty = (int)$existing['kuantitas'] + $qty;
            $upd = $this->db->prepare(
                "UPDATE item_keranjang SET kuantitas = :qty, subtotal = :sub WHERE id_item = :id"
            );
            $upd->execute([
                ':qty' => $newQty,
                ':sub' => $unitPrice * $newQty,
                ':id'  => (int)$existing['id_item']
            ]);
        } else {
            $ins = $this->db->prepare(
                "INSERT INTO item_keranjang (id_keranjang, id_produk, id_addon, kuantitas, subtotal, kustomisasi) 
                 VALUES (:cid, :pid, NULL, :qty, :sub, :kust)"
            );
            $ins->execute([
                ':cid'  => $cartId,
                ':pid'  => $productId,
                ':qty'  => $qty,
                ':sub'  => $unitPrice * $qty,
                ':kust' => self::DEFAULT_KUSTOMISASI
            ]);
        }

        $this->getItems($userId);
        return true;
    }

    /**
     * Mengubah kuantitas item di tabel `item_keranjang` (+1 atau -1; hapus jika <= 0)
     */
    public function updateItemQuantity(int $userId, int $itemId, int $delta): void {
        $cartId = $this->getOrCreateCartId($userId);

        $stmt = $this->db->prepare(
            "SELECT ik.id_item, ik.kuantitas, p.harga AS harga_produk
             FROM item_keranjang ik
             JOIN produk p ON p.id_produk = ik.id_produk
             WHERE ik.id_item = :id AND ik.id_keranjang = :cid
             LIMIT 1"
        );
        $stmt->execute([':id' => $itemId, ':cid' => $cartId]);
        $row = $stmt->fetch();

        if (!$row) {
            return;
        }

        $newQty = (int)$row['kuantitas'] + $delta;
        if ($newQty <= 0) {
            $del = $this->db->prepare("DELETE FROM item_keranjang WHERE id_item = :id AND id_keranjang = :cid");
            $del->execute([':id' => $itemId, ':cid' => $cartId]);
        } else {
            $unitPrice = (int)$row['harga_produk'];
            $upd = $this->db->prepare(
                "UPDATE item_keranjang SET kuantitas = :qty, subtotal = :sub WHERE id_item = :id AND id_keranjang = :cid"
            );
            $upd->execute([
                ':qty' => $newQty,
                ':sub' => $unitPrice * $newQty,
                ':id'  => $itemId,
                ':cid' => $cartId
            ]);
        }

        $this->getItems($userId);
    }

    /**
     * Mengosongkan seluruh isi keranjang pengguna
     */
    public function clearCart(int $userId): void {
        $cartId = $this->getOrCreateCartId($userId);
        $del = $this->db->prepare("DELETE FROM item_keranjang WHERE id_keranjang = :cid");
        $del->execute([':cid' => $cartId]);

        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
        $_SESSION['cart'] = [];
    }
}
