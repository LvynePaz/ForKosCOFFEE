<?php
/**
 * Model Cart (Keranjang Belanja)
 * Arsitektur: MVC - Model Layer
 * Dokumen SDD: Bab 4.1 & Bab 4.3 (Tabel keranjang & item_keranjang)
 */

require_once dirname(__DIR__) . '/config/Database.php';
require_once __DIR__ . '/Product.php';
require_once __DIR__ . '/Addon.php';

class Cart {
    private PDO $db;
    private Product $productModel;
    private Addon $addonModel;

    public function __construct(
        ?PDO $dbConnection = null,
        ?Product $productModel = null,
        ?Addon $addonModel = null
    ) {
        $this->db           = $dbConnection ?? Database::getConnection();
        $this->productModel = $productModel ?? new Product($this->db);
        $this->addonModel   = $addonModel ?? new Addon($this->db);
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

        $sql = "SELECT ik.id_item, ik.id_produk, ik.id_addon, ik.kuantitas, ik.subtotal, ik.kustomisasi,
                       p.nama_produk, p.harga AS harga_produk, p.kategori, p.id_outlet,
                       a.nama_addon, a.harga_tambahan
                FROM item_keranjang ik
                JOIN produk p ON p.id_produk = ik.id_produk
                LEFT JOIN addon a ON a.id_addon = ik.id_addon
                WHERE ik.id_keranjang = :cid
                ORDER BY ik.id_item ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':cid' => $cartId]);
        $rows = $stmt->fetchAll();

        $items = [];
        foreach ($rows as $r) {
            $unitPrice = (int)$r['harga_produk'] + (int)($r['harga_tambahan'] ?? 0);
            $qty       = max(1, (int)$r['kuantitas']);
            $itemId    = (int)$r['id_item'];

            $items[$itemId] = [
                'id'          => $itemId,
                'id_item'     => $itemId,
                'id_produk'   => (int)$r['id_produk'],
                'id_addon'    => $r['id_addon'] !== null ? (int)$r['id_addon'] : null,
                'id_outlet'   => (int)$r['id_outlet'],
                'nama'        => $r['nama_produk'],
                'harga'       => $unitPrice,
                'kategori'    => $r['kategori'] ?: 'Kopi',
                'gambar'      => 'assets/img/kopi.png',
                'quantity'    => $qty,
                'subtotal'    => $unitPrice * $qty,
                'kustomisasi' => $r['kustomisasi'] ?: ($r['nama_addon'] ?: 'Reguler • Gula Normal • Tanpa topping')
            ];
        }

        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
        $_SESSION['cart'] = $items;

        return $items;
    }

    /**
     * Menambahkan item ke tabel `item_keranjang`
     */
    public function addItem(int $userId, int $productId, ?int $addonId = null, int $qty = 1, ?string $customNote = null): bool {
        $product = $this->productModel->findById($productId);
        if (!$product) {
            return false;
        }

        $addonPrice = 0;
        $addonLabel = 'Reguler • Gula Normal • Tanpa topping';
        if ($addonId !== null && $addonId > 0) {
            $addon = $this->addonModel->findById($addonId);
            if ($addon) {
                $addonPrice = (int)$addon['harga_tambahan'];
                $addonLabel = $addon['nama_addon'];
            } else {
                $addonId = null;
            }
        } else {
            $addonId = null;
        }

        $kustomisasi = trim((string)$customNote) !== '' ? trim((string)$customNote) : $addonLabel;
        $unitPrice   = (int)$product['harga'] + $addonPrice;
        $qty         = max(1, $qty);
        $cartId      = $this->getOrCreateCartId($userId);

        // Cek apakah kombinasi produk + addon yang sama sudah ada di keranjang
        if ($addonId === null) {
            $check = $this->db->prepare(
                "SELECT id_item, kuantitas FROM item_keranjang 
                 WHERE id_keranjang = :cid AND id_produk = :pid AND id_addon IS NULL LIMIT 1"
            );
            $check->execute([':cid' => $cartId, ':pid' => $productId]);
        } else {
            $check = $this->db->prepare(
                "SELECT id_item, kuantitas FROM item_keranjang 
                 WHERE id_keranjang = :cid AND id_produk = :pid AND id_addon = :aid LIMIT 1"
            );
            $check->execute([':cid' => $cartId, ':pid' => $productId, ':aid' => $addonId]);
        }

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
                 VALUES (:cid, :pid, :aid, :qty, :sub, :kust)"
            );
            $ins->execute([
                ':cid'  => $cartId,
                ':pid'  => $productId,
                ':aid'  => $addonId,
                ':qty'  => $qty,
                ':sub'  => $unitPrice * $qty,
                ':kust' => $kustomisasi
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
            "SELECT ik.id_item, ik.kuantitas, p.harga AS harga_produk, COALESCE(a.harga_tambahan, 0) AS harga_addon
             FROM item_keranjang ik
             JOIN produk p ON p.id_produk = ik.id_produk
             LEFT JOIN addon a ON a.id_addon = ik.id_addon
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
            $unitPrice = (int)$row['harga_produk'] + (int)$row['harga_addon'];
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
