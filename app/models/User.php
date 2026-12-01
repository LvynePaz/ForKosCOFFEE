<?php
/**
 * Model User
 * Arsitektur: MVC - Model Layer
 * Dokumen SDD: Bab 4.1 & Bab 4.3 (Tabel pengguna)
 */

require_once dirname(__DIR__) . '/config/Database.php';

class User {
    private PDO $db;

    public function __construct(?PDO $dbConnection = null) {
        $this->db = $dbConnection ?? Database::getConnection();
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
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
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
     * Mencari pengguna berdasarkan nomor telepon atau mendaftarkan otomatis jika baru ke tabel `pengguna`
     */
    public function findOrCreateByPhone(string $rawPhone): array {
        $normalized = self::normalizePhone($rawPhone);
        if ($normalized === '') {
            throw new InvalidArgumentException('Nomor telepon tidak valid.');
        }

        $without62 = substr($normalized, 2); // 812xxx
        $withZero  = '0' . $without62;       // 0812xxx

        $stmt = $this->db->prepare(
            "SELECT id_pengguna, nama, email, no_telepon 
             FROM pengguna 
             WHERE no_telepon = :p1 OR no_telepon = :p2 OR no_telepon = :p3
             LIMIT 1"
        );
        $stmt->execute([
            ':p1' => $normalized,
            ':p2' => $without62,
            ':p3' => $withZero
        ]);
        $user = $stmt->fetch();

        if ($user) {
            return $user;
        }

        $defaultName  = 'Pelanggan ' . substr($normalized, -4);
        $defaultEmail = 'user_' . $normalized . '@forkos.local';
        $defaultPass  = password_hash('otp_login_' . $normalized, PASSWORD_DEFAULT);

        $insert = $this->db->prepare(
            "INSERT INTO pengguna (nama, email, password, no_telepon) 
             VALUES (:nama, :email, :password, :no_telepon)"
        );
        $insert->execute([
            ':nama'       => $defaultName,
            ':email'      => $defaultEmail,
            ':password'   => $defaultPass,
            ':no_telepon' => $normalized
        ]);

        return [
            'id_pengguna' => (int)$this->db->lastInsertId(),
            'nama'        => $defaultName,
            'email'       => $defaultEmail,
            'no_telepon'  => $normalized
        ];
    }

    /**
     * Memverifikasi login berbasis nomor telepon & OTP 6-digit lalu sinkronisasi ke tabel `pengguna`
     */
    public function verifyPhoneAndOtp(string $phone, string $otp): bool {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }

        $normalizedPhone = self::normalizePhone($phone);
        $otp    = preg_replace('/\D+/', '', $otp) ?? '';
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

        $user = $this->findOrCreateByPhone($normalizedPhone);
        $_SESSION['user_id']    = (int)$user['id_pengguna'];
        $_SESSION['user_name']  = $user['nama'];
        $_SESSION['user_phone'] = $normalizedPhone;

        return true;
    }

    /**
     * Mengambil ID pengguna aktif dari session (fallback ke user pertama di DB untuk demo)
     */
    public function getActiveUserId(): int {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }

        if (!empty($_SESSION['user_id'])) {
            $stmt = $this->db->prepare("SELECT id_pengguna, nama, no_telepon FROM pengguna WHERE id_pengguna = :id LIMIT 1");
            $stmt->execute([':id' => (int)$_SESSION['user_id']]);
            $found = $stmt->fetch();
            if ($found) {
                return (int)$found['id_pengguna'];
            }
        }

        $stmt = $this->db->query("SELECT id_pengguna, nama, no_telepon FROM pengguna ORDER BY id_pengguna ASC LIMIT 1");
        $first = $stmt->fetch();

        if ($first) {
            $_SESSION['user_id']   = (int)$first['id_pengguna'];
            $_SESSION['user_name'] = $first['nama'];
            return (int)$first['id_pengguna'];
        }

        $created = $this->findOrCreateByPhone('6281234567890');
        $_SESSION['user_id']   = (int)$created['id_pengguna'];
        $_SESSION['user_name'] = $created['nama'];
        return (int)$created['id_pengguna'];
    }

    /**
     * Mengambil profil pengguna saat ini dari sesi
     */
    public static function getCurrentUser(): ?array {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }

        if (empty($_SESSION['user_id'])) {
            return null;
        }

        return [
            'id'    => (int)$_SESSION['user_id'],
            'name'  => $_SESSION['user_name'] ?? 'Pelanggan',
            'phone' => $_SESSION['user_phone'] ?? ''
        ];
    }
}
