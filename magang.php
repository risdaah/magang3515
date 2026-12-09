<?php
    include 'api/db_connect.php'; 
    session_start();

    if (!isset($_SESSION['id_user'])) {
        header("Location: index.php");
        exit();
    }
    $id_user = $_SESSION['id_user']; 
    $status_akun = $_SESSION['status_akun'] ?? 'Diajukan';
    $konfirmasi_mahasiswa = 'menunggu';
    $periode_diubah_admin = 0;

    $stmt = $conn->prepare("SELECT konfirmasi_mahasiswa, periode_diubah_admin FROM biodata_mahasiswa WHERE id_user = ?");
    if ($stmt) {
        $stmt->bind_param("i", $id_user);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $biodata = $result->fetch_assoc();
            $konfirmasi_mahasiswa = $biodata['konfirmasi_mahasiswa'];
            $periode_diubah_admin = $biodata['periode_diubah_admin'];
        }
        $stmt->close();
    }
    $conn->close();
    $show_full_menu = ($status_akun === 'Diterima' && $konfirmasi_mahasiswa === 'setuju');
    $needs_confirmation = ($status_akun === 'Diterima' && $periode_diubah_admin == 1 && $konfirmasi_mahasiswa === 'menunggu');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Magang SIPEMUDA</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/plugins/monthSelect/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/magang.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header">SIPEMUDA</div>
        <ul class="sidebar-menu">
            <?php if ($show_full_menu): ?>
                <li class="sidebar-menu-item active" data-page="beranda"><i class="fa-solid fa-house"></i> Beranda</li>
                <li class="sidebar-menu-item" data-page="presensi"><i class="fa-solid fa-map-marker-alt"></i> Presensi</li>
                <li class="sidebar-menu-item has-submenu">
                    <i class="fa-solid fa-book"></i> Catatan Kegiatan <i class="fa-solid fa-chevron-down"></i>
                </li>
                <ul class="sidebar-submenu">
                    <li class="sidebar-menu-item" data-page="kegiatan-harian">Kegiatan Harian</li>
                    <li class="sidebar-menu-item" data-page="kegiatan-bulanan">Kegiatan Bulanan</li>
                </ul>
                <li class="sidebar-menu-item" data-page="laporan-magang"><i class="fa-solid fa-file-alt"></i> Laporan Magang</li>
                <li class="sidebar-menu-item" data-page="penilaian"><i class="fa-solid fa-star"></i> Penilaian</li>
            <?php endif; ?>
            <li class="sidebar-menu-item <?php echo !$show_full_menu ? 'active' : ''; ?>" data-page="profil"><i class="fa-solid fa-user"></i> Profil</li>
            <li class="sidebar-menu-item" id="logout-btn-user"><i class="fa-solid fa-right-from-bracket"></i> Logout</li>    
        </ul>    
    </div>

    <div class="main-content">
        <header class="header">
            <h1 class="header-title" id="page-title">Presensi</h1>
            <div class="user-info" id="user-info-header">
                <div class="theme-switch-wrapper">
                    <i class="fas fa-sun"></i>
                    <label class="theme-switch" for="theme-checkbox">
                        <input type="checkbox" id="theme-checkbox" />
                        <div class="slider"></div>
                    </label>
                    <i class="fas fa-moon"></i>
                </div>
                <span id="user-name-header">Nama Mahasiswa</span>
                <img src="https://placehold.co/150" alt="Foto Profil" id="profile-icon-img" style="width:32px; height:32px; border-radius:50%; object-fit:cover; cursor:pointer;" title="Profil Saya">
            </div>
        </header>

        <?php if ($show_full_menu): ?>
            <div id="presensi-page" class="main-page-content"></div>
            <div id="kegiatan-harian-page" class="main-page-content"></div>
            <div id="kegiatan-bulanan-page" class="main-page-content"></div>
            <div id="laporan-magang-page" class="main-page-content"></div>
            <div id="beranda-page" class="main-page-content"></div>
            <div id="catatan-kegiatan-page" class="main-page-content"></div>
            <div id="penilaian-page" class="main-page-content"></div>
        <?php elseif ($konfirmasi_mahasiswa === 'tidak_setuju' || $status_akun === 'Ditolak'): ?>
            <div id="status-check-page" class="main-page-content active">
                <div class="page-container">
                    <div class="alert-box danger" style="border-color: var(--danger-color); background-color: var(--danger-bg); color: var(--danger-color);">
                        <h4>Pendaftaran Dibatalkan/Ditolak</h4>
                        <p>Terima kasih telah mendaftar di program magang kami. Untuk informasi lebih lanjut, Anda dapat memeriksa catatan dari admin di halaman profil.</p>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div id="status-check-page" class="main-page-content active">
                <div class="page-container">
                    <div class="alert-box" style="border-color: var(--pending-color); background-color: var(--pending-bg); color: var(--pending-color);">
                        <h4>Pendaftaran Sedang Ditinjau</h4>
                        <p>Terima kasih telah mendaftar. Pendaftaran Anda sedang dalam proses peninjauan oleh admin. Silakan cek halaman ini secara berkala dan lengkapi profil Anda.</p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div id="profil-page" class="main-page-content"></div>
    </div>

    <div id="tambah-kegiatan-modal" class="modal-overlay"></div>
    <div id="ubah-bulanan-modal" class="modal-overlay"></div>
    <div id="tambah-dokumen-modal" class="modal-overlay">
        <div class="modal-content">
            <div class="modal-header"><h3>Tambah Dokumen Pendukung</h3><button class="modal-close">×</button></div>
            <div class="modal-body">
                <div class="form-group"><label>Nama Dokumen</label><input type="text" id="dokumen-nama" placeholder="Contoh: Surat Pengantar Kampus"></div>
                <div class="form-group"><label>Deskripsi</label><textarea id="dokumen-deskripsi" placeholder="Deskripsi singkat mengenai dokumen"></textarea></div>
                <div class="form-group"><label>Upload File</label><input type="file" id="dokumen-file"></div>
            </div>
            <div class="modal-footer"><button class="btn-secondary modal-cancel">Batal</button><button class="btn-primary" id="simpan-dokumen-btn">Simpan</button></div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://npmcdn.com/flatpickr/dist/plugins/monthSelect/index.js"></script>
    <script>
        window.MAGANG_CONFIG = {
            isDiterimaDanSetuju: <?php echo json_encode($show_full_menu); ?>,
            butuhKonfirmasi: <?php echo json_encode($needs_confirmation); ?>
        };
    </script>
    <script src="assets/js/magang.js"></script>
</body>
</html>