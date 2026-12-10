<?php
// File: api/get_pembimbing.php
session_start();
header('Content-Type: application/json');
include 'db_connect.php';
/** @var mysqli $conn */

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
    exit();
}

$sql = "
    SELECT 
        u.id_user, 
        u.nama_lengkap, 
        u.email, 
        u.status_akun,
        COUNT(b.id_biodata) AS jumlah_mahasiswa
    FROM users u
    LEFT JOIN biodata_mahasiswa b ON u.id_user = b.id_pembimbing
    WHERE u.role = 'pembimbing' AND u.status_akun = 'Diterima'
    GROUP BY u.id_user, u.nama_lengkap, u.email, u.status_akun
    ORDER BY u.nama_lengkap ASC
";

$result = mysqli_query($conn, $sql);
$data = [];
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $data[] = $row;
    }
    echo json_encode(['success' => true, 'data' => $data]);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Gagal mengambil data pembimbing: ' . mysqli_error($conn)]);
}

mysqli_close($conn);
?>