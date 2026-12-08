<?php
// File: api/hapus_presensi_manual.php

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

$data = json_decode(file_get_contents('php://input'), true);
$id_manual = $data['id_manual'] ?? 0;

if (empty($id_manual)) {
    $response['message'] = 'ID tidak valid.';
    echo json_encode($response);
    exit();
}
$sql_select = "SELECT bukti_file FROM presensi_manual WHERE id_manual = ? AND id_user = ?";
$stmt_select = mysqli_prepare($conn, $sql_select);
mysqli_stmt_bind_param($stmt_select, "ii", $id_manual, $id_user);
mysqli_stmt_execute($stmt_select);
$result = mysqli_stmt_get_result($stmt_select);
$row = mysqli_fetch_assoc($result);

if ($row && file_exists($row['bukti_file'])) {
    unlink($row['bukti_file']); // Hapus file dari server
}
mysqli_stmt_close($stmt_select);
$sql_delete = "DELETE FROM presensi_manual WHERE id_manual = ? AND id_user = ?";
$stmt_delete = mysqli_prepare($conn, $sql_delete);
mysqli_stmt_bind_param($stmt_delete, "ii", $id_manual, $id_user);

if (mysqli_stmt_execute($stmt_delete) && mysqli_stmt_affected_rows($stmt_delete) > 0) {
    $response['success'] = true;
    $response['message'] = 'Pengajuan berhasil dihapus.';
} else {
    $response['message'] = 'Gagal menghapus pengajuan atau Anda tidak punya izin.';
}
mysqli_stmt_close($stmt_delete);

echo json_encode($response);
mysqli_close($conn);
?>