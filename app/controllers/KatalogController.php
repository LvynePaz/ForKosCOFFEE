<?php
/**
 * Controller KatalogController
 * Arsitektur: MVC - Controller Layer
 * Dokumen SDD: Bab 1.4 & Bab 5.2.3 (UI-003 Katalog Menu)
 */

require_once dirname(__DIR__) . '/core/Controller.php';
require_once dirname(__DIR__) . '/models/Product.php';
require_once dirname(__DIR__) . '/models/Outlet.php';
require_once dirname(__DIR__) . '/models/Addon.php';
require_once dirname(__DIR__) . '/models/Cart.php';
require_once dirname(__DIR__) . '/models/User.php';

class KatalogController extends Controller {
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
        $this->startSession();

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
            $customNote = trim((string)($_REQUEST['note'] ?? ''));

            $addonIds  = [];
            $baseAddon = filter_var($_REQUEST['addon_base'] ?? null, FILTER_VALIDATE_INT);
            if ($baseAddon && $baseAddon > 0) {
                $addonIds[] = (int)$baseAddon;
            }
            $rawExtras = $_REQUEST['addon_extras']
                ?? ($_REQUEST['addon_ids'] ?? (isset($_REQUEST['addon_id']) ? [$_REQUEST['addon_id']] : []));
            if (is_array($rawExtras)) {
                foreach ($rawExtras as $ex) {
                    $idVal = filter_var($ex, FILTER_VALIDATE_INT);
                    if ($idVal && $idVal > 0) {
                        $addonIds[] = (int)$idVal;
                    }
                }
            }
            $addonIds = array_values(array_unique($addonIds));

            if (!$isLoggedIn) {
                $redirectUrl = 'index.php?page=katalog&action=add&outlet=' . urlencode($outletId)
                    . ($productId ? '&id=' . (int)$productId : '')
                    . ($replaceItemId ? '&replace_item=' . (int)$replaceItemId : '')
                    . ($customNote !== '' ? '&note=' . urlencode($customNote) : '');
                foreach ($addonIds as $aid) {
                    $redirectUrl .= '&addon_ids[]=' . (int)$aid;
                }
                $_SESSION['redirect_after_login'] = $redirectUrl;
                $_SESSION['login_notice'] = 'Silakan login dengan nomor WhatsApp terlebih dahulu untuk memesan minuman.';
                header('Location: index.php?page=login');
                exit;
            }

            $userId = $this->userModel->getActiveUserId();
            if ($productId) {
                $addonParam = !empty($addonIds) ? $addonIds : null;
                if ($replaceItemId) {
                    $this->cartModel->replaceItem(
                        $userId,
                        (int)$replaceItemId,
                        (int)$productId,
                        $addonParam,
                        $customNote !== '' ? $customNote : null
                    );
                    header('Location: index.php?page=checkout&outlet=' . urlencode($outletId));
                    exit;
                }

                $this->cartModel->addItem(
                    $userId,
                    (int)$productId,
                    1,
                    $addonParam,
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
        $addons     = $this->addonModel->findAll();

        $this->renderView('katalog', [
            'userName'      => $_SESSION['user_name'] ?? 'Guest',
            'outletName'    => $outletName,
            'outletId'      => $outletId,
            'menus'         => $produkList,
            'addons'        => $addons,
            'replaceItemId' => $replaceItemId ? (int)$replaceItemId : 0,
            'cartCount'     => $cartCount,
            'cartTotal'     => $cartTotal
        ]);
    }
}
