<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$userName = $_SESSION['user_name'] ?? 'Guest';

if (isset($_GET['outlet']) && in_array($_GET['outlet'], ['gc', 'batu_ampar'], true)) {
    $_SESSION['selected_outlet'] = $_GET['outlet'];
}

$outletId      = $outletId ?? ($_SESSION['selected_outlet'] ?? 'gc');
$outletName    = ($outletId === 'batu_ampar') ? 'ForKos Coffee Batu Ampar' : 'ForKos Coffee GC';
$addons        = $addons ?? [];
$replaceItemId = (int)($replaceItemId ?? ($_GET['replace_item'] ?? 0));

// Gunakan $cartCount & $cartTotal dari controller jika ada, atau hitung dari $_SESSION['cart']
if (!isset($cartCount) || !isset($cartTotal)) {
    $cartCount = 0;
    $cartTotal = 0;
    if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $c) {
            $q = max(1, (int)($c['quantity'] ?? 1));
            $h = (int)($c['harga'] ?? 0);
            $cartCount += $q;
            $cartTotal += ($q * $h);
        }
    }
}

// Ambil data dari controller ($menus atau $products) jika tersedia, atau gunakan daftar bawaan
$rawItems = (!empty($menus) && is_array($menus)) ? $menus : ((!empty($products) && is_array($products)) ? $products : []);

$menuList = !empty($rawItems) ? $rawItems : [
    [
        'id'        => 1,
        'nama'      => 'Caramel Macchiato',
        'deskripsi' => 'Espresso, susu, dan karamel lembut',
        'harga'     => 28000,
        'kategori'  => 'Kopi',
    ],
    [
        'id'        => 2,
        'nama'      => 'Coffe Aren Latte',
        'deskripsi' => 'Kopi susu dengan gula aren asli',
        'harga'     => 24000,
        'kategori'  => 'Kopi',
    ],
    [
        'id'        => 3,
        'nama'      => 'Caffe Latte',
        'deskripsi' => 'Espresso dengan susu segar',
        'harga'     => 25000,
        'kategori'  => 'Kopi',
    ],
    [
        'id'        => 4,
        'nama'      => 'Americano',
        'deskripsi' => 'Espresso klasik dengan air mineral',
        'harga'     => 20000,
        'kategori'  => 'Kopi',
    ],
    [
        'id'        => 5,
        'nama'      => 'Cappuccino',
        'deskripsi' => 'Espresso dengan busa susu lembut',
        'harga'     => 26000,
        'kategori'  => 'Kopi',
    ],
    [
        'id'        => 6,
        'nama'      => 'Matcha Oat Latte',
        'deskripsi' => 'Matcha premium dengan susu oat',
        'harga'     => 29000,
        'kategori'  => 'Non-Kopi',
    ],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog Menu - ForKos Coffee</title>
    <!-- Bootstrap 5 CDN & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .katalog-header {
            text-align: center;
            max-width: 560px;
            margin: 0 auto 20px auto;
        }

        .katalog-header h2 {
            font-size: 1.6rem;
            letter-spacing: -0.02em;
        }

        .katalog-header p {
            font-size: 0.86rem;
            line-height: 1.45;
        }

        .outlet-selector-box {
            background: #ffffff;
            border: 1.5px solid #ececec;
            border-radius: 16px;
            padding: 11px 16px;
            max-width: 580px;
            margin: 0 auto 14px auto;
            gap: 12px;
        }

        .outlet-selector-box .icon-pin-box {
            width: 38px;
            height: 38px;
            border-radius: 11px;
            flex-shrink: 0;
        }

        .outlet-change-btn {
            font-size: 0.74rem;
            padding: 5px 12px;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .search-bar-box {
            background: #ffffff;
            border: 1.5px solid #ececec;
            border-radius: 50px;
            padding: 8px 18px;
            max-width: 580px;
            margin: 0 auto 16px auto;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: border-color 0.2s ease;
        }

        .search-bar-box:focus-within {
            border-color: #fa5a00;
        }

        .search-bar-box input {
            border: none;
            outline: none;
            width: 100%;
            font-size: 0.9rem;
            color: #1f242d;
            background: transparent;
        }

        .category-pills-wrapper {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 28px;
        }

        .category-pill {
            background: #ffffff;
            border: 1.5px solid #e5e7eb;
            color: #4b5563;
            font-size: 0.82rem;
            font-weight: 600;
            padding: 6px 18px;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .category-pill:hover {
            border-color: #fa5a00;
            color: #fa5a00;
        }

        .category-pill.active {
            background-color: #fa5a00;
            border-color: #fa5a00;
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(250, 90, 0, 0.25);
        }

        .menu-product-card {
            background: #ffffff;
            border: 1.5px solid #ececec;
            border-radius: 18px;
            padding: 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            height: 100%;
            transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
        }

        .menu-product-card:hover {
            transform: translateY(-2px);
            border-color: #ffd8c2;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.05);
        }

        .menu-icon-thumb {
            width: 58px;
            height: 58px;
            border-radius: 14px;
            background-color: #fff5ef;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .menu-icon-thumb i {
            font-size: 1.65rem;
            color: #fa5a00;
        }

        .btn-add-cart {
            width: 38px;
            height: 38px;
            border-radius: 11px;
            background-color: #fa5a00;
            color: #ffffff;
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 4px 10px rgba(250, 90, 0, 0.25);
            transition: background-color 0.2s ease, transform 0.15s ease;
        }

        .btn-add-cart:hover {
            background-color: #e04e00;
            color: #ffffff;
            transform: scale(1.05);
        }

        .floating-cart-bar-container {
            padding: 0 16px 20px;
            pointer-events: none;
        }

        .floating-cart-pill {
            pointer-events: auto;
            width: 100%;
            max-width: 500px;
            background: #1f242d;
            color: #ffffff;
            border-radius: 16px;
            padding: 10px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            box-shadow: 0 10px 26px rgba(17, 24, 39, 0.22);
        }

        .floating-cart-btn {
            background-color: var(--ForKos-orange, #fa5a00);
            color: #ffffff;
            border: 0;
            border-radius: 11px;
            padding: 8px 14px;
            font-size: 0.82rem;
            font-weight: 700;
            white-space: nowrap;
            flex-shrink: 0;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            transition: background-color 0.15s ease;
        }

        .floating-cart-btn:hover {
            background-color: var(--ForKos-orange-hover, #e04e00);
            color: #ffffff;
        }

        .addon-modal-content {
            border-radius: 20px;
            border: 1.5px solid #ececec;
            box-shadow: 0 18px 40px rgba(17, 24, 39, 0.16);
        }

        .addon-option-card {
            background: #ffffff;
            border: 1.5px solid #ececec;
            border-radius: 13px;
            padding: 10px 13px;
            cursor: pointer;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }

        .addon-option-card:hover {
            border-color: #ffd8c2;
        }

        .addon-option-card.is-selected,
        .addon-option-card:has(input:checked) {
            border-color: var(--ForKos-orange, #fa5a00);
            background-color: #fff9f5;
        }

        .addon-option-card .form-check-input:checked {
            background-color: var(--ForKos-orange, #fa5a00);
            border-color: var(--ForKos-orange, #fa5a00);
        }

        .addon-option-card .form-check-input:focus {
            border-color: var(--ForKos-orange, #fa5a00);
            box-shadow: 0 0 0 0.2rem rgba(250, 90, 0, 0.18);
        }

        .addon-group-legend {
            font-size: 0.8rem;
            font-weight: 700;
            color: #1f242d;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 8px;
        }

        .addon-group-hint {
            font-size: 0.68rem;
            font-weight: 600;
            padding: 2px 8px;
            border-radius: 999px;
            background: #f3f4f6;
            color: #4b5563;
        }

        .addon-group-hint.multi {
            background: #fff5ef;
            color: var(--ForKos-orange, #fa5a00);
        }

        .addon-submit-btn {
            background-color: var(--ForKos-orange, #fa5a00);
            color: #ffffff;
            border: 0;
            border-radius: 14px;
            padding: 11px 16px;
            font-size: 0.88rem;
            font-weight: 700;
            box-shadow: 0 6px 16px rgba(250, 90, 0, 0.24);
            transition: background-color 0.15s ease;
        }

        .addon-submit-btn:hover {
            background-color: var(--ForKos-orange-hover, #e04e00);
            color: #ffffff;
        }

        @media (max-width: 767.98px) {
            .katalog-header {
                margin: 0 auto 14px auto;
            }
            .katalog-header h2 {
                font-size: 1.25rem;
                margin-bottom: 4px !important;
            }
            .katalog-header p {
                font-size: 0.78rem;
                max-width: 300px;
                margin: 0 auto;
            }
            .outlet-selector-box {
                padding: 10px 12px;
                border-radius: 14px;
                margin-bottom: 12px;
            }
            .outlet-selector-box .icon-pin-box {
                width: 34px;
                height: 34px;
                border-radius: 10px;
            }
            .category-pills-wrapper {
                gap: 8px;
                margin-bottom: 18px;
            }
            .category-pill {
                font-size: 0.78rem;
                padding: 5px 14px;
            }
            .floating-cart-bar-container {
                bottom: 66px !important;
                padding: 0 14px 8px;
            }
            .floating-cart-pill {
                padding: 9px 12px;
                border-radius: 15px;
            }
            .floating-cart-btn {
                padding: 7px 12px;
                font-size: 0.78rem;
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
                <span class="badge-ui">UI-003</span>
            </div>
            
            <!-- Menu Navigasi & Profil Akun -->
            <div class="d-flex align-items-center gap-3">
                <div class="forkos-nav-links d-none d-md-flex">
                    <a href="index.php?page=home" class="forkos-nav-link">Home</a>
                    <a href="index.php?page=katalog" class="forkos-nav-link active">Katalog Menu</a>
                    <a href="index.php?page=voucher" class="forkos-nav-link">Voucher</a>
                    <a href="index.php?page=pesanan" class="forkos-nav-link">Pesanan</a>
                </div>
                <?php require __DIR__ . '/partials/profile_menu.php'; ?>
            </div>
        </div>
    </nav>

    <!-- Konten Utama -->
    <main class="container py-3 py-md-4" style="padding-bottom: 110px !important;">

        <!-- Header Terpusat -->
        <div class="katalog-header">
            <h2 class="fw-bold text-dark mb-2">Pilih Menu Favoritmu</h2>
            <p class="text-muted small mb-0">Temukan kopi dan minuman favoritmu, dibuat segar untuk menemani harimu.</p>
        </div>

        <!-- Kartu Outlet Pilihan -->
        <div class="outlet-selector-box d-flex justify-content-between align-items-center shadow-sm">
            <div class="d-flex align-items-center gap-2 gap-sm-3 overflow-hidden">
                <div class="icon-pin-box">
                    <i class="bi bi-geo-alt-fill text-orange fs-6"></i>
                </div>
                <div class="text-truncate">
                    <span class="d-block text-muted" style="font-size: 0.68rem;">Outlet pilihan</span>
                    <span class="fw-bold text-dark d-block text-truncate" style="font-size: 0.88rem;"><?= htmlspecialchars($outletName) ?></span>
                </div>
            </div>
            <a href="index.php?page=home" class="btn btn-outline-ForKos btn-sm rounded-pill outlet-change-btn">
                Ganti Outlet
            </a>
        </div>

        <!-- Kolom Pencarian -->
        <div class="search-bar-box shadow-sm">
            <i class="bi bi-search text-muted"></i>
            <input type="text" id="searchMenuInput" placeholder="Cari kopi favoritmu" onkeyup="filterMenu()">
        </div>

        <!-- Filter Kategori -->
        <div class="category-pills-wrapper">
            <button type="button" class="category-pill active" onclick="pilihKategori('Semua', this)">Semua</button>
            <button type="button" class="category-pill" onclick="pilihKategori('Kopi', this)">Kopi</button>
            <button type="button" class="category-pill" onclick="pilihKategori('Non-Kopi', this)">Non-Kopi</button>
            <button type="button" class="category-pill" onclick="pilihKategori('Makanan', this)">Makanan</button>
            <button type="button" class="category-pill" onclick="pilihKategori('Snack', this)">Snack</button>
        </div>

        <!-- Banner Mode Ubah Item -->
        <?php if ($replaceItemId > 0): ?>
            <div class="alert border-0 d-flex justify-content-between align-items-center gap-2 mx-auto mb-3 py-2 px-3"
                 style="max-width: 580px; background: #fff5ef; border: 1.5px solid #ffd8c2 !important; border-radius: 14px; font-size: 0.8rem;">
                <span class="fw-semibold text-dark">
                    <i class="bi bi-arrow-repeat text-orange me-1"></i> Pilih menu pengganti untuk item keranjangmu
                </span>
                <a href="index.php?page=checkout&amp;outlet=<?= urlencode((string)$outletId) ?>" class="fw-bold text-orange text-decoration-none flex-shrink-0">
                    Batal
                </a>
            </div>
        <?php endif; ?>

        <!-- Grid Daftar Menu -->
        <div class="row g-3" id="menuGridContainer">
            <?php foreach ($menuList as $item): ?>
                <?php
                    $id        = $item['id'] ?? 1;
                    $nama      = $item['nama'] ?? ($item['nama_menu'] ?? 'Menu Kopi');
                    $deskripsi = $item['deskripsi'] ?? 'Racikan spesial ForKos Coffee';
                    $harga     = $item['harga'] ?? 25000;
                    $kategori  = $item['kategori'] ?? 'Kopi';
                ?>
                <div class="col-12 col-md-6 col-lg-4 menu-card-col"
                     data-nama="<?= htmlspecialchars(strtolower($nama)) ?>"
                     data-kategori="<?= htmlspecialchars($kategori) ?>">
                    <div class="menu-product-card shadow-sm">
                        <div class="d-flex align-items-center gap-3 overflow-hidden">
                            <div class="menu-icon-thumb">
                                <i class="bi bi-cup-hot-fill"></i>
                            </div>
                            <div class="text-truncate">
                                <h6 class="fw-bold text-dark mb-1 text-truncate" style="font-size: 0.92rem;">
                                    <?= htmlspecialchars($nama) ?>
                                </h6>
                                <p class="text-muted mb-1 text-truncate" style="font-size: 0.74rem;">
                                    <?= htmlspecialchars($deskripsi) ?>
                                </p>
                                <span class="fw-bold text-orange" style="font-size: 0.88rem;">
                                    Rp<?= number_format($harga, 0, ',', '.') ?>
                                </span>
                            </div>
                        </div>

                        <a href="index.php?page=katalog&amp;action=add&amp;id=<?= urlencode((string)$id) ?>&amp;outlet=<?= urlencode((string)$outletId) ?><?= $replaceItemId > 0 ? '&amp;replace_item=' . $replaceItemId : '' ?>"
                           class="btn-add-cart text-decoration-none"
                           onclick="return bukaModalAddon(event, <?= (int)$id ?>, '<?= htmlspecialchars($nama, ENT_QUOTES) ?>', <?= (int)$harga ?>)"
                           title="Tambah <?= htmlspecialchars($nama) ?> ke Keranjang">
                            <i class="bi bi-plus-lg"></i>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div id="menuEmptyState" class="text-center py-4 px-3 d-none">
            <div class="mx-auto mb-2 d-flex align-items-center justify-content-center"
                 style="width: 48px; height: 48px; border-radius: 14px; background: #fff5ef; color: #fa5a00;">
                <i class="bi bi-search fs-5"></i>
            </div>
            <h6 class="fw-bold text-dark mb-1" style="font-size: 0.94rem;">Menu tidak ditemukan</h6>
            <p class="text-muted small mb-0">Coba gunakan kata kunci atau kategori lain.</p>
        </div>

        <!-- Floating Cart Bar (Kotak Keranjang Saat Ada Menu Dipilih) -->
        <?php if (!empty($cartCount) && $cartCount > 0): ?>
            <div class="fixed-bottom d-flex justify-content-center floating-cart-bar-container" style="z-index: 1040;">
                <div class="floating-cart-pill">
                    <div class="d-flex align-items-center gap-3 min-width-0">
                        <div class="position-relative flex-shrink-0">
                            <i class="bi bi-bag-check-fill fs-4 text-orange"></i>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.62rem;">
                                <?= (int)$cartCount ?>
                            </span>
                        </div>
                        <div class="lh-sm">
                            <span class="d-block text-light opacity-75" style="font-size: 0.72rem;">Total Harga</span>
                            <span class="text-orange fw-bold" style="font-size: 0.92rem;">Rp<?= number_format((float)$cartTotal, 0, ',', '.') ?></span>
                        </div>
                    </div>
                    <a href="index.php?page=checkout&amp;outlet=<?= urlencode((string)$outletId) ?>" class="floating-cart-btn">
                        <span>Lihat Keranjang</span>
                        <i class="bi bi-chevron-right" style="font-size: 0.72rem;"></i>
                    </a>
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
        <a href="index.php?page=pesanan" class="nav-bottom-item text-decoration-none">
            <i class="bi bi-bag"></i>
            <span>Pesanan</span>
        </a>
    </div>

    <?php if (!empty($addons)): ?>
    <?php
        $baseAddons  = array_values(array_filter($addons, fn(array $a): bool => (int)($a['harga_tambahan'] ?? 0) <= 0));
        $extraAddons = array_values(array_filter($addons, fn(array $a): bool => (int)($a['harga_tambahan'] ?? 0) > 0));
    ?>
    <div class="modal fade" id="addonModal" tabindex="-1" aria-labelledby="addonModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm-fullscreen-down">
            <div class="modal-content addon-modal-content">
                <form method="POST" action="index.php?page=katalog&amp;action=add&amp;outlet=<?= urlencode((string)$outletId) ?>">
                    <input type="hidden" name="id" id="modalProductId" value="">
                    <?php if ($replaceItemId > 0): ?>
                        <input type="hidden" name="replace_item" value="<?= $replaceItemId ?>">
                    <?php endif; ?>
                    <div class="modal-header border-bottom pb-3 px-4 pt-4">
                        <div class="d-flex align-items-center gap-3 overflow-hidden">
                            <div class="menu-icon-thumb" style="width: 44px; height: 44px; border-radius: 12px;">
                                <i class="bi bi-cup-hot-fill" style="font-size: 1.25rem;"></i>
                            </div>
                            <div class="text-truncate">
                                <h6 class="modal-title fw-bold text-dark mb-0 text-truncate" id="addonModalLabel">Kustomisasi Menu</h6>
                                <p class="text-muted mb-0 text-truncate" style="font-size: 0.78rem;" id="modalProductMeta"></p>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body px-4 py-3" id="addonOptionsList" style="max-height: 60vh; overflow-y: auto;">
                        <?php if (!empty($baseAddons)): ?>
                            <fieldset class="border-0 p-0 m-0 <?= !empty($extraAddons) ? 'mb-3' : '' ?>">
                                <legend class="addon-group-legend w-100">
                                    <span>Preferensi Penyajian</span>
                                    <span class="addon-group-hint">Pilih 1</span>
                                </legend>
                                <div class="d-flex flex-column gap-2">
                                    <?php foreach ($baseAddons as $idx => $ad): ?>
                                        <label class="addon-option-card d-flex justify-content-between align-items-center gap-2 <?= $idx === 0 ? 'is-selected' : '' ?>">
                                            <span class="d-flex align-items-center gap-2">
                                                <input type="radio"
                                                       name="addon_base"
                                                       value="<?= (int)$ad['id_addon'] ?>"
                                                       data-extra="0"
                                                       class="form-check-input m-0 addon-input addon-base-radio"
                                                       <?= $idx === 0 ? 'checked' : '' ?>>
                                                <span class="fw-semibold text-dark" style="font-size: 0.82rem;"><?= htmlspecialchars(str_replace([' • ', '•'], ', ', (string)$ad['nama_addon'])) ?></span>
                                            </span>
                                            <span class="fw-bold flex-shrink-0 text-muted" style="font-size: 0.78rem;">Gratis</span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </fieldset>
                        <?php endif; ?>

                        <?php if (!empty($extraAddons)): ?>
                            <fieldset class="border-0 p-0 m-0">
                                <legend class="addon-group-legend w-100">
                                    <span>Tambahan Extra</span>
                                    <span class="addon-group-hint multi">Bisa pilih lebih dari 1</span>
                                </legend>
                                <div class="d-flex flex-column gap-2">
                                    <?php foreach ($extraAddons as $ad): ?>
                                        <?php $extraHarga = (int)($ad['harga_tambahan'] ?? 0); ?>
                                        <label class="addon-option-card d-flex justify-content-between align-items-center gap-2">
                                            <span class="d-flex align-items-center gap-2">
                                                <input type="checkbox"
                                                       name="addon_extras[]"
                                                       value="<?= (int)$ad['id_addon'] ?>"
                                                       data-extra="<?= $extraHarga ?>"
                                                       class="form-check-input m-0 addon-input addon-extra-check">
                                                <span class="fw-semibold text-dark" style="font-size: 0.82rem;"><?= htmlspecialchars(str_replace([' • ', '•'], ', ', (string)$ad['nama_addon'])) ?></span>
                                            </span>
                                            <span class="fw-bold flex-shrink-0 text-orange" style="font-size: 0.78rem;">
                                                +Rp<?= number_format($extraHarga, 0, ',', '.') ?>
                                            </span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </fieldset>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer border-top-0 px-4 pb-4 pt-1">
                        <button type="submit" id="addonSubmitBtn" class="btn addon-submit-btn w-100 d-flex align-items-center justify-content-center gap-2">
                            <i class="bi bi-bag-plus-fill"></i>
                            <span id="addonSubmitLabel">Masukkan Keranjang</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Script Pencarian, Filter Kategori, & Modal Add-on -->
    <script>
        let modalBasePrice = 0;

        function updateAddonModalState() {
            const inputs = document.querySelectorAll('#addonOptionsList .addon-input');
            let extra = 0;
            inputs.forEach((input) => {
                const card = input.closest('.addon-option-card');
                if (card) {
                    card.classList.toggle('is-selected', input.checked);
                }
                if (input.checked) {
                    extra += Number(input.dataset.extra || 0);
                }
            });
            const label = document.getElementById('addonSubmitLabel');
            if (label) {
                const total = modalBasePrice + extra;
                label.textContent = 'Tambah ke Keranjang - Rp' + total.toLocaleString('id-ID');
            }
        }

        document.querySelectorAll('#addonOptionsList .addon-input').forEach((input) => {
            input.addEventListener('change', updateAddonModalState);
        });

        const addonForm = document.querySelector('#addonModal form');
        if (addonForm) {
            addonForm.addEventListener('submit', () => {
                const submitBtn = document.getElementById('addonSubmitBtn');
                if (submitBtn) {
                    submitBtn.disabled = true;
                }
            });
        }

        function bukaModalAddon(event, productId, productName, productPrice) {
            const modalEl = document.getElementById('addonModal');
            if (!modalEl || typeof bootstrap === 'undefined') {
                return true;
            }
            event.preventDefault();
            const submitBtn = document.getElementById('addonSubmitBtn');
            if (submitBtn) {
                submitBtn.disabled = false;
            }
            modalBasePrice = Number(productPrice || 0);
            document.getElementById('modalProductId').value = productId;
            document.getElementById('modalProductMeta').textContent = productName + ' - Rp' + modalBasePrice.toLocaleString('id-ID');

            const firstBase = document.querySelector('#addonOptionsList .addon-base-radio');
            if (firstBase) {
                firstBase.checked = true;
            }
            document.querySelectorAll('#addonOptionsList .addon-extra-check').forEach((cb) => {
                cb.checked = false;
            });
            updateAddonModalState();

            bootstrap.Modal.getOrCreateInstance(modalEl).show();
            return false;
        }

        let kategoriAktif = 'Semua';

        function pilihKategori(kategori, tombol) {
            kategoriAktif = kategori;
            document.querySelectorAll('.category-pill').forEach(btn => btn.classList.remove('active'));
            tombol.classList.add('active');
            filterMenu();
        }

        function filterMenu() {
            const kataKunci = document.getElementById('searchMenuInput').value.toLowerCase();
            const cards = document.querySelectorAll('.menu-card-col');
            let visibleCount = 0;

            cards.forEach(card => {
                const namaMenu = card.getAttribute('data-nama');
                const katMenu  = card.getAttribute('data-kategori');
                const cocokNama = namaMenu.includes(kataKunci);
                const cocokKat  = (kategoriAktif === 'Semua' || katMenu.toLowerCase() === kategoriAktif.toLowerCase());
                const tampil    = (cocokNama && cocokKat);

                card.style.display = tampil ? '' : 'none';
                if (tampil) {
                    visibleCount++;
                }
            });

            const emptyState = document.getElementById('menuEmptyState');
            if (emptyState) {
                emptyState.classList.toggle('d-none', visibleCount > 0);
            }
        }
    </script>
</body>
</html>