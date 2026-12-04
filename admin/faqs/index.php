<?php

require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/admin_check.php';
require_once __DIR__ . '/../../config/database.php';

$faqs = array();
$pageError = false;
$notice = getFlash('faq_notice');

try {
    $statement = $pdo->prepare(
        'SELECT id_faq, pertanyaan, jawaban, urutan, status
         FROM faqs
         ORDER BY urutan ASC, id_faq ASC'
    );
    $statement->execute();
    $faqs = $statement->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log('Gagal memuat daftar FAQ admin: ' . $exception->getMessage());
    $pageError = true;
}

$pageTitle = 'Manajemen FAQ';
$activeMenu = 'admin/faqs/index.php';
require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/admin_sidebar.php';
?>
<main class="app-content">
    <div class="app-page-header">
        <div><h1>Manajemen FAQ</h1><p>Atur pertanyaan yang ditampilkan kepada pengunjung.</p></div>
        <a class="button button--pink" href="<?php echo e(appUrl('admin/faqs/form.php')); ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i>Tambah FAQ</a>
    </div>
    <?php if (is_array($notice) && isset($notice['message'])) { ?><div class="alert alert-<?php echo e($notice['type']); ?>" role="status" data-auto-dismiss><?php echo e($notice['message']); ?></div><?php } ?>
    <?php if ($pageError) { ?>
        <div class="alert alert-danger" role="alert">Daftar FAQ belum dapat dimuat. Silakan coba kembali.</div>
    <?php } elseif (!$faqs) { ?>
        <div class="empty-state"><i class="bi bi-question-circle" aria-hidden="true"></i><h2>Belum ada FAQ</h2><p>Tambahkan pertanyaan umum pertama untuk pelanggan.</p><a class="button button--pink" href="<?php echo e(appUrl('admin/faqs/form.php')); ?>">Tambah FAQ</a></div>
    <?php } else { ?>
        <section class="admin-card">
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Urutan</th><th>Pertanyaan & jawaban</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php foreach ($faqs as $faq) { ?>
                            <tr>
                                <td><?php echo (int) $faq['urutan']; ?></td>
                                <td><span class="room-admin-name"><?php echo e($faq['pertanyaan']); ?></span><span class="faq-answer-preview"><?php echo e($faq['jawaban']); ?></span></td>
                                <td><span class="room-state room-state--<?php echo $faq['status'] === 'aktif' ? 'active' : 'inactive'; ?>"><?php echo $faq['status'] === 'aktif' ? 'Tampil' : 'Disembunyikan'; ?></span></td>
                                <td>
                                    <div class="table-actions">
                                        <a class="button button--light-outline" href="<?php echo e(appUrl('admin/faqs/form.php?id_faq=' . (int) $faq['id_faq'])); ?>">Ubah</a>
                                        <button class="button button--light-outline" type="button" data-bs-toggle="modal" data-bs-target="#deleteFaq<?php echo (int) $faq['id_faq']; ?>">Hapus</button>
                                    </div>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </section>
        <?php foreach ($faqs as $faq) { ?>
            <div class="modal fade" id="deleteFaq<?php echo (int) $faq['id_faq']; ?>" tabindex="-1" aria-labelledby="deleteFaqLabel<?php echo (int) $faq['id_faq']; ?>" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header"><h2 class="modal-title fs-5" id="deleteFaqLabel<?php echo (int) $faq['id_faq']; ?>">Hapus FAQ?</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                        <div class="modal-body">Pertanyaan <strong><?php echo e($faq['pertanyaan']); ?></strong> akan dihapus.</div>
                        <div class="modal-footer">
                            <button class="button button--light-outline" type="button" data-bs-dismiss="modal">Kembali</button>
                            <form method="post" action="<?php echo e(appUrl('admin/faqs/action.php')); ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id_faq" value="<?php echo (int) $faq['id_faq']; ?>">
                                <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">
                                <button class="button button--pink" type="submit">Ya, Hapus</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php } ?>
    <?php } ?>
</main>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
