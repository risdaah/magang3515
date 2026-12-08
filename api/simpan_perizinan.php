<?php
include 'db_connect.php';
session_start();
header('Content-Type: application/json');

$id_user = $_SESSION['id_user'] ?? 0;
if (!$id_user) {
    echo json_encode(['success' => false, 'message' => 'Sesi tidak valid.']);
    exit();
}
$tanggal_izin = $_POST['tanggal'] ?? '';
$jenis_izin = $_POST['jenis'] ?? '';
$keterangan = $_POST['keterangan'] ?? '';

// Validasi input
if (empty($tanggal_izin) || empty($jenis_izin) || empty($keterangan)) {
    echo json_encode(['success' => false, 'message' => 'Semua kolom formulir harus diisi.']);
    exit();
}
$tanggal_izin_db = $tanggal_izin;
$bukti_file_path = null;
if (isset($_FILES['bukti']) && $_FILES['bukti']['error'] == 0) {
    $target_dir = "../uploads/perizinan/";
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0775, true);
    }
    
    $file_extension = strtolower(pathinfo($_FILES["bukti"]["name"], PATHINFO_EXTENSION));
    $allowed_extensions = ['pdf', 'jpg', 'jpeg', 'png'];
    if (!in_array($file_extension, $allowed_extensions)) {
        echo json_encode(['success' => false, 'message' => 'Format file bukti harus PDF, JPG, atau PNG.']);
        exit();
    }
    
    $file_name = "izin_" . $id_user . "_" . time() . "." . $file_extension;
    $target_file = $target_dir . $file_name;
    
    if (move_uploaded_file($_FILES["bukti"]["tmp_name"], $target_file)) {
        $bukti_file_path = "uploads/perizinan/" . $file_name;
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal mengupload file bukti.']);
        exit();
    }
}

mysqli_begin_transaction($conn);

try {
    $sql_izin = "INSERT INTO perizinan (id_user, tanggal_izin, jenis_izin, keterangan, bukti_file, status_izin) VALUES (?, ?, ?, ?, ?, 'Diajukan')";
    $stmt_izin = mysqli_prepare($conn, $sql_izin);
    mysqli_stmt_bind_param($stmt_izin, "issss", $id_user, $tanggal_izin_db, $jenis_izin, $keterangan, $bukti_file_path);
    mysqli_stmt_execute($stmt_izin);
    mysqli_stmt_close($stmt_izin);
    $sql_check_presensi = "SELECT id_presensi FROM presensi WHERE id_user = ? AND tanggal = ?";
    $stmt_check = mysqli_prepare($conn, $sql_check_presensi);
    mysqli_stmt_bind_param($stmt_check, "is", $id_user, $tanggal_izin_db);
    mysqli_stmt_execute($stmt_check);
    mysqli_stmt_store_result($stmt_check);

    if (mysqli_stmt_num_rows($stmt_check) > 0) {
        $sql_update_presensi = "UPDATE presensi SET status_kehadiran = ?, waktu_datang = NULL, waktu_pulang = NULL WHERE id_user = ? AND tanggal = ?";
        $stmt_update = mysqli_prepare($conn, $sql_update_presensi);
        mysqli_stmt_bind_param($stmt_update, "sis", $jenis_izin, $id_user, $tanggal_izin_db);
        mysqli_stmt_execute($stmt_update);
        mysqli_stmt_close($stmt_update);
    } else {
        $sql_insert_presensi = "INSERT INTO presensi (id_user, tanggal, status_kehadiran) VALUES (?, ?, ?)";
        $stmt_insert = mysqli_prepare($conn, $sql_insert_presensi);
        mysqli_stmt_bind_param($stmt_insert, "iss", $id_user, $tanggal_izin_db, $jenis_izin);
        mysqli_stmt_execute($stmt_insert);
        mysqli_stmt_close($stmt_insert);
    }
    mysqli_stmt_close($stmt_check);

    mysqli_commit($conn);
    echo json_encode(['success' => true, 'message' => 'Perizinan berhasil diajukan!']);

} catch (Exception $e) {
    mysqli_rollback($conn);
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan: ' . $e->getMessage()]);
}

mysqli_close($conn);
?>