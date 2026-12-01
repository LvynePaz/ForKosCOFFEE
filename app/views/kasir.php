<?php
/**
 * View: Panel Kasir / Barista Outlet (Kelola Status & Verifikasi Pick-up Code)
 * Arsitektur: MVC - View Layer (Presentation Only)
 * Dokumen SDD: Bab 3.1 (ACT-003), Bab 3.2 (SEQ-003), & Bab 4.1 (Kasir)
 *
 * @var string $userName
 * @var array  $orders
 * @var array  $statusSteps
 * @var string $flashMessage
 * @var string $flashType
 */
$userName     = $userName ?? 'Barista Kasir';
$orders       = $orders ?? [];
$statusSteps  = $statusSteps ?? ['Pesanan Diterima', 'Sedang Dibuat', 'Siap Diambil', 'Selesai'];
$flashMessage = $flashMessage ?? '';
$flashType    = $flashType ?? 'success';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Kasir - ForKos Coffee</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="app-body">

    <nav class="navbar navbar-expand-md navbar-light forkos-navbar sticky-top">
        <div class="container">
            <div class="d-flex align-items-center gap-2">
                <a class="navbar-brand d-flex align-items-center gap-2 m-0" href="index.php?page=home">
                    <div class="brand-mini-icon">
                        <i class="bi bi-cup-hot-fill text-white"></i>
                    </div>
                    <span class="fw-bold fs-6 brand-text">FORKOS <span class="text-orange">COFFEE</span></span>
                </a>
                <span class="badge-ui">KASIR</span>
            </div>

            <div class="d-none d-md-flex align-items-center gap-3">
                <div class="forkos-nav-links">
                    <a href="index.php?page=home" class="forkos-nav-link">Home</a>
                    <a href="index.php?page=katalog" class="forkos-nav-link">Katalog Menu</a>
                    <a href="index.php?page=pesanan" class="forkos-nav-link">Pesanan</a>
                    <a href="index.php?page=kasir" class="forkos-nav-link active">Kasir</a>
                </div>
                <a href="index.php?page=menu-tambah" class="btn btn-outline-tomoro btn-sm px-3 rounded-pill ms-2">
                    <i class="bi bi-plus-lg me-1"></i> Kelola Menu
                </a>
            </div>
        </div>
    </nav>

    <main class="container py-4" style="max-width: 980px; padding-bottom: 90px !important;">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <div>
                <h3 class="fw-bold text-dark mb-1">Panel Kasir &amp; Antrean Outlet</h3>
                <p class="text-muted small mb-0">Perbarui status pengerjaan minuman dan verifikasi Pick-up Code pelanggan.</p>
            </div>
            <a href="index.php?page=menu-tambah" class="btn btn-sm rounded-pill px-3 fw-bold text-white" style="background-color: var(--ForKos-orange, #fa5a00);">
                <i class="bi bi-plus-circle me-1"></i> Tambah Menu Legacy
            </a>
        </div>

        <?php if ($flashMessage !== ''): ?>
            <div class="alert alert-<?= htmlspecialchars($flashType) ?> rounded-4 shadow-sm py-2 px-3 small mb-4">
                <?= htmlspecialchars($flashMessage) ?>
            </div>
        <?php endif; ?>

        <?php if (empty($orders)): ?>
            <div class="bg-white border rounded-4 p-5 text-center shadow-sm">
                <i class="bi bi-inbox fs-1 text-orange"></i>
                <h5 class="fw-bold text-dark mt-2">Belum Ada Pesanan Masuk</h5>
                <p class="text-muted small mb-0">Pesanan yang masuk dari checkout pelanggan akan muncul di sini.</p>
            </div>
        <?php else: ?>
            <div class="d-flex flex-column gap-3">
                <?php foreach ($orders as $ord): ?>
                    <?php
                        $idDb      = (int)$ord['id_pesanan_db'];
                        $kode      = (string)$ord['id_pesanan'];
                        $status    = (string)$ord['status'];
                        $isDone    = ($status === 'Selesai');
                        $pelanggan = (string)($ord['nama_pelanggan'] ?? 'Pelanggan');
                        $outlet    = (string)($ord['outlet'] ?? 'ForKos Coffee');
                        $items     = $ord['items'] ?? [];
                    ?>
                    <div class="bg-white border rounded-4 p-3 p-md-4 shadow-sm">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 border-bottom pb-3 mb-3">
                            <div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="fw-bold text-dark"><?= htmlspecialchars($kode) ?></span>
                                    <span class="badge <?= $isDone ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-dark' ?> rounded-pill px-3">
                                        <?= htmlspecialchars($status) ?>
                                    </span>
                                </div>
                                <div class="text-muted small mt-1">
                                    <i class="bi bi-person me-1"></i><?= htmlspecialchars($pelanggan) ?> &bull;
                                    <i class="bi bi-geo-alt text-orange me-1"></i><?= htmlspecialchars($outlet) ?> &bull;
                                    Pembayaran: <strong class="text-uppercase"><?= htmlspecialchars((string)$ord['pembayaran']) ?></strong>
                                </div>
                            </div>
                            <div class="text-end">
                                <span class="d-block text-muted" style="font-size: 0.72rem;">Total Bayar</span>
                                <span class="fw-bold text-orange fs-5">Rp<?= number_format((int)$ord['total_harga'], 0, ',', '.') ?></span>
                            </div>
                        </div>

                        <div class="mb-3">
                            <?php foreach ($items as $it): ?>
                                <div class="d-flex justify-content-between small py-1">
                                    <span>
                                        <strong><?= (int)$it['quantity'] ?>x <?= htmlspecialchars((string)$it['nama']) ?></strong>
                                        <span class="text-muted">(<?= htmlspecialchars((string)$it['kustomisasi']) ?>)</span>
                                    </span>
                                    <span class="fw-semibold">Rp<?= number_format((int)$it['subtotal'], 0, ',', '.') ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 pt-2 border-top">
                            <!-- Form Update Status Pesanan -->
                            <form method="POST" action="index.php?page=kasir" class="d-flex align-items-center gap-2 flex-wrap">
                                <input type="hidden" name="kasir_action" value="update_status">
                                <input type="hidden" name="id_pesanan" value="<?= $idDb ?>">
                                <select name="status_pesanan" class="form-select form-select-sm" style="width: auto;">
                                    <?php foreach ($statusSteps as $step): ?>
                                        <option value="<?= htmlspecialchars($step) ?>" <?= $status === $step ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($step) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-sm btn-dark rounded-pill px-3">
                                    Update Status
                                </button>
                            </form>

                            <!-- Form Verifikasi Pick-up Code -->
                            <?php if (!$isDone): ?>
                                <form method="POST" action="index.php?page=kasir" class="d-flex align-items-center gap-2">
                                    <input type="hidden" name="kasir_action" value="verify_pickup">
                                    <input type="hidden" name="id_pesanan" value="<?= $idDb ?>">
                                    <input type="text"
                                           name="kode_pengambilan"
                                           class="form-control form-control-sm"
                                           style="width: 150px;"
                                           placeholder="Kode (cth: <?= htmlspecialchars((string)$ord['pick_up_code']) ?>)"
                                           required>
                                    <button type="submit" class="btn btn-sm text-white rounded-pill px-3 fw-semibold" style="background-color: var(--ForKos-orange, #fa5a00);">
                                        <i class="bi bi-check2-circle me-1"></i> Verifikasi Pick-up
                                    </button>
                                </form>
                            <?php else: ?>
                                <span class="text-success small fw-bold">
                                    <i class="bi bi-patch-check-fill me-1"></i> Pick-up Terverifikasi (<?= htmlspecialchars((string)$ord['pick_up_code']) ?>)
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

</body>
</html>
