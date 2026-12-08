<?php
// File: api/get_dokumen_data.php
session_start();
include 'db_connect.php';
header('Content-Type: application/json');

$response = ['success' => false];
$id_user = $_SESSION['id_user'] ?? 0;

if ($id_user) {
    $sql = "SELECT * FROM dokumen_pendukung WHERE id_user = ? ORDER BY tanggal_upload DESC";
    $stmt = mysqli_prepare($conn, $sql);
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $id_user);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $dokumen_list = [];
        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $dokumen_list[] = $row;
            }
            $response['dokumenPendukung'] = $dokumen_list;
            $response['success'] = true;
        } else {
            $response['message'] = "Gagal mengambil data dokumen dari database.";
        }
        mysqli_stmt_close($stmt);
    } else {
        $response['message'] = "Gagal menyiapkan statement: " . mysqli_error($conn);
    }
} else {
    $response['message'] = "Sesi tidak valid atau telah berakhir.";
    http_response_code(401); // Kirim status Unauthorized
}

echo json_encode($response);
mysqli_close($conn);
?>