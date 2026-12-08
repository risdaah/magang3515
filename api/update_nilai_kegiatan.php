<?php
// File: api/update_nilai_kegiatan.php
header('Content-Type: application/json');
include 'db_connect.php';

$response = ['success' => false, 'message' => 'Permintaan tidak valid.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_user = $_POST['id_user'] ?? null;
    $scores = $_POST['scores'] ?? []; 
    if (!$id_user || empty($scores)) {
        $response['message'] = 'Data tidak lengkap.';
        echo json_encode($response);
        exit();
    }
    mysqli_begin_transaction($conn);
    try {
        $total_nilai = 0;
        $jumlah_kegiatan_dinilai = 0;
        $sql_update_kegiatan = "UPDATE kegiatan_harian SET nilai_kegiatan = ? WHERE id_kegiatan = ?";
        $stmt_kegiatan = mysqli_prepare($conn, $sql_update_kegiatan);

        foreach ($scores as $id_kegiatan => $nilai) {
            $nilai_int = ($nilai === '' || $nilai === null) ? null : (int)$nilai;
            
            mysqli_stmt_bind_param($stmt_kegiatan, 'ii', $nilai_int, $id_kegiatan);
            mysqli_stmt_execute($stmt_kegiatan);

            if ($nilai_int !== null) {
                $total_nilai += $nilai_int;
                $jumlah_kegiatan_dinilai++;
            }
        }
        mysqli_stmt_close($stmt_kegiatan);
        $rata_rata = ($jumlah_kegiatan_dinilai > 0) ? round($total_nilai / $jumlah_kegiatan_dinilai) : null;

        $sql_update_biodata = "UPDATE biodata_mahasiswa SET nilai_tugas = ? WHERE id_user = ?";
        $stmt_biodata = mysqli_prepare($conn, $sql_update_biodata);
        mysqli_stmt_bind_param($stmt_biodata, 'ii', $rata_rata, $id_user);
        mysqli_stmt_execute($stmt_biodata);
        mysqli_stmt_close($stmt_biodata);

        mysqli_commit($conn);
        $response = [
            'success' => true,
            'message' => 'Semua nilai berhasil disimpan!',
            'rata_rata_baru' => $rata_rata
        ];

    } catch (Exception $e) {
        mysqli_rollback($conn);
        $response['message'] = 'Terjadi kesalahan database: ' . $e->getMessage();
    }
}
echo json_encode($response);
mysqli_close($conn);
?>