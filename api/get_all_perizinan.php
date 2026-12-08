<?php
// File: api/get_all_perizinan.php

include 'db_connect.php';
header('Content-Type: application/json');
session_start();

$response = ['success' => false];
if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    $response['message'] = 'Akses ditolak.';
    echo json_encode($response);
    exit();
}
$sql = "SELECT p.id_izin, p.id_user, p.jenis_izin, p.keterangan, p.bukti_file, p.status_izin,
               DATE_FORMAT(p.tanggal_izin, '%d-%m-%Y') AS tanggal_izin_formatted,
               u.nama_lengkap
        FROM perizinan p
        JOIN users u ON p.id_user = u.id_user
        WHERE u.status_akun = 'Diterima'
        ORDER BY p.created_at DESC";

$result = mysqli_query($conn, $sql);

if ($result) {
    $perizinan = mysqli_fetch_all($result, MYSQLI_ASSOC);
    $response['success'] = true;
    $response['data'] = $perizinan;
} else {
    $response['message'] = 'Gagal mengambil data perizinan: ' . mysqli_error($conn);
}

echo json_encode($response);
mysqli_close($conn);
?>