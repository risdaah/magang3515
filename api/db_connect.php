<?php
// File: api/db_connect.php

$db_host = getenv('MYSQLHOST') ?: "localhost";
$db_user = getenv('MYSQLUSER') ?: "root";
$db_pass = getenv('MYSQLPASSWORD') ?: "";
$db_name = getenv('MYSQLDATABASE') ?: "magangpresensi1";
$db_port = (int)(getenv('MYSQLPORT') ?: 3306);

$conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name, $db_port);

if (!$conn) {
    header('Content-Type: application/json');
    http_response_code(500); // Kode error server
    echo json_encode(['success' => false, 'message' => 'Koneksi ke database gagal: ' . mysqli_connect_error()]);
    exit();
}
?>