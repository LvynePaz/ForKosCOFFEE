<?php
$userName = $_SESSION['user_name'] ?? 'Cikocut';
$order = $order ?? [
    'id_pesanan'   => 'FKS-241126-0832',
    'outlet'       => 'ForKos Coffee GC',
    'status'       => 'Sedang Dibuat',
    'estimasi'     => 'Barista sedang meracik kopimu',
    'pick_up_code' => 'A 127',
    'outlet_id'    => 'gc',
    'items'        => [
        [
            'id'          => 1,
            'nama'        => 'Caramel Macchiato',
            'quantity'    => 1,
            'harga'       => 28000,
            'kustomisasi' => 'Reguler • Gula Normal'
        ]
    ],
    'subtotal'      => 28000,
    'biaya_layanan' => 2000,
    'total_harga'   => 30000,
    'pembayaran'    => 'qris'
];

$orderItems = $order['items'] ?? [];
if (empty($orderItems)) {
    $orderItems[] = [
        'id'          => $order['item_id'] ?? 1,
        'nama'        => $order['item_nama'] ?? 'Menu Kopi',
        'quantity'    => (int)($order['kuantitas'] ?? 1),
        'harga'       => (int)($order['subtotal'] ?? 28000),
        'kustomisasi' => $order['kustomisasi'] ?? 'Reguler • Gula Normal'
    ];
}

$qrContent = ($order['id_pesanan'] ?? 'FKS-241126-0832') . '|' . preg_replace('/\s+/', '', $order['pick_up_code'] ?? 'A127');
$outletId = $order['outlet_id'] ?? 'gc';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Detail Pelacakan - ForKos Coffee</title>
    <!-- Bootstrap 5 CDN & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        .tracking-desktop-wrapper {
            max-width: 960px;
            margin: 0 auto;
            padding-bottom: 80px;
        }
        .tracking-card {
            background: #ffffff;
            border-radius: 20px;
            padding: 24px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            border: 1px solid #f0f0f0;
        }
        .tracking-back-btn {
            width: 38px;
            height: 38px;
            display: grid;
            place-items: center;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            color: #1f2937;
            text-decoration: none;
            transition: all .2s;
        }
        .tracking-back-btn:hover {
            background: #f9fafb;
            color: #111827;
        }

        /* Stepper matching SDD Gambar 5.6 */
        .stepper-wrapper {
            position: relative;
            padding-left: 12px;
            margin: 18px 0 24px;
        }
        .stepper-row {
            display: flex;
            align-items: flex-start;
            position: relative;
            padding-bottom: 20px;
        }
        .stepper-row:last-child {
            padding-bottom: 0;
        }
        .stepper-connector {
            position: absolute;
            top: 26px;
            left: 13px;
            bottom: 0;
            width: 2px;
            background: #e5e7eb;
        }
        .stepper-connector.active {
            background: #fa5a00;
        }
        .stepper-icon {
            z-index: 2;
            width: 28px;
            height: 28px;
            flex: 0 0 28px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            font-size: 0.75rem;
            font-weight: 700;
            background: #f3f4f6;
            color: #6b7280;
            border: 1px solid #e5e7eb;
        }
        .stepper-row.completed .stepper-icon {
            background: #fa5a00;
            color: #ffffff;
            border-color: #fa5a00;
        }
        .stepper-row.current .stepper-icon {
            background: #fa5a00;
            color: #ffffff;
            border-color: #fa5a00;
            box-shadow: 0 0 0 3px rgba(250, 90, 0, 0.2);
        }
        .stepper-text {
            margin-left: 14px;
        }
        .stepper-text h2 {
            font-size: 0.88rem;
            font-weight: 700;
            margin: 0 0 2px;
            color: #111827;
        }
        .stepper-text p {
            font-size: 0.76rem;
            color: #6b7280;
            margin: 0;
        }

        /* Pick-up Code Card (Dark Card per SDD Gambar 5.6) */
        .pickup-dark-card {
            background: #111317;
            border-radius: 20px;
            padding: 26px 20px;
            text-align: center;
            color: #ffffff;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.12);
        }
        .pickup-label {
            color: #fa5a00;
            font-size: 0.75rem;
            font-weight: 800;
            letter-spacing: 2.5px;
            margin-bottom: 6px;
        }
        .pickup-code-number {
            font-size: 2.4rem;
            font-weight: 800;
            letter-spacing: 4px;
            line-height: 1.1;
            margin-bottom: 16px;
            color: #ffffff;
        }
        .pickup-qr-box {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            background: #ffffff;
            padding: 10px;
            border-radius: 12px;
            min-width: 110px;
            min-height: 110px;
        }
        .pickup-qr-box img,
        .pickup-qr-box canvas,
        .pickup-qr-box svg {
            display: block;
            margin: 0 auto;
            max-width: 100px;
            max-height: 100px;
        }
        .pickup-note {
            color: #9ca3af;
            font-size: 0.74rem;
            margin-top: 14px;
            margin-bottom: 0;
        }

        /* Order items summary */
        .order-summary-box {
            background: #fafafa;
            border: 1px solid #eeeeee;
            border-radius: 16px;
            padding: 16px;
        }
        .btn-home-orange {
            background: #fa5a00;
            color: #ffffff;
            font-weight: 700;
            font-size: 0.95rem;
            padding: 14px;
            border-radius: 14px;
            border: none;
            display: block;
            width: 100%;
            text-align: center;
            text-decoration: none;
            box-shadow: 0 6px 18px rgba(250, 90, 0, 0.25);
            transition: all .2s;
        }
        .btn-home-orange:hover,
        .btn-home-orange:focus {
            background: #e04f00;
            color: #ffffff;
        }
        .btn-katalog-outline {
            border: 1.5px solid #fa5a00;
            color: #fa5a00;
            font-weight: 600;
            font-size: 0.9rem;
            padding: 11px;
            border-radius: 14px;
            background: transparent;
            display: block;
            width: 100%;
            text-align: center;
            text-decoration: none;
            transition: all .2s;
        }
        .btn-katalog-outline:hover {
            background: #fff5ef;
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
                    <div class="brand-mini-icon"><i class="bi bi-cup-hot-fill text-white"></i></div>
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

<main class="container py-3 py-md-4 tracking-desktop-wrapper">

    <!-- Grid 2 Kolom di Desktop (Rapi, Seimbang, Tidak Berjarak Kosong) -->
    <div class="row g-4 align-items-start">

        <!-- Kolom Kiri: Detail Pelacakan, Stepper, & Rincian Menu Realtime -->
        <div class="col-12 col-lg-7">
            <div class="tracking-card">
                <!-- Header -->
                <div class="d-flex align-items-center gap-3 mb-3">
                    <a href="index.php?page=katalog&amp;outlet=<?= urlencode($outletId) ?>" class="tracking-back-btn" aria-label="Kembali ke katalog">
                        <i class="bi bi-chevron-left"></i>
                    </a>
                    <h1 class="h5 mb-0 fw-bold text-dark">Detail Pelacakan</h1>
                </div>

                <!-- Order Meta -->
                <div class="row g-2 mb-3 pb-3 border-bottom">
                    <div class="col-6">
                        <span class="text-muted d-block" style="font-size: 0.72rem;">ID Pesanan</span>
                        <strong class="d-block text-dark" style="font-size: 0.85rem;"><?= htmlspecialchars($order['id_pesanan']) ?></strong>
                    </div>
                    <div class="col-6">
                        <span class="text-muted d-block" style="font-size: 0.72rem;">Outlet</span>
                        <strong class="d-block text-dark" style="font-size: 0.85rem;"><?= htmlspecialchars($order['outlet']) ?></strong>
                    </div>
                </div>

                <!-- Stepper Timeline Status Pesanan -->
                <div class="stepper-wrapper">
                    <div class="stepper-row completed">
                        <div class="stepper-connector active"></div>
                        <div class="stepper-icon"><i class="bi bi-check-lg"></i></div>
                        <div class="stepper-text">
                            <h2>Pesanan Diterima</h2>
                            <p>09.42 WIB</p>
                        </div>
                    </div>

                    <div class="stepper-row current">
                        <div class="stepper-connector"></div>
                        <div class="stepper-icon">2</div>
                        <div class="stepper-text">
                            <h2>Sedang Dibuat</h2>
                            <p><?= htmlspecialchars($order['estimasi'] ?? 'Barista sedang meracik pesananmu') ?></p>
                        </div>
                    </div>

                    <div class="stepper-row">
                        <div class="stepper-connector"></div>
                        <div class="stepper-icon">3</div>
                        <div class="stepper-text">
                            <h2>Siap Diambil</h2>
                            <p>&mdash;</p>
                        </div>
                    </div>

                    <div class="stepper-row">
                        <div class="stepper-icon">4</div>
                        <div class="stepper-text">
                            <h2>Selesai</h2>
                            <p>&mdash;</p>
                        </div>
                    </div>
                </div>

                <!-- Daftar Rincian Menu yang Realtime Dibeli -->
                <section class="order-summary-box" aria-label="Rincian item pesanan">
                    <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                        <span class="fw-bold text-dark small">Daftar Menu Dibeli (<?= count($orderItems) ?>)</span>
                        <span class="badge bg-success-subtle text-success border border-success-subtle small" style="font-size: 0.7rem;">
                            <?= strtoupper(htmlspecialchars($order['pembayaran'] ?? 'QRIS')) ?>
                        </span>
                    </div>

                    <?php foreach ($orderItems as $idx => $it): ?>
                        <div class="d-flex justify-content-between align-items-start py-2 <?= $idx > 0 ? 'border-top' : '' ?>">
                            <div class="d-flex align-items-center gap-2">
                                <div class="bg-light rounded-3 p-2 text-orange">
                                    <i class="bi bi-cup-hot-fill fs-6"></i>
                                </div>
                                <div>
                                    <div class="fw-bold text-dark" style="font-size: 0.88rem;">
                                        <?= (int)$it['quantity'] ?>&times; <?= htmlspecialchars($it['nama']) ?>
                                    </div>
                                    <div class="text-muted" style="font-size: 0.74rem;">
                                        <?= htmlspecialchars($it['kustomisasi'] ?? 'Reguler • Gula Normal') ?>
                                    </div>
                                </div>
                            </div>
                            <div class="fw-bold text-orange text-end" style="font-size: 0.88rem;">
                                Rp<?= number_format((int)$it['harga'] * (int)$it['quantity'], 0, ',', '.') ?>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <div class="d-flex justify-content-between align-items-center pt-2 mt-1 border-top text-muted" style="font-size: 0.78rem;">
                        <span>Biaya Layanan</span>
                        <span class="fw-semibold text-dark">Rp<?= number_format((int)($order['biaya_layanan'] ?? 2000), 0, ',', '.') ?></span>
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-2 mt-1 border-top">
                        <span class="fw-bold text-dark">Total Pembayaran</span>
                        <span class="fw-bold text-orange fs-6">
                            Rp<?= number_format((int)($order['total_harga'] ?? 30000), 0, ',', '.') ?>
                        </span>
                    </div>
                </section>
            </div>
        </div>

        <!-- Kolom Kanan: Kartu Hitam Pick-up Code persis SDD Gambar 5.6 & Tombol Aksi -->
        <div class="col-12 col-lg-5">
            <div class="sticky-lg-top" style="top: 90px; z-index: 10;">
                <section class="pickup-dark-card mb-3" aria-label="Kode pengambilan pesanan">
                    <div class="pickup-label">PICK-UP CODE</div>
                    <div class="pickup-code-number"><?= htmlspecialchars($order['pick_up_code']) ?></div>
                    <div class="pickup-qr-box">
                        <div id="pickupQr" role="img" aria-label="QR Code Pick-up">
                            <!-- SVG Fallback jika koneksi internet terganggu/offline -->
                            <svg width="90" height="90" viewBox="0 0 100 100" fill="#111317">
                                <rect x="5" y="5" width="25" height="25" rx="3" fill="none" stroke="#111317" stroke-width="5"/>
                                <rect x="12" y="12" width="11" height="11"/>
                                <rect x="70" y="5" width="25" height="25" rx="3" fill="none" stroke="#111317" stroke-width="5"/>
                                <rect x="77" y="12" width="11" height="11"/>
                                <rect x="5" y="70" width="25" height="25" rx="3" fill="none" stroke="#111317" stroke-width="5"/>
                                <rect x="12" y="77" width="11" height="11"/>
                                <rect x="40" y="15" width="8" height="8"/>
                                <rect x="52" y="25" width="8" height="8"/>
                                <rect x="38" y="40" width="24" height="24" rx="2" fill="#fa5a00"/>
                                <rect x="15" y="45" width="8" height="8"/>
                                <rect x="72" y="45" width="8" height="8"/>
                                <rect x="45" y="75" width="8" height="8"/>
                                <rect x="70" y="70" width="10" height="10"/>
                                <rect x="82" y="82" width="10" height="10"/>
                            </svg>
                        </div>
                    </div>
                    <p class="pickup-note">Tunjukkan kode ini saat mengambil pesanan</p>
                </section>

                <div class="d-flex flex-column gap-2">
                    <a class="btn-home-orange" href="index.php?page=home">
                        <i class="bi bi-house-door me-1"></i> Kembali ke Home
                    </a>
                    <a class="btn-katalog-outline" href="index.php?page=katalog&amp;outlet=<?= urlencode($outletId) ?>">
                        <i class="bi bi-plus-circle me-1"></i> Pesan Menu Lainnya
                    </a>
                </div>
            </div>
        </div>

    </div>

</main>

<!-- Bottom Nav Mobile -->
<div class="mobile-bottom-nav d-md-none">
    <a href="index.php?page=home" class="nav-bottom-item active text-decoration-none">
        <i class="bi bi-house-door-fill"></i>
        <span>Home</span>
    </a>
    <a href="index.php?page=pesanan" class="nav-bottom-item text-decoration-none">
        <i class="bi bi-bag"></i>
        <span>Pesanan</span>
    </a>
</div>

<!-- Script QRCode dengan try-catch agar aman dari gangguan jaringan (offline friendly) -->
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
                colorDark: '#111317',
                colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.M
            });
        }
    } catch (e) {
        // Fallback SVG otomatis aktif jika library CDN gagal termuat
    }
</script>
</body>
</html>
