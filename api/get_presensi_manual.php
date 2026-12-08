<?php
// File: api/get_presensi_manual.php

include 'db_connect.php';
header('Content-Type: application/json');
session_start();

$response = ['success' => false];
$id_user = $_SESSION['id_user'] ?? 0;

if (!$id_user) {
    $response['message'] = 'Sesi tidak valid.';
    echo json_encode($response);
    exit();
}

$sql = "SELECT id_manual, DATE_FORMAT(tanggal, '%W, %d %M %Y') as tanggal_formatted, keterangan, bukti_file, status 
        FROM presensi_manual 
        WHERE id_user = ? 
        ORDER BY tanggal DESC";
$stmt = mysqli_prepare($conn, $sql);

if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $id_user);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_all($result, MYSQLI_ASSOC);
    mysqli_query($conn, "SET lc_time_names = 'id_ID'");

    $response['success'] = true;
    $response['data'] = $data;
    mysqli_stmt_close($stmt);
} else {
    $response['message'] = 'Gagal mengambil data.';
}

echo json_encode($response);
mysqli_close($conn);
?>