<?php
$pdfPath = __DIR__ . '/uploads/panduan/panduan-pengguna.pdf';

if (!file_exists($pdfPath)) {
    http_response_code(404);
    echo 'File panduan pengguna belum tersedia.';
    exit;
}

$disposition = (isset($_GET['download']) && $_GET['download'] === '1') ? 'attachment' : 'inline';

header('Content-Type: application/pdf');
header('Content-Disposition: ' . $disposition . '; filename="Panduan-Pengguna-SIPEMUDA.pdf"');
header('Content-Length: ' . filesize($pdfPath));
header('Cache-Control: no-store, no-cache, must-revalidate');
readfile($pdfPath);
exit;