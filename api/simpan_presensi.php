<?php
//api/simpan_presensi.php
session_start();
header('Content-Type: application/json');
include 'db_connect.php';

if (!isset($_SESSION['id_user'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'User belum login.']);
    exit();
}

$id_user = $_SESSION['id_user'];
$tipe = $_POST['tipe'] ?? '';
$waktu = $_POST['waktu'] ?? '';
$status = $_POST['status'] ?? '';
$tanggal = date('Y-m-d');
$check_sql = "SELECT id_presensi, waktu_pulang FROM presensi WHERE id_user = ? AND tanggal = ?";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("is", $id_user, $tanggal);
$check_stmt->execute();
$result = $check_stmt->get_result();
$presensi_hari_ini = $result->fetch_assoc();
$check_stmt->close();

if ($tipe === 'datang') {
    if ($presensi_hari_ini) {
        http_response_code(409); // Conflict
        echo json_encode(['success' => false, 'message' => 'Anda sudah melakukan presensi datang hari ini.']);
    } else {
        $sql = "INSERT INTO presensi (id_user, tanggal, waktu_datang, status_kehadiran) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isss", $id_user, $tanggal, $waktu, $status);
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Presensi datang berhasil.']);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Gagal menyimpan presensi datang.']);
        }
        $stmt->close();
    }

} elseif ($tipe === 'pulang') {
    if (!$presensi_hari_ini) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Anda belum presensi datang hari ini.']);
    } else {
        $id_presensi_today = $presensi_hari_ini['id_presensi'];
        $sql_update = "UPDATE presensi SET waktu_pulang = ? WHERE id_presensi = ?";
        $stmt = $conn->prepare($sql_update);
        $stmt->bind_param("si", $waktu, $id_presensi_today);

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Waktu pulang berhasil diperbarui.']);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Gagal memperbarui presensi pulang.']);
        }
        $stmt->close();
    }
} else {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Tipe presensi tidak valid.']);
}

$conn->close();
?>