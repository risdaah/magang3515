<?php
//api/save_laporan.php
session_start();
header('Content-Type: application/json');
include 'db_connect.php';

if (!isset($_SESSION['id_user'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'User belum login.']);
    exit();
}
if (isset($_FILES['laporan_file'])) {
    
    $id_user = $_SESSION['id_user'];
    $file = $_FILES['laporan_file'];
    $tanggal_upload_sql = date('Y-m-d H:i:s');
    if ($file['error'] !== UPLOAD_ERR_OK) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Error saat upload file.']);
        exit();
    }
    
    $upload_dir = '../uploads/laporan/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $unique_filename = uniqid('laporan_' . $id_user . '_', true) . '.' . $file_extension;
    $target_file = $upload_dir . $unique_filename;
    
    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        
        $db_file_path = 'uploads/laporan/' . $unique_filename;
        $sql = "INSERT INTO laporan_magang (id_user, tanggal_upload, file_path) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iss", $id_user, $tanggal_upload_sql, $db_file_path);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Laporan berhasil diunggah.']);
        } else {
            unlink($target_file); 
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Gagal menyimpan data ke database.']);
        }
        $stmt->close();
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Gagal memindahkan file yang diunggah. Periksa izin folder `uploads/laporan`.']);
    }

} else {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Data tidak lengkap (file laporan tidak ditemukan).']);
}

$conn->close();
?>