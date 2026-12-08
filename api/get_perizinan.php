<?php
// File: api/get_perizinan.php

include 'db_connect.php';
session_start();
header('Content-Type: application/json');
$response = ['success' => false, 'message' => '', 'data' => []];
$id_user = $_SESSION['id_user'] ?? 0;

if (!$id_user) {
    $response['message'] = "Sesi tidak valid.";
    echo json_encode($response);
    exit();
}

try {
    $sql = "SELECT id_izin, DATE_FORMAT(tanggal_izin, '%d-%m-%Y') AS tanggal_izin, jenis_izin, keterangan, bukti_file, status_izin FROM perizinan WHERE id_user = ? ORDER BY created_at DESC";
    $stmt = mysqli_prepare($conn, $sql);
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $id_user);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($result) {
            $response['data'] = mysqli_fetch_all($result, MYSQLI_ASSOC);
            $response['success'] = true;
        } else {
            $response['message'] = "Gagal mengambil data perizinan: " . mysqli_error($conn);
        }
        mysqli_stmt_close($stmt);
    } else {
        $response['message'] = "Gagal menyiapkan statement: " . mysqli_error($conn);
    }
} catch (Exception $e) {
    $response['message'] = "Terjadi kesalahan server: " . $e->getMessage();
}

echo json_encode($response);
mysqli_close($conn);
?>