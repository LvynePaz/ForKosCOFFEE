<?php
/**
 * Controller VoucherController
 * Arsitektur: MVC - Controller Layer
 * Dokumen SDD: Bab 1.4 & Bab 4.1 (Voucher & DiskonStrategy)
 */

require_once dirname(__DIR__) . '/models/Voucher.php';
require_once dirname(__DIR__) . '/models/Outlet.php';

class VoucherController {
    private Voucher $voucherModel;
    private Outlet $outletModel;

    public function __construct(?Voucher $voucherModel = null, ?Outlet $outletModel = null) {
        $this->voucherModel = $voucherModel ?? new Voucher();
        $this->outletModel  = $outletModel ?? new Outlet();
    }

    /**
     * Menampilkan daftar voucher dan promo aktif dari database
     */
    public function index(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $requestedOutlet = $_GET['outlet'] ?? ($_SESSION['selected_outlet'] ?? 'gc');
        $outlet          = $this->outletModel->findByIdentifier($requestedOutlet);

        $this->renderView('voucher', [
            'userName' => $_SESSION['user_name'] ?? 'Cikocut',
            'vouchers' => $this->voucherModel->getActive(),
            'outletId' => $outlet['slug']
        ]);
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
