<footer class="site-footer">
    <div class="site-footer__main">
        <div>
            <a class="brand-lockup brand-lockup--footer" href="<?php echo e(appUrl('index.php')); ?>">
                <span class="brand-lockup__icon"><i class="bi bi-mic-fill" aria-hidden="true"></i></span>
                <span>SINGZO <small>KARAOKE</small></span>
            </a>
            <p class="footer-tagline">Sing It. Feel It.</p>
        </div>
        <div>
            <h2 class="footer-heading">Informasi</h2>
            <p>Jam operasional<br><strong>Setiap hari, 10.00-23.00</strong></p>
            <p>Alamat: Jl. Velvet Avenue No. 28, Melody District, Jakarta Selatan, Indonesia</p>
        </div>
        <div>
            <h2 class="footer-heading">Jelajahi</h2>
            <a href="<?php echo e(appUrl('index.php#ruangan')); ?>">Pilihan ruangan</a>
            <a href="<?php echo e(appUrl('index.php#cara-reservasi')); ?>">Cara reservasi</a>
            <a href="<?php echo e(appUrl('index.php#faq')); ?>">FAQ</a>
        </div>
    </div>
    <div class="site-footer__bottom">
        <span>&copy; <?php echo date('Y'); ?> SINGZO KARAOKE</span>
        <span>Pembayaran dilakukan di tempat.</span>
    </div>
</footer>
<script src="<?php echo e(appUrl('assets/vendor/bootstrap/js/bootstrap.bundle.min.js')); ?>"></script>
<script src="<?php echo e(appUrl('assets/js/script.js')); ?>"></script>
</body>
</html>
