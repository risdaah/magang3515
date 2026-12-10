<?php
ini_set('display_errors', 0);
error_reporting(E_ALL);

session_start();
header('Content-Type: application/json; charset=utf-8');
include 'db_connect.php';

if (!isset($_SESSION['id_user'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'User belum login.']);
    exit();
}

if (empty($_FILES) && empty($_POST) && isset($_SERVER['CONTENT_LENGTH']) && $_SERVER['CONTENT_LENGTH'] > 0) {
    http_response_code(413);
    echo json_encode([
        'success' => false,
        'message' => 'Ukuran file terlalu besar melebihi batas server (' . ini_get('post_max_size') . ').'
    ]);
    exit();
}

if (!isset($_FILES['laporan_file'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Data tidak lengkap (file laporan tidak ditemukan).']);
    exit();
}

$id_user = $_SESSION['id_user'];
$file = $_FILES['laporan_file'];
$tanggal_upload_sql = date('Y-m-d H:i:s');

if ($file['error'] !== UPLOAD_ERR_OK) {
    $uploadErrors = [
        UPLOAD_ERR_INI_SIZE   => 'Ukuran file melebihi batas upload server (' . ini_get('upload_max_filesize') . ').',
        UPLOAD_ERR_FORM_SIZE  => 'Ukuran file melebihi batas maksimal form (20MB).',
        UPLOAD_ERR_PARTIAL    => 'File hanya terunggah sebagian. Silakan coba lagi.',
        UPLOAD_ERR_NO_FILE    => 'Tidak ada file yang dipilih.',
        UPLOAD_ERR_NO_TMP_DIR => 'Folder temporary server tidak ditemukan.',
        UPLOAD_ERR_CANT_WRITE => 'Gagal menulis file ke disk server.',
        UPLOAD_ERR_EXTENSION  => 'Upload dihentikan oleh ekstensi PHP.'
    ];
    $errMsg = $uploadErrors[$file['error']] ?? ('Error saat upload file (Kode: ' . $file['error'] . ').');
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $errMsg]);
    exit();
}

if ($file['size'] > 20 * 1024 * 1024) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Ukuran file tidak boleh melebihi 20MB.']);
    exit();
}

$upload_dir = __DIR__ . '/../uploads/laporan/';
if (!is_dir($upload_dir)) {
    if (!@mkdir($upload_dir, 0775, true)) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Gagal membuat folder uploads/laporan. Periksa permission folder uploads di server/Docker.'
        ]);
        exit();
    }
}

if (!is_writable($upload_dir)) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Folder uploads/laporan tidak memiliki izin tulis (writable).'
    ]);
    exit();
}

$file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$unique_filename = uniqid('laporan_' . $id_user . '_', true) . ($file_extension ? '.' . $file_extension : '');
$target_file = $upload_dir . $unique_filename;

if (!@move_uploaded_file($file['tmp_name'], $target_file)) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Gagal memindahkan file yang diunggah ke folder uploads/laporan.'
    ]);
    exit();
}

try {
    // Ambil versi terakhir milik user ini, lalu +1 (jika belum ada, mulai dari 1)
    $verStmt = $conn->prepare("SELECT COALESCE(MAX(versi), 0) + 1 AS next_versi FROM laporan_magang WHERE id_user = ?");
    if (!$verStmt) {
        throw new Exception($conn->error);
    }
    $verStmt->bind_param("i", $id_user);
    $verStmt->execute();
    $next_versi = (int)$verStmt->get_result()->fetch_assoc()['next_versi'];
    $verStmt->close();

    $db_file_path = 'uploads/laporan/' . $unique_filename;
    $sql = "INSERT INTO laporan_magang (id_user, versi, tanggal_upload, file_path) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception($conn->error);
    }

    $stmt->bind_param("iiss", $id_user, $next_versi, $tanggal_upload_sql, $db_file_path);

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Laporan berhasil diunggah.']);
    } else {
        throw new Exception($stmt->error);
    }
    $stmt->close();
} catch (Throwable $e) {
    if (file_exists($target_file)) {
        @unlink($target_file);
    }
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Gagal menyimpan data ke database: ' . $e->getMessage()
    ]);
}

$conn->close();
?>