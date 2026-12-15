<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Akses ditolak. Khusus admin.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['panduan_pdf'])) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'File PDF tidak ditemukan (cek post_max_size: ' . ini_get('post_max_size') . ').'
    ]);
    exit;
}

$file = $_FILES['panduan_pdf'];
if ($file['error'] !== UPLOAD_ERR_OK) {
    $errorMessages = [
        UPLOAD_ERR_INI_SIZE   => 'Ukuran file melebihi batas server (upload_max_filesize: ' . ini_get('upload_max_filesize') . ').',
        UPLOAD_ERR_FORM_SIZE  => 'Ukuran file melebihi batas formulir.',
        UPLOAD_ERR_PARTIAL    => 'File hanya terunggah sebagian.',
        UPLOAD_ERR_NO_FILE    => 'Tidak ada file yang dipilih.',
        UPLOAD_ERR_NO_TMP_DIR => 'Folder sementara server tidak ditemukan.',
        UPLOAD_ERR_CANT_WRITE => 'Gagal menulis file ke disk server.',
        UPLOAD_ERR_EXTENSION  => 'Unggahan dihentikan oleh ekstensi PHP.',
    ];
    echo json_encode([
        'success' => false,
        'message' => $errorMessages[$file['error']] ?? 'Gagal mengunggah file (kode error: ' . $file['error'] . ').'
    ]);
    exit;
}

$maxBytes = 10 * 1024 * 1024; // 10 MB
if ($file['size'] > $maxBytes) {
    echo json_encode(['success' => false, 'message' => 'Ukuran file maksimal 10 MB.']);
    exit;
}

$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if ($ext !== 'pdf' || $mime !== 'application/pdf') {
    echo json_encode(['success' => false, 'message' => 'Hanya file berformat PDF yang diperbolehkan.']);
    exit;
}

$targetDir = __DIR__ . '/../uploads/panduan';
if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true)) {
    echo json_encode(['success' => false, 'message' => 'Gagal membuat folder panduan.']);
    exit;
}

$targetFile = $targetDir . '/panduan-pengguna.pdf';
if (!move_uploaded_file($file['tmp_name'], $targetFile)) {
    echo json_encode(['success' => false, 'message' => 'Gagal menyimpan file PDF panduan.']);
    exit;
}

echo json_encode([
    'success' => true,
    'message' => 'Panduan pengguna PDF berhasil diperbarui.',
    'size_kb' => round(filesize($targetFile) / 1024, 1),
    'updated_at' => date('Y-m-d H:i:s')
]);