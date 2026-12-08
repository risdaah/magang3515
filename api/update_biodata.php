<?php
// File: api/update_biodata.php

include 'db_connect.php';
session_start();
header('Content-Type: application/json');

$id_user = $_SESSION['id_user'] ?? 0;
if (!$id_user) {
    echo json_encode(['success' => false, 'message' => 'Sesi tidak valid. Silakan login kembali.']);
    exit();
}
$nama_lengkap = $_POST['bio_nama'] ?? '';
$nim = $_POST['bio_nim'] ?? '';
$jenis_kelamin = $_POST['bio_gender'] ?? '';
$semester = $_POST['bio_semester'] ?? 0;
$universitas = $_POST['bio_univ'] ?? '';
$periode_mulai = $_POST['periode_mulai'] ?? null;
$periode_selesai = $_POST['periode_selesai'] ?? null;
$new_photo_path = null;
if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] == 0) {
    $target_dir = "../uploads/profil/"; 
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0775, true);
    }

    $file_extension = pathinfo($_FILES["foto_profil"]["name"], PATHINFO_EXTENSION);
    $file_name = "profil_" . $id_user . "_" . time() . "." . $file_extension;
    $target_file = $target_dir . $file_name;
    if (move_uploaded_file($_FILES["foto_profil"]["tmp_name"], $target_file)) {
        // Path yang akan disimpan ke database
        $new_photo_path = "uploads/profil/" . $file_name;
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal mengupload foto. Periksa izin folder.']);
        exit();
    }
}
mysqli_begin_transaction($conn);

try {
    $sql_user = "UPDATE users SET nama_lengkap = ?" . ($new_photo_path ? ", foto_profil = ?" : "") . " WHERE id_user = ?";
    $stmt_user = mysqli_prepare($conn, $sql_user);
    if ($new_photo_path) {
        mysqli_stmt_bind_param($stmt_user, "ssi", $nama_lengkap, $new_photo_path, $id_user);
    } else {
        mysqli_stmt_bind_param($stmt_user, "si", $nama_lengkap, $id_user);
    }
    mysqli_stmt_execute($stmt_user);
    mysqli_stmt_close($stmt_user);

    // Cek apakah data biodata sudah ada
    $sql_check_bio = "SELECT id_user FROM biodata_mahasiswa WHERE id_user = ?";
    $stmt_check = mysqli_prepare($conn, $sql_check_bio);
    mysqli_stmt_bind_param($stmt_check, "i", $id_user);
    mysqli_stmt_execute($stmt_check);
    mysqli_stmt_store_result($stmt_check);
    
    $stmt_bio = null;
    if (mysqli_stmt_num_rows($stmt_check) > 0) {
        // UPDATE biodata yang ada
        $sql_bio = "UPDATE biodata_mahasiswa SET nim = ?, jenis_kelamin = ?, semester = ?, universitas = ?, periode_mulai = ?, periode_selesai = ? WHERE id_user = ?";
        $stmt_bio = mysqli_prepare($conn, $sql_bio);
        mysqli_stmt_bind_param($stmt_bio, "ssisssi", $nim, $jenis_kelamin, $semester, $universitas, $periode_mulai, $periode_selesai, $id_user);
    } else {
        // INSERT biodata baru
        $sql_bio = "INSERT INTO biodata_mahasiswa (id_user, nim, jenis_kelamin, semester, universitas, periode_mulai, periode_selesai) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt_bio = mysqli_prepare($conn, $sql_bio);
        mysqli_stmt_bind_param($stmt_bio, "ississs", $id_user, $nim, $jenis_kelamin, $semester, $universitas, $periode_mulai, $periode_selesai);
    } 
    mysqli_stmt_execute($stmt_bio);
    mysqli_stmt_close($stmt_check);
    mysqli_stmt_close($stmt_bio);
    mysqli_commit($conn);

    $response = ['success' => true, 'message' => 'Biodata berhasil diperbarui!'];
    if ($new_photo_path) {
        $response['new_photo_path'] = $new_photo_path;
    }
    echo json_encode($response);

} catch (Exception $e) {
    mysqli_rollback($conn); 
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan database: ' . $e->getMessage()]);
}

mysqli_close($conn);
?>