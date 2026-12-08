<?php
session_start();
include 'db_connect.php';
header('Content-Type: application/json');

if (!isset($_SESSION['id_user'])) {
    echo json_encode(['success' => false, 'message' => 'Sesi tidak valid.']);
    exit;
}

$id_user = $_SESSION['id_user'];
$action = $_POST['action'] ?? ''; 
$new_status = '';
if ($action === 'setuju') {
    $new_status = 'aktif';
} else if ($action === 'tidak_lanjut') {
    $new_status = 'tidak_lanjut';
} else {
    echo json_encode(['success' => false, 'message' => 'Aksi tidak valid.']);
    exit;
}

$stmt = $conn->prepare("UPDATE biodata_mahasiswa SET status_pendaftaran = ? WHERE id_user = ?");
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Database error: Gagal mempersiapkan statement.']);
    exit;
}
$stmt->bind_param("si", $new_status, $id_user);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Konfirmasi berhasil disimpan. Halaman akan dimuat ulang.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal menyimpan konfirmasi: ' . $conn->error]);
}

$stmt->close();
$conn->close();
?>