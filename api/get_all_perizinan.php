<?php
// File: api/get_all_perizinan.php
session_start();
include 'db_connect.php';
header('Content-Type: application/json');

$response = ['success' => false];
$role = $_SESSION['role'] ?? '';
$id_login = (int)($_SESSION['id_user'] ?? 0);

if (!$id_login || !in_array($role, ['admin', 'pembimbing'])) {
    http_response_code(403);
    $response['message'] = 'Akses ditolak.';
    echo json_encode($response);
    exit();
}

$where_pembimbing = ($role === 'pembimbing') ? " AND b.id_pembimbing = $id_login" : "";

$sql = "SELECT p.id_izin, p.id_user, p.jenis_izin, p.keterangan, p.bukti_file, p.status_izin,
               DATE_FORMAT(p.tanggal_izin, '%d-%m-%Y') AS tanggal_izin_formatted,
               u.nama_lengkap
        FROM perizinan p
        JOIN users u ON p.id_user = u.id_user
        LEFT JOIN biodata_mahasiswa b ON u.id_user = b.id_user
        WHERE u.status_akun = 'Diterima' $where_pembimbing
        ORDER BY p.created_at DESC";

$result = mysqli_query($conn, $sql);

if ($result) {
    $perizinan = mysqli_fetch_all($result, MYSQLI_ASSOC);
    $response['success'] = true;
    $response['data'] = $perizinan;
} else {
    $response['message'] = 'Gagal mengambil data perizinan: ' . mysqli_error($conn);
}

echo json_encode($response);
mysqli_close($conn);
?>