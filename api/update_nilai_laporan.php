<?php
// File: api/update_nilai_laporan.php
header('Content-Type: application/json');
include 'db_connect.php';

$response = ['success' => false, 'message' => 'Permintaan tidak valid.'];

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
        $sql = "UPDATE laporan_magang SET nilai = ?, deskripsi_admin = ?, status = ? WHERE id_laporan = ?";
        $stmt = mysqli_prepare($conn, $sql);
        if ($stmt === false) {
            throw new Exception("Gagal menyiapkan statement SQL: " . mysqli_error($conn));
        }

        foreach ($laporan_data as $laporan) {
            $nilai = !empty($laporan['nilai']) ? (int)$laporan['nilai'] : null;
            $deskripsi = $laporan['deskripsi'] ?? '';
            $status = $laporan['status'] ?? 'pending'; 
            $id_laporan = (int)$laporan['id'];

            mysqli_stmt_bind_param($stmt, 'issi', $nilai, $deskripsi, $status, $id_laporan);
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
