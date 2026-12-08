<?php
// File: api/register.php
include 'db_connect.php';
header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

$nama_lengkap = $_POST['nama_lengkap'] ?? '';
$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';

if (empty($nama_lengkap) || empty($email) || empty($password)) {
    $response['message'] = 'Semua kolom harus diisi.';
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
$hashed_password = password_hash($password, PASSWORD_DEFAULT);
$sql_insert = "INSERT INTO users (nama_lengkap, email, password, role) VALUES (?, ?, ?, 'mahasiswa')";
$stmt_insert = mysqli_prepare($conn, $sql_insert);
mysqli_stmt_bind_param($stmt_insert, "sss", $nama_lengkap, $email, $hashed_password);

if (mysqli_stmt_execute($stmt_insert)) {
    $response['success'] = true;
    $response['message'] = 'Pendaftaran berhasil. Silakan masuk.';
} else {
    $response['message'] = 'Gagal mendaftar. Silakan coba lagi.';
}

echo json_encode($response);
mysqli_close($conn);
?>