<?php
// File: api/update_nilai_kegiatan.php
session_start();
header('Content-Type: application/json');
include 'db_connect.php';

$response = ['success' => false, 'message' => 'Permintaan tidak valid.'];

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'pembimbing') {
    http_response_code(403);
    $response['message'] = 'Akses ditolak. Hanya pembimbing yang dapat menilai tugas harian.';
    echo json_encode($response);
    exit();
}

$id_pembimbing = (int)$_SESSION['id_user'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_user = isset($_POST['id_user']) ? (int)$_POST['id_user'] : 0;
    $scores = $_POST['scores'] ?? [];

    if (!$id_user || empty($scores)) {
        $response['message'] = 'Data tidak lengkap.';
        echo json_encode($response);
        exit();
    }

    // Validasi bahwa mahasiswa ini dibimbing oleh pembimbing yang sedang login
    $cek = mysqli_prepare($conn, "SELECT id_biodata FROM biodata_mahasiswa WHERE id_user = ? AND id_pembimbing = ?");
    mysqli_stmt_bind_param($cek, 'ii', $id_user, $id_pembimbing);
    mysqli_stmt_execute($cek);
    mysqli_stmt_store_result($cek);
    if (mysqli_stmt_num_rows($cek) === 0) {
        http_response_code(403);
        $response['message'] = 'Anda tidak memiliki akses untuk menilai mahasiswa ini.';
        echo json_encode($response);
        exit();
    }
    mysqli_stmt_close($cek);

    mysqli_begin_transaction($conn);
    try {
        $total_nilai = 0;
        $jumlah_kegiatan_dinilai = 0;
        $sql_update_kegiatan = "UPDATE kegiatan_harian SET nilai_kegiatan = ? WHERE id_kegiatan = ? AND id_user = ?";
        $stmt_kegiatan = mysqli_prepare($conn, $sql_update_kegiatan);

        foreach ($scores as $id_kegiatan => $nilai) {
            $id_kegiatan_int = (int)$id_kegiatan;
            $nilai_int = ($nilai === '' || $nilai === null) ? null : (int)$nilai;

            mysqli_stmt_bind_param($stmt_kegiatan, 'iii', $nilai_int, $id_kegiatan_int, $id_user);
            mysqli_stmt_execute($stmt_kegiatan);

            if ($nilai_int !== null) {
                $total_nilai += $nilai_int;
                $jumlah_kegiatan_dinilai++;
            }
        }
        mysqli_stmt_close($stmt_kegiatan);

        $rata_rata = ($jumlah_kegiatan_dinilai > 0) ? round($total_nilai / $jumlah_kegiatan_dinilai) : null;

        $sql_update_biodata = "UPDATE biodata_mahasiswa SET nilai_tugas = ? WHERE id_user = ? AND id_pembimbing = ?";
        $stmt_biodata = mysqli_prepare($conn, $sql_update_biodata);
        mysqli_stmt_bind_param($stmt_biodata, 'iii', $rata_rata, $id_user, $id_pembimbing);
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