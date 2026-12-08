<?php
session_start();
include 'db_connect.php';
header('Content-Type: application/json');

if (!isset($_SESSION['id_user'])) {
    echo json_encode(['success' => false, 'message' => 'Akses ditolak. Silakan login terlebih dahulu.']);
    exit();
}
$data = json_decode(file_get_contents('php://input'), true);
$id_laporan = $data['id_laporan'] ?? null;
$id_user = $_SESSION['id_user'];

if (empty($id_laporan)) {
    echo json_encode(['success' => false, 'message' => 'ID Laporan tidak valid.']);
    exit();
}

$stmt = $conn->prepare("SELECT file_path FROM laporan_magang WHERE id_laporan = ? AND id_user = ?");
$stmt->bind_param("ii", $id_laporan, $id_user);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $file_path = $row['file_path'];

    $physical_file_path = __DIR__ . '/../' . $file_path; 
    if (file_exists($physical_file_path)) {
        unlink($physical_file_path);
    }
    $delete_stmt = $conn->prepare("DELETE FROM laporan_magang WHERE id_laporan = ? AND id_user = ?");
    $delete_stmt->bind_param("ii", $id_laporan, $id_user);

    if ($delete_stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Laporan berhasil dihapus.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menghapus data laporan dari database.']);
    }
    $delete_stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Laporan tidak ditemukan atau Anda tidak memiliki izin untuk menghapusnya.']);
}

$stmt->close();
$conn->close();
?>