<?php
// File: api/update_status_manual.php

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
$id_manual = $data['id_manual'] ?? 0;
$status = $data['status'] ?? '';

if (empty($id_manual) || !in_array($status, ['Menunggu', 'Disetujui', 'Ditolak'])) {
    $response['message'] = 'Data tidak valid.';
    echo json_encode($response);
    exit();
}
$sql = "UPDATE presensi_manual SET status = ? WHERE id_manual = ?";
$stmt = mysqli_prepare($conn, $sql);

if ($stmt) {
    mysqli_stmt_bind_param($stmt, "si", $status, $id_manual);
    if (mysqli_stmt_execute($stmt)) {
        if (mysqli_stmt_affected_rows($stmt) > 0) {
            $response['success'] = true;
            $response['message'] = 'Status berhasil diperbarui!';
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