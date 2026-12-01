<?php
/**
 * Model User
 * Arsitektur: MVC - Model Layer
 * Dokumen SDD: Bab 4.1 & Bab 4.3 (Tabel pengguna)
 */

require_once dirname(__DIR__) . '/config/Database.php';

class User {
    private ?PDO $db;

    public function __construct(?PDO $dbConnection = null) {
        $this->db = $dbConnection;
    }

    /**
     * Menormalkan nomor HP Indonesia ke format 628xxx (atau string kosong jika tidak valid).
     */
    public static function normalizePhone(string $phone): string {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (!str_starts_with($digits, '62')) {
            $digits = '62' . $digits;
        }

        $len = strlen($digits);
        return ($len >= 10 && $len <= 15) ? $digits : '';
    }

    /**
     * Membuat OTP acak 6 digit dan menyimpannya sementara di sesi (berlaku 5 menit).
     */
    public function generateAndStoreOtp(string $normalizedPhone): string {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $_SESSION['otp_auth'] = [
            'phone'      => $normalizedPhone,
            'code_hash'  => password_hash($otp, PASSWORD_DEFAULT),
            'expires_at' => time() + 300,
            'sent_at'    => time(),
            'attempts'   => 0,
        ];

        return $otp;
    }

    /**
     * Memverifikasi login berbasis nomor telepon & OTP (Sesuai SDD UI-001)
     */
    public function verifyPhoneAndOtp(string $phone, string $otp): bool {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $normalizedPhone = self::normalizePhone($phone);
        $otp = preg_replace('/\D+/', '', $otp) ?? '';
        $record = $_SESSION['otp_auth'] ?? null;

        if ($normalizedPhone === '' || strlen($otp) !== 6 || !is_array($record)) {
            return false;
        }

        if (time() > (int)($record['expires_at'] ?? 0) || !hash_equals((string)($record['phone'] ?? ''), $normalizedPhone)) {
            unset($_SESSION['otp_auth']);
            return false;
        }

        if ((int)($record['attempts'] ?? 0) >= 5) {
            unset($_SESSION['otp_auth']);
            return false;
        }

        if (!password_verify($otp, (string)($record['code_hash'] ?? ''))) {
            $_SESSION['otp_auth']['attempts'] = (int)($record['attempts'] ?? 0) + 1;
            return false;
        }

        unset($_SESSION['otp_auth']);
        $_SESSION['user_phone'] = $normalizedPhone;
        $_SESSION['user_name']  = 'Cikocut';
        $_SESSION['user_id']    = 1;

        return true;
    }

    /**
     * Mengambil profil pengguna saat ini dari sesi
     */
    public static function getCurrentUser(): ?array {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['user_phone'])) {
            return null;
        }

        return [
            'id'    => $_SESSION['user_id'] ?? 1,
            'name'  => $_SESSION['user_name'] ?? 'Pelanggan',
            'phone' => $_SESSION['user_phone']
        ];
    }
}
