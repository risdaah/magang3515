<?php
// File: api/tambah_pembimbing.php
session_start();
header('Content-Type: application/json');
include 'db_connect.php';
/** @var mysqli $conn */

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
    exit();
}

$nama = trim($_POST['nama_lengkap'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($nama) || empty($email) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Nama lengkap, email, dan password wajib diisi.']);
    exit();
}

if (strlen($password) < 6) {
    echo json_encode(['success' => false, 'message' => 'Password minimal 6 karakter.']);
    exit();
}

$cek = mysqli_prepare($conn, "SELECT id_user FROM users WHERE email = ?");
mysqli_stmt_bind_param($cek, "s", $email);
mysqli_stmt_execute($cek);
mysqli_stmt_store_result($cek);
if (mysqli_stmt_num_rows($cek) > 0) {
    mysqli_stmt_close($cek);
    echo json_encode(['success' => false, 'message' => 'Email sudah terdaftar di sistem.']);
    exit();
}
mysqli_stmt_close($cek);

$hashed = password_hash($password, PASSWORD_DEFAULT);
$stmt = mysqli_prepare($conn, "INSERT INTO users (nama_lengkap, email, password, role, status_akun) VALUES (?, ?, ?, 'pembimbing', 'Diterima')");
mysqli_stmt_bind_param($stmt, "sss", $nama, $email, $hashed);

if (mysqli_stmt_execute($stmt)) {
    echo json_encode(['success' => true, 'message' => 'Akun pembimbing berhasil ditambahkan.']);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Gagal menyimpan akun pembimbing: ' . mysqli_error($conn)]);
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>