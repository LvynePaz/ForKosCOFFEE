<?php
$userName    = $_SESSION['user_name'] ?? 'Guest';
$detailParam = $_GET['detail'] ?? null;

$orderList = (!empty($orders) && is_array($orders))
    ? $orders
    : ($_SESSION['order_history'] ?? []);

$selectedOrder = null;
if ($detailParam !== null && !empty($orderList)) {
    foreach ($orderList as $item) {
        if ((string)($item['id_pesanan'] ?? '') === (string)$detailParam) {
            $selectedOrder = $item;
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $selectedOrder ? 'Detail Pelacakan' : 'Pesanan Saya' ?> - ForKos Coffee</title>
    <!-- Bootstrap 5 CDN & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .page-header-box {
            margin: 0 auto 16px auto;
        }

        .order-list-card {
            background: #ffffff;
            border: 1px solid #e6e6e6;
            border-radius: 16px;
            padding: 14px 16px;
            transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
        }

        .order-list-card:hover {
            transform: translateY(-2px);
            border-color: #ffd8c2;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.05);
        }

        .order-mini-cup {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: var(--ForKos-orange-light, #fff5ef);
            color: var(--ForKos-orange, #fa5a00);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .btn-new-order-compact {
            background-color: var(--ForKos-orange, #fa5a00);
            color: #ffffff;
            border: 0;
            border-radius: 999px;
            padding: 6px 13px;
            font-size: 0.78rem;
            font-weight: 700;
            white-space: nowrap;
            flex-shrink: 0;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            text-decoration: none;
            box-shadow: 0 4px 12px rgba(250, 90, 0, 0.22);
        }

        .btn-new-order-compact:hover {
            background-color: var(--ForKos-orange-hover, #e04e00);
            color: #ffffff;
        }

        .status-pill-active,
        .status-pill-done {
            font-size: 0.72rem;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 50px;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .status-pill-active {
            background-color: #fff3eb;
            color: #fa5a00;
            border: 1px solid #ffd5bc;
        }

        .status-pill-done {
            background-color: #ecfdf5;
            color: #059669;
            border: 1px solid #a7f3d0;
        }
    </style>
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

        <?php if ($selectedOrder !== null): ?>
            <!-- =========================================================
                 MODE 1: DETAIL PELACAKAN & QR
                 (Desktop = 2 Kolom Tetap, Mobile = UI Baru Bertumpuk)
                 ========================================================= -->
            <?php
                $orderId    = $selectedOrder['id_pesanan'] ?? 'FKS-001';
                $outletName = $selectedOrder['outlet'] ?? 'ForKos Coffee GC';
                $pickupCode = $selectedOrder['pick_up_code'] ?? 'A 127';
                $items      = $selectedOrder['items'] ?? [];
                $itemCount  = count($items) > 0 ? count($items) : 1;
                $discount   = (int)($selectedOrder['diskon_voucher'] ?? 0);
                $voucherCod = $selectedOrder['voucher'] ?? '';
                $calcSub    = 0;
                foreach ($items as $it) {
                    $calcSub += ((int)($it['harga'] ?? 0)) * max(1, (int)($it['quantity'] ?? 1));
                }
                $totalPrice = $calcSub > 0 ? max(0, $calcSub - $discount) : (int)($selectedOrder['total_harga'] ?? 0);
                $waktuOrder = !empty($selectedOrder['created_at'])
                    ? date('H.i', strtotime($selectedOrder['created_at']))
                    : date('H.i');
            ?>

            <div class="detail-outer-container">
                <div class="detail-mobile-frame">

                    <!-- Header Detail Pelacakan -->
                    <div class="detail-header-row d-flex align-items-center gap-3">
                        <a href="index.php?page=pesanan" class="btn-back-circle text-decoration-none" title="Kembali ke Daftar Pesanan">
                            <i class="bi bi-chevron-left"></i>
                        </a>
                        <div>
                            <h3 class="detail-title">Detail Pelacakan</h3>
                            <p class="text-muted small mb-0 d-none d-lg-block">Tunjukkan Pick-up Code saat mengambil pesanan di outlet.</p>
                        </div>
                    </div>

                    <!-- Info ID Pesanan & Outlet Khusus Mobile (UI Terbaru) -->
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

                    <!-- Grid Responsif (Urutan Otomatis Berbeda antara HP & Web) -->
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
                                            <p class="step-desc">—</p>
                                        </div>
                                    </li>
                                    <li class="tracking-step pending">
                                        <div class="step-circle">4</div>
                                        <div>
                                            <p class="step-title">Selesai</p>
                                            <p class="step-desc">—</p>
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
                                    <i class="bi bi-qr-code"></i>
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

                            <?php if (!empty($items)): ?>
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
                            <?php endif; ?>

                            <?php if ($discount > 0): ?>
                                <div class="d-flex justify-content-between align-items-center py-1 border-bottom text-success" style="font-size: 0.8rem;">
                                    <span>Voucher<?= $voucherCod !== '' ? ' (' . htmlspecialchars((string)$voucherCod) . ')' : '' ?></span>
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
                            <!-- Tombol Khusus HP (UI Terbaru: Kembali ke Home Oranye Penuh di Utama) -->
                            <a href="index.php?page=home&clear_orders=1" class="btn btn-pesan-lagi w-100 d-flex d-lg-none align-items-center justify-content-center gap-2 text-decoration-none">
                                <i class="bi bi-house-door-fill"></i>
                                <span>Kembali ke Home</span>
                            </a>
                            <a href="index.php?page=pesanan" class="btn btn-kembali-home w-100 d-flex d-lg-none align-items-center justify-content-center gap-2 text-decoration-none">
                                <i class="bi bi-receipt"></i>
                                <span>Lihat Semua Pesanan</span>
                            </a>

                            <!-- Tombol Khusus Web / Desktop (Tetap seperti UI Web sebelumnya) -->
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

        <?php else: ?>
            <!-- =========================================================
                 MODE 2: DAFTAR PESANAN SAYA (Tampilan Utama Menu Pesanan)
                 ========================================================= -->
            <div class="detail-outer-container">
                <div class="detail-mobile-frame">
                    <div class="page-header-box">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                            <h3 class="detail-title">Pesanan Saya</h3>
                            <a href="index.php?page=katalog" class="btn-new-order-compact">
                                <i class="bi bi-plus-lg"></i> Pesan Baru
                            </a>
                        </div>
                        <p class="text-muted mb-0" style="font-size: 0.78rem;">Daftar transaksi kamu. Klik pesanan untuk melihat kode QR pengambilan.</p>
                    </div>

                    <?php if (empty($orderList)): ?>
                        <div class="tracking-card bg-white border rounded-4 text-center py-4 px-3">
                            <div class="icon-summary-box text-orange mx-auto mb-3" style="width: 54px; height: 54px;">
                                <i class="bi bi-bag-x fs-4"></i>
                            </div>
                            <h5 class="fw-bold text-dark mb-1" style="font-size: 1rem;">Belum Ada Pesanan</h5>
                            <p class="text-muted small mb-3">Kamu belum memiliki transaksi pesanan kopi. Yuk pesan sekarang!</p>
                            <a href="index.php?page=katalog" class="btn btn-pesan-lagi text-decoration-none">
                                Mulai Pesan Kopi
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-3">
                            <?php foreach ($orderList as $item): ?>
                                <?php
                                    $kode       = $item['id_pesanan'] ?? 'FKS-001';
                                    $outlet     = $item['outlet'] ?? 'ForKos Coffee GC';
                                    $itemsArr   = $item['items'] ?? [];
                                    $firstQty   = (int)($item['kuantitas'] ?? 1);
                                    $firstName  = $item['item_nama'] ?? 'Pesanan Kopi ForKos';
                                    $extraCount = max(0, count($itemsArr) - 1);
                                    $menuTitle  = $firstQty . 'x ' . $firstName . ($extraCount > 0 ? " (+{$extraCount} menu lainnya)" : '');
                                    $calcSub    = 0;
                                    foreach ($itemsArr as $it) {
                                        $calcSub += ((int)($it['harga'] ?? 0)) * max(1, (int)($it['quantity'] ?? 1));
                                    }
                                    $itemDiskon = (int)($item['diskon_voucher'] ?? 0);
                                    $totalHarga = $calcSub > 0 ? max(0, $calcSub - $itemDiskon) : ($item['total_harga'] ?? 0);
                                    $statusText = $item['status'] ?? 'Sedang Dibuat';
                                    $tanggal    = !empty($item['created_at']) ? date('d M Y, H:i', strtotime($item['created_at'])) : 'Hari ini';
                                    $isDone     = (strtolower($statusText) === 'selesai');
                                ?>
                                <a href="index.php?page=pesanan&detail=<?= urlencode((string)$kode) ?>" class="text-decoration-none text-dark d-block">
                                    <div class="order-list-card">
                                        <div class="d-flex justify-content-between align-items-center gap-2 border-bottom pb-2 mb-2">
                                            <div class="d-flex align-items-center gap-2 min-width-0">
                                                <span class="order-mini-cup">
                                                    <i class="bi bi-cup-hot-fill"></i>
                                                </span>
                                                <div class="lh-sm min-width-0">
                                                    <span class="d-block fw-bold text-dark text-truncate" style="font-size: 0.84rem;"><?= htmlspecialchars((string)$kode) ?></span>
                                                    <span class="d-block text-muted" style="font-size: 0.7rem;"><?= htmlspecialchars($tanggal) ?></span>
                                                </div>
                                            </div>
                                            <span class="<?= $isDone ? 'status-pill-done' : 'status-pill-active' ?>">
                                                <?= htmlspecialchars((string)$statusText) ?>
                                            </span>
                                        </div>

                                        <div class="mb-2">
                                            <h6 class="fw-bold text-dark mb-1" style="font-size: 0.94rem;"><?= htmlspecialchars((string)$menuTitle) ?></h6>
                                            <span class="text-muted d-block" style="font-size: 0.76rem;">
                                                <i class="bi bi-geo-alt-fill text-orange me-1"></i><?= htmlspecialchars((string)$outlet) ?>
                                            </span>
                                        </div>

                                        <div class="d-flex justify-content-between align-items-center pt-2 border-top gap-2">
                                            <div class="text-start lh-sm">
                                                <span class="d-block text-muted" style="font-size: 0.68rem;">Total Bayar</span>
                                                <span class="detail-total-price">
                                                    Rp<?= number_format((float)$totalHarga, 0, ',', '.') ?>
                                                </span>
                                            </div>
                                            <span class="btn btn-outline-ForKos btn-sm rounded-pill px-3" style="font-size: 0.76rem; white-space: nowrap;">
                                                <i class="bi bi-qr-code me-1"></i> Lihat QR
                                            </span>
                                        </div>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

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

</body>
</html>