<?php
// File: api/save_dokumen.php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include 'db_connect.php'; 
session_start();
header('Content-Type: application/json');

$response = ['success' => false];
$id_user = $_SESSION['id_user'] ?? 0;
if (!$id_user) {
    $response['message'] = 'Sesi tidak valid. Silakan login kembali.';
    echo json_encode($response);
    exit();
}

$nama_dokumen = $_POST['nama_dokumen'] ?? '';
$deskripsi = $_POST['deskripsi'] ?? '';
if (empty($nama_dokumen) || empty($deskripsi)) {
    $response['message'] = 'Nama dokumen dan deskripsi wajib diisi.';
    echo json_encode($response);
    exit();
}

if (!isset($_FILES['dokumen_file']) || $_FILES['dokumen_file']['error'] != UPLOAD_ERR_OK) {
    $upload_errors = [
        UPLOAD_ERR_INI_SIZE   => 'Ukuran file melebihi batas server (php.ini).',
        UPLOAD_ERR_FORM_SIZE  => 'Ukuran file melebihi batas yang ditentukan.',
        UPLOAD_ERR_PARTIAL    => 'File hanya terupload sebagian.',
        UPLOAD_ERR_NO_FILE    => 'Tidak ada file yang dipilih untuk diupload.',
        UPLOAD_ERR_NO_TMP_DIR => 'Folder temporary server tidak ditemukan.',
        UPLOAD_ERR_CANT_WRITE => 'Gagal menulis file ke disk. Periksa izin folder.',
        UPLOAD_ERR_EXTENSION  => 'Ekstensi PHP menghentikan proses upload file.',
    ];
    $error_code = $_FILES['dokumen_file']['error'] ?? UPLOAD_ERR_NO_FILE;
    $response['message'] = 'Error Upload: ' . ($upload_errors[$error_code] ?? 'Kesalahan tidak diketahui.');
    echo json_encode($response);
    exit();
}

$target_dir = "../uploads/dokumen/";
if (!is_dir($target_dir)) {
    if (!mkdir($target_dir, 0775, true)) {
        $response['message'] = "Kritis: Gagal membuat direktori upload. Cek izin folder project.";
        echo json_encode($response);
        exit();
    }
}

$file_extension = pathinfo($_FILES["dokumen_file"]["name"], PATHINFO_EXTENSION);
$file_name = "dokumen_" . $id_user . "_" . time() . "." . $file_extension;
$target_file = $target_dir . $file_name;

if (!move_uploaded_file($_FILES["dokumen_file"]["tmp_name"], $target_file)) {
    $response['message'] = 'Gagal memindahkan file yang diupload. Cek izin folder `uploads/dokumen/`.';
    echo json_encode($response);
    exit();
}

$file_path_for_db = "uploads/dokumen/" . $file_name;
$sql = "INSERT INTO dokumen_pendukung (id_user, nama_dokumen, deskripsi, file_path, tanggal_upload) VALUES (?, ?, ?, ?, NOW())";
$stmt = mysqli_prepare($conn, $sql);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "isss", $id_user, $nama_dokumen, $deskripsi, $file_path_for_db);
    if (mysqli_stmt_execute($stmt)) {
        $response['success'] = true;
        $response['message'] = 'Dokumen berhasil disimpan!';
    } else {
        unlink($target_file);
        $response['message'] = 'Gagal menyimpan data ke database: ' . mysqli_stmt_error($stmt);
    }
    mysqli_stmt_close($stmt);
} else {
    unlink($target_file);
    $response['message'] = 'Gagal menyiapkan statement database: ' . mysqli_error($conn);
}

echo json_encode($response);
mysqli_close($conn);
?>