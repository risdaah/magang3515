<?php
//get_laporan_data.php
session_start();

header('Content-Type: application/json');
if (!isset($_SESSION['id_user'])) {
    http_response_code(401); 
    die(json_encode(['success' => false, 'message' => 'Akses ditolak. Sesi tidak ditemukan.']));
}
include 'db_connect.php';
$id_user = $_SESSION['id_user'];

$sql = "SELECT id_laporan, DATE_FORMAT(tanggal_upload, '%d-%m-%Y') as tanggal_kirim, versi, file_path, status, nilai, deskripsi_admin 
        FROM laporan_magang 
        WHERE id_user = ? 
        ORDER BY tanggal_upload DESC";
        
$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param("i", $id_user);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $laporan_list = [];
    while ($row = $result->fetch_assoc()) {
        $laporan_list[] = $row;
    }
    
    echo json_encode(['success' => true, 'laporan' => $laporan_list]);
    $stmt->close();
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Gagal mempersiapkan query.']);
}

$conn->close();
?>