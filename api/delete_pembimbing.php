<?php
// File: api/delete_pembimbing.php
session_start();
header('Content-Type: application/json');
include 'db_connect.php';
/** @var mysqli $conn */

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$id_user = (int)($data['id_user'] ?? 0);

if (!$id_user) {
    echo json_encode(['success' => false, 'message' => 'ID pembimbing tidak valid.']);
    exit();
}

$stmt = mysqli_prepare($conn, "DELETE FROM users WHERE id_user = ? AND role = 'pembimbing'");
mysqli_stmt_bind_param($stmt, "i", $id_user);

if (mysqli_stmt_execute($stmt)) {
    if (mysqli_stmt_affected_rows($stmt) > 0) {
        echo json_encode(['success' => true, 'message' => 'Akun pembimbing berhasil dihapus.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Data pembimbing tidak ditemukan.']);
    }
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Gagal menghapus pembimbing: ' . mysqli_error($conn)]);
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>