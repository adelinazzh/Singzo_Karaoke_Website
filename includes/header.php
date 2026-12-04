<?php

require_once __DIR__ . '/functions.php';
startAppSession();

if (!isset($pageTitle)) {
    $pageTitle = 'SINGZO KARAOKE';
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#190D2D">
    <title><?php echo e($pageTitle); ?> | SINGZO KARAOKE</title>
    <link rel="stylesheet" href="<?php echo e(appUrl('assets/vendor/bootstrap/css/bootstrap.min.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(appUrl('assets/vendor/bootstrap-icons/font/bootstrap-icons.min.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(appUrl('assets/css/style.css')); ?>">
</head>
<body>
