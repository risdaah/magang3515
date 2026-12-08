<?php
// File: api/update_penilaian.php (VERSI BARU - HANYA UNTUK LAPORAN)
header('Content-Type: application/json');

include 'db_connect.php'; 
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_laporan = $_POST['id_laporan'] ?? null;
    $nilai_laporan = $_POST['nilai_laporan'] ?? null;
    $status = $_POST['status'] ?? null;
    $deskripsi = $_POST['deskripsi'] ?? null;

    if (!$id_laporan || $nilai_laporan === null) {
        echo json_encode(['success' => false, 'message' => 'Data tidak lengkap. ID Laporan dan Nilai Laporan wajib diisi.']);
        exit();
    }

    $sql_laporan = "UPDATE laporan_magang SET nilai = ?, deskripsi_admin = ?, status = 'dinilai' WHERE id_laporan = ?";
    $stmt_laporan = mysqli_prepare($conn, $sql_laporan);
    mysqli_stmt_bind_param($stmt_laporan, 'isi', $nilai_laporan, $deskripsi, $id_laporan);
    
    if (mysqli_stmt_execute($stmt_laporan)) {
        if (mysqli_stmt_affected_rows($stmt_laporan) > 0) {
            echo json_encode(['success' => true, 'message' => 'Penilaian laporan berhasil disimpan.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Tidak ada perubahan yang disimpan. Mungkin data sudah sama.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menyimpan penilaian laporan.']);
    }
    
    mysqli_stmt_close($stmt_laporan);
} else {
    echo json_encode(['success' => false, 'message' => 'Metode permintaan tidak valid.']);
}

mysqli_close($conn);
?>