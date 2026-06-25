<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
$tahun = getParam('tahun', 0, 'int');
$data  = getTimelineAkademik($tahun);
jsonResponse(['status' => 'success', 'data' => $data]);