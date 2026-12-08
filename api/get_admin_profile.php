<?php
// api/get_admin_profile
session_start();
header('Content-Type: application/json');

include 'db_connect.php';

$admin_id = $_SESSION['id_admin'] ?? null; // Dapatkan ID admin dari sesi

if (!$admin_id) {
    echo json_encode(['success' => false, 'message' => 'Admin ID tidak ditemukan dalam sesi.']);
    mysqli_close($conn);
    exit();
}
$sql = "SELECT id_user, nama_lengkap, email, foto_profil, 'Administrator' as role FROM users WHERE id_user = ? AND role = 'admin'";
$stmt = mysqli_prepare($conn, $sql);

if ($stmt === false) {
    echo json_encode(['success' => false, 'message' => 'Gagal mempersiapkan statement SQL: ' . mysqli_error($conn)]);
    mysqli_close($conn);
    exit();
}

mysqli_stmt_bind_param($stmt, 'i', $admin_id); // 'i' for integer
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if ($result && mysqli_num_rows($result) > 0) {
    $profile_data = mysqli_fetch_assoc($result);
    if (empty($profile_data['foto_profil']) || !file_exists($profile_data['foto_profil'])) {
        $profile_data['foto_profil'] = 'https://placehold.co/150x150/f0f0f0/cccccc?text=ADMIN+IMAGE'; 
    }
    echo json_encode(['success' => true, 'profile' => $profile_data]);
} else {
    echo json_encode(['success' => false, 'message' => 'Profil admin tidak ditemukan.']);
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>
