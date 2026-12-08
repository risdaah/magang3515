<?php
// File: api/delete_kegiatan.php

include 'db_connect.php'; 
header('Content-Type: application/json'); 
session_start();

$response = ['success' => false, 'message' => 'Terjadi kesalahan.'];

// 1. Validasi Sesi Pengguna
$id_user = $_SESSION['id_user'] ?? 0;
if (!$id_user) {
    $response['message'] = 'Sesi tidak valid. Silakan login kembali.';
    echo json_encode($response);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$id_kegiatan = $data['id_kegiatan'] ?? 0;
if (empty($id_kegiatan)) {
    $response['message'] = 'ID kegiatan tidak ditemukan.';
    echo json_encode($response);
    exit();
}
$sql = "DELETE FROM kegiatan_harian WHERE id_kegiatan = ? AND id_user = ?";
$stmt = mysqli_prepare($conn, $sql);

if ($stmt) {
    mysqli_stmt_bind_param($stmt, "ii", $id_kegiatan, $id_user);
    if (mysqli_stmt_execute($stmt)) {
        if (mysqli_stmt_affected_rows($stmt) > 0) {
            $response['success'] = true;
            $response['message'] = 'Kegiatan berhasil dihapus!';
        } else {
            $response['message'] = 'Gagal menghapus: Kegiatan tidak ditemukan atau Anda tidak memiliki izin.';
        }
    } else {
        $response['message'] = 'Gagal mengeksekusi perintah hapus: ' . mysqli_stmt_error($stmt);
    }
    mysqli_stmt_close($stmt);
} else {
    $response['message'] = 'Gagal menyiapkan statement database: ' . mysqli_error($conn);
}
echo json_encode($response);
mysqli_close($conn);

?>