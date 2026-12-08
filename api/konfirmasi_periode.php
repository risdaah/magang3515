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
$action = $data['action'] ?? ''; // 'setuju' atau 'tidak_setuju'

if ($action === 'setuju') {
    $stmt = $conn->prepare("UPDATE biodata_mahasiswa SET konfirmasi_mahasiswa = 'setuju' WHERE id_user = ?");
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'Database error: Gagal mempersiapkan statement.']);
        exit;
    }
    $stmt->bind_param("i", $id_user);
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Konfirmasi berhasil! Anda sekarang memiliki akses penuh. Halaman akan dimuat ulang.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menyimpan konfirmasi: ' . $conn->error]);
    }
    $stmt->close();
    
} else if ($action === 'tidak_setuju') {
    mysqli_begin_transaction($conn);
    try {
        $stmt1 = $conn->prepare("UPDATE biodata_mahasiswa SET konfirmasi_mahasiswa = 'tidak_setuju' WHERE id_user = ?");
        if (!$stmt1) throw new Exception("Gagal statement 1: " . $conn->error);
        $stmt1->bind_param("i", $id_user);
        if (!$stmt1->execute()) throw new Exception("Gagal eksekusi 1: " . $stmt1->error);
        $stmt1->close();
        
        $stmt2 = $conn->prepare("UPDATE users SET status_akun = 'Ditolak' WHERE id_user = ?");
        if (!$stmt2) throw new Exception("Gagal statement 2: " . $conn->error);
        $stmt2->bind_param("i", $id_user);
        if (!$stmt2->execute()) throw new Exception("Gagal eksekusi 2: " . $stmt2->error);
        $stmt2->close();
        
        mysqli_commit($conn);
        session_destroy(); 
        echo json_encode(['success' => true, 'message' => 'Terima kasih atas konfirmasinya. Pendaftaran Anda dibatalkan.']);

    } catch (Exception $e) {
        mysqli_rollback($conn);
        echo json_encode(['success' => false, 'message' => 'Gagal membatalkan pendaftaran: ' . $e->getMessage()]);
    }

} else {
    echo json_encode(['success' => false, 'message' => 'Aksi tidak valid.']);
}

$conn->close();
?>