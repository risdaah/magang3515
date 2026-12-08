<?php
// File: api/update_status_izin.php

include 'db_connect.php';
header('Content-Type: application/json');
session_start();

$response = ['success' => false];
if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    $response['message'] = 'Akses ditolak.';
    echo json_encode($response);
    exit();
}
$data = json_decode(file_get_contents('php://input'), true);
$id_izin = $data['id_izin'] ?? 0;
$status_izin = $data['status_izin'] ?? '';
if (empty($id_izin) || !in_array($status_izin, ['Diajukan', 'Disetujui', 'Ditolak'])) {
    $response['message'] = 'Data tidak valid.';
    echo json_encode($response);
    exit();
}
$sql = "UPDATE perizinan SET status_izin = ? WHERE id_izin = ?";
$stmt = mysqli_prepare($conn, $sql);

if ($stmt) {
    mysqli_stmt_bind_param($stmt, "si", $status_izin, $id_izin);
    if (mysqli_stmt_execute($stmt)) {
        if (mysqli_stmt_affected_rows($stmt) > 0) {
            $response['success'] = true;
            $response['message'] = 'Status perizinan berhasil diperbarui!';
        } else {
            $response['message'] = 'Tidak ada perubahan atau data tidak ditemukan.';
        }
    } else {
        $response['message'] = 'Gagal memperbarui status: ' . mysqli_stmt_error($stmt);
    }
    mysqli_stmt_close($stmt);
} else {
    $response['message'] = 'Gagal menyiapkan statement: ' . mysqli_error($conn);
}

echo json_encode($response);
mysqli_close($conn);
?>