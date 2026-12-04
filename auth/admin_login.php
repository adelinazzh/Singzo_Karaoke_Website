<?php

require_once __DIR__ . '/../includes/functions.php';
startAppSession();

if (isset($_SESSION['user_id'])) {
    redirectTo($_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php');
}

$errorMessage = getFlash('auth_error');
$oldEmail = getFlash('login_email');
$pageTitle = 'Login Admin';
require __DIR__ . '/../includes/header.php';
?>
<main class="auth-shell">
    <section class="auth-showcase">
        <a class="brand-lockup" href="<?php echo e(appUrl('index.php')); ?>">
            <span class="brand-lockup__icon"><i class="bi bi-mic-fill" aria-hidden="true"></i></span>
            <span>SINGZO <small>KARAOKE</small></span>
        </a>
        <div class="auth-showcase__copy">
            <span class="eyebrow">Area pengelola</span>
            <h1>Kelola ruang,<br><span class="text-pink-soft">atur jadwal.</span></h1>
            <p>Masuk ke dashboard admin SINGZO untuk mengelola operasional reservasi.</p>
        </div>
        <img class="auth-showcase__art" src="<?php echo e(appUrl('assets/images/karaoke-hero.svg')); ?>" alt="">
        <div class="auth-showcase__note">SINGZO KARAOKE · Admin</div>
    </section>
    <section class="auth-panel">
        <div class="auth-form-wrap">
            <h2>Masuk sebagai Admin</h2>
            <p class="auth-intro">Gunakan akun admin yang telah terdaftar.</p>
            <?php if ($errorMessage) { ?><div class="alert alert-danger" role="alert"><?php echo e($errorMessage); ?></div><?php } ?>
            <form method="post" action="<?php echo e(appUrl('actions/auth_action.php')); ?>" novalidate>
                <input type="hidden" name="action" value="admin_login">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">
                <div class="mb-3">
                    <label class="form-label" for="email">Email admin</label>
                    <input class="form-control" type="email" name="email" id="email" maxlength="100" placeholder="admin@singzo.test" value="<?php echo e(is_string($oldEmail) ? $oldEmail : ''); ?>" autocomplete="username" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Password</label>
                    <div class="password-wrap">
                        <input class="form-control" type="password" name="password" id="password" placeholder="Masukkan password" autocomplete="current-password" required>
                        <button class="password-toggle" type="button" data-toggle-password="password" aria-label="Tampilkan password"><i class="bi bi-eye" aria-hidden="true"></i></button>
                    </div>
                </div>
                <button class="button button--pink auth-submit" type="submit">Login Admin <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
            </form>
            <p class="auth-switch"><a href="<?php echo e(appUrl('auth/login.php')); ?>">Kembali ke login pelanggan</a></p>
        </div>
    </section>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
