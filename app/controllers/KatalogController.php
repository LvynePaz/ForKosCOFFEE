<?php
/**
 * Controller KatalogController
 * Arsitektur: MVC - Controller Layer
 * Dokumen SDD: Bab 1.4 & Bab 5.2.3 (UI-003 Katalog Menu)
 */

require_once dirname(__DIR__) . '/models/Product.php';
require_once dirname(__DIR__) . '/models/Outlet.php';
require_once dirname(__DIR__) . '/models/Addon.php';
require_once dirname(__DIR__) . '/models/Cart.php';
require_once dirname(__DIR__) . '/models/User.php';

class KatalogController {
    private Product $productModel;
    private Outlet $outletModel;
    private Addon $addonModel;
    private Cart $cartModel;
    private User $userModel;

    public function __construct(
        ?Product $prod = null,
        ?Outlet $outlet = null,
        ?Cart $cart = null,
        ?User $user = null,
        ?Addon $addon = null
    ) {
        $this->productModel = $prod ?? new Product();
        $this->outletModel  = $outlet ?? new Outlet();
        $this->cartModel    = $cart ?? new Cart();
        $this->userModel    = $user ?? new User();
        $this->addonModel   = $addon ?? new Addon();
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

        // Handle tambah / ubah item keranjang (mendukung GET ?action=add&id=... dan POST dari modal add-on)
        $action        = $_REQUEST['action'] ?? '';
        $replaceItemId = filter_var($_REQUEST['replace_item'] ?? null, FILTER_VALIDATE_INT);
        if ($action === 'add') {
            $productId  = filter_var($_REQUEST['id'] ?? null, FILTER_VALIDATE_INT);
            $addonId    = filter_var($_REQUEST['addon_id'] ?? null, FILTER_VALIDATE_INT);
            $customNote = trim((string)($_REQUEST['note'] ?? ''));

            if (!$isLoggedIn) {
                $redirectUrl = 'index.php?page=katalog&action=add&outlet=' . urlencode($outletId)
                    . ($productId ? '&id=' . (int)$productId : '')
                    . ($addonId ? '&addon_id=' . (int)$addonId : '')
                    . ($replaceItemId ? '&replace_item=' . (int)$replaceItemId : '')
                    . ($customNote !== '' ? '&note=' . urlencode($customNote) : '');
                $_SESSION['redirect_after_login'] = $redirectUrl;
                $_SESSION['login_notice'] = 'Silakan login dengan nomor WhatsApp terlebih dahulu untuk memesan minuman.';
                header('Location: index.php?page=login');
                exit;
            }

            $userId = $this->userModel->getActiveUserId();
            if ($productId) {
                if ($replaceItemId) {
                    $this->cartModel->replaceItem(
                        $userId,
                        (int)$replaceItemId,
                        (int)$productId,
                        $addonId ? (int)$addonId : null,
                        $customNote !== '' ? $customNote : null
                    );
                    header('Location: index.php?page=checkout&outlet=' . urlencode($outletId));
                    exit;
                }

                $this->cartModel->addItem(
                    $userId,
                    (int)$productId,
                    1,
                    $addonId ? (int)$addonId : null,
                    $customNote !== '' ? $customNote : null
                );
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
        $addons     = $this->addonModel->findAll();

        $this->renderView('katalog', [
            'userName'      => $_SESSION['user_name'] ?? 'Guest',
            'outlet'        => $outletName,
            'outletName'    => $outletName,
            'outletId'      => $outletId,
            'produk'        => $produkList,
            'products'      => $produkList,
            'menus'         => $produkList,
            'menuList'      => $produkList,
            'kategori'      => $kategori,
            'addons'        => $addons,
            'replaceItemId' => $replaceItemId ? (int)$replaceItemId : 0,
            'cartCount'     => $cartCount,
            'cartTotal'     => $cartTotal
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
