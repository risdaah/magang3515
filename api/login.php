<?php
// File: api/login.php
session_start(); 
include 'db_connect.php';
header('Content-Type: application/json');
$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';
if (empty($email) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Email dan password tidak boleh kosong.']);
    exit(); 
}
$sql = "SELECT id_user, nama_lengkap, password, role, status_akun FROM users WHERE email = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if ($result && mysqli_num_rows($result) > 0) {
    $user = mysqli_fetch_assoc($result);
    
    if (password_verify($password, $user['password'])) {
        session_regenerate_id(true); 
        $_SESSION['id_user'] = $user['id_user'];
        $_SESSION['nama'] = $user['nama_lengkap'];
        $_SESSION['role'] = $user['role'];
        // Sekarang ini akan berjalan tanpa error karena kolomnya sudah ada
        $_SESSION['status_akun'] = $user['status_akun'];
        echo json_encode(['success' => true, 'role' => $user['role']]);
        exit();
    } else {
        echo json_encode(['success' => false, 'message' => 'Password yang Anda masukkan salah.']);
        exit();
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Email tidak terdaftar.']);
    exit(); 
}

mysqli_close($conn);
?>