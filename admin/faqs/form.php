<?php

require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/admin_check.php';
require_once __DIR__ . '/../../config/database.php';

$faqId = filter_input(INPUT_GET, 'id_faq', FILTER_VALIDATE_INT);
$faq = array('pertanyaan' => '', 'jawaban' => '', 'urutan' => 0, 'status' => 'aktif');
$errors = getFlash('faq_errors');
$oldValues = getFlash('faq_old');
$notice = getFlash('faq_notice');
$pageError = false;

if (!is_array($errors)) {
    $errors = array();
}
if ($faqId && $faqId > 0) {
    try {
        $statement = $pdo->prepare(
            'SELECT id_faq, pertanyaan, jawaban, urutan, status
             FROM faqs
             WHERE id_faq = :id_faq
             LIMIT 1'
        );
        $statement->execute(array(':id_faq' => $faqId));
        $loadedFaq = $statement->fetch(PDO::FETCH_ASSOC);
        if ($loadedFaq) {
            $faq = $loadedFaq;
        } else {
            http_response_code(404);
            $pageError = true;
        }
    } catch (PDOException $exception) {
        error_log('Gagal memuat FAQ untuk diedit: ' . $exception->getMessage());
        $pageError = true;
    }
} elseif (isset($_GET['id_faq'])) {
    http_response_code(404);
    $pageError = true;
}

if (is_array($oldValues)) {
    $faq = array_merge($faq, $oldValues);
}

$pageTitle = $faqId ? 'Ubah FAQ' : 'Tambah FAQ';
$activeMenu = 'admin/faqs/index.php';
require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/admin_sidebar.php';
?>
<main class="app-content">
    <?php if ($pageError) { ?>
        <div class="empty-state"><i class="bi bi-question-circle" aria-hidden="true"></i><h1>FAQ tidak ditemukan</h1><p>Data FAQ tidak tersedia.</p><a class="button button--pink" href="<?php echo e(appUrl('admin/faqs/index.php')); ?>">Kembali ke FAQ</a></div>
    <?php } else { ?>
        <div class="app-page-header"><div><h1><?php echo $faqId ? 'Ubah FAQ' : 'Tambah FAQ'; ?></h1><p>Lengkapi pertanyaan, jawaban, urutan, dan status tampil.</p></div></div>
        <?php if (is_array($notice) && isset($notice['message'])) { ?><div class="alert alert-<?php echo e($notice['type']); ?>" role="alert"><?php echo e($notice['message']); ?></div><?php } ?>
        <?php if ($errors) { ?><div class="alert alert-danger" role="alert"><ul class="auth-error-list"><?php foreach ($errors as $error) { ?><li><?php echo e($error); ?></li><?php } ?></ul></div><?php } ?>
        <section class="admin-card">
            <form method="post" action="<?php echo e(appUrl('admin/faqs/action.php')); ?>">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">
                <input type="hidden" name="action" value="<?php echo $faqId ? 'update' : 'create'; ?>">
                <?php if ($faqId) { ?><input type="hidden" name="id_faq" value="<?php echo (int) $faqId; ?>"><?php } ?>
                <div class="mb-3">
                    <label class="form-label" for="pertanyaan">Pertanyaan</label>
                    <input class="form-control" type="text" name="pertanyaan" id="pertanyaan" maxlength="255" placeholder="Contoh: Bagaimana cara melakukan reservasi?" value="<?php echo e($faq['pertanyaan']); ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="jawaban">Jawaban</label>
                    <textarea class="form-control" name="jawaban" id="jawaban" rows="6" placeholder="Tulis jawaban yang jelas untuk pelanggan." required><?php echo e($faq['jawaban']); ?></textarea>
                </div>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label" for="urutan">Urutan tampil</label>
                        <input class="form-control" type="number" name="urutan" id="urutan" min="0" max="9999" step="1" value="<?php echo e($faq['urutan']); ?>" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label" for="status">Status</label>
                        <select class="form-select" name="status" id="status" required>
                            <option value="aktif" <?php echo $faq['status'] === 'aktif' ? 'selected' : ''; ?>>Tampil di halaman publik</option>
                            <option value="nonaktif" <?php echo $faq['status'] === 'nonaktif' ? 'selected' : ''; ?>>Disembunyikan</option>
                        </select>
                    </div>
                </div>
                <div class="d-flex gap-2 mt-4">
                    <button class="button button--pink" type="submit"><?php echo $faqId ? 'Simpan Perubahan' : 'Tambah FAQ'; ?></button>
                    <a class="button button--light-outline" href="<?php echo e(appUrl('admin/faqs/index.php')); ?>">Kembali</a>
                </div>
            </form>
        </section>
    <?php } ?>
</main>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
