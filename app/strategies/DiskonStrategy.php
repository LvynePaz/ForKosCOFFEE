<?php
/**
 * Strategy Pattern - Perhitungan Diskon Voucher
 * Arsitektur: Application Logic (Strategy Pattern)
 * Dokumen SDD: Bab 2.2 & Bab 4.1 (DiskonStrategy)
 */

interface DiskonStrategy {
    /**
     * Menghitung besaran potongan harga berdasarkan subtotal pesanan.
     */
    public function hitungDiskon(int $subtotal, float $nilaiDiskon): int;
}

class DiskonPersenStrategy implements DiskonStrategy {
    public function hitungDiskon(int $subtotal, float $nilaiDiskon): int {
        if ($subtotal <= 0 || $nilaiDiskon <= 0) {
            return 0;
        }
        $potongan = (int)floor($subtotal * ($nilaiDiskon / 100));
        return min($potongan, $subtotal);
    }
}

class DiskonNominalStrategy implements DiskonStrategy {
    public function hitungDiskon(int $subtotal, float $nilaiDiskon): int {
        if ($subtotal <= 0 || $nilaiDiskon <= 0) {
            return 0;
        }
        return min((int)round($nilaiDiskon), $subtotal);
    }
}
