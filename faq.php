<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$faqs = array();
$pageError = false;

try {
    $statement = $pdo->prepare(
        "SELECT pertanyaan, jawaban
         FROM faqs
         WHERE status = :status
         ORDER BY urutan ASC, id_faq ASC"
    );
    $statement->execute(array(':status' => 'aktif'));
    $faqs = $statement->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log('Gagal memuat FAQ publik: ' . $exception->getMessage());
    $pageError = true;
}

$pageTitle = 'Pertanyaan Umum';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>
<main class="public-page">
    <section class="public-page__hero">
        <div class="section__inner">
            <span class="eyebrow">Informasi SINGZO</span>
            <h1>Pertanyaan Umum</h1>
            <p>Temukan jawaban tentang akun, jadwal, reservasi, dan pembayaran.</p>
        </div>
    </section>
    <section class="section section--light">
        <div class="section__inner">
            <?php if ($pageError) { ?>
                <div class="alert alert-danger" role="alert">FAQ belum dapat dimuat. Silakan coba kembali.</div>
            <?php } elseif (!$faqs) { ?>
                <div class="empty-state"><i class="bi bi-chat-square-text" aria-hidden="true"></i><h2>Belum ada FAQ aktif</h2></div>
            <?php } else { ?>
                <div class="faq-panel accordion" id="faqPageAccordion">
                    <?php foreach ($faqs as $index => $faq) { ?>
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="faqPageHeading<?php echo (int) $index; ?>">
                                <button class="accordion-button <?php echo $index === 0 ? '' : 'collapsed'; ?>" type="button" data-bs-toggle="collapse" data-bs-target="#faqPageAnswer<?php echo (int) $index; ?>" aria-expanded="<?php echo $index === 0 ? 'true' : 'false'; ?>" aria-controls="faqPageAnswer<?php echo (int) $index; ?>">
                                    <?php echo e($faq['pertanyaan']); ?>
                                </button>
                            </h2>
                            <div id="faqPageAnswer<?php echo (int) $index; ?>" class="accordion-collapse collapse <?php echo $index === 0 ? 'show' : ''; ?>" aria-labelledby="faqPageHeading<?php echo (int) $index; ?>" data-bs-parent="#faqPageAccordion">
                                <div class="accordion-body"><?php echo nl2br(e($faq['jawaban'])); ?></div>
                            </div>
                        </div>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
