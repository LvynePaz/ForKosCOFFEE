<?php
$userName = $_SESSION['user_name'] ?? 'Guest';
$order    = is_array($order ?? null) ? $order : ($_SESSION['active_order'] ?? []);

$orderId    = $order['id_pesanan'] ?? 'FKS-261201-5584';
$outletName = $order['outlet'] ?? 'ForKos Coffee GC';
$pickupCode = $order['pick_up_code'] ?? 'A 127';

$items = (!empty($order['items']) && is_array($order['items']))
    ? $order['items']
    : [
        [
            'nama'        => $order['item_nama'] ?? 'Caramel Macchiato',
            'quantity'    => $order['kuantitas'] ?? 1,
            'harga'       => $order['subtotal'] ?? 28000,
            'kustomisasi' => $order['kustomisasi'] ?? 'Reguler, Gula Normal, Tanpa topping',
        ]
    ];

$itemCount  = count($items);
$discount   = (int)($order['diskon_voucher'] ?? 0);
$voucherCod = (string)($order['voucher'] ?? '');
$calcSub    = 0;
foreach ($items as $it) {
    $calcSub += ((int)($it['harga'] ?? 0)) * max(1, (int)($it['quantity'] ?? 1));
}
$totalPrice = $calcSub > 0 ? max(0, $calcSub - $discount) : (int)($order['total_harga'] ?? 0);
$waktuOrder = !empty($order['created_at'])
    ? date('H.i', strtotime($order['created_at']))
    : date('H.i');
$qrContent = $orderId . '|' . preg_replace('/\s+/', '', (string)$pickupCode);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pelacakan - ForKos Coffee</title>
    <!-- Bootstrap 5 CDN & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="app-body">

    <!-- Top Navbar Seragam -->
    <nav class="navbar navbar-expand-md navbar-light forkos-navbar sticky-top">
        <div class="container">
            <div class="d-flex align-items-center gap-2">
                <a class="navbar-brand d-flex align-items-center gap-2 m-0" href="index.php?page=home">
                    <div class="brand-mini-icon">
                        <i class="bi bi-cup-hot-fill text-white"></i>
                    </div>
                    <span class="fw-bold fs-6 brand-text">FORKOS <span class="text-orange">COFFEE</span></span>
                </a>
                <span class="badge-ui">UI-005</span>
            </div>
            
            <!-- Menu Navigasi & Profil Akun -->
            <div class="d-flex align-items-center gap-3">
                <div class="forkos-nav-links d-none d-md-flex">
                    <a href="index.php?page=home" class="forkos-nav-link">Home</a>
                    <a href="index.php?page=katalog" class="forkos-nav-link">Katalog Menu</a>
                    <a href="index.php?page=voucher" class="forkos-nav-link">Voucher</a>
                    <a href="index.php?page=pesanan" class="forkos-nav-link active">Pesanan</a>
                </div>
                <?php require __DIR__ . '/partials/profile_menu.php'; ?>
            </div>
        </div>
    </nav>

    <main class="container py-3 py-md-5" style="padding-bottom: 96px !important;">

        <div class="detail-outer-container">
            <div class="detail-mobile-frame">

                <!-- Header Detail Pelacakan -->
                <div class="detail-header-row d-flex align-items-center gap-3">
                    <a href="index.php?page=pesanan" class="btn-back-circle text-decoration-none" title="Lihat Semua Pesanan">
                        <i class="bi bi-chevron-left"></i>
                    </a>
                    <div>
                        <h3 class="detail-title">Detail Pelacakan</h3>
                        <p class="text-muted small mb-0 d-none d-lg-block">Tunjukkan Pick-up Code saat mengambil pesanan di outlet.</p>
                    </div>
                </div>

                <!-- Info ID Pesanan & Outlet Khusus Mobile -->
                <div class="mobile-meta-header d-lg-none">
                    <div>
                        <span class="d-block text-muted" style="font-size: 0.72rem;">ID Pesanan</span>
                        <span class="fw-bold text-dark" style="font-size: 0.88rem;"><?= htmlspecialchars((string)$orderId) ?></span>
                    </div>
                    <div class="text-end">
                        <span class="d-block text-muted" style="font-size: 0.72rem;">Outlet</span>
                        <span class="fw-bold text-dark" style="font-size: 0.88rem;"><?= htmlspecialchars((string)$outletName) ?></span>
                    </div>
                </div>

                <!-- Grid Responsif (Desktop 2 Kolom, Mobile Bertumpuk) -->
                <div class="detail-grid-layout">

                    <!-- BLOK 1: Stepper Status -->
                    <div class="block-stepper">
                        <div class="tracking-card desktop-only-card shadow-sm">
                            <!-- Info ID Pesanan & Outlet Khusus Desktop -->
                            <div class="order-meta-box d-none d-lg-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
                                <div>
                                    <span class="d-block text-muted" style="font-size: 0.72rem;">ID Pesanan</span>
                                    <span class="fw-bold text-dark" style="font-size: 0.95rem;"><?= htmlspecialchars((string)$orderId) ?></span>
                                </div>
                                <div class="text-end">
                                    <span class="d-block text-muted" style="font-size: 0.72rem;">Outlet</span>
                                    <span class="fw-bold text-orange" style="font-size: 0.95rem;"><?= htmlspecialchars((string)$outletName) ?></span>
                                </div>
                            </div>

                            <ul class="tracking-stepper">
                                <li class="tracking-step done">
                                    <div class="step-circle"><i class="bi bi-check-lg"></i></div>
                                    <div>
                                        <p class="step-title">Pesanan Diterima</p>
                                        <p class="step-desc"><?= htmlspecialchars($waktuOrder) ?></p>
                                    </div>
                                </li>
                                <li class="tracking-step active">
                                    <div class="step-circle">2</div>
                                    <div>
                                        <p class="step-title">Sedang Dibuat</p>
                                        <p class="step-desc">Barista sedang meracik pesananmu</p>
                                    </div>
                                </li>
                                <li class="tracking-step pending">
                                    <div class="step-circle">3</div>
                                    <div>
                                        <p class="step-title">Siap Diambil</p>
                                        <p class="step-desc">&mdash;</p>
                                    </div>
                                </li>
                                <li class="tracking-step pending">
                                    <div class="step-circle">4</div>
                                    <div>
                                        <p class="step-title">Selesai</p>
                                        <p class="step-desc">&mdash;</p>
                                    </div>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <!-- BLOK 2: Kartu Pick-up Code & QR -->
                    <div class="block-pickup">
                        <div class="pickup-code-card">
                            <p class="pickup-label">Pick-up Code</p>
                            <div class="pickup-number"><?= htmlspecialchars((string)$pickupCode) ?></div>
                            <div class="qr-wrapper">
                                <div id="pickupQr" role="img" aria-label="QR Code Pick-up">
                                    <i class="bi bi-qr-code"></i>
                                </div>
                            </div>
                            <p class="small mb-0" style="color: #9ca3af;">
                                Tunjukkan kode ini saat mengambil pesanan
                            </p>
                        </div>
                    </div>

                    <!-- BLOK 3: Item Pesanan & Total Pembayaran -->
                    <div class="block-items tracking-card shadow-sm">
                        <h6 class="fw-bold text-dark mb-3" style="font-size: 0.92rem;">
                            Item Pesanan (<?= $itemCount ?>)
                        </h6>

                        <?php foreach ($items as $it): ?>
                            <?php
                                $qtyItem  = max(1, (int)($it['quantity'] ?? 1));
                                $namaItem = $it['nama'] ?? 'Menu Kopi';
                                $kustItem = str_replace([' • ', '•'], ', ', (string)($it['kustomisasi'] ?? 'Reguler, Gula Normal, Tanpa topping'));
                                $subItem  = ((int)($it['harga'] ?? 0)) * $qtyItem;
                            ?>
                            <div class="d-flex justify-content-between align-items-start mb-2 pb-2 border-bottom">
                                <div>
                                    <span class="d-block fw-bold text-dark" style="font-size: 0.88rem;">
                                        <?= $qtyItem ?>&times; <?= htmlspecialchars((string)$namaItem) ?>
                                    </span>
                                    <span class="text-muted" style="font-size: 0.74rem;"><?= htmlspecialchars((string)$kustItem) ?></span>
                                </div>
                                <span class="fw-bold text-orange" style="font-size: 0.88rem;">
                                    Rp<?= number_format($subItem, 0, ',', '.') ?>
                                </span>
                            </div>
                        <?php endforeach; ?>

                        <?php if ($discount > 0): ?>
                            <div class="d-flex justify-content-between align-items-center py-1 border-bottom text-success" style="font-size: 0.8rem;">
                                <span>Voucher<?= $voucherCod !== '' ? ' (' . htmlspecialchars($voucherCod) . ')' : '' ?></span>
                                <span class="fw-semibold">-Rp<?= number_format($discount, 0, ',', '.') ?></span>
                            </div>
                        <?php endif; ?>

                        <div class="d-flex justify-content-between align-items-center pt-2">
                            <span class="detail-total-row">Total Pembayaran</span>
                            <span class="detail-total-price">Rp<?= number_format($totalPrice, 0, ',', '.') ?></span>
                        </div>
                    </div>

                    <!-- BLOK 4: Tombol Aksi -->
                    <div class="block-actions">
                        <!-- Tombol Khusus HP -->
                        <a href="index.php?page=home&clear_orders=1" class="btn btn-pesan-lagi w-100 d-flex d-lg-none align-items-center justify-content-center gap-2 text-decoration-none">
                            <i class="bi bi-house-door-fill"></i>
                            <span>Kembali ke Home</span>
                        </a>
                        <a href="index.php?page=pesanan" class="btn btn-kembali-home w-100 d-flex d-lg-none align-items-center justify-content-center gap-2 text-decoration-none">
                            <i class="bi bi-receipt"></i>
                            <span>Lihat Semua Pesanan</span>
                        </a>

                        <!-- Tombol Khusus Web / Desktop -->
                        <a href="index.php?page=pesanan" class="btn btn-pesan-lagi w-100 d-none d-lg-flex align-items-center justify-content-center gap-2 text-decoration-none">
                            <i class="bi bi-receipt"></i>
                            <span>Lihat Semua Pesanan</span>
                        </a>
                        <a href="index.php?page=home&clear_orders=1" class="btn btn-kembali-home w-100 d-none d-lg-flex align-items-center justify-content-center gap-2 text-decoration-none">
                            <i class="bi bi-house-door"></i>
                            <span>Kembali ke Home</span>
                        </a>
                    </div>

                </div>
            </div>
        </div>

    </main>

    <!-- Bottom Navigation Bar (Khusus Layar HP) -->
    <div class="mobile-bottom-nav d-md-none">
        <a href="index.php?page=home" class="nav-bottom-item text-decoration-none">
            <i class="bi bi-house-door"></i>
            <span>Home</span>
        </a>
        <a href="index.php?page=pesanan" class="nav-bottom-item active text-decoration-none">
            <i class="bi bi-bag-fill"></i>
            <span>Pesanan</span>
        </a>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script>
        try {
            if (typeof QRCode !== 'undefined') {
                const qrTarget = document.getElementById('pickupQr');
                qrTarget.innerHTML = '';
                new QRCode(qrTarget, {
                    text: <?= json_encode($qrContent, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    width: 96,
                    height: 96,
                    colorDark: '#111827',
                    colorLight: '#ffffff',
                    correctLevel: QRCode.CorrectLevel.M
                });
            }
        } catch (e) {
            // Gunakan ikon QR bawaan jika CDN offline
        }
    </script>
</body>
</html>
