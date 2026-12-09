<?php
// File: api/get_mahasiswa.php
session_start();
header('Content-Type: application/json');
include 'db_connect.php';

$response = [
    'success' => false,
    'message' => 'Terjadi kesalahan.',
    'data' => []
];

$role = $_SESSION['role'] ?? '';
$id_login = (int)($_SESSION['id_user'] ?? 0);

if (!$id_login || !in_array($role, ['admin', 'pembimbing'])) {
    http_response_code(403);
    $response['message'] = 'Akses ditolak.';
    echo json_encode($response);
    exit();
}

try {
    $where_pembimbing = "";
    if ($role === 'pembimbing') {
        $where_pembimbing = " AND b.id_pembimbing = $id_login";
    }

    $sql_users = "
        SELECT 
            u.id_user, u.nama_lengkap, u.foto_profil,
            b.nim, b.universitas, b.semester, b.periode_mulai, b.periode_selesai,
            b.jenis_kelamin, b.konfirmasi_mahasiswa, b.nilai_tugas, b.id_pembimbing,
            p.nama_lengkap AS nama_pembimbing
        FROM users u
        LEFT JOIN biodata_mahasiswa b ON u.id_user = b.id_user
        LEFT JOIN users p ON b.id_pembimbing = p.id_user
        WHERE u.role = 'mahasiswa' 
          AND u.status_akun = 'Diterima' 
          AND b.konfirmasi_mahasiswa = 'setuju'
          $where_pembimbing
        ORDER BY u.nama_lengkap ASC
    ";

    $result_users = mysqli_query($conn, $sql_users);
    if (!$result_users) throw new Exception(mysqli_error($conn));

    $mahasiswa_data = [];
    while ($user = mysqli_fetch_assoc($result_users)) {
        $user['laporanMagang'] = [];
        $user['kegiatanHarian'] = [];
        $user['dokumenPendukung'] = [];
        $mahasiswa_data[$user['id_user']] = $user;
    }

    if (empty($mahasiswa_data)) {
        $response['success'] = true;
        $response['message'] = 'Belum ada data mahasiswa aktif.';
        echo json_encode($response);
        mysqli_close($conn);
        exit();
    }

    $user_ids = array_keys($mahasiswa_data);
    $id_list = implode(',', $user_ids);

    $sql_laporan = "SELECT *, DATE_FORMAT(tanggal_upload, '%d/%m/%Y') as tanggal_upload_formatted FROM laporan_magang WHERE id_user IN ($id_list) ORDER BY tanggal_upload DESC";
    $result_laporan = mysqli_query($conn, $sql_laporan);
    if ($result_laporan) {
        while ($laporan = mysqli_fetch_assoc($result_laporan)) {
            if (isset($mahasiswa_data[$laporan['id_user']])) {
                $mahasiswa_data[$laporan['id_user']]['laporanMagang'][] = $laporan;
            }
        }
    }

    $sql_kegiatan = "SELECT id_kegiatan, id_user, nama_kegiatan, deskripsi, tanggal, nilai_kegiatan FROM kegiatan_harian WHERE id_user IN ($id_list) ORDER BY tanggal DESC";
    $result_kegiatan = mysqli_query($conn, $sql_kegiatan);
    if ($result_kegiatan) {
        while ($kegiatan = mysqli_fetch_assoc($result_kegiatan)) {
            if (isset($mahasiswa_data[$kegiatan['id_user']])) {
                $mahasiswa_data[$kegiatan['id_user']]['kegiatanHarian'][] = $kegiatan;
            }
        }
    }

    $sql_dokumen = "SELECT * FROM dokumen_pendukung WHERE id_user IN ($id_list)";
    $result_dokumen = mysqli_query($conn, $sql_dokumen);
    if ($result_dokumen) {
        while ($dokumen = mysqli_fetch_assoc($result_dokumen)) {
            if (isset($mahasiswa_data[$dokumen['id_user']])) {
                $mahasiswa_data[$dokumen['id_user']]['dokumenPendukung'][] = $dokumen;
            }
        }
    }

    $response['success'] = true;
    $response['data'] = array_values($mahasiswa_data);
    $response['message'] = 'Data mahasiswa berhasil diambil.';

} catch (Exception $e) {
    http_response_code(500);
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
mysqli_close($conn);
?>