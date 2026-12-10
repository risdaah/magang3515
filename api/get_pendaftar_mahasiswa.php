<?php
session_start();
header('Content-Type: application/json');
include 'db_connect.php';

$response = [
    'success' => false,
    'message' => 'Terjadi kesalahan.',
    'data' => []
];

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    $response['message'] = 'Akses ditolak. Hanya Super Admin yang dapat melihat daftar pendaftar.';
    echo json_encode($response);
    exit();
}

try {
    $sql_users = "
        SELECT 
            u.id_user, 
            u.nama_lengkap, 
            u.email,
            u.role,
            u.foto_profil, 
            u.status_akun,
            b.nim, 
            b.universitas, 
            b.semester, 
            b.periode_mulai, 
            b.periode_selesai, 
            b.jenis_kelamin,
            b.id_pembimbing,
            b.feedback_admin
        FROM 
            users u
        LEFT JOIN 
            biodata_mahasiswa b ON u.id_user = b.id_user
        WHERE 
            u.role IN ('mahasiswa', 'pembimbing')
            AND u.status_akun = 'Diajukan'
        ORDER BY u.created_at DESC
    ";
    
    $result_users = mysqli_query($conn, $sql_users);
    if (!$result_users) {
        throw new Exception("Query error: " . mysqli_error($conn));
    }

    $pendaftar_data = [];
    while ($user = mysqli_fetch_assoc($result_users)) {
        $user['dokumenPendukung'] = [];
        $pendaftar_data[$user['id_user']] = $user;
    }
    
    if (empty($pendaftar_data)) {
        $response['success'] = true;
        $response['message'] = 'Belum ada data pendaftar.';
        echo json_encode($response);
        mysqli_close($conn);
        exit();
    }

    $user_ids = array_keys($pendaftar_data);
    $id_list = implode(',', array_map('intval', $user_ids)); 
    $sql_dokumen = "SELECT * FROM dokumen_pendukung WHERE id_user IN ($id_list)";
    $result_dokumen = mysqli_query($conn, $sql_dokumen);
    if ($result_dokumen) {
        while ($dokumen = mysqli_fetch_assoc($result_dokumen)) {
            if (isset($pendaftar_data[$dokumen['id_user']])) {
                $pendaftar_data[$dokumen['id_user']]['dokumenPendukung'][] = $dokumen;
            }
        }
    }

    $response['success'] = true;
    $response['data'] = array_values($pendaftar_data);
    $response['message'] = 'Data pendaftar berhasil diambil.';

} catch (Exception $e) {
    http_response_code(500);
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
mysqli_close($conn);
?>