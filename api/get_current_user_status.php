<?php
// File: api/get_current_user_status.php
session_start();
header('Content-Type: application/json');
include 'db_connect.php';
if (!isset($_SESSION['id_user'])) {
    echo json_encode(['success' => false, 'message' => 'Tidak terautentikasi.']);
    exit();
}

$id_user = $_SESSION['id_user'];

$sql = "SELECT status_akun FROM users WHERE id_user = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $id_user);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if ($user = mysqli_fetch_assoc($result)) {
    $_SESSION['status_akun'] = $user['status_akun'];
    
    echo json_encode(['success' => true, 'status_akun' => $user['status_akun']]);
} else {
    echo json_encode(['success' => false, 'message' => 'User tidak ditemukan.']);
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>