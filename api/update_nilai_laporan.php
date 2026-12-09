<?php
// File: api/update_nilai_laporan.php
session_start();
header('Content-Type: application/json');
include 'db_connect.php';

$response = ['success' => false, 'message' => 'Permintaan tidak valid.'];

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'pembimbing') {
    http_response_code(403);
    $response['message'] = 'Akses ditolak. Hanya pembimbing yang dapat menilai laporan.';
    echo json_encode($response);
    exit();
}

$id_pembimbing = (int)$_SESSION['id_user'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $inputJSON = file_get_contents('php://input');
    $input = json_decode($inputJSON, TRUE);
    $laporan_data = $input['laporanData'] ?? [];

    if (empty($laporan_data)) {
        $response['message'] = 'Tidak ada data penilaian yang dikirim.';
        echo json_encode($response);
        exit();
    }

    mysqli_begin_transaction($conn);
    try {
        $sql = "UPDATE laporan_magang lm
                INNER JOIN biodata_mahasiswa b ON lm.id_user = b.id_user
                SET lm.nilai = ?, lm.deskripsi_admin = ?, lm.status = ?
                WHERE lm.id_laporan = ? AND b.id_pembimbing = ?";
        $stmt = mysqli_prepare($conn, $sql);
        if ($stmt === false) {
            throw new Exception("Gagal menyiapkan statement SQL: " . mysqli_error($conn));
        }

        foreach ($laporan_data as $laporan) {
            $nilai = ($laporan['nilai'] !== '' && $laporan['nilai'] !== null) ? (int)$laporan['nilai'] : null;
            $deskripsi = $laporan['deskripsi'] ?? '';
            $status = $laporan['status'] ?? 'pending';
            $id_laporan = (int)$laporan['id'];

            mysqli_stmt_bind_param($stmt, 'issii', $nilai, $deskripsi, $status, $id_laporan, $id_pembimbing);
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("Gagal mengupdate laporan ID " . $id_laporan . ": " . mysqli_stmt_error($stmt));
            }
        }
        mysqli_stmt_close($stmt);

        mysqli_commit($conn);
        $response['success'] = true;
        $response['message'] = 'Penilaian laporan berhasil disimpan!';

    } catch (Exception $e) {
        mysqli_rollback($conn);
        $response['message'] = 'Terjadi kesalahan: ' . $e->getMessage();
    }
}

echo json_encode($response);
mysqli_close($conn);
?>