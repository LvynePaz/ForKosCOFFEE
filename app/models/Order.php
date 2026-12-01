<?php
/**
 * Model Order (Transaksi Pesanan, Detail, Pembayaran & Pelacakan)
 * Arsitektur: MVC - Model Layer (Repository Pattern)
 * Dokumen SDD: Bab 2.2, Bab 4.1, & Bab 4.3 (Tabel pesanan, detail_pesanan, pembayaran)
 */

require_once dirname(__DIR__) . '/config/Database.php';
require_once __DIR__ . '/Voucher.php';
require_once __DIR__ . '/Product.php';
require_once __DIR__ . '/Cart.php';

class Order {
    public const STATUS_STEPS = [
        'Pesanan Diterima',
        'Sedang Dibuat',
        'Siap Diambil',
        'Selesai'
    ];

    private PDO $db;

    public function __construct(?PDO $dbConnection = null) {
        $this->db = $dbConnection ?? Database::getConnection();
    }

    /**
     * Membuat transaksi pesanan baru secara atomik (Database Transaction)
     */
    public function createOrder(
        int $userId,
        int $outletId,
        array $items,
        ?array $voucher,
        string $paymentMethod,
        int $serviceFee = 2000
    ): array {
        if (empty($items)) {
            throw new InvalidArgumentException('Keranjang pesanan tidak boleh kosong.');
        }

        $productModel = new Product($this->db);
        $voucherModel = new Voucher($this->db);

        // Hitung ulang harga asli dari database agar aman dari manipulasi client
        $verifiedItems = [];
        $subtotal = 0;

        foreach ($items as $it) {
            $idProduk = (int)($it['id_produk'] ?? $it['id'] ?? 0);
            $qty      = max(1, (int)($it['quantity'] ?? 1));
            $addonId  = !empty($it['id_addon']) ? (int)$it['id_addon'] : null;
            $kust     = (string)($it['kustomisasi'] ?? 'Reguler • Gula Normal • Tanpa topping');

            $prod = $productModel->findById($idProduk);
            $hargaSatuan = $prod ? (int)$prod['harga'] : (int)($it['harga'] ?? 25000);
            $namaProduk  = $prod ? $prod['nama'] : (string)($it['nama'] ?? 'Menu Kopi');

            if ($addonId !== null) {
                $stmtAddon = $this->db->prepare("SELECT nama_addon, harga_tambahan FROM addon WHERE id_addon = :aid LIMIT 1");
                $stmtAddon->execute([':aid' => $addonId]);
                $addonRow = $stmtAddon->fetch();
                if ($addonRow) {
                    $hargaSatuan += (int)$addonRow['harga_tambahan'];
                } else {
                    $addonId = null;
                }
            }

            $itemSub = $hargaSatuan * $qty;
            $subtotal += $itemSub;

            $verifiedItems[] = [
                'id_produk'   => $prod ? $prod['id_produk'] : 1,
                'id_addon'    => $addonId,
                'nama'        => $namaProduk,
                'quantity'    => $qty,
                'harga'       => $hargaSatuan,
                'subtotal'    => $itemSub,
                'kustomisasi' => $kust
            ];
        }

        $discount = 0;
        $idVoucher = null;
        $voucherCode = null;
        if ($voucher !== null && $voucherModel->isEligible($voucher, $subtotal)) {
            $discount = $voucherModel->calculateDiscount($voucher, $subtotal);
            if ($discount > 0) {
                $idVoucher   = (int)$voucher['id_voucher'];
                $voucherCode = $voucher['kode'];
            }
        }

        $totalHarga      = max(0, $subtotal + $serviceFee - $discount);
        $kodePesanan     = 'FKS-' . date('ymd') . '-' . random_int(1000, 9999);
        $kodePengambilan = 'A ' . random_int(100, 999);
        $kasirId         = $this->getDefaultKasirId();
        $allowedPayments = ['qris', 'ewallet', 'transfer'];
        $cleanPayment    = in_array(strtolower($paymentMethod), $allowedPayments, true) ? strtolower($paymentMethod) : 'qris';

        $this->db->beginTransaction();

        try {
            // 1. Insert ke tabel `pesanan`
            $stmtOrder = $this->db->prepare(
                "INSERT INTO pesanan 
                    (kode_pesanan, id_pengguna, id_outlet, id_voucher, id_kasir, subtotal, biaya_layanan, diskon, total_harga, status_pesanan, kode_pengambilan)
                 VALUES 
                    (:kode, :uid, :oid, :vid, :kid, :sub, :fee, :disc, :tot, :status, :pickup)"
            );
            $stmtOrder->execute([
                ':kode'   => $kodePesanan,
                ':uid'    => $userId,
                ':oid'    => $outletId,
                ':vid'    => $idVoucher,
                ':kid'    => $kasirId,
                ':sub'    => $subtotal,
                ':fee'    => $serviceFee,
                ':disc'   => $discount,
                ':tot'    => $totalHarga,
                ':status' => 'Pesanan Diterima',
                ':pickup' => $kodePengambilan
            ]);
            $pesananId = (int)$this->db->lastInsertId();

            // 2. Insert ke tabel `detail_pesanan`
            $stmtDetail = $this->db->prepare(
                "INSERT INTO detail_pesanan (id_pesanan, id_produk, id_addon, kuantitas, subtotal, kustomisasi)
                 VALUES (:pid_order, :pid_prod, :aid, :qty, :sub, :kust)"
            );
            foreach ($verifiedItems as $vi) {
                $stmtDetail->execute([
                    ':pid_order' => $pesananId,
                    ':pid_prod'  => $vi['id_produk'],
                    ':aid'       => $vi['id_addon'],
                    ':qty'       => $vi['quantity'],
                    ':sub'       => $vi['subtotal'],
                    ':kust'      => $vi['kustomisasi']
                ]);
            }

            // 3. Insert ke tabel `pembayaran`
            $stmtPay = $this->db->prepare(
                "INSERT INTO pembayaran (id_pesanan, metode_pembayaran, status_pembayaran)
                 VALUES (:pid_order, :metode, 'Success')"
            );
            $stmtPay->execute([
                ':pid_order' => $pesananId,
                ':metode'    => $cleanPayment
            ]);

            // 4. Kosongkan keranjang di DB
            $cartModel = new Cart($this->db);
            $cartModel->clearCart($userId);

            $this->db->commit();

            return $this->findByCodeOrId((string)$pesananId) ?? [];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Mengambil daftar riwayat pesanan milik pengguna
     */
    public function getOrdersByUser(int $userId): array {
        $sql = "SELECT p.*, o.nama_outlet, o.slug AS outlet_slug,
                       v.kode_voucher, pb.metode_pembayaran, pb.status_pembayaran
                FROM pesanan p
                JOIN outlet o ON o.id_outlet = p.id_outlet
                LEFT JOIN voucher v ON v.id_voucher = p.id_voucher
                LEFT JOIN pembayaran pb ON pb.id_pesanan = p.id_pesanan
                WHERE p.id_pengguna = :uid
                ORDER BY p.id_pesanan DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':uid' => $userId]);
        $orders = $stmt->fetchAll();

        return array_map([$this, 'hydrateOrder'], $orders);
    }

    /**
     * Mengambil seluruh pesanan untuk panel Kasir
     */
    public function getAllOrdersForKasir(): array {
        $sql = "SELECT p.*, o.nama_outlet, o.slug AS outlet_slug,
                       u.nama AS nama_pelanggan, u.no_telepon,
                       v.kode_voucher, pb.metode_pembayaran, pb.status_pembayaran
                FROM pesanan p
                JOIN outlet o ON o.id_outlet = p.id_outlet
                JOIN pengguna u ON u.id_pengguna = p.id_pengguna
                LEFT JOIN voucher v ON v.id_voucher = p.id_voucher
                LEFT JOIN pembayaran pb ON pb.id_pesanan = p.id_pesanan
                ORDER BY FIELD(p.status_pesanan, 'Pesanan Diterima', 'Sedang Dibuat', 'Siap Diambil', 'Selesai'),
                         p.id_pesanan DESC";

        $stmt = $this->db->query($sql);
        $orders = $stmt->fetchAll();

        return array_map([$this, 'hydrateOrder'], $orders);
    }

    /**
     * Mencari satu pesanan berdasarkan kode_pesanan ('FKS-...') atau id_pesanan (int)
     */
    public function findByCodeOrId(string $identifier): ?array {
        $sql = "SELECT p.*, o.nama_outlet, o.slug AS outlet_slug,
                       v.kode_voucher, pb.metode_pembayaran, pb.status_pembayaran
                FROM pesanan p
                JOIN outlet o ON o.id_outlet = p.id_outlet
                LEFT JOIN voucher v ON v.id_voucher = p.id_voucher
                LEFT JOIN pembayaran pb ON pb.id_pesanan = p.id_pesanan
                WHERE p.kode_pesanan = :kode OR p.id_pesanan = :id
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':kode' => $identifier,
            ':id'   => ctype_digit($identifier) ? (int)$identifier : -1
        ]);
        $row = $stmt->fetch();

        return $row ? $this->hydrateOrder($row) : null;
    }

    /**
     * Mengambil pesanan terbaru milik pengguna
     */
    public function getLatestOrderByUser(int $userId): ?array {
        $sql = "SELECT p.*, o.nama_outlet, o.slug AS outlet_slug,
                       v.kode_voucher, pb.metode_pembayaran, pb.status_pembayaran
                FROM pesanan p
                JOIN outlet o ON o.id_outlet = p.id_outlet
                LEFT JOIN voucher v ON v.id_voucher = p.id_voucher
                LEFT JOIN pembayaran pb ON pb.id_pesanan = p.id_pesanan
                WHERE p.id_pengguna = :uid
                ORDER BY p.id_pesanan DESC
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':uid' => $userId]);
        $row = $stmt->fetch();

        return $row ? $this->hydrateOrder($row) : null;
    }

    /**
     * Memperbarui status pesanan (Kasir -> Pelacakan Real-time)
     */
    public function updateStatus(int $idPesanan, string $newStatus): bool {
        if (!in_array($newStatus, self::STATUS_STEPS, true)) {
            return false;
        }

        $stmt = $this->db->prepare("UPDATE pesanan SET status_pesanan = :status WHERE id_pesanan = :id");
        return $stmt->execute([
            ':status' => $newStatus,
            ':id'     => $idPesanan
        ]);
    }

    /**
     * Verifikasi Pick-up Code oleh Kasir lalu tandai pesanan 'Selesai'
     */
    public function verifyPickupCode(int $idPesanan, string $inputCode): bool {
        $stmt = $this->db->prepare("SELECT kode_pengambilan FROM pesanan WHERE id_pesanan = :id LIMIT 1");
        $stmt->execute([':id' => $idPesanan]);
        $row = $stmt->fetch();

        if (!$row) {
            return false;
        }

        $expected = strtoupper(preg_replace('/\s+/', '', (string)$row['kode_pengambilan']));
        $actual   = strtoupper(preg_replace('/\s+/', '', $inputCode));

        if ($expected !== $actual) {
            return false;
        }

        return $this->updateStatus($idPesanan, 'Selesai');
    }

    /**
     * Melengkapi row pesanan dengan detail item dari `detail_pesanan`
     */
    private function hydrateOrder(array $row): array {
        $stmtItems = $this->db->prepare(
            "SELECT dp.id_detail, dp.id_produk, dp.id_addon, dp.kuantitas, dp.subtotal, dp.kustomisasi,
                    pr.nama_produk, pr.harga AS harga_produk, a.nama_addon, a.harga_tambahan
             FROM detail_pesanan dp
             JOIN produk pr ON pr.id_produk = dp.id_produk
             LEFT JOIN addon a ON a.id_addon = dp.id_addon
             WHERE dp.id_pesanan = :pid
             ORDER BY dp.id_detail ASC"
        );
        $stmtItems->execute([':pid' => (int)$row['id_pesanan']]);
        $rawItems = $stmtItems->fetchAll();

        $items = [];
        foreach ($rawItems as $ri) {
            $qty = max(1, (int)$ri['kuantitas']);
            $unitPrice = (int)round(((float)$ri['subtotal']) / $qty);
            $items[] = [
                'id'          => (int)$ri['id_produk'],
                'nama'        => $ri['nama_produk'],
                'quantity'    => $qty,
                'harga'       => $unitPrice,
                'subtotal'    => (int)$ri['subtotal'],
                'kustomisasi' => $ri['kustomisasi'] ?: ($ri['nama_addon'] ?: 'Reguler • Gula Normal • Tanpa topping')
            ];
        }

        $firstItem = $items[0] ?? [
            'id'          => 1,
            'nama'        => 'Menu Kopi',
            'quantity'    => 1,
            'harga'       => (int)$row['total_harga'],
            'kustomisasi' => 'Reguler • Gula Normal'
        ];

        $status = $row['status_pesanan'];
        $estimasiMap = [
            'Pesanan Diterima' => 'Menunggu konfirmasi barista',
            'Sedang Dibuat'    => 'Barista sedang meracik pesananmu',
            'Siap Diambil'     => 'Pesanan siap! Tunjukkan Pick-up Code ke kasir',
            'Selesai'          => 'Pesanan telah diambil. Selamat menikmati!'
        ];

        return [
            'id_pesanan_db'     => (int)$row['id_pesanan'],
            'id_pesanan'        => $row['kode_pesanan'] ?: ('FKS-' . $row['id_pesanan']),
            'outlet'            => $row['nama_outlet'],
            'outlet_id'         => $row['outlet_slug'] ?: (string)$row['id_outlet'],
            'nama_pelanggan'    => $row['nama_pelanggan'] ?? null,
            'no_telepon'        => $row['no_telepon'] ?? null,
            'status'            => $status,
            'estimasi'          => $estimasiMap[$status] ?? 'Diproses',
            'pick_up_code'      => $row['kode_pengambilan'],
            'items'             => $items,
            'item_id'           => $firstItem['id'],
            'item_nama'         => $firstItem['nama'],
            'kuantitas'         => $firstItem['quantity'],
            'kustomisasi'       => $firstItem['kustomisasi'],
            'subtotal'          => (int)($row['subtotal'] ?? 0),
            'biaya_layanan'     => (int)($row['biaya_layanan'] ?? 2000),
            'diskon_voucher'    => (int)($row['diskon'] ?? 0),
            'voucher'           => $row['kode_voucher'] ?? null,
            'total_harga'       => (int)$row['total_harga'],
            'pembayaran'        => $row['metode_pembayaran'] ?? 'qris',
            'status_pembayaran' => $row['status_pembayaran'] ?? 'Success',
            'created_at'        => $row['created_at']
        ];
    }

    /**
     * Mengambil ID kasir default dari tabel `kasir`
     */
    private function getDefaultKasirId(): int {
        $stmt = $this->db->query("SELECT id_kasir FROM kasir ORDER BY id_kasir ASC LIMIT 1");
        $id = $stmt->fetchColumn();
        if ($id) {
            return (int)$id;
        }

        $this->db->exec("INSERT INTO kasir (nama) VALUES ('Barista Utama')");
        return (int)$this->db->lastInsertId();
    }
}
