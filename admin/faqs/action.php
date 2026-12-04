<?php

require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/admin_check.php';
require_once __DIR__ . '/../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectTo('admin/faqs/index.php');
}

$action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';
$faqId = isset($_POST['id_faq']) && is_scalar($_POST['id_faq'])
    ? filter_var($_POST['id_faq'], FILTER_VALIDATE_INT)
    : false;
$formUrl = $action === 'update' && $faqId && $faqId > 0
    ? 'admin/faqs/form.php?id_faq=' . (int) $faqId
    : 'admin/faqs/form.php';

if (!isValidCsrfToken(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : null)) {
    setFlash('faq_notice', array('type' => 'danger', 'message' => 'Sesi formulir tidak valid. Silakan coba kembali.'));
    redirectTo($action === 'create' || $action === 'update' ? $formUrl : 'admin/faqs/index.php');
}

if ($action === 'delete') {
    if (!$faqId || $faqId < 1) {
        setFlash('faq_notice', array('type' => 'danger', 'message' => 'Data FAQ tidak valid.'));
        redirectTo('admin/faqs/index.php');
    }
    try {
        $statement = $pdo->prepare('DELETE FROM faqs WHERE id_faq = :id_faq');
        $statement->execute(array(':id_faq' => $faqId));
        setFlash('faq_notice', array(
            'type' => $statement->rowCount() === 1 ? 'success' : 'danger',
            'message' => $statement->rowCount() === 1 ? 'FAQ berhasil dihapus.' : 'FAQ tidak ditemukan.'
        ));
    } catch (PDOException $exception) {
        error_log('Gagal menghapus FAQ: ' . $exception->getMessage());
        setFlash('faq_notice', array('type' => 'danger', 'message' => 'FAQ belum dapat dihapus. Silakan coba kembali.'));
    }
    redirectTo('admin/faqs/index.php');
}

if ($action !== 'create' && $action !== 'update') {
    setFlash('faq_notice', array('type' => 'danger', 'message' => 'Aksi FAQ tidak dikenali.'));
    redirectTo('admin/faqs/index.php');
}

$question = isset($_POST['pertanyaan']) && is_string($_POST['pertanyaan']) ? trim($_POST['pertanyaan']) : '';
$answer = isset($_POST['jawaban']) && is_string($_POST['jawaban']) ? trim($_POST['jawaban']) : '';
$order = isset($_POST['urutan']) && is_scalar($_POST['urutan']) ? filter_var($_POST['urutan'], FILTER_VALIDATE_INT) : false;
$status = isset($_POST['status']) && is_string($_POST['status']) ? $_POST['status'] : '';
$errors = array();

if ($question === '' || mb_strlen($question, 'UTF-8') > 255) {
    $errors[] = 'Pertanyaan wajib diisi dan maksimal 255 karakter.';
}
if ($answer === '' || strlen($answer) > 60000) {
    $errors[] = 'Jawaban wajib diisi dan maksimal 60.000 karakter.';
}
if ($order === false || $order < 0 || $order > 9999) {
    $errors[] = 'Urutan harus berupa bilangan bulat antara 0 dan 9.999.';
}
if ($status !== 'aktif' && $status !== 'nonaktif') {
    $errors[] = 'Pilih status FAQ yang valid.';
}
if ($action === 'update' && (!$faqId || $faqId < 1)) {
    $errors[] = 'Data FAQ yang diubah tidak valid.';
}

if (!$errors) {
    try {
        if ($action === 'create') {
            $statement = $pdo->prepare(
                'INSERT INTO faqs (pertanyaan, jawaban, urutan, status)
                 VALUES (:pertanyaan, :jawaban, :urutan, :status)'
            );
            $statement->execute(array(
                ':pertanyaan' => $question,
                ':jawaban' => $answer,
                ':urutan' => $order,
                ':status' => $status
            ));
        } else {
            $statement = $pdo->prepare(
                'UPDATE faqs
                 SET pertanyaan = :pertanyaan, jawaban = :jawaban,
                     urutan = :urutan, status = :status
                 WHERE id_faq = :id_faq'
            );
            $statement->execute(array(
                ':pertanyaan' => $question,
                ':jawaban' => $answer,
                ':urutan' => $order,
                ':status' => $status,
                ':id_faq' => $faqId
            ));
            if ($statement->rowCount() === 0) {
                $exists = $pdo->prepare('SELECT COUNT(*) FROM faqs WHERE id_faq = :id_faq');
                $exists->execute(array(':id_faq' => $faqId));
                if ((int) $exists->fetchColumn() !== 1) {
                    $errors[] = 'FAQ yang akan diubah tidak ditemukan.';
                }
            }
        }

        if (!$errors) {
            setFlash('faq_notice', array(
                'type' => 'success',
                'message' => $action === 'create' ? 'FAQ berhasil ditambahkan.' : 'Perubahan FAQ berhasil disimpan.'
            ));
            redirectTo('admin/faqs/index.php');
        }
    } catch (PDOException $exception) {
        error_log('Gagal menyimpan FAQ: ' . $exception->getMessage());
        $errors[] = 'FAQ belum dapat disimpan. Silakan periksa data dan coba kembali.';
    }
}

setFlash('faq_errors', $errors);
setFlash('faq_old', array(
    'pertanyaan' => $question,
    'jawaban' => $answer,
    'urutan' => $order === false ? 0 : $order,
    'status' => $status
));
redirectTo($formUrl);
