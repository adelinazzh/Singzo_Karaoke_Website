<?php

date_default_timezone_set('Asia/Jakarta');

if (!defined('APP_BASE_URL')) {
    define('APP_BASE_URL', '/' . basename(dirname(__DIR__)));
}

const JAM_BUKA = '10:00';
const JAM_TUTUP = '23:00';
const DURASI_PILIHAN = array(1, 2, 3, 4);
const MAKS_HARI_DI_MUKA = 30;
const MIN_JAM_SEBELUM_MULAI = 1;
const BATAS_PEMBATALAN_JAM = 3;
