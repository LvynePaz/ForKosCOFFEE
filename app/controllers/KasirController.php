<?php
/**
 * Controller KasirController
 * Arsitektur: MVC - Controller Layer
 * Dokumen SDD: Bab 3.1 (ACT-003), Bab 3.2 (SEQ-003), & Bab 4.1 (Kelas Kasir)
 */

require_once dirname(__DIR__) . '/models/Order.php';

class KasirController {
    private Order $orderModel;

    public function __construct(?Order $orderModel = null) {
        $this->orderModel = $orderModel ?? new Order();
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /**
     * Menampilkan daftar pesanan masuk untuk Kasir / Barista Outlet
     */
    public function index(): void {
        $orders = $this->orderModel->getAllOrdersForKasir();

        $flashMessage = $_SESSION['kasir_flash_message'] ?? '';
        $flashType    = $_SESSION['kasir_flash_type'] ?? 'success';
        unset($_SESSION['kasir_flash_message'], $_SESSION['kasir_flash_type']);

        $this->renderView('kasir', [
            'userName'     => $_SESSION['user_name'] ?? 'Barista Kasir',
            'orders'       => $orders,
            'statusSteps'  => Order::STATUS_STEPS,
            'flashMessage' => $flashMessage,
            'flashType'    => $flashType
        ]);
    }

    /**
     * Mengubah status pengerjaan minuman (POST)
     */
    public function updateStatus(): void {
        $idPesanan = filter_input(INPUT_POST, 'id_pesanan', FILTER_VALIDATE_INT);
        $newStatus = trim((string)($_POST['status_pesanan'] ?? ''));

        if ($idPesanan && $this->orderModel->updateStatus((int)$idPesanan, $newStatus)) {
            $_SESSION['kasir_flash_message'] = "Status pesanan diperbarui menjadi '{$newStatus}'.";
            $_SESSION['kasir_flash_type']    = 'success';
        } else {
            $_SESSION['kasir_flash_message'] = 'Gagal memperbarui status pesanan.';
            $_SESSION['kasir_flash_type']    = 'danger';
        }

        header('Location: index.php?page=kasir');
        exit;
    }

    /**
     * Verifikasi Pick-up Code dari pelanggan lalu selesaikan pesanan (POST)
     */
    public function verifyPickup(): void {
        $idPesanan  = filter_input(INPUT_POST, 'id_pesanan', FILTER_VALIDATE_INT);
        $pickupCode = trim((string)($_POST['kode_pengambilan'] ?? ''));

        if ($idPesanan && $pickupCode !== '' && $this->orderModel->verifyPickupCode((int)$idPesanan, $pickupCode)) {
            $_SESSION['kasir_flash_message'] = 'Pick-up Code terverifikasi! Pesanan ditandai Selesai.';
            $_SESSION['kasir_flash_type']    = 'success';
        } else {
            $_SESSION['kasir_flash_message'] = 'Pick-up Code tidak cocok! Periksa kembali kode pelanggan.';
            $_SESSION['kasir_flash_type']    = 'danger';
        }

        header('Location: index.php?page=kasir');
        exit;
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
