<?php
/**
 * Controller AuthController
 * Arsitektur: MVC - Controller Layer
 * Dokumen SDD: Bab 1.4 & Bab 3.2 (SEQ-001 Autentikasi Pengguna)
 */

require_once dirname(__DIR__) . '/models/User.php';

class AuthController {
    private User $userModel;

    public function __construct(?User $model = null) {
        $this->userModel = $model ?? new User();
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
    }

    /**
     * Menampilkan formulir login (UI-001)
     */
    public function showLoginForm(string $message = ""): void {
        $otpSent = !empty($_SESSION['otp_auth']['phone']) && time() <= (int)($_SESSION['otp_auth']['expires_at'] ?? 0);
        $notice = '';
        if ($message === '' && !empty($_SESSION['login_notice'])) {
            $notice = (string)$_SESSION['login_notice'];
            unset($_SESSION['login_notice']);
        }

        $this->renderView('login', [
            'title'   => 'Login - ForKos Coffee',
            'message' => $message,
            'notice'  => $notice,
            'otpSent' => $otpSent
        ]);
    }

    /**
     * Membuat OTP 6 digit lalu mengirimkannya ke WhatsApp pengguna lewat API Fonnte.
     */
    public function sendOtp(): void {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->jsonResponse(['ok' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $normalizedPhone = User::normalizePhone(trim((string)($_POST['phone'] ?? '')));
        if ($normalizedPhone === '') {
            $this->jsonResponse(['ok' => false, 'message' => 'Nomor WhatsApp tidak valid.'], 400);
            return;
        }

        $existing = $_SESSION['otp_auth'] ?? null;
        if (
            is_array($existing) &&
            ($existing['phone'] ?? '') === $normalizedPhone &&
            (time() - (int)($existing['sent_at'] ?? 0)) < 30
        ) {
            $wait = 30 - (time() - (int)$existing['sent_at']);
            $this->jsonResponse(['ok' => false, 'message' => "Tunggu {$wait} detik sebelum kirim ulang OTP."], 429);
            return;
        }

        $token = $this->getFonnteToken();
        if ($token === '') {
            $this->jsonResponse(['ok' => false, 'message' => 'Token Fonnte belum diisi di config/fonnte.php.'], 500);
            return;
        }

        $otp    = $this->userModel->generateAndStoreOtp($normalizedPhone);
        $pesan  = "Kode OTP ForKos Coffee Anda: *{$otp}*\nBerlaku 5 menit. Jangan bagikan kode ini ke siapa pun.";
        $result = $this->sendViaFonnte($token, $normalizedPhone, $pesan);

        if (!$result['ok']) {
            unset($_SESSION['otp_auth']);
            $this->jsonResponse(['ok' => false, 'message' => $result['message']], 502);
            return;
        }

        $this->jsonResponse(['ok' => true, 'message' => 'Kode OTP sudah dikirim ke WhatsApp Anda.']);
    }

    /**
     * Memproses verifikasi login dan OTP terhadap sesi OTP & tabel `pengguna`
     */
    public function login(): void {
        $phone    = trim($_POST["phone"] ?? "");
        $otpArray = $_POST["otp"] ?? [];
        $otp      = is_array($otpArray) ? implode("", $otpArray) : (string)$otpArray;
        $cleanOtp = preg_replace('/\D+/', '', $otp) ?? '';

        if (User::normalizePhone($phone) === '') {
            $this->showLoginForm("Nomor telepon tidak valid.");
            return;
        }

        if (strlen($cleanOtp) !== 6) {
            $this->showLoginForm("Kode OTP harus 6 digit lengkap.");
            return;
        }

        try {
            if ($this->userModel->verifyPhoneAndOtp($phone, $cleanOtp)) {
                $redirect = $_SESSION['redirect_after_login'] ?? 'index.php?page=home';
                unset($_SESSION['redirect_after_login'], $_SESSION['login_notice']);
                if (!is_string($redirect) || !str_starts_with($redirect, 'index.php')) {
                    $redirect = 'index.php?page=home';
                }
                header("Location: " . $redirect);
                exit;
            }
        } catch (Throwable $e) {
            $this->showLoginForm("Gagal memproses login: " . $e->getMessage());
            return;
        }

        $this->showLoginForm("Kode verifikasi OTP salah atau kedaluwarsa.");
    }

    /**
     * Keluar dari sesi (Logout)
     */
    public function logout(): void {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
        $_SESSION = [];
        session_destroy();
        header("Location: index.php?page=login");
        exit;
    }

    protected function getFonnteToken(): string {
        $configFile = dirname(__DIR__, 2) . '/config/fonnte.php';
        if (!file_exists($configFile)) {
            return '';
        }

        $config = require $configFile;
        return is_array($config) ? trim((string)($config['token'] ?? '')) : '';
    }

    protected function sendViaFonnte(string $token, string $target, string $message): array {
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'message' => 'Ekstensi PHP cURL belum aktif.'];
        }

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL            => 'https://api.fonnte.com/send',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_CUSTOMREQUEST  => 'POST',
            CURLOPT_POSTFIELDS     => [
                'target'      => $target,
                'message'     => $message,
                'countryCode' => '62',
            ],
            CURLOPT_HTTPHEADER     => [
                'Authorization: ' . $token,
            ],
        ]);

        $response  = curl_exec($curl);
        $curlError = curl_error($curl);
        curl_close($curl);

        if ($response === false || $curlError !== '') {
            return ['ok' => false, 'message' => 'Gagal menghubungi Fonnte: ' . $curlError];
        }

        $decoded = json_decode((string)$response, true);
        if (!is_array($decoded) || empty($decoded['status'])) {
            $reason = is_array($decoded) ? (string)($decoded['reason'] ?? $decoded['detail'] ?? 'Token atau target ditolak Fonnte.') : 'Respons Fonnte tidak valid.';
            return ['ok' => false, 'message' => $reason];
        }

        return ['ok' => true, 'message' => 'Terkirim'];
    }

    private function jsonResponse(array $payload, int $statusCode = 200): void {
        if (!headers_sent()) {
            http_response_code($statusCode);
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode($payload);
    }

    private function renderView(string $viewName, array $data = []): void {
        extract($data);
        $fullPath = dirname(__DIR__) . '/views/' . $viewName . '.php';

        if (!file_exists($fullPath)) {
            die("File view tidak ditemukan: " . htmlspecialchars($fullPath));
        }

        require $fullPath;
    }
}
