<?php
/**
 * Controller OrderController
 * Arsitektur: MVC - Controller Layer
 * Dokumen SDD: Bab 1.4 & Bab 5.2.5 (UI-005 Halaman Detail Pelacakan Status Pesanan & Pick-up Code)
 */

require_once dirname(__DIR__) . '/models/Product.php';

class OrderController {
    private ?Product $productModel;

    public function __construct(?Product $productModel = null) {
        $this->productModel = $productModel;
    }

    /**
     * Menampilkan halaman pelacakan status pesanan aktif (UI-005)
     */
    public function index(): void {
        $this->tracking();
    }

    public function tracking(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $outlets = [
            'gc' => 'ForKos Coffee GC',
            'batu_ampar' => 'ForKos Coffee Batu Ampar'
        ];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $payment = $_POST['pembayaran'] ?? 'qris';
            $outletId = $_POST['outlet'] ?? 'gc';
            $outletName = $outlets[$outletId] ?? 'ForKos Coffee GC';

            $orderItems = [];
            $subtotal = 0;

            // Prioritaskan mengambil seluruh menu dari keranjang session
            if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
                foreach ($_SESSION['cart'] as $c) {
                    $qty = max(1, (int)($c['quantity'] ?? 1));
                    $hrg = (int)($c['harga'] ?? 0);
                    $subtotal += $hrg * $qty;
                    $orderItems[] = [
                        'id'          => $c['id'] ?? 0,
                        'nama'        => $c['nama'] ?? 'Item',
                        'quantity'    => $qty,
                        'harga'       => $hrg,
                        'kustomisasi' => $c['kustomisasi'] ?? 'Reguler • Gula Normal'
                    ];
                }
            } else {
                // Fallback jika checkout single item langsung dari POST
                $productId = filter_var($_POST['item_id'] ?? null, FILTER_VALIDATE_INT);
                $quantity = filter_var($_POST['quantity'] ?? 1, FILTER_VALIDATE_INT);
                if ($productId) {
                    $productModel = $this->productModel ?? new Product();
                    $products = $productModel->getCatalog();
                    foreach ($products as $candidate) {
                        if ($candidate['id'] === $productId) {
                            $subtotal = (int)$candidate['harga'] * $quantity;
                            $orderItems[] = [
                                'id'          => $candidate['id'],
                                'nama'        => $candidate['nama'],
                                'quantity'    => $quantity,
                                'harga'       => (int)$candidate['harga'],
                                'kustomisasi' => 'Reguler • Gula Normal'
                            ];
                            break;
                        }
                    }
                }
            }

            if (empty($orderItems)) {
                $productModel = $this->productModel ?? new Product();
                $catalog = $productModel->getCatalog();
                $first = !empty($catalog) ? $catalog[0] : ['id' => 1, 'nama' => 'Cafe Latte', 'harga' => 25000];
                $orderItems[] = [
                    'id'          => $first['id'],
                    'nama'        => $first['nama'],
                    'quantity'    => 1,
                    'harga'       => (int)$first['harga'],
                    'kustomisasi' => 'Reguler • Gula Normal'
                ];
                $subtotal = (int)$first['harga'];
            }

            $serviceFee = 2000;
            $totalHarga = $subtotal + $serviceFee;

            $activeOrder = [
                'id_pesanan'    => 'FKS-' . date('ymd') . '-' . random_int(1000, 9999),
                'outlet'        => $outletName,
                'status'        => 'Sedang Dibuat',
                'estimasi'      => 'Barista sedang meracik pesananmu',
                'pick_up_code'  => 'A ' . random_int(100, 999),
                'outlet_id'     => $outletId,
                'items'         => $orderItems,
                'item_id'       => $orderItems[0]['id'],
                'item_nama'     => $orderItems[0]['nama'],
                'kuantitas'     => $orderItems[0]['quantity'],
                'kustomisasi'   => $orderItems[0]['kustomisasi'],
                'subtotal'      => $subtotal,
                'biaya_layanan' => $serviceFee,
                'total_harga'   => $totalHarga,
                'pembayaran'    => $payment
            ];

            $_SESSION['active_order'] = $activeOrder;

            // Simpan salinan ke file JSON sessions agar realtime dan tidak hilang saat bad network / refresh
            $sessionsDir = dirname(__DIR__, 2) . '/sessions';
            if (is_dir($sessionsDir) && is_writable($sessionsDir)) {
                @file_put_contents($sessionsDir . '/active_order.json', json_encode($activeOrder));
            }

            // Kosongkan keranjang setelah checkout sukses
            $_SESSION['cart'] = [];

            header('Location: index.php?page=pelacakan', true, 303);
            exit;
        }

        // Jika belum ada di session, coba pulihkan dari file persistent JSON
        if (!isset($_SESSION['active_order'])) {
            $jsonFile = dirname(__DIR__, 2) . '/sessions/active_order.json';
            if (file_exists($jsonFile)) {
                $saved = json_decode((string)file_get_contents($jsonFile), true);
                if (is_array($saved) && !empty($saved['items'])) {
                    $_SESSION['active_order'] = $saved;
                }
            }
        }

        // Jika masih belum ada pesanan aktif tapi keranjang ada isinya, buat pesanan dari keranjang
        if (!isset($_SESSION['active_order'])) {
            if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
                $orderItems = [];
                $subtotal = 0;
                foreach ($_SESSION['cart'] as $c) {
                    $qty = max(1, (int)($c['quantity'] ?? 1));
                    $hrg = (int)($c['harga'] ?? 0);
                    $subtotal += $hrg * $qty;
                    $orderItems[] = [
                        'id'          => $c['id'] ?? 0,
                        'nama'        => $c['nama'] ?? 'Item',
                        'quantity'    => $qty,
                        'harga'       => $hrg,
                        'kustomisasi' => $c['kustomisasi'] ?? 'Reguler • Gula Normal'
                    ];
                }
                $_SESSION['active_order'] = [
                    'id_pesanan'    => 'FKS-' . date('ymd') . '-' . random_int(1000, 9999),
                    'outlet'        => 'ForKos Coffee GC',
                    'status'        => 'Sedang Dibuat',
                    'estimasi'      => 'Barista sedang meracik pesananmu',
                    'pick_up_code'  => 'A 127',
                    'outlet_id'     => 'gc',
                    'items'         => $orderItems,
                    'subtotal'      => $subtotal,
                    'biaya_layanan' => 2000,
                    'total_harga'   => $subtotal + 2000,
                    'pembayaran'    => 'qris'
                ];
            } else {
                // Fallback default jika user membuka langsung tanpa belanja
                $productModel = $this->productModel ?? new Product();
                $catalog = $productModel->getCatalog();
                $first = !empty($catalog) ? $catalog[0] : ['id' => 1, 'nama' => 'Caramel Macchiato', 'harga' => 28000];
                $_SESSION['active_order'] = [
                    'id_pesanan'    => 'FKS-' . date('ymd') . '-' . random_int(1000, 9999),
                    'outlet'        => 'ForKos Coffee GC',
                    'status'        => 'Sedang Dibuat',
                    'estimasi'      => 'Barista sedang meracik kopimu',
                    'pick_up_code'  => 'A 127',
                    'outlet_id'     => 'gc',
                    'items'         => [
                        [
                            'id'          => $first['id'],
                            'nama'        => $first['nama'],
                            'quantity'    => 1,
                            'harga'       => (int)$first['harga'],
                            'kustomisasi' => 'Reguler • Gula Normal'
                        ]
                    ],
                    'item_id'       => $first['id'],
                    'item_nama'     => $first['nama'],
                    'kuantitas'     => 1,
                    'kustomisasi'   => 'Reguler • Gula Normal',
                    'subtotal'      => (int)$first['harga'],
                    'biaya_layanan' => 2000,
                    'total_harga'   => (int)$first['harga'] + 2000,
                    'pembayaran'    => 'qris'
                ];
            }
        }

        $order = $_SESSION['active_order'];
        $this->renderView('pelacakan', ['order' => $order]);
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
