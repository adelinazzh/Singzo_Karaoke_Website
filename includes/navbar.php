<?php

$isSignedIn = isset($_SESSION['user_id']);
$isCustomer = $isSignedIn && isset($_SESSION['role']) && $_SESSION['role'] === 'user';
$customerActiveMenu = isset($activeMenu) ? $activeMenu : '';

if ($isCustomer) {
    require_once __DIR__ . '/user_menu_items.php';

    if ($customerActiveMenu === '' && isset($_SERVER['SCRIPT_NAME'])) {
        $currentPage = basename($_SERVER['SCRIPT_NAME']);
        if ($currentPage === 'room_detail.php') {
            $currentPage = 'rooms.php';
        }
        if (in_array($currentPage, array('rooms.php', 'faq.php'), true)) {
            $customerActiveMenu = $currentPage;
        }
    }
}
?>
<nav class="public-nav">
    <div class="public-nav__inner">
        <div class="public-nav__brand">
            <?php if ($isCustomer) { ?>
                <button class="public-nav__menu-toggle" type="button"
                        data-bs-toggle="offcanvas" data-bs-target="#customer-menu"
                        aria-controls="customer-menu" aria-label="Buka menu pelanggan">
                    <i class="bi bi-list" aria-hidden="true"></i>
                </button>
            <?php } ?>
            <a class="brand-lockup" href="<?php echo e(appUrl('index.php')); ?>" aria-label="SINGZO KARAOKE, beranda">
                <span class="brand-lockup__icon"><i class="bi bi-mic-fill" aria-hidden="true"></i></span>
                <span>SINGZO <small>KARAOKE</small></span>
            </a>
        </div>
        <div class="public-nav__links">
            <a href="<?php echo e(appUrl('index.php#beranda')); ?>">Beranda</a>
            <a href="<?php echo e(appUrl('index.php#ruangan')); ?>">Ruangan</a>
            <a href="<?php echo e(appUrl('index.php#cara-reservasi')); ?>">Cara Reservasi</a>
            <a href="<?php echo e(appUrl('index.php#faq')); ?>">FAQ</a>
        </div>
        <div class="public-nav__actions">
            <?php if ($isSignedIn) { ?>
                <a class="button button--outline button--small" href="<?php echo e(appUrl($_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php')); ?>">Dashboard</a>
                <form method="post" action="<?php echo e(appUrl('auth/logout.php')); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">
                    <button class="button button--pink button--small" type="submit">Keluar</button>
                </form>
            <?php } else { ?>
                <a class="button button--outline button--small" href="<?php echo e(appUrl('auth/login.php')); ?>">Login</a>
                <a class="button button--pink button--small" href="<?php echo e(appUrl('auth/login.php')); ?>">Reservasi Sekarang</a>
            <?php } ?>
        </div>
    </div>
</nav>
<?php if ($isCustomer) { ?>
    <div class="offcanvas offcanvas-start customer-menu" tabindex="-1"
         id="customer-menu" aria-labelledby="customer-menu-title">
        <div class="offcanvas-header customer-menu__header">
            <a class="brand-lockup brand-lockup--sidebar" href="<?php echo e(appUrl('index.php')); ?>">
                <span class="brand-lockup__icon"><i class="bi bi-mic-fill" aria-hidden="true"></i></span>
                <span id="customer-menu-title">SINGZO <small>KARAOKE</small></span>
            </a>
            <button type="button" class="customer-menu__close" data-bs-dismiss="offcanvas" aria-label="Tutup menu">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </div>
        <div class="offcanvas-body customer-menu__body">
            <p class="sidebar-caption">MENU PELANGGAN</p>
            <nav class="sidebar-menu" aria-label="Menu pelanggan">
                <?php foreach ($userMenuItems as $item) { ?>
                    <a href="<?php echo e(appUrl($item[1])); ?>"
                       class="<?php echo $customerActiveMenu === $item[1] ? 'is-active' : ''; ?>"
                       <?php echo $customerActiveMenu === $item[1] ? 'aria-current="page"' : ''; ?>>
                        <i class="bi <?php echo e($item[2]); ?>" aria-hidden="true"></i><span><?php echo e($item[0]); ?></span>
                    </a>
                <?php } ?>
            </nav>
            <form class="sidebar-logout" method="post" action="<?php echo e(appUrl('auth/logout.php')); ?>">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">
                <button type="submit"><i class="bi bi-box-arrow-left" aria-hidden="true"></i><span>Logout</span></button>
            </form>
        </div>
    </div>
<?php } ?>
