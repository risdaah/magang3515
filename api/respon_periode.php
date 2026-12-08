<?php
session_start();
include 'db_connect.php';
header('Content-Type: application/json');

if (!isset($_SESSION['id_user'])) {
    echo json_encode(['success' => false, 'message' => 'Sesi tidak valid.']);
    exit;
}

$id_user = $_SESSION['id_user'];
$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';

if ($action !== 'setuju' && $action !== 'tidak_setuju') {
    echo json_encode(['success' => false, 'message' => 'Aksi tidak valid.']);
    exit;
}

mysqli_begin_transaction($conn);

try {
    $stmt1 = $conn->prepare("UPDATE biodata_mahasiswa SET konfirmasi_mahasiswa = ? WHERE id_user = ?");
    if (!$stmt1) throw new Exception("Gagal mempersiapkan statement biodata.");
    $stmt1->bind_param("si", $action, $id_user);
    if (!$stmt1->execute()) throw new Exception("Gagal update biodata.");
    $stmt1->close();
    if ($action === 'tidak_setuju') {
        $stmt2 = $conn->prepare("UPDATE users SET status_akun = 'Ditolak' WHERE id_user = ?");
        if (!$stmt2) throw new Exception("Gagal mempersiapkan statement users.");
        $new_status = 'Ditolak';
        $stmt2->bind_param("i", $id_user);
        if (!$stmt2->execute()) throw new Exception("Gagal update users.");
        $stmt2->close();
        $_SESSION['status_akun'] = 'Ditolak';
    } else {
         $_SESSION['status_akun'] = 'Diterima';
    }

    mysqli_commit($conn);
    echo json_encode(['success' => true, 'message' => 'Konfirmasi Anda berhasil disimpan. Halaman akan dimuat ulang.']);

} catch (Exception $e) {
    mysqli_rollback($conn);
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan: ' . $e->getMessage()]);
}

$conn->close();
?>