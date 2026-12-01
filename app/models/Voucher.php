<?php
/**
 * Model Voucher
 * Arsitektur: MVC - Model Layer + Strategy Pattern (DiskonStrategy)
 * Dokumen SDD: Bab 2.2, Bab 4.1, & Bab 4.3 (Tabel voucher)
 */

require_once dirname(__DIR__) . '/config/Database.php';
require_once dirname(__DIR__) . '/strategies/DiskonStrategy.php';

class Voucher {
    private PDO $db;

    public function __construct(?PDO $dbConnection = null) {
        $this->db = $dbConnection ?? Database::getConnection();
    }

    /**
     * Memformat baris database menjadi struktur siap pakai UI & Controller
     */
    private function formatRow(array $row): array {
        $tipe  = ($row['tipe_diskon'] ?? 'nominal') === 'persen' ? 'persen' : 'nominal';
        $nilai = (float)$row['nilai_diskon'];

        $diskonText = $tipe === 'persen'
            ? (int)$nilai . '%'
            : 'Rp' . number_format($nilai, 0, ',', '.');

        return [
            'id_voucher' => (int)$row['id_voucher'],
            'kode'       => $row['kode_voucher'],
            'judul'      => $row['judul'] ?: ('Promo ' . $row['kode_voucher']),
            'deskripsi'  => $row['deskripsi'] ?: 'Berlaku untuk pemesanan di ForKos Coffee',
            'diskon'     => $diskonText,
            'badge'      => $diskonText . ' OFF',
            'tipe'       => $tipe,
            'nilai'      => (int)$nilai,
            'minimum'    => (int)($row['min_belanja'] ?? 0),
            'status'     => ((int)$row['status_aktif'] === 1) ? 'Aktif' : 'Nonaktif'
        ];
    }

    /**
     * Mengambil seluruh voucher aktif dari tabel `voucher`
     */
    public function getActive(): array {
        $stmt = $this->db->query(
            "SELECT id_voucher, id_kasir, kode_voucher, judul, deskripsi, tipe_diskon, nilai_diskon, min_belanja, status_aktif 
             FROM voucher 
             WHERE status_aktif = 1 
             ORDER BY id_voucher ASC"
        );

        $rows = $stmt->fetchAll();
        return array_map([$this, 'formatRow'], $rows);
    }

    /**
     * Mencari voucher aktif berdasarkan kode_voucher (case-insensitive)
     */
    public function findActive(string $code): ?array {
        $cleanCode = trim($code);
        if ($cleanCode === '') {
            return null;
        }

        $stmt = $this->db->prepare(
            "SELECT id_voucher, id_kasir, kode_voucher, judul, deskripsi, tipe_diskon, nilai_diskon, min_belanja, status_aktif 
             FROM voucher 
             WHERE LOWER(kode_voucher) = LOWER(:kode) AND status_aktif = 1 
             LIMIT 1"
        );
        $stmt->execute([':kode' => $cleanCode]);
        $row = $stmt->fetch();

        return $row ? $this->formatRow($row) : null;
    }

    /**
     * Mengecek kelayakan minimum belanja voucher
     */
    public function isEligible(array $voucher, int $subtotal): bool {
        return $subtotal > 0 && $subtotal >= (int)($voucher['minimum'] ?? 0);
    }

    /**
     * Menghitung diskon menggunakan Strategy Pattern (DiskonStrategy)
     */
    public function calculateDiscount(array $voucher, int $subtotal): int {
        if (!$this->isEligible($voucher, $subtotal)) {
            return 0;
        }

        $strategy = $this->resolveStrategy($voucher['tipe'] ?? 'nominal');
        return $strategy->hitungDiskon($subtotal, (float)($voucher['nilai'] ?? 0));
    }

    /**
     * Memilih concrete strategy sesuai tipe diskon
     */
    private function resolveStrategy(string $tipe): DiskonStrategy {
        return $tipe === 'persen'
            ? new DiskonPersenStrategy()
            : new DiskonNominalStrategy();
    }
}
