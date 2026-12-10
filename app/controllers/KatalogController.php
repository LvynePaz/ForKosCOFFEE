<?php
/**
 * Controller KatalogController
 * Arsitektur: MVC - Controller Layer
 * Dokumen SDD: Bab 1.4 & Bab 5.2.3 (UI-003 Katalog Menu)
 */

require_once dirname(__DIR__) . '/models/Product.php';
require_once dirname(__DIR__) . '/models/Outlet.php';
require_once dirname(__DIR__) . '/models/Cart.php';
require_once dirname(__DIR__) . '/models/User.php';

class KatalogController {
    private Product $productModel;
    private Outlet $outletModel;
    private Cart $cartModel;
    private User $userModel;

    public function __construct(
        ?Product $prod = null,
        ?Outlet $outlet = null,
        ?Cart $cart = null,
        ?User $user = null
    ) {
        $this->productModel = $prod ?? new Product();
        $this->outletModel  = $outlet ?? new Outlet();
        $this->cartModel    = $cart ?? new Cart();
        $this->userModel    = $user ?? new User();
    }

    /**
     * Menampilkan katalog menu kopi per outlet & menangani tambah item ke keranjang DB
     */
    public function index(): void {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }

        $isLoggedIn      = !empty($_SESSION['user_phone']);
        $requestedOutlet = $_GET['outlet'] ?? ($_SESSION['selected_outlet'] ?? 'gc');
        $outlet          = $this->outletModel->findByIdentifier($requestedOutlet);
        $outletId        = $outlet['slug'];
        $outletName      = $outlet['nama_outlet'];
        $_SESSION['selected_outlet'] = $outletId;

        // Handle tambah item ke keranjang (GET ?action=add&id=...)
        $action = $_REQUEST['action'] ?? '';
        if ($action === 'add') {
            $productId = filter_var($_REQUEST['id'] ?? null, FILTER_VALIDATE_INT);

            if (!$isLoggedIn) {
                $redirectUrl = 'index.php?page=katalog&action=add&outlet=' . urlencode($outletId)
                    . ($productId ? '&id=' . (int)$productId : '');
                $_SESSION['redirect_after_login'] = $redirectUrl;
                $_SESSION['login_notice'] = 'Silakan login dengan nomor WhatsApp terlebih dahulu untuk memesan minuman.';
                header('Location: index.php?page=login');
                exit;
            }

            $userId = $this->userModel->getActiveUserId();
            if ($productId) {
                $this->cartModel->addItem($userId, (int)$productId, 1);
            }

            header('Location: index.php?page=katalog&outlet=' . urlencode($outletId) . '&added=1');
            exit;
        }

        $cartItems = $isLoggedIn ? $this->cartModel->getItems($this->userModel->getActiveUserId()) : [];
        $cartCount = 0;
        $cartTotal = 0;
        foreach ($cartItems as $c) {
            $cartCount += (int)$c['quantity'];
            $cartTotal += (int)$c['harga'] * (int)$c['quantity'];
        }

        $produkList = $this->productModel->getCatalog($outletId);
        $kategori   = $this->productModel->getCategories();

        $this->renderView('katalog', [
            'userName'   => $_SESSION['user_name'] ?? 'Guest',
            'outlet'     => $outletName,
            'outletName' => $outletName,
            'outletId'   => $outletId,
            'produk'     => $produkList,
            'products'   => $produkList,
            'menus'      => $produkList,
            'menuList'   => $produkList,
            'kategori'   => $kategori,
            'cartCount'  => $cartCount,
            'cartTotal'  => $cartTotal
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
