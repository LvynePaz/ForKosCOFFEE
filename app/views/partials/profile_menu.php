<?php
$profileName = $_SESSION['user_name'] ?? 'Cikocut';
$profilePhone = $_SESSION['user_phone'] ?? '';
$isLoggedIn = $profilePhone !== '';
?>
<details class="profile-menu">
    <summary class="profile-trigger" aria-label="Menu akun pengguna">
        <span class="btn btn-outline-tomoro btn-sm px-3 rounded-pill d-none d-md-inline-flex align-items-center gap-1">
            <i class="bi bi-person-circle"></i>
            <span><?= htmlspecialchars($profileName) ?></span>
            <i class="bi bi-chevron-down profile-chevron"></i>
        </span>
        <span class="btn btn-sm btn-light rounded-circle p-1 d-inline-flex d-md-none align-items-center justify-content-center" style="width: 34px; height: 34px;">
            <i class="bi bi-person-fill text-dark fs-5"></i>
        </span>
    </summary>

    <div class="profile-popover" role="menu">
        <div class="profile-popover-head">
            <div class="profile-popover-name"><?= htmlspecialchars($profileName) ?></div>
            <?php if ($isLoggedIn): ?>
                <div class="profile-popover-sub">
                    <span class="profile-status-dot"></span>
                    <span>+<?= htmlspecialchars($profilePhone) ?></span>
                </div>
            <?php else: ?>
                <div class="profile-popover-sub">Belum verifikasi WhatsApp</div>
            <?php endif; ?>
        </div>

        <div class="profile-popover-divider"></div>

        <?php if ($isLoggedIn): ?>
            <a href="index.php?page=logout" class="profile-menu-item profile-menu-danger" role="menuitem">
                <i class="bi bi-box-arrow-right"></i>
                <span>Log Out &amp; Ganti Nomor</span>
            </a>
        <?php else: ?>
            <a href="index.php?page=login" class="profile-menu-item" role="menuitem">
                <i class="bi bi-whatsapp"></i>
                <span>Masuk dengan WhatsApp</span>
            </a>
        <?php endif; ?>
    </div>
</details>
<script>
    if (!window.__forkosProfileMenuBound) {
        window.__forkosProfileMenuBound = true;
        document.addEventListener('click', (e) => {
            document.querySelectorAll('details.profile-menu[open]').forEach((menu) => {
                if (!menu.contains(e.target)) {
                    menu.open = false;
                }
            });
        });
    }
</script>
