<?php
// File: api/get_magang_data.php
include 'db_connect.php';
header('Content-Type: application/json');
session_start();

$response = ['success' => false];
$id_user = $_SESSION['id_user'] ?? 0;

if ($id_user) {
    $sql_profil = "SELECT u.nama_lengkap, u.email, u.foto_profil, b.* FROM users u 
                     LEFT JOIN biodata_mahasiswa b ON u.id_user = b.id_user 
                     WHERE u.id_user = ?";
    $stmt_profil = mysqli_prepare($conn, $sql_profil);
    if ($stmt_profil) {
        mysqli_stmt_bind_param($stmt_profil, "i", $id_user);
        mysqli_stmt_execute($stmt_profil);
        $profil_result = mysqli_stmt_get_result($stmt_profil);
        if ($profil_result) {
            $response['profil'] = mysqli_fetch_assoc($profil_result);
        } else {
            $response['message'] = "Gagal mengambil data profil.";
        }
        mysqli_stmt_close($stmt_profil);
    } else {
        $response['message'] = "Gagal menyiapkan statement profil: " . mysqli_error($conn);
    }
    $sql_kegiatan = "SELECT *, DATE_FORMAT(tanggal, '%d-%m-%Y') as tanggal_formatted 
                     FROM kegiatan_harian 
                     WHERE id_user = ? ORDER BY tanggal DESC, id_kegiatan DESC";
    $stmt_kegiatan = mysqli_prepare($conn, $sql_kegiatan);
    if ($stmt_kegiatan) {
        mysqli_stmt_bind_param($stmt_kegiatan, "i", $id_user);
        mysqli_stmt_execute($stmt_kegiatan);
        $kegiatan_result = mysqli_stmt_get_result($stmt_kegiatan);
        
        if ($kegiatan_result) {
            $response['kegiatanHarian'] = mysqli_fetch_all($kegiatan_result, MYSQLI_ASSOC);
        } else {
            $response['message'] = "Gagal mengambil data kegiatan harian.";
        }
        mysqli_stmt_close($stmt_kegiatan);
    } else {
        $response['message'] = "Gagal menyiapkan statement kegiatan: " . mysqli_error($conn);
    }
    if (isset($response['profil']) && isset($response['kegiatanHarian'])) {
        $response['success'] = true;
    }
    
} else {
    $response['message'] = "User tidak login atau sesi berakhir.";
}

echo json_encode($response);
mysqli_close($conn);
?>