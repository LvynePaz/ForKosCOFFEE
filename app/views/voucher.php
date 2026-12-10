<?php
$userName    = $_SESSION['user_name'] ?? 'Guest';
$claimedCode = trim($_GET['claim'] ?? '');
$outletId    = $outletId ?? 'gc';

$voucherList = (!empty($vouchers) && is_array($vouchers)) ? $vouchers : [
    [
        'badge'       => '30% OFF',
        'judul'       => 'Diskon 30% Ambil Sendiri',
        'deskripsi'   => 'Khusus pesanan pick-up mandiri di outlet ForKos Coffee',
        'kode'        => 'yiesanlimaratusjadirefund',
        'status'      => 'Tersedia',
    ],
    [
        'badge'       => 'Rp5.000 OFF',
        'judul'       => 'Potongan Rp5.000',
        'deskripsi'   => 'Minimal belanja Rp25.000 untuk semua varian kopi',
        'kode'        => 'FORKOSHEMAT',
        'status'      => 'Tersedia',
    ],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kupon & Voucher - ForKos Coffee</title>
    <!-- Bootstrap 5 CDN & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .voucher-header {
            text-align: center;
            max-width: 560px;
            margin: 0 auto 20px auto;
        }

        .voucher-header h2 {
            font-size: 1.55rem;
            letter-spacing: -0.02em;
        }

        .voucher-header p {
            font-size: 0.86rem;
            line-height: 1.45;
        }

        .voucher-claim-alert {
            max-width: 760px;
            font-size: 0.82rem;
            border-radius: 14px;
            padding: 10px 14px;
        }

        .voucher-card {
            background: #fff9f5;
            border: 1.5px dashed var(--ForKos-orange, #fa5a00);
            border-radius: 14px;
            padding: 14px 16px;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .voucher-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(250, 90, 0, 0.1);
        }

        .voucher-badge {
            display: inline-block;
            background-color: var(--ForKos-orange, #fa5a00);
            color: #ffffff;
            font-size: 0.68rem;
            font-weight: 700;
            padding: 3px 9px;
            border-radius: 50px;
            margin-bottom: 6px;
            width: fit-content;
        }

        .voucher-code-box {
            background: #ffffff;
            border: 1px solid #e6e6e6;
            border-radius: 10px;
            padding: 6px 10px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-top: 10px;
        }

        .voucher-code-text {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.82rem;
            font-weight: 700;
            color: var(--ForKos-orange, #fa5a00);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            min-width: 0;
        }

        .btn-copy-code {
            background: #f8f9fa;
            border: 1px solid #dedede;
            color: #171717;
            font-size: 0.74rem;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 8px;
            cursor: pointer;
            white-space: nowrap;
            flex-shrink: 0;
            transition: all 0.2s ease;
        }

        .btn-copy-code:hover {
            background: var(--ForKos-orange, #fa5a00);
            border-color: var(--ForKos-orange, #fa5a00);
            color: #ffffff;
        }

        .btn-copy-code.copied {
            background: #198754;
            border-color: #198754;
            color: #ffffff;
        }

        .btn-pesan-sekarang {
            background-color: var(--ForKos-orange, #fa5a00);
            color: #ffffff;
            border: none;
            border-radius: 15px;
            padding: 11px 24px;
            font-weight: 700;
            font-size: 0.88rem;
            box-shadow: 0 6px 16px rgba(250, 90, 0, 0.22);
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-pesan-sekarang:hover {
            background-color: var(--ForKos-orange-hover, #e04e00);
            color: #ffffff;
            transform: translateY(-2px);
        }

        .btn-gunakan-voucher {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 6px;
            margin-top: 8px;
            padding: 8px 12px;
            border-radius: 11px;
            background: var(--ForKos-orange, #fa5a00);
            color: #ffffff;
            font-size: 0.8rem;
            font-weight: 700;
            text-decoration: none;
        }

        .btn-gunakan-voucher:hover,
        .btn-gunakan-voucher:focus-visible {
            background: var(--ForKos-orange-hover, #e04e00);
            color: #ffffff;
        }

        @media (max-width: 575.98px) {
            .voucher-header {
                margin: 0 auto 14px auto;
            }
            .voucher-header h2 {
                font-size: 1.22rem;
                margin-bottom: 4px !important;
            }
            .voucher-header p {
                font-size: 0.78rem;
                max-width: 290px;
                margin: 0 auto;
            }
            .voucher-claim-alert {
                font-size: 0.76rem;
                padding: 9px 12px;
                margin-bottom: 14px !important;
            }
            .voucher-card {
                padding: 12px 14px;
            }
            .voucher-card h5 {
                font-size: 0.92rem;
            }
            .voucher-card p {
                font-size: 0.74rem !important;
            }
            .voucher-code-text {
                font-size: 0.76rem;
            }
            .btn-gunakan-voucher {
                padding: 8px 12px;
                font-size: 0.78rem;
            }
            .btn-pesan-sekarang {
                width: 100%;
                justify-content: center;
                padding: 12px 16px;
                font-size: 0.86rem;
            }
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
                <span class="badge-ui">PROMO</span>
            </div>
            
            <!-- Menu Navigasi & Profil Akun -->
            <div class="d-flex align-items-center gap-3">
                <div class="forkos-nav-links d-none d-md-flex">
                    <a href="index.php?page=home" class="forkos-nav-link">Home</a>
                    <a href="index.php?page=katalog" class="forkos-nav-link">Katalog Menu</a>
                    <a href="index.php?page=voucher" class="forkos-nav-link active">Voucher</a>
                    <a href="index.php?page=pesanan" class="forkos-nav-link">Pesanan</a>
                </div>
                <?php require __DIR__ . '/partials/profile_menu.php'; ?>
            </div>
        </div>
    </nav>

    <!-- Konten Utama -->
    <main class="container py-3 py-md-4">

        <!-- Header Terpusat -->
        <div class="voucher-header">
            <h2 class="fw-bold text-dark mb-2">Kupon &amp; Voucher Saya</h2>
            <p class="text-muted mb-0">Gunakan kode voucher saat checkout untuk menikmati potongan harga menarik.</p>
        </div>

        <!-- Notifikasi Jika Baru Klaim Voucher dari Home -->
        <?php if (!empty($claimedCode)): ?>
            <div class="alert alert-success d-flex align-items-center justify-content-between gap-2 mb-3 mx-auto voucher-claim-alert">
                <div>
                    <i class="bi bi-check-circle-fill me-1"></i>
                    Voucher <strong><?= htmlspecialchars($claimedCode) ?></strong> berhasil diklaim dan siap dipakai!
                </div>
                <button type="button" class="btn-close btn-sm flex-shrink-0" onclick="this.parentElement.remove()"></button>
            </div>
        <?php endif; ?>

        <!-- Grid Kartu Voucher -->
        <div class="row g-3 justify-content-center mx-auto" style="max-width: 760px;">
            <?php foreach ($voucherList as $v): ?>
                <?php
                    $badge     = $v['badge'] ?? 'PROMO';
                    $judul     = $v['judul'] ?? ($v['nama_voucher'] ?? 'Promo Spesial');
                    $deskripsi = $v['deskripsi'] ?? 'Berlaku untuk pemesanan di ForKos Coffee';
                    $kode      = $v['kode'] ?? ($v['kode_voucher'] ?? '');
                ?>
                <div class="col-12 col-md-6">
                    <div class="voucher-card">
                        <div>
                            <span class="voucher-badge"><?= htmlspecialchars($badge) ?></span>
                            <h5 class="fw-bold text-dark mb-1"><?= htmlspecialchars($judul) ?></h5>
                            <p class="text-muted small mb-0"><?= htmlspecialchars($deskripsi) ?></p>
                        </div>

                        <div class="voucher-code-box">
                            <span class="voucher-code-text"><?= htmlspecialchars($kode) ?></span>
                            <button type="button"
                                    class="btn-copy-code"
                                    onclick="salinKode('<?= htmlspecialchars($kode, ENT_QUOTES) ?>', this)">
                                <i class="bi bi-clipboard me-1"></i>Salin
                            </button>
                        </div>
                        <a class="btn-gunakan-voucher"
                           href="index.php?page=checkout&amp;outlet=<?= urlencode($outletId) ?>&amp;voucher=<?= urlencode($kode) ?>">
                            <i class="bi bi-ticket-perforated"></i> Gunakan Voucher
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Tombol Aksi ke Katalog Menu -->
        <div class="text-center mt-4 mt-md-5">
            <a href="index.php?page=katalog" class="btn-pesan-sekarang text-decoration-none">
                <i class="bi bi-cup-hot-fill"></i> Pesan Kopi Sekarang
            </a>
        </div>

    </main>

    <!-- Bottom Navigation Bar (Khusus Layar HP) -->
    <div class="mobile-bottom-nav d-md-none">
        <a href="index.php?page=home" class="nav-bottom-item text-decoration-none">
            <i class="bi bi-house-door"></i>
            <span>Home</span>
        </a>
        <a href="index.php?page=pesanan" class="nav-bottom-item text-decoration-none">
            <i class="bi bi-bag"></i>
            <span>Pesanan</span>
        </a>
    </div>

    <!-- Script Salin Kode Voucher -->
    <script>
        function salinKode(kode, tombol) {
            const setCopied = () => {
                const teksAsli = tombol.innerHTML;
                tombol.classList.add('copied');
                tombol.innerHTML = '<i class="bi bi-check2 me-1"></i>Tersalin';
                setTimeout(() => {
                    tombol.classList.remove('copied');
                    tombol.innerHTML = teksAsli;
                }, 1800);
            };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(kode).then(setCopied);
            } else {
                const ta = document.createElement('textarea');
                ta.value = kode;
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                ta.remove();
                setCopied();
            }
        }
    </script>
</body>
</html>
