<?php
$userName    = $_SESSION['user_name'] ?? 'Cikocut';
$detailParam = $_GET['detail'] ?? null;

$orderList = (isset($orders) && is_array($orders))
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
            max-width: 940px;
            margin: 0 auto 24px auto;
        }

        .order-list-card {
            background: #ffffff;
            border: 1.5px solid #ececec;
            border-radius: 18px;
            padding: 18px 20px;
            transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
        }

        .order-list-card:hover {
            transform: translateY(-2px);
            border-color: #ffd8c2;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.05);
        }

        .status-pill-active {
            background-color: #fff3eb;
            color: #fa5a00;
            border: 1px solid #ffd5bc;
            font-size: 0.74rem;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 50px;
        }

        .status-pill-done {
            background-color: #ecfdf5;
            color: #059669;
            border: 1px solid #a7f3d0;
            font-size: 0.74rem;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 50px;
        }

        .btn-back-circle {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            background: #ffffff;
            border: 1.5px solid #e5e7eb;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #1f242d;
            flex-shrink: 0;
            transition: all 0.2s ease;
        }

        .btn-back-circle:hover {
            border-color: #fa5a00;
            color: #fa5a00;
        }

        /* =========================================================
           DETAIL PELACAKAN: RESPONSIF MOBILE (UI BARU) & DESKTOP (WEB)
           ========================================================= */
        .detail-outer-container {
            max-width: 940px;
            margin: 0 auto;
        }

        /* Tampilan Mobile (< 992px): Satu kartu putih utuh sesuai UI terbaru */
        @media (max-width: 991.98px) {
            .detail-mobile-frame {
                background: #ffffff;
                border: 1.5px solid #ececec;
                border-radius: 22px;
                padding: 18px 16px 20px 16px;
                box-shadow: 0 4px 18px rgba(0, 0, 0, 0.04);
            }

            .detail-header-row {
                margin-bottom: 16px;
            }

            .mobile-meta-header {
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
                gap: 12px;
                padding-bottom: 14px;
                margin-bottom: 18px;
                border-bottom: 1px solid #f0f0f0;
            }

            .detail-grid-layout {
                display: flex;
                flex-direction: column;
                gap: 18px;
            }

            .block-stepper {
                order: 1;
            }

            .block-pickup {
                order: 2;
            }

            .block-items {
                order: 3;
                background: #ffffff;
                border: 1.5px solid #ececec;
                border-radius: 18px;
                padding: 16px;
            }

            .block-actions {
                order: 4;
                display: flex;
                flex-direction: column;
                gap: 10px;
                margin-top: 2px;
            }

            .desktop-only-card {
                background: transparent;
                border: none;
                padding: 0;
                box-shadow: none !important;
            }
        }

        /* Tampilan Web / Desktop (>= 992px): Tetap 2 kolom seperti semula */
        @media (min-width: 992px) {
            .detail-header-row {
                margin-bottom: 24px;
            }

            .detail-grid-layout {
                display: grid;
                grid-template-columns: 7fr 5fr;
                column-gap: 24px;
                row-gap: 16px;
                align-items: start;
            }

            .block-stepper {
                grid-column: 1;
                grid-row: 1 / 3;
                align-self: start;
            }

            .block-items {
                grid-column: 1;
                grid-row: 3;
                align-self: start;
            }

            .block-pickup {
                grid-column: 2;
                grid-row: 1;
                align-self: start;
            }

            .block-actions {
                grid-column: 2;
                grid-row: 2 / 4;
                align-self: start;
                display: flex;
                flex-direction: column;
                gap: 10px;
            }

            .tracking-card {
                background: #ffffff;
                border: 1.5px solid #ececec;
                border-radius: 20px;
                padding: 20px 22px;
            }
        }

        .order-meta-box {
            background: #f8f9fa;
            border-radius: 14px;
            padding: 14px 18px;
        }

        .tracking-stepper {
            position: relative;
            padding-left: 0;
            margin: 0;
            list-style: none;
        }

        .tracking-step {
            position: relative;
            display: flex;
            align-items: flex-start;
            gap: 14px;
            padding-bottom: 22px;
        }

        .tracking-step:last-child {
            padding-bottom: 0;
        }

        .tracking-step::before {
            content: "";
            position: absolute;
            left: 15px;
            top: 32px;
            bottom: 0;
            width: 2px;
            background-color: #e5e7eb;
        }

        .tracking-step:last-child::before {
            display: none;
        }

        .tracking-step.done::before {
            background-color: #fa5a00;
        }

        .step-circle {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            font-weight: 700;
            flex-shrink: 0;
            position: relative;
            z-index: 1;
            background-color: #e5e7eb;
            color: #6b7280;
        }

        .tracking-step.done .step-circle,
        .tracking-step.active .step-circle {
            background-color: #fa5a00;
            color: #ffffff;
        }

        .tracking-step.active .step-circle {
            box-shadow: 0 0 0 6px rgba(250, 90, 0, 0.18);
        }

        .step-title {
            font-size: 0.92rem;
            font-weight: 700;
            color: #1f242d;
            margin-bottom: 2px;
        }

        .tracking-step.active .step-title {
            color: #fa5a00;
        }

        .tracking-step.pending .step-title {
            color: #6c757d;
            font-weight: 600;
        }

        .step-desc {
            font-size: 0.78rem;
            color: #6c757d;
            margin-bottom: 0;
        }

        .pickup-code-card {
            background: linear-gradient(145deg, #161b29 0%, #0d111a 100%);
            border-radius: 22px;
            padding: 26px 22px;
            color: #ffffff;
            text-align: center;
            box-shadow: 0 10px 28px rgba(13, 17, 26, 0.22);
        }

        .pickup-label {
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 1.5px;
            color: #fa5a00;
            text-transform: uppercase;
            margin-bottom: 6px;
        }

        .pickup-number {
            font-size: 2.3rem;
            font-weight: 800;
            letter-spacing: 2px;
            color: #ffffff;
            margin-bottom: 18px;
        }

        .qr-wrapper {
            background: #ffffff;
            border-radius: 16px;
            padding: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 16px;
        }

        .qr-wrapper i {
            font-size: 5.5rem;
            line-height: 1;
            color: #111827;
        }

        .btn-pesan-lagi {
            background-color: #fa5a00;
            color: #ffffff;
            border: none;
            border-radius: 14px;
            padding: 12px 20px;
            font-weight: 700;
            font-size: 0.9rem;
            box-shadow: 0 6px 16px rgba(250, 90, 0, 0.25);
        }

        .btn-pesan-lagi:hover {
            background-color: #e04e00;
            color: #ffffff;
        }

        .btn-kembali-home {
            background-color: #ffffff;
            color: #1f242d;
            border: 1.5px solid #dee2e6;
            border-radius: 14px;
            padding: 11px 20px;
            font-weight: 700;
            font-size: 0.88rem;
        }

        .btn-kembali-home:hover {
            border-color: #fa5a00;
            color: #fa5a00;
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
            
            <!-- Menu Navigasi Desktop -->
            <div class="d-none d-md-flex align-items-center gap-3">
                <div class="forkos-nav-links">
                    <a href="index.php?page=home" class="forkos-nav-link">Home</a>
                    <a href="index.php?page=katalog" class="forkos-nav-link">Katalog Menu</a>
                    <a href="index.php?page=voucher" class="forkos-nav-link">Voucher</a>
                    <a href="index.php?page=pesanan" class="forkos-nav-link active">Pesanan</a>
                </div>
                <a href="index.php?page=login" class="btn btn-outline-tomoro btn-sm px-3 rounded-pill ms-2">
                    <i class="bi bi-person-circle me-1"></i> <?= htmlspecialchars($userName) ?>
                </a>
            </div>

            <!-- Tampilan Kanan Mobile -->
            <div class="d-flex d-md-none align-items-center">
                <a href="index.php?page=login" class="btn btn-sm btn-light rounded-circle p-1">
                    <i class="bi bi-person-fill text-dark fs-5"></i>
                </a>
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
                $serviceFee = (int)($selectedOrder['biaya_layanan'] ?? 2000);
                $discount   = (int)($selectedOrder['diskon_voucher'] ?? 0);
                $voucherCod = $selectedOrder['voucher'] ?? '';
                $totalPrice = (int)($selectedOrder['total_harga'] ?? 0);
                $waktuOrder = !empty($selectedOrder['created_at'])
                    ? date('H.i', strtotime($selectedOrder['created_at']))
                    : date('H.i');
                $statusSteps = ['Pesanan Diterima', 'Sedang Dibuat', 'Siap Diambil', 'Selesai'];
                $currentStatus = (string)($selectedOrder['status'] ?? 'Pesanan Diterima');
                $currentStepIdx = array_search($currentStatus, $statusSteps, true);
                if ($currentStepIdx === false) {
                    $currentStepIdx = 1;
                }
            ?>

            <div class="detail-outer-container">
                <div class="detail-mobile-frame">

                    <!-- Header Detail Pelacakan -->
                    <div class="detail-header-row d-flex align-items-center gap-3">
                        <a href="index.php?page=pesanan" class="btn-back-circle text-decoration-none" title="Kembali ke Daftar Pesanan">
                            <i class="bi bi-chevron-left"></i>
                        </a>
                        <div>
                            <h3 class="fw-bold text-dark mb-0" style="font-size: 1.35rem;">Detail Pelacakan</h3>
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

                                <?php
                                    $stepDescs = [
                                        $waktuOrder,
                                        'Barista sedang meracik pesananmu',
                                        'Pesanan siap diambil di outlet',
                                        'Pesanan telah selesai diambil'
                                    ];
                                ?>
                                <ul class="tracking-stepper">
                                    <?php foreach ($statusSteps as $idx => $label): ?>
                                        <?php
                                            if ($idx < $currentStepIdx || ($currentStepIdx === 3 && $idx === 3)) {
                                                $cls  = 'done';
                                                $icon = '<i class="bi bi-check-lg"></i>';
                                            } elseif ($idx === $currentStepIdx) {
                                                $cls  = 'active';
                                                $icon = (string)($idx + 1);
                                            } else {
                                                $cls  = 'pending';
                                                $icon = (string)($idx + 1);
                                            }
                                            $desc = ($idx <= $currentStepIdx) ? $stepDescs[$idx] : '—';
                                        ?>
                                        <li class="tracking-step <?= $cls ?>">
                                            <div class="step-circle"><?= $icon ?></div>
                                            <div>
                                                <p class="step-title"><?= htmlspecialchars($label) ?></p>
                                                <p class="step-desc"><?= htmlspecialchars($desc) ?></p>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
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
                                        $kustItem = $it['kustomisasi'] ?? 'Reguler • Gula Normal • Tanpa topping';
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

                            <div class="d-flex justify-content-between align-items-center py-1 border-bottom text-muted" style="font-size: 0.8rem;">
                                <span>Biaya Layanan</span>
                                <span class="fw-semibold text-dark">Rp<?= number_format($serviceFee, 0, ',', '.') ?></span>
                            </div>

                            <?php if ($discount > 0): ?>
                                <div class="d-flex justify-content-between align-items-center py-1 border-bottom text-success" style="font-size: 0.8rem;">
                                    <span>Voucher<?= $voucherCod !== '' ? ' (' . htmlspecialchars((string)$voucherCod) . ')' : '' ?></span>
                                    <span class="fw-semibold">-Rp<?= number_format($discount, 0, ',', '.') ?></span>
                                </div>
                            <?php endif; ?>

                            <div class="d-flex justify-content-between align-items-center pt-2">
                                <span class="fw-bold text-dark" style="font-size: 0.92rem;">Total Pembayaran</span>
                                <span class="fw-bold text-orange fs-6">Rp<?= number_format($totalPrice, 0, ',', '.') ?></span>
                            </div>
                        </div>

                        <!-- BLOK 4: Tombol Aksi -->
                        <div class="block-actions">
                            <!-- Tombol Khusus HP (UI Terbaru: Kembali ke Home Oranye Penuh di Utama) -->
                            <a href="index.php?page=home&clear_orders=1" class="btn btn-pesan-lagi w-100 py-3 d-lg-none text-decoration-none">
                                Kembali ke Home
                            </a>
                            <a href="index.php?page=pesanan" class="btn btn-kembali-home w-100 d-lg-none text-decoration-none">
                                <i class="bi bi-list-ul me-1"></i> Lihat Semua Pesanan
                            </a>

                            <!-- Tombol Khusus Web / Desktop (Tetap seperti UI Web sebelumnya) -->
                            <a href="index.php?page=pesanan" class="btn btn-pesan-lagi w-100 d-none d-lg-block text-decoration-none">
                                <i class="bi bi-list-ul me-1"></i> Lihat Semua Pesanan
                            </a>
                            <a href="index.php?page=home&clear_orders=1" class="btn btn-kembali-home w-100 d-none d-lg-block text-decoration-none">
                                Kembali ke Home
                            </a>
                        </div>

                    </div>
                </div>
            </div>

        <?php else: ?>
            <!-- =========================================================
                 MODE 2: DAFTAR PESANAN SAYA (Tampilan Utama Menu Pesanan)
                 ========================================================= -->
            <div class="page-header-box d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h3 class="fw-bold text-dark mb-1">Pesanan Saya</h3>
                    <p class="text-muted small mb-0">Daftar transaksi yang sudah kamu pesan. Klik pesanan untuk melihat kode QR pengambilan.</p>
                </div>
                <a href="index.php?page=katalog" class="btn btn-pesan-lagi text-decoration-none">
                    <i class="bi bi-plus-lg me-1"></i> Pesan Baru
                </a>
            </div>

            <div class="mx-auto" style="max-width: 940px;">
                <?php if (empty($orderList)): ?>
                    <div class="tracking-card bg-white border rounded-4 text-center py-5 shadow-sm">
                        <div class="icon-summary-box text-orange mx-auto mb-3" style="width: 60px; height: 60px;">
                            <i class="bi bi-bag-x fs-3"></i>
                        </div>
                        <h5 class="fw-bold text-dark mb-1">Belum Ada Pesanan</h5>
                        <p class="text-muted small mb-4">Kamu belum memiliki transaksi pesanan kopi. Yuk pesan sekarang!</p>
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
                                $totalHarga = $item['total_harga'] ?? 0;
                                $statusText = $item['status'] ?? 'Sedang Dibuat';
                                $tanggal    = !empty($item['created_at']) ? date('d M Y, H:i', strtotime($item['created_at'])) : 'Hari ini';
                                $isDone     = (strtolower($statusText) === 'selesai');
                            ?>
                            <a href="index.php?page=pesanan&detail=<?= urlencode((string)$kode) ?>" class="text-decoration-none text-dark">
                                <div class="order-list-card shadow-sm">
                                    <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                                        <div class="d-flex align-items-center gap-2">
                                            <i class="bi bi-cup-hot-fill text-orange"></i>
                                            <span class="fw-bold text-dark" style="font-size: 0.88rem;"><?= htmlspecialchars((string)$kode) ?></span>
                                            <span class="text-muted small">&bull; <?= htmlspecialchars($tanggal) ?></span>
                                        </div>
                                        <span class="<?= $isDone ? 'status-pill-done' : 'status-pill-active' ?>">
                                            <?= htmlspecialchars((string)$statusText) ?>
                                        </span>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                        <div>
                                            <h6 class="fw-bold text-dark mb-1"><?= htmlspecialchars((string)$menuTitle) ?></h6>
                                            <span class="text-muted small">
                                                <i class="bi bi-geo-alt-fill text-orange me-1"></i><?= htmlspecialchars((string)$outlet) ?>
                                            </span>
                                        </div>

                                        <div class="d-flex align-items-center gap-3">
                                            <div class="text-end">
                                                <span class="d-block text-muted" style="font-size: 0.7rem;">Total Bayar</span>
                                                <span class="fw-bold text-orange" style="font-size: 0.95rem;">
                                                    Rp<?= number_format((float)$totalHarga, 0, ',', '.') ?>
                                                </span>
                                            </div>
                                            <span class="btn btn-outline-tomoro btn-sm rounded-pill px-3">
                                                <i class="bi bi-qr-code me-1"></i> Lihat QR
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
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