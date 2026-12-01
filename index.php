<?php
/**
 * Single Front Controller (Entry Point Tunggal)
 * Arsitektur: Pure MVC Pattern
 * Dokumen SDD: Bab 2.1 & Bab 2.2
 * 
 * Seluruh permintaan HTTP dari klien diarahkan ke file ini,
 * kemudian diteruskan ke Controller dan Action yang sesuai.
 */

$customSessionDir = __DIR__ . '/sessions';
if (!is_dir($customSessionDir)) {
    @mkdir($customSessionDir, 0777, true);
}
if (is_dir($customSessionDir)) {
    @session_save_path($customSessionDir);
}

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}

// Muat controller yang dibutuhkan
require_once __DIR__ . '/app/controllers/HomeController.php';
require_once __DIR__ . '/app/controllers/AuthController.php';
require_once __DIR__ . '/app/controllers/KatalogController.php';
require_once __DIR__ . '/app/controllers/MenuController.php';
require_once __DIR__ . '/app/controllers/OrderController.php';
require_once __DIR__ . '/app/controllers/VoucherController.php';
require_once __DIR__ . '/app/controllers/CheckoutController.php';
require_once __DIR__ . '/app/controllers/KasirController.php';

$page   = $_GET['page'] ?? 'home';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

switch ($page) {
    case 'home':
        $controller = new HomeController();
        $controller->index();
        break;

    case 'katalog':
        $controller = new KatalogController();
        $controller->index();
        break;

    case 'menu-tambah':
        $controller = new MenuController();
        if ($method === 'POST') {
            $controller->store();
        } else {
            $controller->create();
        }
        break;

    case 'menu-edit':
        $controller = new MenuController();
        if ($method === 'POST') {
            $controller->update();
        } else {
            $controller->edit();
        }
        break;

    case 'menu-hapus':
        $controller = new MenuController();
        $controller->delete();
        break;

    case 'login':
        $controller = new AuthController();
        if ($method === 'POST') {
            $controller->login();
        } else {
            $controller->showLoginForm();
        }
        break;

    case 'send-otp':
        $controller = new AuthController();
        $controller->sendOtp();
        break;

    case 'logout':
        $controller = new AuthController();
        $controller->logout();
        break;

    case 'pesanan':
        $controller = new OrderController();
        $controller->index();
        break;

    case 'checkout':
        $controller = new CheckoutController();
        $controller->index();
        break;

    case 'pelacakan':
        $controller = new OrderController();
        $controller->tracking();
        break;

    case 'voucher':
        $controller = new VoucherController();
        $controller->index();
        break;

    case 'kasir':
        $controller = new KasirController();
        $action = $_POST['kasir_action'] ?? '';
        if ($method === 'POST' && $action === 'update_status') {
            $controller->updateStatus();
        } elseif ($method === 'POST' && $action === 'verify_pickup') {
            $controller->verifyPickup();
        } else {
            $controller->index();
        }
        break;

    default:
        header('Location: index.php');
        exit;
}
