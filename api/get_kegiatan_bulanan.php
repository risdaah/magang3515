<?php
session_start();
header('Content-Type: application/json');
include 'db_connect.php';
if (!isset($_GET['bulan'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Parameter bulan tidak ditemukan.']);
    exit();
}

$bulan = $_GET['bulan']; 
$id_user = $_SESSION['id_user'] ?? 0;

if (!$id_user) {
    echo json_encode(['success' => false, 'message' => 'Sesi tidak valid atau user tidak teridentifikasi.']);
    exit();
}
$sql = "SELECT nama_kegiatan, satuan, realisasi_volume, total_durasi 
        FROM rekap_kegiatan_bulanan 
        WHERE id_user = ? AND bulan = ?";
$stmt = $conn->prepare($sql);

if ($stmt === false) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Gagal mempersiapkan query: ' . $conn->error]);
    exit();
}

$stmt->bind_param("is", $id_user, $bulan);
$stmt->execute();
$result = $stmt->get_result();

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}
echo json_encode(['success' => true, 'data' => $data]);
$stmt->close();
$conn->close();

?>