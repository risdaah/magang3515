<?php
// File: api/login.php
session_start();
include 'db_connect.php';
header('Content-Type: application/json');

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($email) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Email dan password tidak boleh kosong.']);
    exit();
}

$sql = "SELECT id_user, nama_lengkap, email, password, role, status_akun, foto_profil FROM users WHERE email = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if ($result && mysqli_num_rows($result) > 0) {
    $user = mysqli_fetch_assoc($result);

    if (password_verify($password, $user['password'])) {
        if (in_array($user['role'], ['admin', 'pembimbing']) && $user['status_akun'] !== 'Diterima') {
            $pesan = $user['status_akun'] === 'Ditolak'
                ? 'Pengajuan akun Anda ditolak oleh Admin.'
                : 'Akun Anda masih menunggu persetujuan Admin.';
            echo json_encode(['success' => false, 'message' => $pesan]);
            exit();
        }

        session_regenerate_id(true);
        $_SESSION['id_user'] = $user['id_user'];
        $_SESSION['nama'] = $user['nama_lengkap'];
        $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['status_akun'] = $user['status_akun'];
        if (!empty($user['foto_profil'])) {
            $_SESSION['foto_profil'] = $user['foto_profil'];
        }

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