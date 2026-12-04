<?php require_once __DIR__ . '/user_menu_items.php'; ?>
<aside class="app-sidebar">
    <a class="brand-lockup brand-lockup--sidebar" href="<?php echo e(appUrl('index.php')); ?>">
        <span class="brand-lockup__icon"><i class="bi bi-mic-fill" aria-hidden="true"></i></span>
        <span>SINGZO <small>KARAOKE</small></span>
    </a>
    <p class="sidebar-caption">MENU PELANGGAN</p>
    <nav class="sidebar-menu">
        <?php foreach ($userMenuItems as $item) { ?>
            <a href="<?php echo e(appUrl($item[1])); ?>" class="<?php echo isset($activeMenu) && $activeMenu === $item[1] ? 'is-active' : ''; ?>">
                <i class="bi <?php echo e($item[2]); ?>" aria-hidden="true"></i><span><?php echo e($item[0]); ?></span>
            </a>
        <?php } ?>
    </nav>
    <form class="sidebar-logout" method="post" action="<?php echo e(appUrl('auth/logout.php')); ?>">
        <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">
        <button type="submit"><i class="bi bi-box-arrow-left" aria-hidden="true"></i><span>Logout</span></button>
    </form>
</aside>
