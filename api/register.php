<?php
// File: api/register.php
include 'db_connect.php';
header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

$nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$role = $_POST['role'] ?? 'mahasiswa';

if (empty($nama_lengkap) || empty($email) || empty($password)) {
    $response['message'] = 'Semua kolom harus diisi.';
    echo json_encode($response);
    exit();
}

if (!in_array($role, ['mahasiswa', 'pembimbing'], true)) {
    $response['message'] = 'Peran pendaftaran tidak valid.';
    echo json_encode($response);
    exit();
}

$sql_check = "SELECT id_user FROM users WHERE email = ?";
$stmt_check = mysqli_prepare($conn, $sql_check);
mysqli_stmt_bind_param($stmt_check, "s", $email);
mysqli_stmt_execute($stmt_check);
mysqli_stmt_store_result($stmt_check);

if (mysqli_stmt_num_rows($stmt_check) > 0) {
    $response['message'] = 'Email sudah terdaftar. Silakan gunakan email lain.';
    echo json_encode($response);
    exit();
}
mysqli_stmt_close($stmt_check);

$hashed_password = password_hash($password, PASSWORD_DEFAULT);
$sql_insert = "INSERT INTO users (nama_lengkap, email, password, role, status_akun) VALUES (?, ?, ?, ?, 'Diajukan')";
$stmt_insert = mysqli_prepare($conn, $sql_insert);
mysqli_stmt_bind_param($stmt_insert, "ssss", $nama_lengkap, $email, $hashed_password, $role);

if (mysqli_stmt_execute($stmt_insert)) {
    $response['success'] = true;
    $response['message'] = $role === 'pembimbing'
        ? 'Pendaftaran pembimbing berhasil. Silakan tunggu persetujuan Admin sebelum login.'
        : 'Pendaftaran berhasil. Silakan masuk untuk melengkapi biodata dan dokumen.';
} else {
    $response['message'] = 'Gagal mendaftar. Silakan coba lagi.';
}

mysqli_stmt_close($stmt_insert);
echo json_encode($response);
mysqli_close($conn);
?>