<?php
// File: api/update_status_akun.php
session_start();
header('Content-Type: application/json');
include 'db_connect.php';

$response = [
    'success' => false,
    'message' => 'Terjadi kesalahan yang tidak diketahui.'
];

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    $response['message'] = 'Akses ditolak. Hanya Super Admin yang dapat memproses pendaftaran.';
    echo json_encode($response);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    $response['message'] = 'Metode request tidak valid.';
    echo json_encode($response);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['id_user']) || !isset($data['status_akun'])) {
    http_response_code(400);
    $response['message'] = 'Data id_user atau status_akun tidak lengkap.';
    echo json_encode($response);
    exit();
}

$id_user = (int)$data['id_user'];
$status_akun = $data['status_akun'];
$periode_mulai_baru = $data['periode_mulai'] ?? null;
$periode_selesai_baru = $data['periode_selesai'] ?? null;
$feedback_admin = $data['feedback_admin'] ?? '';
$id_pembimbing = !empty($data['id_pembimbing']) ? (int)$data['id_pembimbing'] : null;

$stmt_role = mysqli_prepare($conn, "SELECT role FROM users WHERE id_user = ?");
mysqli_stmt_bind_param($stmt_role, 'i', $id_user);
mysqli_stmt_execute($stmt_role);
$res_role = mysqli_stmt_get_result($stmt_role);
$target_user = mysqli_fetch_assoc($res_role);
mysqli_stmt_close($stmt_role);

if (!$target_user) {
    http_response_code(404);
    $response['message'] = 'Data pengguna tidak ditemukan.';
    echo json_encode($response);
    exit();
}

$target_role = $target_user['role'];

if ($target_role === 'mahasiswa' && $status_akun === 'Diterima' && !$id_pembimbing) {
    http_response_code(400);
    $response['message'] = 'Pembimbing magang wajib dipilih sebelum menyetujui pendaftaran.';
    echo json_encode($response);
    exit();
}

mysqli_begin_transaction($conn);
try {
    $sql_update_user = "UPDATE users SET status_akun = ? WHERE id_user = ?";
    $stmt_user = mysqli_prepare($conn, $sql_update_user);
    mysqli_stmt_bind_param($stmt_user, 'si', $status_akun, $id_user);
    if (!mysqli_stmt_execute($stmt_user)) {
        throw new Exception('Gagal memperbarui status akun.');
    }
    mysqli_stmt_close($stmt_user);

    if ($target_role === 'mahasiswa') {
        $sql_get_old_data = "SELECT periode_mulai, periode_selesai FROM biodata_mahasiswa WHERE id_user = ?";
        $stmt_old = mysqli_prepare($conn, $sql_get_old_data);
        mysqli_stmt_bind_param($stmt_old, 'i', $id_user);
        mysqli_stmt_execute($stmt_old);
        $result_old = mysqli_stmt_get_result($stmt_old);
        $old_data = mysqli_fetch_assoc($result_old);
        mysqli_stmt_close($stmt_old);

        $periode_berubah = false;
        if ($old_data && $status_akun === 'Diterima') {
            if ($old_data['periode_mulai'] != $periode_mulai_baru || $old_data['periode_selesai'] != $periode_selesai_baru) {
                $periode_berubah = true;
            }
        }

        $sql_update_biodata = "UPDATE biodata_mahasiswa SET feedback_admin = ?";
        $types = 's';
        $params = [$feedback_admin];

        if ($status_akun === 'Diterima' && $periode_mulai_baru && $periode_selesai_baru) {
            $sql_update_biodata .= ", periode_mulai = ?, periode_selesai = ?, id_pembimbing = ?";
            $types .= 'ssi';
            $params[] = $periode_mulai_baru;
            $params[] = $periode_selesai_baru;
            $params[] = $id_pembimbing;

            if ($periode_berubah) {
                $sql_update_biodata .= ", periode_diubah_admin = 1, konfirmasi_mahasiswa = 'menunggu'";
            } else {
                $sql_update_biodata .= ", periode_diubah_admin = 0, konfirmasi_mahasiswa = 'setuju'";
            }
        }

        $sql_update_biodata .= " WHERE id_user = ?";
        $types .= 'i';
        $params[] = $id_user;

        $stmt_biodata = mysqli_prepare($conn, $sql_update_biodata);
        mysqli_stmt_bind_param($stmt_biodata, $types, ...$params);

        if (!mysqli_stmt_execute($stmt_biodata)) {
            throw new Exception('Gagal memperbarui biodata mahasiswa.');
        }
        mysqli_stmt_close($stmt_biodata);
    }

    mysqli_commit($conn);
    $response['success'] = true;
    $response['message'] = $target_role === 'pembimbing'
        ? 'Status pendaftaran pembimbing berhasil diperbarui!'
        : 'Status pendaftaran dan pembimbing mahasiswa berhasil diperbarui!';

} catch (Exception $e) {
    mysqli_rollback($conn);
    http_response_code(500);
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
mysqli_close($conn);
?>