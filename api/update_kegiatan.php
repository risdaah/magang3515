<?php
// File: api/update_kegiatan.php

include 'db_connect.php';
header('Content-Type: application/json');
session_start();

$response = ['success' => false];

$id_user = $_SESSION['id_user'] ?? 0;
if (!$id_user) {
    $response['message'] = 'Sesi tidak valid. Silakan login kembali.';
    echo json_encode($response);
    exit();
}
$id_kegiatan = $_POST['id_kegiatan'] ?? 0;
$tanggal = $_POST['tanggal'] ?? '';
$nama = $_POST['nama'] ?? '';
$deskripsi = $_POST['deskripsi'] ?? '';
$volume = $_POST['volume'] ?? 0;
$satuan = $_POST['satuan'] ?? '';
$durasi = $_POST['durasi'] ?? 0;
$pemberi_tugas = $_POST['pemberi_tugas'] ?? '';
$tim_kerja = $_POST['tim_kerja'] ?? '';
$status_penyelesaian = $_POST['status_penyelesaian'] ?? 0;
if (empty($id_kegiatan) || empty($nama) || empty($tanggal)) {
    $response['message'] = 'Data tidak lengkap untuk memperbarui kegiatan.';
    echo json_encode($response);
    exit();
}

$tanggal_db = date('Y-m-d', strtotime($tanggal));
$sql = "UPDATE kegiatan_harian SET 
            tanggal = ?, 
            nama_kegiatan = ?, 
            deskripsi = ?, 
            volume = ?, 
            satuan = ?, 
            durasi = ?, 
            pemberi_tugas = ?, 
            tim_kerja = ?,
            status_penyelesaian = ? 
        WHERE id_kegiatan = ? AND id_user = ?";

$stmt = mysqli_prepare($conn, $sql);
if ($stmt) {
    mysqli_stmt_bind_param(
        $stmt, 
        "sssisissiii", 
        $tanggal_db,          
        $nama,                
        $deskripsi,           
        $volume,              
        $satuan,              
        $durasi,             
        $pemberi_tugas,       
        $tim_kerja,           
        $status_penyelesaian, 
        $id_kegiatan,         
        $id_user              
    );
    if (mysqli_stmt_execute($stmt)) {
        $response['success'] = true;
        $response['message'] = 'Kegiatan berhasil diperbarui!';
    } else {
        $response['message'] = 'Gagal memperbarui kegiatan: ' . mysqli_stmt_error($stmt);
    }
    mysqli_stmt_close($stmt);
} else {
    $response['message'] = 'Gagal menyiapkan statement database: ' . mysqli_error($conn);
}

echo json_encode($response);
mysqli_close($conn);
?>