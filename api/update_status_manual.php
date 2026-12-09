<?php
// File: api/update_status_manual.php
session_start();
include 'db_connect.php';
header('Content-Type: application/json');

$response = ['success' => false];
if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'pembimbing') {
    http_response_code(403);
    $response['message'] = 'Akses ditolak. Hanya pembimbing yang dapat memproses presensi manual.';
    echo json_encode($response);
    exit();
}

$id_pembimbing = (int)$_SESSION['id_user'];
$data = json_decode(file_get_contents('php://input'), true);
$id_manual = (int)($data['id_manual'] ?? 0);
$status = $data['status'] ?? '';

if (empty($id_manual) || !in_array($status, ['Menunggu', 'Disetujui', 'Ditolak'])) {
    $response['message'] = 'Data tidak valid.';
    echo json_encode($response);
    exit();
}

$sql = "UPDATE presensi_manual pm
        INNER JOIN biodata_mahasiswa b ON pm.id_user = b.id_user
        SET pm.status = ?
        WHERE pm.id_manual = ? AND b.id_pembimbing = ?";
$stmt = mysqli_prepare($conn, $sql);

if ($stmt) {
    mysqli_stmt_bind_param($stmt, "sii", $status, $id_manual, $id_pembimbing);
    if (mysqli_stmt_execute($stmt)) {
        if (mysqli_stmt_affected_rows($stmt) > 0) {
            $response['success'] = true;
            $response['message'] = 'Status presensi manual berhasil diperbarui!';
        } else {
            $response['message'] = 'Tidak ada perubahan atau data bukan milik mahasiswa bimbingan Anda.';
        }
    } else {
        $response['message'] = 'Gagal memperbarui status: ' . mysqli_stmt_error($stmt);
    }
    mysqli_stmt_close($stmt);
} else {
    $response['message'] = 'Gagal menyiapkan statement: ' . mysqli_error($conn);
}

echo json_encode($response);
mysqli_close($conn);
?>