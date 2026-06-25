<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

$limit = getParam('limit', 10, 'int');
$tahun = getParam('tahun', 0, 'int');
$data  = getBukuTerpopuler($limit, $tahun);

jsonResponse(['status' => 'success', 'data' => $data]);
