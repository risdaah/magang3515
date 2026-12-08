<?php
//get_pendaftaran_status.php
session_start();
include 'db_connect.php';
header('Content-Type: application/json');

if (!isset($_SESSION['id_user'])) {
    echo json_encode(['success' => false, 'message' => 'Sesi tidak valid. Silakan login kembali.']);
    exit;
}

$id_user = $_SESSION['id_user'];

$stmt = $conn->prepare("SELECT status_pendaftaran, feedback_admin, periode_mulai, periode_selesai FROM biodata_mahasiswa WHERE id_user = ?");
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Database error: Gagal mempersiapkan statement.']);
    exit;
}
$stmt->bind_param("i", $id_user);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $data = $result->fetch_assoc();
    echo json_encode(['success' => true, 'data' => $data]);
} else {
    $default_data = [
        'status_pendaftaran' => 'belum_lengkap',
        'feedback_admin' => null,
        'periode_mulai' => null,
        'periode_selesai' => null
    ];
    echo json_encode(['success' => true, 'data' => $default_data]);
}

$stmt->close();
$conn->close();
?>