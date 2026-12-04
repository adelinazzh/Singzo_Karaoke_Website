<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$rooms = array();
$faqs = array();
$dataError = false;

try {
    $roomStatement = $pdo->prepare(
        "SELECT r.id_room, r.nama_room, r.kapasitas_min, r.kapasitas_max,
                r.harga_per_jam, r.deskripsi, rt.nama_type
         FROM rooms r
         INNER JOIN room_types rt ON rt.id_type = r.id_type
         WHERE r.status = :status
         ORDER BY r.id_room ASC
         LIMIT 3"
    );
    $roomStatement->execute(array(':status' => 'aktif'));
    $rooms = $roomStatement->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rooms as $index => $room) {
        $rooms[$index]['facilities'] = array_slice(getRoomFacilities($pdo, $room['id_room']), 0, 4);
    }

    $faqStatement = $pdo->prepare(
        "SELECT pertanyaan, jawaban
         FROM faqs
         WHERE status = :status
         ORDER BY urutan ASC, id_faq ASC
         LIMIT 4"
    );
    $faqStatement->execute(array(':status' => 'aktif'));
    $faqs = $faqStatement->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log('Gagal memuat data landing page: ' . $exception->getMessage());
    $dataError = true;
}

$pageTitle = 'Beranda';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>
<main>
    <?php if ($dataError) { ?>
        <div class="container mt-3">
            <div class="alert alert-danger" role="alert">Informasi belum dapat dimuat saat ini. Silakan muat ulang halaman beberapa saat lagi.</div>
        </div>
    <?php } ?>
    <section class="hero" id="beranda">
        <div class="hero__inner">
            <div class="hero__copy">
                <span class="eyebrow">Momen seru dimulai di sini</span>
                <h1>Sing It.<br><span>Feel It.</span></h1>
                <p>Temukan ruangan karaoke yang pas untuk momen seru bersama teman dan keluarga. Pilih ruangan, tentukan jadwal, lalu reservasi dengan mudah.</p>
                <div class="hero__actions">
                    <a class="button button--pink" href="<?php echo e(appUrl(isset($_SESSION['user_id']) ? 'user/booking.php' : 'auth/login.php')); ?>">
                        Reservasi Sekarang <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                    </a>
                    <a class="button button--outline" href="#ruangan">Lihat Ruangan</a>
                </div>
                <div class="hero__fineprint"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Pembayaran dilakukan di tempat, tanpa pembayaran online</div>
            </div>
            <div class="hero__visual">
                <img src="<?php echo e(appUrl('assets/images/karaoke-hero.svg')); ?>" alt="Ilustrasi mikrofon, not musik, dan gelombang equalizer">
            </div>
        </div>
    </section>

    <section class="section section--light" id="keunggulan">
        <div class="section__inner">
            <div class="section-heading">
                <span class="eyebrow">Lebih mudah, lebih seru</span>
                <h2>Semua yang kamu butuhkan untuk mulai bernyanyi</h2>
                <p>Rencanakan sesi karaoke dengan informasi ruangan dan jadwal yang jelas.</p>
            </div>
            <div class="benefit-grid">
                <article class="benefit-card"><span class="benefit-icon"><i class="bi bi-calendar2-check" aria-hidden="true"></i></span><h3>Cek jadwal dengan mudah</h3><p>Lihat ketersediaan jam sebelum mengirim reservasi.</p></article>
                <article class="benefit-card"><span class="benefit-icon"><i class="bi bi-ticket-perforated" aria-hidden="true"></i></span><h3>Kode booking unik</h3><p>Gunakan kode booking untuk mengenali reservasi milikmu.</p></article>
                <article class="benefit-card"><span class="benefit-icon"><i class="bi bi-people" aria-hidden="true"></i></span><h3>Pilihan sesuai jumlah orang</h3><p>Temukan kapasitas ruangan yang pas untuk rombonganmu.</p></article>
                <article class="benefit-card"><span class="benefit-icon"><i class="bi bi-clock-history" aria-hidden="true"></i></span><h3>Reservasi tanpa antre</h3><p>Atur jadwal secara online sebelum datang ke tempat.</p></article>
            </div>
        </div>
    </section>

    <section class="section section--white" id="ruangan">
        <div class="section__inner">
            <div class="section-heading">
                <span class="eyebrow">Cari ruang yang pas</span>
                <h2>Pilih Ruanganmu</h2>
                <p>Dari sesi santai berdua sampai kumpul keluarga besar, ada ruang untuk setiap momen.</p>
            </div>
            <?php if (!$rooms && !$dataError) { ?>
                <div class="empty-state"><i class="bi bi-music-note-list" aria-hidden="true"></i><h3>Ruangan sedang disiapkan</h3><p>Silakan kembali lagi nanti untuk melihat pilihan ruangan.</p></div>
            <?php } else { ?>
                <div class="room-grid">
                    <?php foreach ($rooms as $room) { ?>
                        <article class="room-card">
                            <?php $roomGalleryVariant = 'card'; require __DIR__ . '/includes/room_gallery.php'; ?>
                            <div class="room-card__body">
                                <div class="room-card__topline">
                                    <h3><?php echo e($room['nama_room']); ?></h3>
                                    <span class="room-card__capacity"><i class="bi bi-people" aria-hidden="true"></i><?php echo e($room['kapasitas_min']); ?>-<?php echo e($room['kapasitas_max']); ?> orang</span>
                                </div>
                                <p class="room-card__description"><?php echo e($room['deskripsi']); ?></p>
                                <div class="room-card__price"><?php echo e(formatRupiah($room['harga_per_jam'])); ?><small> / jam</small></div>
                                <div class="room-card__facilities">
                                    <?php foreach ($room['facilities'] as $facility) { ?>
                                        <span class="facility-chip"><i class="bi <?php echo e($facility['ikon']); ?>" aria-hidden="true"></i><?php echo e($facility['nama_fasilitas']); ?></span>
                                    <?php } ?>
                                </div>
                                <div class="room-card__actions">
                                    <a class="button button--light-outline" href="<?php echo e(appUrl('room_detail.php?id_room=' . (int) $room['id_room'])); ?>">Lihat Detail</a>
                                    <a class="button button--pink" href="<?php echo e(appUrl(isset($_SESSION['user_id']) ? 'user/booking.php?id_room=' . (int) $room['id_room'] : 'auth/login.php')); ?>">Reservasi</a>
                                </div>
                            </div>
                        </article>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
    </section>

    <section class="section section--light" id="cara-reservasi">
        <div class="section__inner">
            <div class="section-heading">
                <span class="eyebrow">Empat langkah sederhana</span>
                <h2>Cara Reservasi</h2>
                <p>Atur jadwal lebih awal, lalu datang dan nikmati waktu bernyanyi bersama.</p>
            </div>
            <div class="steps-grid">
                <article class="step-card"><span class="step-number">01</span><h3>Pilih ruangan</h3><p>Sesuaikan kapasitas dan fasilitas dengan kebutuhanmu.</p></article>
                <article class="step-card"><span class="step-number">02</span><h3>Pilih jadwal</h3><p>Tentukan tanggal, jam mulai, durasi, dan jumlah orang.</p></article>
                <article class="step-card"><span class="step-number">03</span><h3>Dapatkan kode booking</h3><p>Periksa ringkasan dan simpan kode reservasimu.</p></article>
                <article class="step-card"><span class="step-number">04</span><h3>Datang dan bayar</h3><p>Pembayaran dilakukan di kasir saat kamu datang.</p></article>
            </div>
        </div>
    </section>

    <section class="section section--white">
        <div class="section__inner">
            <div class="section-heading">
                <span class="eyebrow">Temani momenmu</span>
                <h2>Cocok untuk banyak cerita</h2>
            </div>
            <div class="occasion-grid">
                <article class="occasion-card"><span class="occasion-icon"><i class="bi bi-people-fill" aria-hidden="true"></i></span><div><h3>Nongkrong bareng teman</h3><p>Nyanyi dan berbagi playlist favorit.</p></div></article>
                <article class="occasion-card"><span class="occasion-icon"><i class="bi bi-balloon" aria-hidden="true"></i></span><div><h3>Ulang tahun dan perayaan</h3><p>Rayakan momen dengan sesi karaoke.</p></div></article>
                <article class="occasion-card"><span class="occasion-icon"><i class="bi bi-house-heart" aria-hidden="true"></i></span><div><h3>Kumpul keluarga</h3><p>Pilih ruang nyaman untuk semua usia.</p></div></article>
            </div>
        </div>
    </section>

    <section class="section section--light" id="faq">
        <div class="section__inner">
            <div class="section-heading">
                <span class="eyebrow">Butuh informasi?</span>
                <h2>Pertanyaan yang sering ditanyakan</h2>
            </div>
            <?php if ($faqs) { ?>
                <div class="faq-panel accordion" id="landingFaq">
                    <?php foreach ($faqs as $index => $faq) { ?>
                        <div class="accordion-item">
                            <h3 class="accordion-header" id="faqHeading<?php echo (int) $index; ?>">
                                <button class="accordion-button <?php echo $index === 0 ? '' : 'collapsed'; ?>" type="button" data-bs-toggle="collapse" data-bs-target="#faqAnswer<?php echo (int) $index; ?>" aria-expanded="<?php echo $index === 0 ? 'true' : 'false'; ?>" aria-controls="faqAnswer<?php echo (int) $index; ?>">
                                    <?php echo e($faq['pertanyaan']); ?>
                                </button>
                            </h3>
                            <div id="faqAnswer<?php echo (int) $index; ?>" class="accordion-collapse collapse <?php echo $index === 0 ? 'show' : ''; ?>" aria-labelledby="faqHeading<?php echo (int) $index; ?>" data-bs-parent="#landingFaq">
                                <div class="accordion-body"><?php echo nl2br(e($faq['jawaban'])); ?></div>
                            </div>
                        </div>
                    <?php } ?>
                </div>
            <?php } else { ?>
                <div class="empty-state"><i class="bi bi-chat-square-text" aria-hidden="true"></i><p>Informasi FAQ akan tersedia di sini.</p></div>
            <?php } ?>
        </div>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
