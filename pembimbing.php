<?php
    session_start();
    if (!isset($_SESSION['id_user'])) {
        header("Location: index.php");
        exit();
    }
    if (($_SESSION['role'] ?? '') !== 'pembimbing') {
        header("Location: " . ($_SESSION['role'] === 'admin' ? 'admin.php' : 'magang.php'));
        exit();
    }
    $pembimbing_nama_display = $_SESSION['nama_lengkap'] ?? 'Pembimbing Magang';
    $pembimbing_foto_display = $_SESSION['foto_profil'] ?? 'https://placehold.co/32x32/f0f0f0/cccccc?text=PB';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pembimbing - SIPEMUDA</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/pembimbing.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header">SIPEMUDA</div>
        <ul class="sidebar-menu">
            <li class="sidebar-menu-item" data-page="daftar-mhs">
                <i class="fa-solid fa-users"></i> Mahasiswa Bimbingan
            </li>
            <li class="sidebar-menu-item" data-page="perizinan-mhs">
                <i class="fa-solid fa-calendar-check"></i> Konfirmasi Perizinan
            </li>
            <li class="sidebar-menu-item" data-page="manual-mhs">
                <i class="fa-solid fa-user-clock"></i> Konfirmasi Presensi Manual
            </li>
            <li class="sidebar-menu-item" id="logout-btn-pembimbing">
                <i class="fa-solid fa-right-from-bracket"></i> Logout
            </li>
        </ul>
    </div>
    <div class="main-content">
        <header class="header">
            <h1 class="header-title" id="page-title">Mahasiswa Bimbingan</h1>
            <div class="user-info">
                <div class="theme-switch-wrapper">
                    <i class="fas fa-sun"></i>
                    <label class="theme-switch" for="theme-checkbox">
                        <input type="checkbox" id="theme-checkbox" />
                        <div class="slider"></div>
                    </label>
                    <i class="fas fa-moon"></i>
                </div>
                <span><?php echo htmlspecialchars($pembimbing_nama_display); ?></span>
                <img src="<?php echo htmlspecialchars($pembimbing_foto_display); ?>" alt="Foto Pembimbing" class="profile-pic">
            </div>
        </header>

        <div id="daftar-mhs-page" class="main-page-content active">
            <div class="page-container">
                <h2>Daftar Mahasiswa Bimbingan</h2>
                <p style="color: var(--text-secondary); margin-top: -10px; margin-bottom: 20px;">
                    Klik ikon kaca pembesar untuk melihat detail kegiatan harian serta memberikan nilai tugas dan laporan magang.
                </p>
                <div class="table-wrapper">
                    <table id="mahasiswa-table">
                        <thead>
                            <tr>
                                <th style="width: 5%;">No</th>
                                <th>Nama Mahasiswa</th>
                                <th>NIM</th>
                                <th>Universitas</th>
                                <th>Periode Mulai</th>
                                <th>Periode Selesai</th>
                                <th>Durasi</th>
                                <th>Status Laporan</th>
                                <th style="width: 8%;">Nilai</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="perizinan-mhs-page" class="main-page-content">
            <div class="page-container">
                <h2>Konfirmasi Perizinan Mahasiswa Bimbingan</h2>
                <div class="table-wrapper">
                    <table id="perizinan-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Mahasiswa</th>
                                <th>Tanggal Izin</th>
                                <th>Jenis Izin</th>
                                <th>Keterangan</th>
                                <th>Bukti</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="manual-mhs-page" class="main-page-content">
            <div class="page-container">
                <h2>Konfirmasi Presensi Manual Mahasiswa Bimbingan</h2>
                <div class="table-wrapper">
                    <table id="manual-admin-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Mahasiswa</th>
                                <th>Tanggal</th>
                                <th>Keterangan</th>
                                <th>Bukti</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="detail-mahasiswa-page" class="main-page-content"></div>
    </div>

    <script src="assets/js/pembimbing.js"></script>
</body>
</html>