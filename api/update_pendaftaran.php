<?php
//api/update_pendaftaran.php
session_start();
include 'db_connect.php';
header('Content-Type: application/json');

if (!isset($_SESSION['id_user'])) {
    echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
    exit;
}

$id_user_mhs = $_POST['id_user'];
$status_pendaftaran = $_POST['status_pendaftaran']; 
$feedback_admin = $_POST['feedback_admin'];
$periode_mulai = !empty($_POST['periode_mulai']) ? $_POST['periode_mulai'] : null;
$periode_selesai = !empty($_POST['periode_selesai']) ? $_POST['periode_selesai'] : null;

$stmt = $conn->prepare("UPDATE biodata_mahasiswa SET status_pendaftaran = ?, feedback_admin = ?, periode_mulai = ?, periode_selesai = ? WHERE id_user = ?");
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Database error: Gagal mempersiapkan statement.']);
    exit;
}
$stmt->bind_param("ssssi", $status_pendaftaran, $feedback_admin, $periode_mulai, $periode_selesai, $id_user);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Status pendaftaran berhasil diperbarui.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal memperbarui status: ' . $conn->error]);
}

$stmt->close();
$conn->close();
?>