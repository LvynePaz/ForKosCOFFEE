<?php
/**
 * Controller OrderController
 * Arsitektur: MVC - Controller Layer
 * Dokumen SDD: Bab 1.4 & Bab 5.2.5 (UI-005 Halaman Daftar & Detail Pelacakan Status Pesanan)
 */

require_once dirname(__DIR__) . '/models/Order.php';
require_once dirname(__DIR__) . '/models/Cart.php';
require_once dirname(__DIR__) . '/models/Outlet.php';
require_once dirname(__DIR__) . '/models/Product.php';
require_once dirname(__DIR__) . '/models/Voucher.php';
require_once dirname(__DIR__) . '/models/User.php';

class OrderController {
    private Order $orderModel;
    private Cart $cartModel;
    private Outlet $outletModel;
    private Product $productModel;
    private Voucher $voucherModel;
    private User $userModel;

    public function __construct(
        ?Order $orderModel = null,
        ?Cart $cartModel = null,
        ?Outlet $outletModel = null,
        ?Product $productModel = null,
        ?Voucher $voucherModel = null,
        ?User $userModel = null
    ) {
        $this->orderModel   = $orderModel ?? new Order();
        $this->cartModel    = $cartModel ?? new Cart();
        $this->outletModel  = $outletModel ?? new Outlet();
        $this->productModel = $productModel ?? new Product();
        $this->voucherModel = $voucherModel ?? new Voucher();
        $this->userModel    = $userModel ?? new User();
    }

    /**
     * Menampilkan daftar riwayat pesanan dari database (Menu Pesanan)
     */
    public function index(): void {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }

        $orders = !empty($_SESSION['user_phone'])
            ? $this->orderModel->getOrdersByUser($this->userModel->getActiveUserId())
            : [];

        $this->renderView('pesanan', [
            'userName' => $_SESSION['user_name'] ?? 'Guest',
            'orders'   => $orders
        ]);
    }

    /**
     * Memproses checkout ke database (POST) dan menampilkan detail pelacakan QR (UI-005)
     */
    public function tracking(): void {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (empty($_SESSION['user_phone'])) {
                $_SESSION['redirect_after_login'] = 'index.php?page=checkout';
                $_SESSION['login_notice'] = 'Silakan login dengan nomor WhatsApp terlebih dahulu untuk memesan minuman.';
                header('Location: index.php?page=login');
                exit;
            }
            $userId          = $this->userModel->getActiveUserId();
            $payment         = (string)($_POST['pembayaran'] ?? 'qris');
            $outletIdent     = $_POST['outlet'] ?? ($_SESSION['selected_outlet'] ?? 'gc');
            $outlet          = $this->outletModel->findByIdentifier($outletIdent);
            $outletNumericId = (int)$outlet['id_outlet'];

            $orderItems = $this->cartModel->getItems($userId);

            // Fallback untuk checkout langsung single item dari POST bila keranjang kosong
            if (empty($orderItems)) {
                $productId = filter_var($_POST['item_id'] ?? null, FILTER_VALIDATE_INT);
                $quantity  = max(1, (int)($_POST['quantity'] ?? 1));
                $product   = $productId ? $this->productModel->findById((int)$productId) : null;

                if (!$product) {
                    $catalog = $this->productModel->getCatalog($outletNumericId);
                    $product = $catalog[0] ?? null;
                }

                if ($product) {
                    $orderItems[] = [
                        'id_produk'   => $product['id_produk'],
                        'id_addon'    => null,
                        'nama'        => $product['nama'],
                        'quantity'    => $quantity,
                        'harga'       => $product['harga'],
                        'kustomisasi' => 'Reguler • Gula Normal • Tanpa topping'
                    ];
                }
            }

            $voucherCode = $_SESSION['checkout_voucher'] ?? '';
            $voucher     = ($voucherCode !== '' && is_string($voucherCode))
                ? $this->voucherModel->findActive($voucherCode)
                : null;

            $createdOrder = $this->orderModel->createOrder(
                $userId,
                $outletNumericId,
                $orderItems,
                $voucher,
                $payment,
                2000
            );

            $_SESSION['active_order'] = $createdOrder;

            // Cadangan persisten JSON sesuai fitur tim
            $sessionsDir = dirname(__DIR__, 2) . '/sessions';
            if (is_dir($sessionsDir) && is_writable($sessionsDir)) {
                @file_put_contents($sessionsDir . '/active_order.json', json_encode($createdOrder));
            }

            unset(
                $_SESSION['checkout_voucher'],
                $_SESSION['checkout_voucher_message'],
                $_SESSION['checkout_voucher_message_type']
            );

            $redirectId = $createdOrder['id_pesanan'] ?? '';
            header('Location: index.php?page=pelacakan&id=' . urlencode((string)$redirectId), true, 303);
            exit;
        }

        // Mode GET: ambil berdasarkan ?id=... atau pesanan terbaru pengguna dari MySQL
        $requestedId = trim((string)($_GET['id'] ?? ''));
        $isLoggedIn  = !empty($_SESSION['user_phone']);
        $order       = null;
        if ($isLoggedIn) {
            $userId = $this->userModel->getActiveUserId();
            $order  = $requestedId !== ''
                ? $this->orderModel->findByCodeOrId($requestedId)
                : $this->orderModel->getLatestOrderByUser($userId);
        }

        if ($order === null) {
            $order = $_SESSION['active_order'] ?? [
                'id_pesanan'     => 'FKS-DEMO-001',
                'outlet'         => 'ForKos Coffee GC',
                'outlet_id'      => 'gc',
                'status'         => 'Pesanan Diterima',
                'estimasi'       => 'Belum ada pesanan aktif',
                'pick_up_code'   => 'A 000',
                'items'          => [],
                'biaya_layanan'  => 0,
                'diskon_voucher' => 0,
                'total_harga'    => 0,
                'created_at'     => date('Y-m-d H:i:s')
            ];
        }

        $this->renderView('pelacakan', [
            'userName' => $_SESSION['user_name'] ?? 'Guest',
            'order'    => $order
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
