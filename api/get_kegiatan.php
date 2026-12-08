<?php
// File: api/get_kegiatan.php

session_start();
include 'db_connect.php';
header('Content-Type: application/json');
$id_user = $_SESSION['id_user'] ?? 0;

if (!$id_user) {
    echo json_encode(['success' => false, 'message' => 'Sesi tidak valid atau user tidak teridentifikasi.']);
    exit();
}
$sql = "SELECT *, DATE_FORMAT(tanggal, '%d-%m-%Y') as tanggal_formatted, tanggal as tanggal_sortable 
        FROM kegiatan_harian 
        WHERE id_user = ? 
        ORDER BY tanggal DESC, id_kegiatan DESC";

$stmt = mysqli_prepare($conn, $sql);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $id_user);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $kegiatan = mysqli_fetch_all($result, MYSQLI_ASSOC);
    echo json_encode(['success' => true, 'data' => $kegiatan]);
    mysqli_stmt_close($stmt);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal menyiapkan statement: ' . mysqli_error($conn)]);
}

mysqli_close($conn);
?>