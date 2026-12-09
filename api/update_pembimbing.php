<?php
// File: api/update_pembimbing.php
session_start();
header('Content-Type: application/json');
include 'db_connect.php';
/** @var mysqli $conn */

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$id_user = (int)($data['id_user'] ?? 0);
$nama = trim($data['nama_lengkap'] ?? '');
$email = trim($data['email'] ?? '');
$password = $data['password'] ?? '';

if (!$id_user || empty($nama) || empty($email)) {
    echo json_encode(['success' => false, 'message' => 'ID, nama lengkap, dan email wajib diisi.']);
    exit();
}

// Cek apakah email sudah dipakai akun lain
$cek = mysqli_prepare($conn, "SELECT id_user FROM users WHERE email = ? AND id_user != ?");
mysqli_stmt_bind_param($cek, "si", $email, $id_user);
mysqli_stmt_execute($cek);
mysqli_stmt_store_result($cek);
if (mysqli_stmt_num_rows($cek) > 0) {
    mysqli_stmt_close($cek);
    echo json_encode(['success' => false, 'message' => 'Email sudah digunakan oleh akun lain.']);
    exit();
}
mysqli_stmt_close($cek);

if (!empty($password)) {
    if (strlen($password) < 6) {
        echo json_encode(['success' => false, 'message' => 'Password baru minimal 6 karakter.']);
        exit();
    }
    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $stmt = mysqli_prepare($conn, "UPDATE users SET nama_lengkap = ?, email = ?, password = ? WHERE id_user = ? AND role = 'pembimbing'");
    mysqli_stmt_bind_param($stmt, "sssi", $nama, $email, $hashed, $id_user);
} else {
    $stmt = mysqli_prepare($conn, "UPDATE users SET nama_lengkap = ?, email = ? WHERE id_user = ? AND role = 'pembimbing'");
    mysqli_stmt_bind_param($stmt, "ssi", $nama, $email, $id_user);
}

if (mysqli_stmt_execute($stmt)) {
    echo json_encode(['success' => true, 'message' => 'Data pembimbing berhasil diperbarui.']);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Gagal memperbarui data: ' . mysqli_error($conn)]);
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>