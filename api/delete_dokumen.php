<?php
session_start();
include 'db_connect.php';
header('Content-Type: application/json');

if (!isset($_SESSION['id_user'])) {
    echo json_encode(['success' => false, 'message' => 'Akses ditolak. Silakan login kembali.']);
    exit();
}
$data = json_decode(file_get_contents('php://input'), true);
$id_dokumen = $data['id_dokumen'] ?? null;
$id_user = $_SESSION['id_user'];

if (empty($id_dokumen)) {
    echo json_encode(['success' => false, 'message' => 'ID Dokumen tidak valid.']);
    exit();
}
$stmt_get = $conn->prepare("SELECT file_path FROM dokumen_pendukung WHERE id_dokumen = ? AND id_user = ?");
$stmt_get->bind_param("ii", $id_dokumen, $id_user);
$stmt_get->execute();
$result = $stmt_get->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $file_path = $row['file_path'];
    $physical_file_path = __DIR__ . '/../' . $file_path;
    if (file_exists($physical_file_path)) {
        unlink($physical_file_path);
    }
    $stmt_delete = $conn->prepare("DELETE FROM dokumen_pendukung WHERE id_dokumen = ? AND id_user = ?");
    $stmt_delete->bind_param("ii", $id_dokumen, $id_user);

    if ($stmt_delete->execute()) {
        echo json_encode(['success' => true, 'message' => 'Dokumen berhasil dihapus.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menghapus data dari database.']);
    }
    $stmt_delete->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Dokumen tidak ditemukan atau Anda tidak memiliki izin untuk menghapusnya.']);
}

$stmt_get->close();
$conn->close();
?>