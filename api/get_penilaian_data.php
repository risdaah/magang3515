<?php
// File: api/get_penilaian_data.php
session_start();
header('Content-Type: application/json');
include 'db_connect.php';

$response = ['success' => false, 'data' => null];
$id_user = $_SESSION['id_user'] ?? 0;

if (!$id_user) {
    $response['message'] = "Sesi tidak valid.";
    echo json_encode($response);
    exit();
}

try {
    $nilai_tugas = 0;
    $nilai_laporan = 0;
    $periode_mulai = null;
    $periode_selesai = null;
    $sql_biodata = "SELECT nilai_tugas, periode_mulai, periode_selesai FROM biodata_mahasiswa WHERE id_user = ?";
    if ($stmt_bio = mysqli_prepare($conn, $sql_biodata)) {
        mysqli_stmt_bind_param($stmt_bio, "i", $id_user);
        mysqli_stmt_execute($stmt_bio);
        $result_bio = mysqli_stmt_get_result($stmt_bio);
        if ($row_bio = mysqli_fetch_assoc($result_bio)) {
            $nilai_tugas = $row_bio['nilai_tugas'] ?? 0;
            $periode_mulai = $row_bio['periode_mulai'];
            $periode_selesai = $row_bio['periode_selesai'];
        }
        mysqli_stmt_close($stmt_bio);
    }
    
    $sql_laporan = "SELECT AVG(nilai) as rata_rata_nilai FROM laporan_magang WHERE id_user = ? AND nilai IS NOT NULL AND status = 'diterima'";
    if ($stmt_laporan = mysqli_prepare($conn, $sql_laporan)) {
        mysqli_stmt_bind_param($stmt_laporan, "i", $id_user);
        mysqli_stmt_execute($stmt_laporan);
        $result_laporan = mysqli_stmt_get_result($stmt_laporan);
        if ($row_laporan = mysqli_fetch_assoc($result_laporan)) {
            // Ambil nilai rata-rata dari database
            $rata_rata = $row_laporan['rata_rata_nilai'] ?? 0;
            
            // Bulatkan menjadi 2 angka di belakang koma
            $nilai_laporan = round($rata_rata, 2); 
        }
        mysqli_stmt_close($stmt_laporan);
    }      

    $nilai_kehadiran = 0;
    if ($periode_mulai && $periode_selesai) {
        $start = new DateTime($periode_mulai);
        $end = new DateTime($periode_selesai);
        $end->modify('+1 day');

        $interval = new DateInterval('P1D');
        $date_range = new DatePeriod($start, $interval, $end);

        $total_hari_kerja = 0;
        foreach ($date_range as $date) {
            if ($date->format('N') < 6) { 
                $total_hari_kerja++;
            }
        }
        $kehadiran = [];
        $sql_presensi = "SELECT tanggal, status_kehadiran, waktu_datang, waktu_pulang FROM presensi WHERE id_user = ?";
        $stmt_presensi = mysqli_prepare($conn, $sql_presensi);
        mysqli_stmt_bind_param($stmt_presensi, "i", $id_user);
        mysqli_stmt_execute($stmt_presensi);
        $result_presensi = mysqli_stmt_get_result($stmt_presensi);
        while($row = mysqli_fetch_assoc($result_presensi)){ $kehadiran[$row['tanggal']] = $row; }
        mysqli_stmt_close($stmt_presensi);

        $perizinan = [];
        $sql_izin = "SELECT tanggal_izin, status_izin FROM perizinan WHERE id_user = ?";
        $stmt_izin = mysqli_prepare($conn, $sql_izin);
        mysqli_stmt_bind_param($stmt_izin, "i", $id_user);
        mysqli_stmt_execute($stmt_izin);
        $result_izin = mysqli_stmt_get_result($stmt_izin);
        while($row = mysqli_fetch_assoc($result_izin)){ $perizinan[$row['tanggal_izin']] = $row['status_izin']; }
        mysqli_stmt_close($stmt_izin);

        $presensi_manual = [];
        $sql_manual = "SELECT tanggal, status FROM presensi_manual WHERE id_user = ?";
        $stmt_manual = mysqli_prepare($conn, $sql_manual);
        mysqli_stmt_bind_param($stmt_manual, "i", $id_user);
        mysqli_stmt_execute($stmt_manual);
        $result_manual = mysqli_stmt_get_result($stmt_manual);
        while($row = mysqli_fetch_assoc($result_manual)){ $presensi_manual[$row['tanggal']] = $row['status']; }
        mysqli_stmt_close($stmt_manual);
        $total_poin_kehadiran = 0;
        foreach ($date_range as $date) {
            if ($date->format('N') < 6) { // Hanya proses hari kerja
                $tanggal_str = $date->format('Y-m-d');
                if (isset($perizinan[$tanggal_str]) && strtolower(trim($perizinan[$tanggal_str])) == 'disetujui') {
                    $total_poin_kehadiran += 100;
                }
                elseif (isset($presensi_manual[$tanggal_str]) && strtolower(trim($presensi_manual[$tanggal_str])) == 'disetujui') {
                    $total_poin_kehadiran += 100;
                }
                elseif (isset($kehadiran[$tanggal_str])) {
                    $presensi_hari_ini = $kehadiran[$tanggal_str];
                    if (empty($presensi_hari_ini['waktu_pulang'])) {
                        $total_poin_kehadiran += 0;
                    } else {
                        $waktu_datang = new DateTime($presensi_hari_ini['waktu_datang']);
                        $waktu_pulang = new DateTime($presensi_hari_ini['waktu_pulang']);
                        $jam_kerja = ($waktu_pulang->getTimestamp() - $waktu_datang->getTimestamp()) / 3600;
                        
                        if ($jam_kerja < 8) {
                            $total_poin_kehadiran += 0; 
                        } else {
                            $status = strtoupper(trim($presensi_hari_ini['status_kehadiran']));
                            if ($status == 'TERLAMBAT C') {
                                $total_poin_kehadiran += 0;
                            } else {
                                $total_poin_kehadiran += 100;
                            }
                        }
                    }
                } 
                else {
                    $total_poin_kehadiran += 0;
                }
            }
        }

        if ($total_hari_kerja > 0) {
            $nilai_kehadiran = round($total_poin_kehadiran / $total_hari_kerja);
        }
    }

    $response['success'] = true;
    $response['data'] = [
        'nilai_kehadiran' => $nilai_kehadiran,
        'nilai_laporan'   => $nilai_laporan,
        'nilai_tugas'     => $nilai_tugas
    ];

} catch (Exception $e) {
    $response['message'] = "Terjadi kesalahan: " . $e->getMessage();
}

echo json_encode($response);
mysqli_close($conn);
?>