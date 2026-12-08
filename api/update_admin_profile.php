<?php
//updateadminprofile.php
session_start();
header('Content-Type: application/json');
include 'db_connect.php';

$admin_id = $_SESSION['id_admin'] ?? null;

if (!$admin_id) {
    echo json_encode(['success' => false, 'message' => 'Admin ID tidak ditemukan dalam sesi.']);
    mysqli_close($conn);
    exit();
}

$nama_lengkap = $_POST['nama_lengkap'] ?? null;
$foto_profil_path_for_db = null; 
if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] === UPLOAD_ERR_OK) {
    $target_dir = "uploads/profil/"; 
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true); 
    }

    $original_filename = basename($_FILES['foto_profil']['name']);
    $file_extension = strtolower(pathinfo($original_filename, PATHINFO_EXTENSION));
    $new_file_name = "profil_" . $admin_id . "_" . time() . "." . $file_extension;
    $target_file = $target_dir . $new_file_name; 
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
    if (!in_array($file_extension, $allowed_extensions)) {
        echo json_encode(['success' => false, 'message' => 'Format file tidak diizinkan. Hanya JPG, JPEG, PNG, GIF.']);
        mysqli_close($conn);
        exit();
    }

    if (move_uploaded_file($_FILES['foto_profil']['tmp_name'], $target_file)) {
        $foto_profil_path_for_db = $target_file; 
        $old_photo_sql = "SELECT foto_profil FROM users WHERE id_user = ? AND role = 'admin'";
        $old_photo_stmt = mysqli_prepare($conn, $old_photo_sql);
        mysqli_stmt_bind_param($old_photo_stmt, 'i', $admin_id);
        mysqli_stmt_execute($old_photo_stmt);
        $old_photo_result = mysqli_stmt_get_result($old_photo_stmt);
        if ($old_photo_row = mysqli_fetch_assoc($old_photo_result)) {
            // Pastikan file lama tidak kosong dan ada di server, serta bukan file yang baru saja diunggah
            if (!empty($old_photo_row['foto_profil']) && file_exists($old_photo_row['foto_profil']) && $old_photo_row['foto_profil'] !== $target_file) {
                unlink($old_photo_row['foto_profil']); // Hapus file lama
            }
        }
        mysqli_stmt_close($old_photo_stmt);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal mengunggah foto profil. Periksa izin folder ' . $target_dir]);
        mysqli_close($conn);
        exit();
    }
}
$sql = "UPDATE users SET nama_lengkap = ?";
$params = [$nama_lengkap];
$types = 's'; 
if ($foto_profil_path_for_db !== null) { 
    $sql .= ", foto_profil = ?";
    $params[] = $foto_profil_path_for_db;
    $types .= 's'; 
}

$sql .= " WHERE id_user = ? AND role = 'admin'";
$params[] = $admin_id;
$types .= 'i';
$stmt = mysqli_prepare($conn, $sql);
if ($stmt === false) {
    echo json_encode(['success' => false, 'message' => 'Gagal mempersiapkan statement SQL: ' . mysqli_error($conn)]);
    mysqli_close($conn);
    exit();
}
mysqli_stmt_bind_param($stmt, $types, ...$params);

if (mysqli_stmt_execute($stmt)) {
    if (mysqli_stmt_affected_rows($stmt) > 0 || ($foto_profil_path_for_db !== null)) {
        $_SESSION['nama_lengkap'] = $nama_lengkap;
        if ($foto_profil_path_for_db !== null) {
            $_SESSION['foto_profil'] = $foto_profil_path_for_db;
        }
        echo json_encode(['success' => true, 'message' => 'Profil admin berhasil diperbarui.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Tidak ada perubahan pada profil admin.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal memperbarui profil admin: ' . mysqli_error($conn)]);
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>
