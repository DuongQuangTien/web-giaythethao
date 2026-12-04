<?php
$sitePage = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
$siteOnHome = $sitePage === 'index.php';
$siteOnSale = $sitePage === 'products.php' && ($type_filter ?? '') === 'SALE';
$siteUsername = $_SESSION['username'] ?? null;
$siteIsAdmin = $siteUsername === 'admin';
$siteCartCount = $sitePage === 'gio_hang.php' ? (int) ($cart_count ?? 0) : 0;
$siteHasCartCount = $siteUsername === null
    || in_array($sitePage, ['index.php', 'products.php', 'products_detail.php', 'gio_hang.php'], true);
?>
<header class="site-header">
    <div class="site-header-inner">
        <a class="site-brand" href="index.php">
            <img src="images/logo_shoop.png" alt="TD Sport Store" width="84" height="64">
        </a>
        <nav class="site-nav" aria-label="Điều hướng chính">
            <ul class="site-nav-list">
                <li>
                    <a href="index.php"<?= $siteOnHome ? ' aria-current="page"' : '' ?>>
                        <i class="fas fa-home" aria-hidden="true"></i> Trang chủ
                    </a>
                </li>
                <li>
                    <a href="products.php"<?= $sitePage === 'products.php' && !$siteOnSale ? ' aria-current="page"' : '' ?>>
                        <i class="fas fa-box" aria-hidden="true"></i> Sản phẩm
                    </a>
                </li>
                <li>
                    <a href="<?= $siteOnHome ? '#sale' : 'products.php?type=SALE' ?>"<?= $siteOnSale ? ' aria-current="page"' : '' ?>>
                        <i class="fas fa-tag" aria-hidden="true"></i> Giảm giá
                    </a>
                </li>
                <li>
                    <a href="<?= $siteOnHome ? '#highlight' : 'index.php#highlight' ?>">
                        <i class="fas fa-star" aria-hidden="true"></i> Nổi bật
                    </a>
                </li>
                <li>
                    <a href="services.php"<?= $sitePage === 'services.php' ? ' aria-current="page"' : '' ?>>
                        <i class="fas fa-truck-fast" aria-hidden="true"></i> Dịch vụ
                    </a>
                </li>
                <li>
                    <a href="contact.php"<?= $sitePage === 'contact.php' ? ' aria-current="page"' : '' ?>>
                        <i class="fas fa-envelope" aria-hidden="true"></i> Liên hệ
                    </a>
                </li>
            </ul>
        </nav>

        <div class="site-actions">
            <?php if ($siteUsername !== null): ?>
                <p class="site-welcome">Xin chào, <strong><?= htmlspecialchars($siteUsername) ?></strong></p>
            <?php endif; ?>
            <?php if ($siteIsAdmin): ?>
                <a class="site-action" href="users.php">
                    <i class="fas fa-users" aria-hidden="true"></i> Quản lý người dùng
                </a>
                <a class="site-action" href="mau_giay.php">
                    <i class="fas fa-box" aria-hidden="true"></i> Quản lý sản phẩm
                </a>
            <?php else: ?>
                <a class="site-action" href="gio_hang.php">
                    <i class="fas fa-shopping-cart" aria-hidden="true"></i> Giỏ hàng
                    <?php if ($siteHasCartCount): ?>
                        <span class="site-cart-count" id="cartCount"><?= $siteCartCount ?></span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>
            <?php if ($siteUsername !== null): ?>
                <a class="site-action site-action-primary" href="logout.php">
                    <i class="fas fa-sign-out-alt" aria-hidden="true"></i> Đăng xuất
                </a>
            <?php else: ?>
                <a class="site-action site-action-primary" href="login.php">
                    <i class="fas fa-sign-in-alt" aria-hidden="true"></i> Đăng nhập
                </a>
            <?php endif; ?>
        </div>
    </div>
    <?php if ($siteOnHome): ?>
        <?php require __DIR__ . '/site_search.php'; ?>
    <?php endif; ?>
</header>
