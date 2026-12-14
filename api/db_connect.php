<?php
$db_host = getenv('MYSQLHOST') ?: "localhost";
$db_user = getenv('MYSQLUSER') ?: "root";
$db_pass = getenv('MYSQLPASSWORD') ?: "";
$db_name = getenv('MYSQLDATABASE') ?: "magangpresensi1";
$db_port = (int)(getenv('MYSQLPORT') ?: 3306);

mysqli_report(MYSQLI_REPORT_OFF);
$conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name, $db_port);

if (!$conn) {
    error_log('DB connection failed: ' . mysqli_connect_error());
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Koneksi ke database gagal.']);
    exit();
}
?>