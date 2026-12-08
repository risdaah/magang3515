<?php
// File: api/simpan_presensi_manual.php

include 'db_connect.php';
header('Content-Type: application/json');
session_start();

$response = ['success' => false, 'message' => 'Terjadi kesalahan.'];
$id_user = $_SESSION['id_user'] ?? 0;

if (!$id_user) {
    $response['message'] = 'Sesi tidak valid. Silakan login kembali.';
    echo json_encode($response);
    exit();
}

$tanggal = $_POST['tanggal'] ?? '';
$keterangan = $_POST['keterangan'] ?? '';
if (empty($tanggal) || empty($keterangan) || !isset($_FILES['bukti'])) {
    $response['message'] = 'Semua field wajib diisi, termasuk file bukti.';
    echo json_encode($response);
    exit();
}
$target_dir = "uploads/bukti_manual/";
if (!is_dir($target_dir)) {
    mkdir($target_dir, 0777, true);
}
$file_name = uniqid() . '_' . basename($_FILES["bukti"]["name"]);
$target_file = $target_dir . $file_name;
$file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
$allowed_types = ['jpg', 'jpeg', 'png', 'pdf'];
if (!in_array($file_type, $allowed_types) || $_FILES["bukti"]["size"] > 2000000) { // 2MB
    $response['message'] = 'Hanya file JPG, PNG, atau PDF dengan ukuran maks 2MB yang diizinkan.';
    echo json_encode($response);
    exit();
}

if (move_uploaded_file($_FILES["bukti"]["tmp_name"], $target_file)) {
    $tanggal_db = date('Y-m-d', strtotime($tanggal));
    $sql = "INSERT INTO presensi_manual (id_user, tanggal, keterangan, bukti_file) VALUES (?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $sql);

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "isss", $id_user, $tanggal_db, $keterangan, $target_file);
        if (mysqli_stmt_execute($stmt)) {
            $response['success'] = true;
            $response['message'] = 'Pengajuan presensi manual berhasil dikirim!';
        } else {
            $response['message'] = 'Gagal menyimpan data ke database.';
        }
        mysqli_stmt_close($stmt);
    } else {
        $response['message'] = 'Gagal menyiapkan statement database.';
    }
} else {
    $response['message'] = 'Gagal mengupload file bukti.';
}

echo json_encode($response);
mysqli_close($conn);
?>