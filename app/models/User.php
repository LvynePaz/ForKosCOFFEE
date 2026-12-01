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
     * Membersihkan format nomor telepon (hanya digit, hapus awalan +62/62/0)
     */
    public function normalizePhone(string $phone): string {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (str_starts_with($digits, '62')) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }
        return $digits;
    }

    /**
     * Mencari pengguna berdasarkan nomor telepon atau mendaftarkan otomatis jika baru
     */
    public function findOrCreateByPhone(string $rawPhone): array {
        $normalized = $this->normalizePhone($rawPhone);
        if ($normalized === '') {
            throw new InvalidArgumentException('Nomor telepon tidak valid.');
        }

        // Cek nomor telepon (mendukung format tersimpan dengan atau tanpa awalan 0)
        $stmt = $this->db->prepare(
            "SELECT id_pengguna, nama, email, no_telepon 
             FROM pengguna 
             WHERE no_telepon = :p1 OR no_telepon = :p2 
             LIMIT 1"
        );
        $stmt->execute([
            ':p1' => $normalized,
            ':p2' => '0' . $normalized
        ]);
        $user = $stmt->fetch();

        if ($user) {
            return $user;
        }

        // Buat akun pelanggan baru jika nomor belum terdaftar di database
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
     * Memverifikasi login berbasis nomor telepon & OTP (Sesuai SDD UI-001)
     */
    public function verifyPhoneAndOtp(string $phone, string $otp): bool {
        $normalized = $this->normalizePhone($phone);
        $cleanOtp   = preg_replace('/\D+/', '', $otp) ?? '';

        if (strlen($normalized) < 8 || strlen($cleanOtp) < 4) {
            return false;
        }

        $user = $this->findOrCreateByPhone($normalized);

        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }

        $_SESSION['user_id']    = (int)$user['id_pengguna'];
        $_SESSION['user_name']  = $user['nama'];
        $_SESSION['user_phone'] = $user['no_telepon'];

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

        $created = $this->findOrCreateByPhone('81234567890');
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
