<?php
// File: api/get_presensi.php

session_start();
include 'db_connect.php'; 
header('Content-Type: application/json');

$response = ['success' => false, 'data' => []];
$id_user = $_SESSION['id_user'] ?? 0;
if (!$id_user) {
    $response['message'] = 'Sesi tidak valid.';
    http_response_code(401);
    echo json_encode($response);
    exit();
}
$sql = "SELECT 
            id_presensi, 
            tanggal,
            DATE_FORMAT(tanggal, '%W, %d %M %Y') as tanggal_formatted, 
            waktu_datang, 
            waktu_pulang, 
            status_kehadiran
            FROM presensi 
            WHERE id_user = ? 
            ORDER BY tanggal DESC, waktu_datang DESC";

$stmt = mysqli_prepare($conn, $sql);

if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $id_user);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $presensi_data = mysqli_fetch_all($result, MYSQLI_ASSOC);
    $response['success'] = true;
    $response['data'] = $presensi_data;
    mysqli_stmt_close($stmt);
} else {
    $response['message'] = 'Gagal menyiapkan query database.';
    http_response_code(500);
}

echo json_encode($response);
mysqli_close($conn);
?>