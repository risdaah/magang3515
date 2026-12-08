<?php
// File: api/get_all_presensi_manual.php

include 'db_connect.php';
header('Content-Type: application/json');
session_start();

$response = ['success' => false];
if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    $response['message'] = 'Akses ditolak.';
    echo json_encode($response);
    exit();
}
mysqli_query($conn, "SET lc_time_names = 'id_ID'");
$sql = "SELECT pm.id_manual, pm.id_user, pm.keterangan, pm.bukti_file, pm.status,
               DATE_FORMAT(pm.tanggal, '%W, %d %M %Y') AS tanggal_formatted,
               u.nama_lengkap
        FROM presensi_manual pm
        JOIN users u ON pm.id_user = u.id_user
        WHERE u.status_akun = 'Diterima'
        ORDER BY pm.created_at DESC";

$result = mysqli_query($conn, $sql);
if ($result) {
    $data_manual = mysqli_fetch_all($result, MYSQLI_ASSOC);
    $response['success'] = true;
    $response['data'] = $data_manual;
} else {
    $response['message'] = 'Gagal mengambil data: ' . mysqli_error($conn);
}
echo json_encode($response);
mysqli_close($conn);
?>