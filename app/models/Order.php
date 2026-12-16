<?php
/**
 * Model Order (Transaksi Pesanan, Detail, Pembayaran & Pelacakan)
 * Arsitektur: MVC - Model Layer (Repository Pattern)
 * Dokumen SDD: Bab 2.2, Bab 4.1, & Bab 4.3 (Tabel pesanan, detail_pesanan, pembayaran)
 */

require_once dirname(__DIR__) . '/core/Database.php';
require_once __DIR__ . '/Voucher.php';
require_once __DIR__ . '/Product.php';
require_once __DIR__ . '/Addon.php';
require_once __DIR__ . '/Cart.php';

class Order {
    private const DEFAULT_KUSTOMISASI     = 'Reguler, Gula Normal, Tanpa topping';
    private const READY_AFTER_SECONDS     = 60;  // 1 menit: Sedang Dibuat -> Siap Diambil
    private const COMPLETED_AFTER_SECONDS = 180; // 3 menit: Siap Diambil -> Selesai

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
        int $serviceFee = 0
    ): array {
        if (empty($items)) {
            throw new InvalidArgumentException('Keranjang pesanan tidak boleh kosong.');
        }

        $productModel = new Product($this->db);
        $addonModel   = new Addon($this->db);
        $voucherModel = new Voucher($this->db);

        // Hitung ulang harga asli produk & add-on dari database agar aman dari manipulasi client
        $verifiedItems = [];
        $subtotal = 0;

        foreach ($items as $it) {
            $idProduk = (int)($it['id_produk'] ?? $it['id'] ?? 0);
            $rawAddon = !empty($it['id_addon']) ? (int)$it['id_addon'] : null;
            $qty      = max(1, (int)($it['quantity'] ?? 1));
            $kust     = trim((string)($it['kustomisasi'] ?? ''));

            $prod       = $productModel->findById($idProduk);
            $addon      = ($rawAddon !== null && $rawAddon > 0) ? $addonModel->findById($rawAddon) : null;
            $idAddon    = $addon ? (int)$addon['id_addon'] : null;
            $hargaAddon = $kust !== '' ? $addonModel->sumExtraByKustomisasi($kust) : 0;
            if ($hargaAddon === 0 && $addon && $kust === '') {
                $hargaAddon = (int)$addon['harga_tambahan'];
            }

            $hargaSatuan = $prod
                ? ((int)$prod['harga'] + $hargaAddon)
                : (int)($it['harga'] ?? 25000);
            $namaProduk = $prod ? $prod['nama'] : (string)($it['nama'] ?? 'Menu Kopi');
            if ($kust === '') {
                $kust = $addon ? (string)$addon['nama_addon'] : self::DEFAULT_KUSTOMISASI;
            }
            $itemSub   = $hargaSatuan * $qty;
            $subtotal += $itemSub;

            $verifiedItems[] = [
                'id_produk'   => $prod ? $prod['id_produk'] : 1,
                'id_addon'    => $idAddon,
                'nama'        => $namaProduk,
                'quantity'    => $qty,
                'harga'       => $hargaSatuan,
                'subtotal'    => $itemSub,
                'kustomisasi' => $kust
            ];
        }

        $discount  = 0;
        $idVoucher = null;
        if ($voucher !== null && $voucherModel->isEligible($voucher, $subtotal)) {
            $discount = $voucherModel->calculateDiscount($voucher, $subtotal);
            if ($discount > 0) {
                $idVoucher = (int)$voucher['id_voucher'];
            }
        }

        $totalHarga      = max(0, $subtotal + $serviceFee - $discount);
        $kodePesanan     = 'FKS-' . date('ymd') . '-' . random_int(1000, 9999);
        $kodePengambilan = 'A ' . random_int(100, 999);
        $allowedPayments = ['qris', 'ewallet', 'transfer'];
        $cleanPayment    = in_array(strtolower($paymentMethod), $allowedPayments, true) ? strtolower($paymentMethod) : 'qris';

        $this->db->beginTransaction();

        try {
            // 1. Insert ke tabel `pesanan`
            $stmtOrder = $this->db->prepare(
                "INSERT INTO pesanan
                    (kode_pesanan, id_pengguna, id_outlet, id_voucher, subtotal, biaya_layanan, diskon, total_harga, status_pesanan, kode_pengambilan)
                 VALUES
                    (:kode, :uid, :oid, :vid, :sub, :fee, :disc, :tot, 'Sedang Dibuat', :pickup)"
            );
            $stmtOrder->execute([
                ':kode'   => $kodePesanan,
                ':uid'    => $userId,
                ':oid'    => $outletId,
                ':vid'    => $idVoucher,
                ':sub'    => $subtotal,
                ':fee'    => $serviceFee,
                ':disc'   => $discount,
                ':tot'    => $totalHarga,
                ':pickup' => $kodePengambilan
            ]);
            $pesananId = (int)$this->db->lastInsertId();

            // 2. Insert ke tabel `detail_pesanan`
            $stmtDetail = $this->db->prepare(
                "INSERT INTO detail_pesanan (id_pesanan, id_produk, id_addon, kuantitas, subtotal, kustomisasi)
                 VALUES (:pid_order, :pid_prod, :pid_addon, :qty, :sub, :kust)"
            );
            foreach ($verifiedItems as $vi) {
                $stmtDetail->execute([
                    ':pid_order' => $pesananId,
                    ':pid_prod'  => $vi['id_produk'],
                    ':pid_addon' => $vi['id_addon'],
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

            return $this->findByCodeOrId((string)$pesananId, $userId) ?? [];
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
        $sql = "SELECT p.*, TIMESTAMPDIFF(SECOND, p.created_at, NOW()) AS elapsed_seconds,
                       o.nama_outlet, o.slug AS outlet_slug,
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
     * Mencari satu pesanan berdasarkan kode_pesanan ('FKS-...') atau id_pesanan (int),
     * dengan opsi filter pemilik pesanan (`$userId`) untuk keamanan akses.
     */
    public function findByCodeOrId(string $identifier, ?int $userId = null): ?array {
        $sql = "SELECT p.*, TIMESTAMPDIFF(SECOND, p.created_at, NOW()) AS elapsed_seconds,
                       o.nama_outlet, o.slug AS outlet_slug,
                       v.kode_voucher, pb.metode_pembayaran, pb.status_pembayaran
                FROM pesanan p
                JOIN outlet o ON o.id_outlet = p.id_outlet
                LEFT JOIN voucher v ON v.id_voucher = p.id_voucher
                LEFT JOIN pembayaran pb ON pb.id_pesanan = p.id_pesanan
                WHERE (p.kode_pesanan = :kode OR p.id_pesanan = :id)";
        $params = [
            ':kode' => $identifier,
            ':id'   => ctype_digit($identifier) ? (int)$identifier : -1
        ];

        if ($userId !== null) {
            $sql .= " AND p.id_pengguna = :uid";
            $params[':uid'] = $userId;
        }

        $sql .= " LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        return $row ? $this->hydrateOrder($row) : null;
    }

    /**
     * Mengambil pesanan terbaru milik pengguna
     */
    public function getLatestOrderByUser(int $userId): ?array {
        $sql = "SELECT p.*, TIMESTAMPDIFF(SECOND, p.created_at, NOW()) AS elapsed_seconds,
                       o.nama_outlet, o.slug AS outlet_slug,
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
     * Menentukan progres status pesanan otomatis sesuai SDD Bab 3.1 (ACT-003):
     * 0-59 detik: Sedang Dibuat -> 60-179 detik: Siap Diambil -> >=180 detik: Selesai
     */
    public function resolveAutoStatus(string $currentStatus, int $elapsedSeconds): array {
        $normalized = strtolower(trim($currentStatus));
        if ($normalized === 'dibatalkan') {
            return [
                'status'   => 'Dibatalkan',
                'estimasi' => 'Pesanan dibatalkan'
            ];
        }

        if ($normalized === 'selesai' || $elapsedSeconds >= self::COMPLETED_AFTER_SECONDS) {
            return [
                'status'   => 'Selesai',
                'estimasi' => 'Pesanan telah selesai diambil'
            ];
        }

        if ($elapsedSeconds >= self::READY_AFTER_SECONDS) {
            return [
                'status'   => 'Siap Diambil',
                'estimasi' => 'Pesanan siap diambil di konter outlet'
            ];
        }

        return [
            'status'   => 'Sedang Dibuat',
            'estimasi' => 'Barista sedang meracik pesananmu'
        ];
    }

    /**
     * Melengkapi row pesanan dengan detail item dari `detail_pesanan`
     * sekaligus menyinkronkan progres status otomatis ke tabel `pesanan`.
     */
    private function hydrateOrder(array $row): array {
        $elapsedSeconds = max(0, (int)($row['elapsed_seconds'] ?? 0));
        $currentStatus  = (string)($row['status_pesanan'] ?? 'Sedang Dibuat');
        $resolved       = $this->resolveAutoStatus($currentStatus, $elapsedSeconds);

        if ($resolved['status'] !== $currentStatus) {
            $upd = $this->db->prepare("UPDATE pesanan SET status_pesanan = :status WHERE id_pesanan = :id");
            $upd->execute([
                ':status' => $resolved['status'],
                ':id'     => (int)$row['id_pesanan']
            ]);
        }
        $stmtItems = $this->db->prepare(
            "SELECT dp.id_detail, dp.id_produk, dp.id_addon, dp.kuantitas, dp.subtotal, dp.kustomisasi,
                    pr.nama_produk, pr.harga AS harga_produk
             FROM detail_pesanan dp
             JOIN produk pr ON pr.id_produk = dp.id_produk
             WHERE dp.id_pesanan = :pid
             ORDER BY dp.id_detail ASC"
        );
        $stmtItems->execute([':pid' => (int)$row['id_pesanan']]);
        $rawItems = $stmtItems->fetchAll();

        $items = [];
        foreach ($rawItems as $ri) {
            $qty       = max(1, (int)$ri['kuantitas']);
            $unitPrice = (int)round(((float)$ri['subtotal']) / $qty);
            $items[]   = [
                'id'          => (int)$ri['id_produk'],
                'id_addon'    => !empty($ri['id_addon']) ? (int)$ri['id_addon'] : null,
                'nama'        => $ri['nama_produk'],
                'quantity'    => $qty,
                'harga'       => $unitPrice,
                'subtotal'    => (int)$ri['subtotal'],
                'kustomisasi' => $ri['kustomisasi'] ?: self::DEFAULT_KUSTOMISASI
            ];
        }

        $firstItem = $items[0] ?? [
            'id'          => 1,
            'nama'        => 'Menu Kopi',
            'quantity'    => 1,
            'harga'       => (int)$row['total_harga'],
            'kustomisasi' => self::DEFAULT_KUSTOMISASI
        ];

        return [
            'id_pesanan_db'     => (int)$row['id_pesanan'],
            'id_pesanan'        => $row['kode_pesanan'] ?: ('FKS-' . $row['id_pesanan']),
            'outlet'            => $row['nama_outlet'],
            'outlet_id'         => $row['outlet_slug'] ?: (string)$row['id_outlet'],
            'status'            => $resolved['status'],
            'estimasi'          => $resolved['estimasi'],
            'pick_up_code'      => $row['kode_pengambilan'],
            'items'             => $items,
            'item_id'           => $firstItem['id'],
            'item_nama'         => $firstItem['nama'],
            'kuantitas'         => $firstItem['quantity'],
            'kustomisasi'       => $firstItem['kustomisasi'],
            'subtotal'          => (int)($row['subtotal'] ?? 0),
            'biaya_layanan'     => (int)($row['biaya_layanan'] ?? 0),
            'diskon_voucher'    => (int)($row['diskon'] ?? 0),
            'voucher'           => $row['kode_voucher'] ?? null,
            'total_harga'       => (int)$row['total_harga'],
            'pembayaran'        => $row['metode_pembayaran'] ?? 'qris',
            'status_pembayaran' => $row['status_pembayaran'] ?? 'Success',
            'created_at'        => $row['created_at']
        ];
    }
}
