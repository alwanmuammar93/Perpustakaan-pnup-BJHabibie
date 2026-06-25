<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

$tipe = getParam('tipe', 'distribusi');

$data = match($tipe) {
    'distribusi' => getDistribusiAnggota(),
    'daftar'     => getDaftarAnggota(50),
    default      => getDistribusiAnggota(),
};

jsonResponse(['status' => 'success', 'tipe' => $tipe, 'data' => $data]);