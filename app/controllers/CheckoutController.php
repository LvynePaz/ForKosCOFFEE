<?php
/**
 * Controller CheckoutController
 * Arsitektur: MVC - Controller Layer
 * Dokumen SDD: Bab 5.2.4 (UI-004 Halaman Keranjang & Checkout)
 */

require_once dirname(__DIR__) . '/models/Product.php';
require_once dirname(__DIR__) . '/models/Voucher.php';
require_once dirname(__DIR__) . '/models/Outlet.php';
require_once dirname(__DIR__) . '/models/Cart.php';
require_once dirname(__DIR__) . '/models/User.php';

class CheckoutController {
    private Product $productModel;
    private Voucher $voucherModel;
    private Outlet $outletModel;
    private Cart $cartModel;
    private User $userModel;

    public function __construct(
        ?Product $productModel = null,
        ?Voucher $voucherModel = null,
        ?Outlet $outletModel = null,
        ?Cart $cartModel = null,
        ?User $userModel = null
    ) {
        $this->productModel = $productModel ?? new Product();
        $this->voucherModel = $voucherModel ?? new Voucher();
        $this->outletModel  = $outletModel ?? new Outlet();
        $this->cartModel    = $cartModel ?? new Cart();
        $this->userModel    = $userModel ?? new User();
    }

    public function index(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $requestedOutlet = $_GET['outlet'] ?? ($_SESSION['selected_outlet'] ?? 'gc');
        if (empty($_SESSION['user_phone'])) {
            $redirectUrl = 'index.php?page=checkout&outlet=' . urlencode((string)$requestedOutlet)
                . (isset($_GET['id']) ? '&id=' . urlencode((string)$_GET['id']) : '');
            $_SESSION['redirect_after_login'] = $redirectUrl;
            $_SESSION['login_notice'] = 'Silakan login dengan nomor WhatsApp terlebih dahulu untuk melanjutkan pesanan.';
            header('Location: index.php?page=login');
            exit;
        }

        $userId = $this->userModel->getActiveUserId();
        $outlet = $this->outletModel->findByIdentifier($requestedOutlet);
        $outletId        = $outlet['slug'];
        $_SESSION['selected_outlet'] = $outletId;

        $cart = $this->cartModel->getItems($userId);

        // Jika user membuka checkout langsung lewat query ?id=X dan keranjang masih kosong
        $singleId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if ($singleId && empty($cart)) {
            $this->cartModel->addItem($userId, (int)$singleId, null, 1);
            $cart = $this->cartModel->getItems($userId);
        }

        // Handle perubahan kuantitas item keranjang di DB (`item_keranjang`)
        $action   = $_GET['action'] ?? '';
        $targetId = filter_var($_GET['item_id'] ?? null, FILTER_VALIDATE_INT);
        if ($targetId && ($action === 'inc' || $action === 'dec')) {
            $this->cartModel->updateItemQuantity($userId, (int)$targetId, $action === 'inc' ? 1 : -1);
            header('Location: index.php?page=checkout&outlet=' . urlencode($outletId));
            exit;
        }

        $subtotal = 0;
        foreach ($cart as $c) {
            $subtotal += (int)$c['harga'] * (int)$c['quantity'];
        }

        // Validasi voucher dari database, simpan di session untuk proses bayar
        if (isset($_GET['voucher'])) {
            $requestedCode = is_string($_GET['voucher']) ? trim($_GET['voucher']) : '';
            $voucher       = $this->voucherModel->findActive($requestedCode);

            if ($voucher === null) {
                $_SESSION['checkout_voucher_message']      = 'Kode voucher tidak valid atau sudah tidak aktif.';
                $_SESSION['checkout_voucher_message_type'] = 'danger';
            } elseif (!$this->voucherModel->isEligible($voucher, $subtotal)) {
                $_SESSION['checkout_voucher_message'] = $subtotal === 0
                    ? 'Tambahkan menu ke keranjang sebelum memakai voucher.'
                    : 'Voucher ini belum memenuhi minimum belanja Rp' . number_format((int)$voucher['minimum'], 0, ',', '.') . '.';
                $_SESSION['checkout_voucher_message_type'] = 'danger';
            } else {
                $_SESSION['checkout_voucher']              = $voucher['kode'];
                $_SESSION['checkout_voucher_message']      = 'Voucher berhasil digunakan.';
                $_SESSION['checkout_voucher_message_type'] = 'success';
            }

            header('Location: index.php?page=checkout&outlet=' . urlencode($outletId));
            exit;
        }

        if (isset($_GET['remove_voucher'])) {
            unset($_SESSION['checkout_voucher']);
            $_SESSION['checkout_voucher_message']      = 'Voucher dihapus.';
            $_SESSION['checkout_voucher_message_type'] = 'success';
            header('Location: index.php?page=checkout&outlet=' . urlencode($outletId));
            exit;
        }

        $selectedVoucher     = null;
        $selectedVoucherCode = $_SESSION['checkout_voucher'] ?? '';
        if (is_string($selectedVoucherCode) && $selectedVoucherCode !== '') {
            $selectedVoucher = $this->voucherModel->findActive($selectedVoucherCode);
            if ($selectedVoucher === null) {
                unset($_SESSION['checkout_voucher']);
            }
        }

        $serviceFee = !empty($cart) ? 2000 : 0;
        $discount   = $selectedVoucher !== null
            ? $this->voucherModel->calculateDiscount($selectedVoucher, $subtotal)
            : 0;
        $total      = max(0, $subtotal + $serviceFee - $discount);

        $voucherMessage     = $_SESSION['checkout_voucher_message'] ?? '';
        $voucherMessageType = $_SESSION['checkout_voucher_message_type'] ?? 'success';
        unset($_SESSION['checkout_voucher_message'], $_SESSION['checkout_voucher_message_type']);

        if ($selectedVoucher !== null && !$this->voucherModel->isEligible($selectedVoucher, $subtotal)) {
            $voucherMessage     = 'Voucher belum memenuhi minimum belanja Rp' . number_format((int)$selectedVoucher['minimum'], 0, ',', '.') . '.';
            $voucherMessageType = 'warning';
        }

        $firstItem = !empty($cart) ? reset($cart) : ['id' => 1, 'nama' => 'Caramel Macchiato', 'harga' => 28000];

        $this->renderView('checkout', [
            'userName'           => $_SESSION['user_name'] ?? 'Guest',
            'item'               => $firstItem,
            'cart'               => $cart,
            'subtotal'           => $subtotal,
            'serviceFee'         => $serviceFee,
            'selectedVoucher'    => $selectedVoucher,
            'discount'           => $discount,
            'total'              => $total,
            'voucherMessage'     => $voucherMessage,
            'voucherMessageType' => $voucherMessageType,
            'outlet'             => $outlet['nama_outlet'],
            'outletId'           => $outletId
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
