<?php
    session_start();
    if (!isset($_SESSION['id_user'])) {
        header("Location: index.php");
        exit();
    }
    $admin_email_display = $_SESSION['email'] ?? 'admin@bps.go.id';
    $admin_nama_display = $_SESSION['nama_lengkap'] ?? 'Administrator BPS';
    $admin_foto_display = $_SESSION['foto_profil'] ?? 'https://placehold.co/32x32/f0f0f0/cccccc?text=AD'; 

    $panduanFile = __DIR__ . '/uploads/panduan/panduan-pengguna.pdf';
    $panduanAda = file_exists($panduanFile);
    $panduanUkuranKb = $panduanAda ? round(filesize($panduanFile) / 1024) : 0;
    $panduanDiperbarui = $panduanAda ? date('d-m-Y H:i', filemtime($panduanFile)) : '-';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin SIPEMUDA</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css">
    <script type="text/javascript" src="https://cdn.jsdelivr.net/npm/toastify-js"></script>    
<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap');

    :root {
        --primary-color: #E684A0; /* Soft Rose Pink */
        --accent-color: #BE97C6; /* Soft Lavender */
        --primary-grad: linear-gradient(135deg, #E684A0 0%, #BE97C6 100%);
        --primary-bg: rgba(230, 132, 160, 0.1);
        --background-color: #FDFBFE;
        --card-bg: #FFFFFF;
        --white-color: #FFFFFF;
        --text-primary: #1F2937;
        --text-secondary: #6B7280;
        --border-color: #F3F4F6;
        --shadow-color: rgba(230, 132, 160, 0.1);
        --backdrop-blur: blur(10px);
        --success-color: #4CAF50;
        --danger-color: #EF4444;
        --warning-color: #FBBF24;
        --pending-color: #2DD4BF;
        --success-bg: rgba(76, 175, 80, 0.1);
        --danger-bg: rgba(239, 68, 68, 0.1);
        --warning-bg: rgba(251, 191, 36, 0.1);
        --pending-bg: rgba(45, 212, 191, 0.1);
        --border-radius-md: 12px;
        --border-radius-lg: 16px;
        --transition-main: all 0.25s ease-in-out;
    }

    /* --- DEFINISI WARNA DARK MODE --- */
    body.dark-mode {
        --background-color: #121212;
        --card-bg: #1E1E1E;
        --text-primary: #EAEAEA;
        --text-secondary: #A0A0A0;
        --border-color: #2D2D2D;
        --shadow-color: rgba(230, 132, 160, 0.05);
    }
    body.dark-mode .sidebar,
    body.dark-mode .header {
        background-color: rgba(30, 30, 30, 0.7);
    }
    body.dark-mode .form-group input, 
    body.dark-mode .form-group select, 
    body.dark-mode .form-group textarea,
    body.dark-mode input[type="number"], 
    body.dark-mode input[type="text"], 
    body.dark-mode input[type="date"],
    body.dark-mode .profile-biodata-grid p,
    body.dark-mode .panduan-info-box {
        background-color: #252525;
        color: var(--text-primary);
        border-color: #3f3f3f;
    }
    body.dark-mode thead th,
    body.dark-mode .modal-footer {
        background-color: #1a1a1a;
    }

    /* --- STYLE UNTUK TOMBOL TOGGLE --- */
    .theme-switch-wrapper {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .theme-switch {
        display: inline-block;
        height: 24px;
        position: relative;
        width: 50px;
    }
    .theme-switch input { display:none; }
    .slider {
        background-color: #ccc; bottom: 0; cursor: pointer;
        left: 0; position: absolute; right: 0; top: 0;
        transition: .4s; border-radius: 34px;
    }
    .slider:before {
        background-color: #fff; bottom: 4px; content: "";
        height: 16px; left: 4px; position: absolute;
        transition: .4s; width: 16px; border-radius: 50%;
    }
    input:checked + .slider { background: var(--primary-grad); }
    input:checked + .slider:before { transform: translateX(26px); }

    /* --- EFEK AURORA --- */
    body::before, body::after {
        content: ''; position: fixed; left: 50%; top: 50%;
        width: 100vmin; height: 100vmin; border-radius: 50%;
        opacity: 0.15; z-index: -1; filter: blur(100px); will-change: transform;
    }
    body::before {
        background-color: var(--primary-color);
        animation: moveGradient1 15s infinite alternate ease-in-out;
    }
    body::after {
        background-color: var(--accent-color);
        animation: moveGradient2 20s infinite alternate ease-in-out;
    }
    @keyframes moveGradient1 {
        0% { transform: translate(-60%, -60%) rotate(0deg); }
        100% { transform: translate(-40%, -40%) rotate(180deg); }
    }
    @keyframes moveGradient2 {
        0% { transform: translate(60%, 60%) rotate(0deg); }
        100% { transform: translate(40%, 40%) rotate(-180deg); }
    }

    /* --- GLOBAL & TYPOGRAPHY --- */
    body {
        font-family: 'Inter', 'Poppins', sans-serif;
        margin: 0;
        background-color: var(--background-color);
        display: flex;
        color: var(--text-primary);
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
    }

    /* --- SIDEBAR --- */
    .sidebar {
        width: 260px;
        background-color: rgba(255, 255, 255, 0.7);
        backdrop-filter: var(--backdrop-blur);
        height: 100vh;
        padding: 20px 0;
        border-right: 1px solid var(--border-color);
        display: flex;
        flex-direction: column;
        flex-shrink: 0;
        transition: var(--transition-main);
        z-index: 10;
    }
    .sidebar-header {
        padding: 0 25px 25px;
        font-size: 28px;
        font-weight: 700;
        background: var(--primary-grad);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    .sidebar-menu { list-style: none; padding: 0 15px; margin: 0; flex-grow: 1; }
    .sidebar-menu-item {
        padding: 14px 20px; cursor: pointer; display: flex;
        align-items: center; gap: 15px; font-weight: 500;
        border-radius: var(--border-radius-md); margin-bottom: 5px;
        transition: var(--transition-main); color: var(--text-secondary);
    }
    .sidebar-menu-item:hover {
        background-color: var(--primary-bg);
        color: var(--primary-color);
    }
    .sidebar-menu-item.active {
        background: var(--primary-grad);
        color: var(--white-color);
        font-weight: 600;
        box-shadow: 0 6px 20px var(--shadow-color);
    }
    .sidebar-menu-item i { font-size: 18px; width: 20px; text-align: center; }

    /* --- MAIN CONTENT & HEADER --- */
    .main-content {
        flex-grow: 1; padding: 25px; display: flex;
        flex-direction: column; max-height: 100vh; overflow-y: auto;
    }
    .header {
        display: flex; justify-content: space-between; align-items: center;
        background-color: rgba(255, 255, 255, 0.75);
        backdrop-filter: var(--backdrop-blur);
        padding: 15px 25px; border-radius: var(--border-radius-lg);
        margin-bottom: 25px; border: 1px solid var(--border-color);
        position: sticky; top: 0; z-index: 5;
    }
    .header-title { font-size: 22px; font-weight: 600; margin: 0; }
    .user-info { display: flex; align-items: center; gap: 15px; }
    .user-info .profile-pic {
        width: 40px; height: 40px; border-radius: 50%;
        object-fit: cover; border: 2px solid var(--border-color);
        transition: var(--transition-main);
    }
    .user-info .profile-pic:hover {
        transform: scale(1.1);
        box-shadow: 0 0 0 3px var(--primary-color);
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(15px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .main-page-content { display: none; }
    .main-page-content.active { display: block; animation: fadeIn 0.4s ease-out forwards; }

    /* --- KONTEN & KARTU --- */
    .page-container {
        background-color: var(--card-bg);
        padding: 25px; border-radius: var(--border-radius-lg);
        box-shadow: 0 1px 2px rgba(0,0,0,0.02), 0 4px 12px rgba(0,0,0,0.03);
        border: 1px solid var(--border-color);
        transition: var(--transition-main); margin-bottom: 25px;
    }
    .page-container:hover {
        transform: translateY(-3px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.03), 0 8px 24px var(--shadow-color);
    }

    /* --- TOMBOL --- */
    .btn-primary, .btn-secondary {
        border: none; padding: 12px 24px; border-radius: var(--border-radius-md);
        cursor: pointer; font-size: 14px; font-weight: 600;
        display: inline-flex; align-items: center; justify-content: center;
        gap: 8px; transition: var(--transition-main);
        font-family: 'Inter', sans-serif; text-decoration: none;
    }
    .btn-primary {
        background: var(--primary-grad); color: var(--white-color);
        background-size: 200% auto;
    }
    .btn-primary:hover {
        background-position: right center;
        box-shadow: 0 6px 20px var(--shadow-color);
        transform: translateY(-2px);
    }
    .btn-secondary {
        background-color: var(--card-bg); color: var(--text-primary);
        border: 1px solid var(--border-color);
    }
    .btn-secondary:hover {
        border-color: var(--primary-color); color: var(--primary-color);
        transform: translateY(-2px);
    }

    .panduan-info-box {
        background: #F9FAFB;
        border: 1px solid var(--border-color);
        border-radius: var(--border-radius-md);
        padding: 16px 20px;
        margin-bottom: 20px;
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
    }

    /* --- FORM & TABEL --- */
    .form-group { margin-bottom: 15px; }
    .form-group label { display: block; margin-bottom: 5px; font-weight: 500; }
    input, select, textarea {
        font-family: 'Inter', 'Poppins', sans-serif;
        font-size: 14px; padding: 10px 14px;
        border: 1px solid var(--border-color);
        border-radius: var(--border-radius-md); box-sizing: border-box;
        transition: var(--transition-main); background-color: #F9FAFB;
        width: 100%; color: var(--text-primary);
    }
    input:focus, select:focus, textarea:focus {
        outline: none; border-color: var(--primary-color);
        box-shadow: 0 0 0 3px var(--primary-bg); background-color: var(--card-bg);
    }
    .table-wrapper {
        overflow-x: auto; border: 1px solid var(--border-color);
        border-radius: var(--border-radius-lg); background: var(--card-bg);
    }
    table { width: 100%; border-collapse: collapse; text-align: left; table-layout: fixed; word-wrap: break-word;}
    th, td { padding: 15px; border-bottom: 1px solid var(--border-color); font-size: 14px; vertical-align: middle; }
    thead th {
        font-weight: 600; background-color: #F9FAFB;
        color: var(--text-secondary); text-align: center;
    }
    tbody tr:hover { background-color: var(--primary-bg); }
    tbody tr:last-child td { border-bottom: none; }

    /* --- PENGATURAN LEBAR KOLOM TABEL --- */
    #persetujuan-table th:nth-child(1),
    #persetujuan-table th:nth-child(4),
    #persetujuan-table th:nth-child(5) {
        width: 15%;
    }

    #perizinan-table th:nth-child(1) { width: 5%; }
    #perizinan-table th:nth-child(3) { width: 12%; }
    #perizinan-table th:nth-child(6) { width: 12%; }
    #perizinan-table th:nth-child(7) { width: 15%; }

    #manual-admin-table th:nth-child(1) { width: 5%; }
    #manual-admin-table th:nth-child(3) { width: 12%; }
    #manual-admin-table th:nth-child(5) { width: 12%; }
    #manual-admin-table th:nth-child(6) { width: 15%; }

    /* --- STATUS & AKSI --- */
    .status {
        padding: 5px 12px; border-radius: 99px; font-weight: 500;
        font-size: 12px; text-transform: capitalize; display: inline-flex;
        align-items: center; gap: 6px;
    }
    .status::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background-color: currentColor; }
    .status.diterima, .status.dinilai, .status.disetujui { background-color: var(--success-bg); color: var(--success-color); }
    .status.ditolak { background-color: var(--danger-bg); color: var(--danger-color); }
    .status.pending, .status.belum-ada, .status.revisi, .status.menunggu, .status.diajukan { background-color: var(--warning-bg); color: var(--warning-color); }

    .action-button {
        display: inline-flex; align-items: center; justify-content: center;
        padding: 5px 10px; font-size: 12px; font-weight: 500; text-decoration: none;
        border-radius: var(--border-radius-md); transition: var(--transition-main);
        cursor: pointer; gap: 6px;
    }
    .action-button.primary {
        background-color: var(--primary-bg); color: var(--primary-color);
        border: 1px solid var(--primary-color);
    }
    .action-button.primary:hover {
        background: var(--primary-grad); color: var(--white-color);
        border-color: transparent; transform: translateY(-2px);
        box-shadow: 0 4px 12px var(--shadow-color);
    }
    thead th.sortable { cursor: pointer; position: relative; padding-right: 25px; }
    thead th.sortable::after {
        font-family: "Font Awesome 6 Free"; font-weight: 900; content: "\f0dc";
        position: absolute; right: 10px; top: 50%; transform: translateY(-50%);
        color: #cccccc; transition: color 0.2s;
    }
    thead th.sortable:hover::after { color: var(--primary-color); }
    thead th.sortable.asc::after { content: "\f0de"; color: var(--primary-color); }
    thead th.sortable.desc::after { content: "\f0dd"; color: var(--primary-color); }

    /* --- MODAL --- */
    .modal-container {
        display: none; position: fixed; z-index: 1000;
        left: 0; top: 0; width: 100%; height: 100%;
        background-color: rgba(23, 27, 32, 0.7);
        backdrop-filter: blur(4px); -webkit-backdrop-filter: blur(4px);
        align-items: center; justify-content: center; padding: 20px;
    }
    .modal-container.show { display: flex; animation: fadeIn 0.3s ease-out; }
    .modal-content {
        background-color: var(--card-bg);
        border-radius: var(--border-radius-lg); border: 1px solid var(--border-color);
        width: 90%; max-width: 800px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        max-height: 90vh; display: flex; flex-direction: column;
        animation: fadeIn 0.3s ease-out;
    }
    .modal-header {
        display: flex; justify-content: space-between; align-items: center;
        padding: 20px 25px; border-bottom: 1px solid var(--border-color);
    }
    .modal-header h2 { margin: 0; font-size: 20px; }
    .close-btn { color: #aaa; font-size: 28px; font-weight: bold; cursor: pointer; }
    .modal-body { padding: 25px; overflow-y: auto; }
    .modal-footer {
        padding: 20px 25px; border-top: 1px solid var(--border-color);
        display: flex; justify-content: flex-end; gap: 10px;
        background-color: #F9FAFB;
        border-radius: 0 0 var(--border-radius-lg) var(--border-radius-lg);
    }
    .profile-container { display: grid; grid-template-columns: auto 1fr; gap: 30px; align-items: center; }
    .profile-biodata-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px 25px; }
    .profile-biodata-grid p {
        margin: 5px 0; font-size: 14px; background: #f7f7f9;
        padding: 8px 12px; border-radius: 8px; border: 1px solid var(--border-color);
    }
    .profile-biodata-grid p strong {
        color: var(--text-secondary); font-weight: 500; display: block;
        margin-bottom: 2px; font-size: 12px;
    }
    .no-records { text-align: center; padding: 50px; color: var(--text-secondary); }
    .no-records i { font-size: 48px; margin-bottom: 15px; color: #ccc; }    
</style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header">SIPEMUDA</div>
        <ul class="sidebar-menu">
            <li class="sidebar-menu-item" data-page="persetujuan-mhs">
                <i class="fa-solid fa-user-check"></i> Persetujuan Pendaftaran
            </li>
            <li class="sidebar-menu-item" data-page="daftar-mhs">
                <i class="fa-solid fa-users"></i> Daftar Mahasiswa
            </li>
            <li class="sidebar-menu-item" data-page="perizinan-mhs">
                <i class="fa-solid fa-user-shield"></i> Konfirmasi Perizinan
            </li>
            <li class="sidebar-menu-item" data-page="manual-mhs">
                <i class="fa-solid fa-user-shield"></i> Konfirmasi Presensi Manual
            </li>
            <li class="sidebar-menu-item" data-page="panduan-pdf">
                <i class="fa-solid fa-file-pdf"></i> Panduan Pengguna
            </li>
            <li class="sidebar-menu-item" id="logout-btn-admin">
                <i class="fa-solid fa-right-from-bracket"></i> Logout
            </li>
        </ul>
    </div>
    <div class="main-content">
        <header class="header">
            <h1 class="header-title" id="page-title">Persetujuan Pendaftaran</h1>
            <div class="user-info">
                <div class="theme-switch-wrapper">
                    <i class="fas fa-sun"></i>
                    <label class="theme-switch" for="theme-checkbox">
                        <input type="checkbox" id="theme-checkbox" />
                        <div class="slider"></div>
                    </label>
                    <i class="fas fa-moon"></i>
                </div>
                <span><?php echo htmlspecialchars($admin_nama_display); ?></span>
                <img src="<?php echo htmlspecialchars($admin_foto_display); ?>" alt="Foto Admin" class="profile-pic">
            </div>
        </header>
        <div id="persetujuan-mhs-page" class="main-page-content active">
            <div class="page-container">
                <h2>Persetujuan Pendaftaran Mahasiswa</h2>
                <p style="color: var(--font-color-light); margin-top: -15px; margin-bottom: 20px;">
                    Berikut adalah daftar mahasiswa yang telah mendaftar dan menunggu persetujuan Anda.
                </p>
                <div class="table-wrapper">
                    <table id="persetujuan-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th class="sortable" data-sort="nama_lengkap">Nama Mahasiswa</th>
                                <th class="sortable" data-sort="universitas">Universitas</th>
                                <th class="sortable" data-sort="status_akun">Status</th>                               
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
        <div id="daftar-mhs-page" class="main-page-content">
            <div class="page-container">
                <h2>Daftar Mahasiswa Aktif</h2>
                <p style="color: var(--font-color-light); margin-top: -15px; margin-bottom: 20px;">
                    Berikut adalah daftar semua mahasiswa magang yang telah disetujui.
                </p>
                <div class="table-wrapper">
                    <table id="mahasiswa-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th class="sortable" data-sort="nama_lengkap">Nama Mahasiswa</th>
                                <th class="sortable" data-sort="nim">NIM</th>
                                <th class="sortable" data-sort="universitas">Universitas</th>
                                <th class="sortable" data-sort="periode_mulai">Periode Mulai</th>
                                <th class="sortable" data-sort="periode_selesai">Periode Selesai</th>
                                <th>Durasi</th>
                                <th>Status Laporan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
        <div id="perizinan-mhs-page" class="main-page-content">
            <div class="page-container">
                <h2>Konfirmasi Perizinan Mahasiswa</h2>
                <div class="table-wrapper">
                    <table id="perizinan-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th class="sortable" data-sort="nama_lengkap">Nama Mahasiswa</th>
                                <th class="sortable" data-sort="tanggal_izin">Tanggal Izin</th>
                                <th class="sortable" data-sort="jenis_izin">Jenis Izin</th>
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
                <h2>Konfirmasi Presensi Manual</h2>
                <div class="table-wrapper">
                    <table id="manual-admin-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th class="sortable" data-sort="nama_lengkap">Nama Mahasiswa</th>
                                <th class="sortable" data-sort="tanggal">Tanggal</th>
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
        <div id="panduan-pdf-page" class="main-page-content">
            <div class="page-container">
                <h2>Panduan Pengguna (PDF)</h2>
                <p style="color: var(--text-secondary); margin-top: -10px; margin-bottom: 20px;">
                    Unggah file panduan pengguna berformat PDF agar dapat diunduh langsung dari halaman login utama. Mengunggah file baru akan menggantikan file panduan sebelumnya.
                </p>

                <div class="panduan-info-box" id="panduan-status-box">
                    <div>
                        <strong>Status File Saat Ini:</strong>
                        <span id="panduan-status-text">
                            <?php if ($panduanAda): ?>
                                Tersedia (<?php echo htmlspecialchars($panduanUkuranKb); ?> KB, diperbarui <?php echo htmlspecialchars($panduanDiperbarui); ?>)
                            <?php else: ?>
                                Belum ada file panduan yang diunggah.
                            <?php endif; ?>
                        </span>
                    </div>
                    <a href="download_panduan.php" id="panduan-preview-link" class="btn-secondary" style="<?php echo $panduanAda ? '' : 'display:none;'; ?>">
                        <i class="fa-solid fa-download"></i> Unduh / Cek PDF
                    </a>
                </div>

                <form id="upload-panduan-form" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="panduan-pdf-input">Pilih File PDF (Maksimal 10 MB)</label>
                        <input type="file" id="panduan-pdf-input" name="panduan_pdf" accept="application/pdf,.pdf" required>
                    </div>
                    <button type="submit" class="btn-primary" id="upload-panduan-btn">
                        <i class="fa-solid fa-upload"></i> Upload Panduan PDF
                    </button>
                </form>
            </div>
        </div>
        <div id="detail-mahasiswa-page" class="main-page-content"></div>
    </div>
    <div id="modal-container" class="modal-container"></div>
<script>
function sanitizeHTML(text) {
    const temp = document.createElement('div');
    temp.textContent = text;
    return temp.innerHTML;
}
document.addEventListener('DOMContentLoaded', function() {
        const themeToggle = document.getElementById('theme-checkbox');
        const currentTheme = localStorage.getItem('theme');

    function applyTheme(theme) {
        if (theme === 'dark') {
            document.body.classList.add('dark-mode');
            themeToggle.checked = true;
        } else {
            document.body.classList.remove('dark-mode');
            themeToggle.checked = false;
        }
    }

    if (currentTheme) {
        applyTheme(currentTheme);
    }

    themeToggle.addEventListener('change', function() {
        if (this.checked) {
            localStorage.setItem('theme', 'dark');
            applyTheme('dark');
        } else {
            localStorage.setItem('theme', 'light');
            applyTheme('light');
        }
    });            
    const BASE_PATH = window.location.pathname.startsWith('/magang3515') ? '/magang3515/' : '/'; 
    function showToast(message, type = 'success') {
        const colors = {
            success: 'linear-gradient(135deg, #76E2B3, #10B981)',
            error: 'linear-gradient(to right, #ff5f6d, #EF4444)',
            info: 'linear-gradient(to right, #0072ff, #00c6ff)'
        };
        Toastify({
            text: message,
            duration: 3000,
            close: true,
            gravity: "top",
            position: "right",
            stopOnFocus: true, 
            style: {
                background: colors[type] || colors.info,
                borderRadius: "8px",
            },
        }).showToast();
    }    
    const mainPages = document.querySelectorAll('.main-page-content');
    const pageTitle = document.getElementById('page-title');
    const sidebarItems = document.querySelectorAll('.sidebar-menu-item');
    let mahasiswaData = [];
    let pendaftarData = [];
    let perizinanData = [];
    let manualData = [];    
    const mahasiswaTableBody = document.querySelector('#mahasiswa-table tbody');
    const detailMahasiswaView = document.getElementById('detail-mahasiswa-page');
    const pages = {
        'persetujuan-mhs': { title: 'Persetujuan Pendaftaran', init: loadPersetujuanData },
        'daftar-mhs': { title: 'Daftar Mahasiswa', init: loadMahasiswaData },
        'perizinan-mhs': { title: 'Konfirmasi Perizinan', init: loadPerizinanData },
        'manual-mhs': { title: 'Konfirmasi Presensi Manual', init: loadPresensiManualAdmin },
        'panduan-pdf': { title: 'Panduan Pengguna', init: null },
        'detail-mahasiswa': { title: 'Detail Mahasiswa', init: null }
    };
    
    function navigateToPage(pageName) {
        mainPages.forEach(p => p.classList.remove('active'));
        const pageElement = document.getElementById(pageName + '-page');
        if (pageElement) pageElement.classList.add('active');

        sidebarItems.forEach(item => item.classList.remove('active'));
        const menuItem = document.querySelector(`[data-page="${pageName}"]`);
        if (menuItem) menuItem.classList.add('active');
        
        const titleText = pages[pageName]?.title || 'Dashboard';
        if (pageName !== 'detail-mahasiswa') {
            pageTitle.textContent = titleText;
        }

        if (pages[pageName]?.init) {
            pages[pageName].init();
        }
    }
    
    function addSortFunctionality(tableId, dataArray, renderFunction) {
        const tableHeader = document.querySelector(`#${tableId} thead`);
        if (!tableHeader) return;

        let sortConfig = { key: null, direction: 'asc' };

        const newTableHeader = tableHeader.cloneNode(true);
        tableHeader.parentNode.replaceChild(newTableHeader, tableHeader);

        newTableHeader.addEventListener('click', e => {
            const th = e.target.closest('th.sortable');
            if (!th) return;

            const sortKey = th.dataset.sort;
            let direction = 'asc';

            if (sortConfig.key === sortKey && sortConfig.direction === 'asc') {
                direction = 'desc';
            }

            sortConfig = { key: sortKey, direction: direction };

            newTableHeader.querySelectorAll('th.sortable').forEach(header => {
                header.classList.remove('asc', 'desc');
            });
            th.classList.add(direction);

            dataArray.sort((a, b) => {
                let valA = a[sortKey];
                let valB = b[sortKey];
                
                if (valA === null || valA === undefined) valA = '';
                if (valB === null || valB === undefined) valB = '';

                const isDateA = !isNaN(new Date(valA));
                const isDateB = !isNaN(new Date(valB));
                if (isDateA && isDateB) {
                    valA = new Date(valA);
                    valB = new Date(valB);
                } else {
                    valA = valA.toString().toLowerCase();
                    valB = valB.toString().toLowerCase();
                }

                if (valA < valB) return direction === 'asc' ? -1 : 1;
                if (valA > valB) return direction === 'asc' ? 1 : -1;
                return 0;
            });
            
            renderFunction(dataArray);
        });
    }    

    function loadPersetujuanData() {
        const tableBody = document.querySelector('#persetujuan-table tbody');
        tableBody.innerHTML = `<tr><td colspan="5" style="text-align:center;">Memuat data pendaftar...</td></tr>`;
        fetch(`${BASE_PATH}api/get_pendaftar_mahasiswa.php`)
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    pendaftarData = data.data; 
                    renderPersetujuanTable(pendaftarData);
                    addSortFunctionality('persetujuan-table', pendaftarData, renderPersetujuanTable);
                } else {
                    tableBody.innerHTML = `<tr><td colspan="5" class="no-records"><p>${data.message}</p></td></tr>`;
                }
            })
            .catch(err => {
                console.error("Error fetching pendaftar:", err);
                tableBody.innerHTML = `<tr><td colspan="5" class="no-records"><p>Gagal memuat data.</p></td></tr>`;
            });
    }

    function renderPersetujuanTable(data) {
        const tableBody = document.querySelector('#persetujuan-table tbody');
        tableBody.innerHTML = '';
        if (!data || data.length === 0) {
            tableBody.innerHTML = `<tr><td colspan="5" class="no-records"><i class="fa-solid fa-inbox"></i><p>Tidak ada pendaftar baru.</p></td></tr>`;
            return;
        }
        data.forEach((mhs, index) => {
            const row = tableBody.insertRow();
            const statusClass = (mhs.status_akun || 'diajukan').replace(/\s/g, '-').toLowerCase();
            row.innerHTML = `
                <td style="text-align:center;">${index + 1}</td>
                <td>${sanitizeHTML(mhs.nama_lengkap) || 'Belum diisi'}</td>
                <td>${sanitizeHTML(mhs.universitas) || 'Belum diisi'}</td>
                <td style="text-align:center;"><span class="status ${statusClass}">${sanitizeHTML(mhs.status_akun) || 'Diajukan'}</span></td>
                <td style="text-align:center;">
                    <button class="btn-primary" style="padding: 5px 10px; font-size: 12px;" onclick="showPersetujuanDetailModal(${mhs.id_user})">
                        <i class="fa-solid fa-search"></i> Lihat Detail & Proses
                    </button>
                </td>
            `;
        });
    }

    window.showPersetujuanDetailModal = function(id_user) {
        const mhs = pendaftarData.find(p => p.id_user == id_user);
        if (!mhs) return;
        const modalContainer = document.getElementById('modal-container');
        const fotoProfil = mhs.foto_profil ? `${BASE_PATH}${mhs.foto_profil}` : 'https://placehold.co/150x150/f0f0f0/cccccc?text=NO+IMAGE';

        const dokumenPendukungHTML = mhs.dokumenPendukung?.length > 0
            ? mhs.dokumenPendukung.map((doc, i) => `
                <tr>
                    <td style="text-align:center;">${i + 1}</td>
                    <td>${doc.nama_dokumen || '-'}</td>
                    <td>${doc.deskripsi || '-'}</td>
                    <td style="text-align:center;">
                        <a href="${BASE_PATH}${doc.file_path}" target="_blank" class="action-button primary">
                            <i class="fa-solid fa-file-lines"></i> Lihat File
                        </a>
                    </td>
                </tr>`).join('')
            : `<tr><td colspan="4" class="no-records"><p>Belum ada dokumen pendukung.</p></td></tr>`;
        modalContainer.innerHTML = `
            <div class="modal-content">
                <div class="modal-header">
                    <h2>Detail Calon Mahasiswa Magang</h2>
                    <span class="close-btn" onclick="closeModal()">&times;</span>
                </div>
                <div class="modal-body">
                    <div class="page-container" style="margin-bottom: 15px; padding: 15px;">
                        <h4>Biodata</h4>
                        <div class="profile-container">
                            <div>
                                <img src="${fotoProfil}" alt="Foto Profil" style="width: 100px; height: 100px; border-radius: 50%; object-fit: cover; border: 3px solid var(--primary-color);">
                            </div>
                            <div class="profile-biodata-grid">
                                <p><strong>Nama:</strong> ${mhs.nama_lengkap || '-'}</p>
                                <p><strong>NIM:</strong> ${mhs.nim || '-'}</p>
                                <p><strong>Universitas:</strong> ${mhs.universitas || '-'}</p>
                                <p><strong>Semester:</strong> ${mhs.semester || '-'}</p>
                            </div>
                        </div>
                    </div>
                    <div class="page-container" style="margin-bottom: 15px; padding: 15px;">
                        <h4>Dokumen Pendukung</h4>
                        <div class="table-wrapper">
                            <table style="min-width:500px;">
                                <thead><tr><th style="width:5%;">No</th><th style="width:30%;">Nama Dokumen</th><th>Deskripsi</th><th style="width:15%;">File</th></tr></thead>
                                <tbody>${dokumenPendukungHTML}</tbody>
                            </table>
                        </div>
                    </div>
                    <div class="page-container" style="margin-bottom: 0; padding: 15px;">
                        <h4>Periode Magang (Dapat Diubah)</h4>
                        <div class="profile-biodata-grid">
                           <div class="form-group">
                                <label for="periode_mulai_input">Periode Mulai</label>
                                <input type="date" id="periode_mulai_input" value="${mhs.periode_mulai || ''}">
                           </div>
                           <div class="form-group">
                                <label for="periode_selesai_input">Periode Selesai</label>
                                <input type="date" id="periode_selesai_input" value="${mhs.periode_selesai || ''}">
                           </div>
                        </div>
                        <div class="form-group">
                            <label for="feedback_admin_input">Feedback / Catatan untuk Mahasiswa (Opsional)</label>
                            <textarea id="feedback_admin_input" placeholder="Contoh: Dokumen CV belum lengkap, silakan upload ulang.">${mhs.feedback_admin || ''}</textarea>
                        </div>                      
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn-secondary" style="background-color: var(--danger-bg); color: var(--danger-color); border-color: var(--danger-color);" onclick="processApproval(${mhs.id_user}, 'Ditolak')">
                        <i class="fa-solid fa-times"></i> Tolak Pendaftaran
                    </button>
                    <button class="btn-primary" onclick="processApproval(${mhs.id_user}, 'Diterima')">
                        <i class="fa-solid fa-check"></i> Setujui Pendaftaran
                    </button>
                </div>
            </div>
        `;
        modalContainer.classList.add('show');
    }
    
    window.closeModal = function() {
        const modalContainer = document.getElementById('modal-container');
        modalContainer.classList.remove('show');
        modalContainer.innerHTML = '';
    }
    
    window.processApproval = function(id_user, status) {
        const periodeMulai = document.getElementById('periode_mulai_input').value;
        const periodeSelesai = document.getElementById('periode_selesai_input').value;
        const feedbackAdmin = document.getElementById('feedback_admin_input').value;
        if (status === 'Diterima' && (!periodeMulai || !periodeSelesai)) {
            showToast('Jika pendaftaran disetujui, periode mulai dan selesai magang wajib diisi.', 'error');
            return;
        }
        updateStatusAkun(id_user, status, periodeMulai, periodeSelesai, feedbackAdmin);
    }
    
    window.updateStatusAkun = function(id_user, status, periodeMulai = null, periodeSelesai = null, feedbackAdmin = '') {
        const actionText = status === 'Diterima' ? 'menyetujui' : 'menolak';
        if (!confirm(`Apakah Anda yakin ingin ${actionText} pendaftaran ini?`)) return;
        let bodyPayload = { 
            id_user: id_user, 
            status_akun: status,
            feedback_admin: feedbackAdmin
        };
        if (periodeMulai && periodeSelesai) {
            bodyPayload.periode_mulai = periodeMulai;
            bodyPayload.periode_selesai = periodeSelesai;
        }
        fetch(`${BASE_PATH}api/update_status_akun.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(bodyPayload)
        })
        .then(res => res.json())
        .then(data => {
            showToast(data.message, data.success ? 'success' : 'error');
            if (data.success) {
                closeModal();
                loadPersetujuanData(); 
            }
        })
        .catch(err => {
            console.error('Error updating status akun:', err);
            showToast('Terjadi kesalahan pada sistem.', 'error');
        });
    }

    function loadMahasiswaData() {
        if (!mahasiswaTableBody) return;
        mahasiswaTableBody.innerHTML = `<tr><td colspan="9" style="text-align:center;">Memuat data...</td></tr>`;
        return fetch(`${BASE_PATH}api/get_mahasiswa.php`) 
            .then(res => res.ok ? res.json() : Promise.reject(res))
            .then(data => {
                if (data.success) {
                    mahasiswaData = data.data;
                    renderMahasiswaTable(mahasiswaData);
                    addSortFunctionality('mahasiswa-table', mahasiswaData, renderMahasiswaTable); 
                } else {
                    mahasiswaTableBody.innerHTML = `<tr><td colspan="9" class="no-records"><p>${data.message}</p></td></tr>`;
                }
            })
            .catch(err => {
                console.error("Fetch Error:", err);
                mahasiswaTableBody.innerHTML = `<tr><td colspan="9" class="no-records"><p>Gagal memuat data.</p></td></tr>`;
            });
    }
    
    function renderMahasiswaTable(data) {
        if (!mahasiswaTableBody) return;
        mahasiswaTableBody.innerHTML = '';
        if (!data || data.length === 0) {
            mahasiswaTableBody.innerHTML = `<tr><td colspan="9" class="no-records"><i class="fa-solid fa-users"></i><p>Belum ada data mahasiswa yang disetujui.</p></td></tr>`;
            return;
        }
        data.forEach((mhs, index) => {
            const latestReport = mhs.laporanMagang?.[0] || { status: 'belum ada' };
            const statusClass = (latestReport.status || 'belum-ada').replace(/\s/g, '-').toLowerCase();
            const formatDate = (dateString) => {
                if (!dateString) return '-';
                const [year, month, day] = dateString.split('-');
                return `${day}-${month}-${year}`;
            };
            let durasiText = '-';
            if (mhs.periode_mulai && mhs.periode_selesai) {
                let start = new Date(mhs.periode_mulai);
                const end = new Date(mhs.periode_selesai);
                let hariKerja = 0;
                while (start <= end) {
                    const dayOfWeek = start.getDay();
                    if (dayOfWeek !== 0 && dayOfWeek !== 6) {
                        hariKerja++;
                    }
                    start.setDate(start.getDate() + 1);
                }
                durasiText = `${hariKerja} hari kerja`;
            }
            const row = mahasiswaTableBody.insertRow();
            row.dataset.id = mhs.id_user; 
            row.innerHTML = `
                <td style="text-align:center;">${index + 1}</td>
                <td>${sanitizeHTML(mhs.nama_lengkap) || '-'}</td>
                <td style="text-align:center;">${mhs.nim || '-'}</td>
                <td>${sanitizeHTML(mhs.universitas) || '-'}</td>
                <td style="text-align:center;">${formatDate(mhs.periode_mulai)}</td>
                <td style="text-align:center;">${formatDate(mhs.periode_selesai)}</td>
                <td style="text-align:center;">${durasiText}</td>
                <td style="text-align:center;"><span class="status ${statusClass}">${latestReport.status}</span></td>
                <td style="text-align:center;" class="action-icons">
                    <i class="fa-solid fa-magnifying-glass" title="Lihat Detail & Nilai"></i>
                </td>
            `;
        });
    }
    function loadPresensiManualAdmin() {
        const tableBody = document.querySelector('#manual-admin-table tbody');
        tableBody.innerHTML = `<tr><td colspan="6" style="text-align:center;">Memuat data...</td></tr>`;
        fetch(`${BASE_PATH}api/get_all_presensi_manual.php`)
            .then(res => res.json())
            .then(data => {
                if (data.success && data.data.length > 0) {
                    manualData = data.data;
                    renderPresensiManualAdmin(manualData);
                    addSortFunctionality('manual-admin-table', manualData, renderPresensiManualAdmin); 
                } else {
                    tableBody.innerHTML = `<tr><td colspan="6" class="no-records"><p>Belum ada pengajuan presensi manual.</p></td></tr>`;
                }
            });
    }

    function renderPresensiManualAdmin(data) {
        const tableBody = document.querySelector('#manual-admin-table tbody');
        tableBody.innerHTML = '';
        if (!data || data.length === 0) {
            tableBody.innerHTML = `<tr><td colspan="6" class="no-records"><p>Belum ada pengajuan presensi manual.</p></td></tr>`;
            return;
        }
        data.forEach((item, index) => {
            const row = tableBody.insertRow();
            const statuses = ['Menunggu', 'Disetujui', 'Ditolak'];
            const statusOptions = statuses.map(s =>
                `<option value="${s}" ${s === item.status ? 'selected' : ''}>${s}</option>`
            ).join('');

            row.innerHTML = `
                <td style="text-align:center;">${index + 1}</td>
                <td>${sanitizeHTML(item.nama_lengkap)}</td>
                <td style="text-align:center;">${item.tanggal_formatted}</td>
                <td>${item.keterangan}</td>
                <td style="text-align:center;">
                    <a href="${BASE_PATH}api/${item.bukti_file}" target="_blank" class="action-button primary">
                        <i class="fa-solid fa-file-lines"></i> Lihat Bukti
                    </a>
                </td>
                <td style="text-align:center;">
                    <select class="status-select-manual" data-id="${item.id_manual}">${statusOptions}</select>
                </td>
            `;
        });
    }

    function updateStatusManual(id, status) {
        fetch(`${BASE_PATH}api/update_status_manual.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id_manual: id, status: status })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showToast(data.message, 'success');
                const itemIndex = manualData.findIndex(item => item.id_manual == id);
                if (itemIndex > -1) manualData[itemIndex].status = status;
            } else {
                showToast(data.message, 'error');
                loadPresensiManualAdmin();
            }
        });
    }
    
    document.getElementById('manual-mhs-page').addEventListener('change', function(e) {
        if (e.target.classList.contains('status-select-manual')) {
            const id = e.target.dataset.id;
            const status = e.target.value;
            if (confirm(`Ubah status pengajuan ini menjadi "${status}"?`)) {
                updateStatusManual(id, status);
            } else {
                const originalStatus = manualData.find(item => item.id_manual == id)?.status;
                if(originalStatus) e.target.value = originalStatus;
            }
        }
    });    
    
    function loadPerizinanData() {
        const tableBody = document.querySelector('#perizinan-table tbody');
        tableBody.innerHTML = `<tr><td colspan="7" style="text-align:center;">Memuat data perizinan...</td></tr>`;
        fetch(`${BASE_PATH}api/get_all_perizinan.php`)
            .then(res => res.ok ? res.json() : Promise.reject(res))
            .then(data => {
                if (data.success) {
                    perizinanData = data.data;
                    renderPerizinanTable(perizinanData);
                    addSortFunctionality('perizinan-table', perizinanData, renderPerizinanTable);
                } else {
                    tableBody.innerHTML = `<tr><td colspan="7" class="no-records"><p>${data.message}</p></td></tr>`;
                }
            })
            .catch(err => {
                console.error("Fetch Error:", err);
                tableBody.innerHTML = `<tr><td colspan="7" class="no-records"><p>Gagal memuat data perizinan.</p></td></tr>`;
            });
    }
    
    function renderPerizinanTable(data) {
        const tableBody = document.querySelector('#perizinan-table tbody');
        tableBody.innerHTML = '';
        if (!data || data.length === 0) {
            tableBody.innerHTML = `<tr><td colspan="7" class="no-records"><i class="fa-solid fa-inbox"></i><p>Tidak ada pengajuan izin.</p></td></tr>`;
            return;
        }
        data.forEach((izin, index) => {
            const row = tableBody.insertRow();
            row.dataset.izinId = izin.id_izin;
            const statuses = ['Diajukan', 'Disetujui', 'Ditolak'];
            const statusOptions = statuses.map(s =>
                `<option value="${s}" ${s === izin.status_izin ? 'selected' : ''}>${s}</option>`
            ).join('');

            const buktiLink = izin.bukti_file
                ? `<a href="${BASE_PATH}${izin.bukti_file}" target="_blank" class="action-button primary">
                    <i class="fa-solid fa-file-lines"></i> Lihat Bukti
                </a>`
                : '<span>Tidak ada</span>'; 

            row.innerHTML = `
                <td style="text-align:center;">${index + 1}</td>
                <td>${sanitizeHTML(izin.nama_lengkap) || '-'}</td>
                <td style="text-align:center;">${izin.tanggal_izin_formatted || '-'}</td>
                <td>${izin.jenis_izin || '-'}</td>
                <td>${izin.keterangan || '-'}</td>
                <td style="text-align:center;">${buktiLink}</td>
                <td style="text-align:center;">
                    <select class="status-select" data-id="${izin.id_izin}">
                        ${statusOptions}
                    </select>
                </td>
            `;
        });
    }

    function updateStatusIzin(id_izin, new_status) {
         fetch(`${BASE_PATH}api/update_status_izin.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id_izin: id_izin, status_izin: new_status })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showToast(data.message, 'success');
                 const itemIndex = perizinanData.findIndex(item => item.id_izin == id_izin);
                if (itemIndex > -1) perizinanData[itemIndex].status_izin = new_status;
            } else {
                showToast(data.message, 'error');
                loadPerizinanData();
            }
        });
    }

    document.getElementById('perizinan-mhs-page').addEventListener('change', function(e) {
        if (e.target.classList.contains('status-select')) {
            const id_izin = e.target.dataset.id;
            const new_status = e.target.value;

            if (confirm(`Anda yakin ingin mengubah status izin ini menjadi "${new_status}"?`)) {
                updateStatusIzin(id_izin, new_status);
            } else {
                const originalStatus = perizinanData.find(item => item.id_izin == id_izin)?.status_izin;
                if(originalStatus) e.target.value = originalStatus;
            }
        }
    });

    function showDetailMahasiswaView(id_user) {
        const mhs = mahasiswaData.find(m => m.id_user == id_user);
        if (!mhs) {
            console.error("Data mahasiswa dengan ID " + id_user + " tidak ditemukan.");
            alert("Gagal menampilkan detail, data tidak ditemukan.");
            return;
        }   
        navigateToPage('detail-mahasiswa');
        pageTitle.textContent = `Detail Mahasiswa - ${mhs.nama_lengkap}`;                 
        const kegiatanHarianHTML = mhs.kegiatanHarian?.length > 0
            ? mhs.kegiatanHarian.map((kegiatan, i) => `
                <tr>
                    <td style="text-align:center;">${i + 1}</td>
                    <td>${kegiatan.tanggal || '-'}</td>
                    <td>${kegiatan.nama_kegiatan || '-'}</td>
                    <td style="width:120px; text-align:center;"><input type="number" class="nilai-kegiatan-input" min="0" max="100" data-kegiatan-id="${kegiatan.id_kegiatan}" value="${kegiatan.nilai_kegiatan || ''}" placeholder="0-100" style="width:80px; text-align:center;"></td>
                </tr>`).join('')
            : `<tr><td colspan="4" class="no-records"><p>Belum ada kegiatan harian.</p></td></tr>`;
            
        let rataRataLaporan = 'N/A';
        if (mhs.laporanMagang && mhs.laporanMagang.length > 0) {
            const laporanDinilai = mhs.laporanMagang.filter(l => l.nilai !== null && l.nilai > 0);
            if (laporanDinilai.length > 0) {
                const totalNilai = laporanDinilai.reduce((sum, l) => sum + parseInt(l.nilai, 10), 0);
                rataRataLaporan = (totalNilai / laporanDinilai.length).toFixed(2);
            }
        }

        const laporanHTML = mhs.laporanMagang?.length > 0
        ? [...mhs.laporanMagang] 
            .sort((a, b) => new Date(b.tanggal_upload) - new Date(a.tanggal_upload))
            .map(laporan => {
                const statuses = ['pending', 'revisi', 'diterima', 'ditolak'];
                const statusOptions = statuses.map(s =>
                    `<option value="${s}" ${s === laporan.status ? 'selected' : ''}>${s.charAt(0).toUpperCase() + s.slice(1)}</option>`
                ).join('');
                return `<tr>
                    <td style="text-align:center;">
                        <a href="${BASE_PATH}${laporan.file_path}" target="_blank" class="action-button primary">
                            <i class="fa-solid fa-file-lines"></i>
                            <span>${laporan.nama_file ? 'Lihat File' : 'Lihat Laporan'}</span>
                        </a>
                    </td>
                    <td>${laporan.tanggal_upload || '-'}</td>
                    <td style="width:150px;">
                        <select class="status-laporan-select" data-laporan-id="${laporan.id_laporan}" style="width:100%;">
                            ${statusOptions}
                        </select>
                    </td>
                    <td style="width:120px;"><input type="number" class="nilai-laporan-input" min="0" max="100" data-laporan-id="${laporan.id_laporan}" value="${laporan.nilai || ''}" placeholder="0-100" style="width:80px; text-align:center;"></td>
                    <td><input type="text" class="deskripsi-laporan-input" data-laporan-id="${laporan.id_laporan}" value="${laporan.deskripsi_admin || ''}" placeholder="Catatan/revisi..." style="width:100%;"></td>
                </tr>`;
            }).join('')
        : `<tr><td colspan="5" class="no-records"><p>Belum ada laporan magang.</p></td></tr>`;

        const dokumenPendukungHTML = mhs.dokumenPendukung?.length > 0
            ? mhs.dokumenPendukung.map((doc, i) => `
                <tr>
                    <td style="text-align:center;">${i + 1}</td>
                    <td>${doc.nama_dokumen || '-'}</td>
                    <td>${doc.deskripsi || '-'}</td>
                    <td style="text-align:center;">
                        <a href="${BASE_PATH}${doc.file_path}" target="_blank" class="action-button primary">
                            <i class="fa-solid fa-file-lines"></i> Lihat File
                        </a>
                    </td>
                </tr>`).join('')
            : `<tr><td colspan="4" class="no-records"><p>Belum ada dokumen pendukung.</p></td></tr>`;
        const formatDate = (dateString) => {
            if (!dateString) return '-';
            const [year, month, day] = dateString.split('-');
            return `${day}-${month}-${year}`;
        };
        const fotoProfil = mhs.foto_profil ? `${BASE_PATH}${mhs.foto_profil}` : 'https://placehold.co/150x150/f0f0f0/cccccc?text=NO+IMAGE';    
        detailMahasiswaView.innerHTML = `
            <button class="btn-secondary" id="back-to-list-btn" style="margin-bottom:20px;"><i class="fa-solid fa-arrow-left"></i> Kembali ke Daftar</button>
            <div class="page-container">
                <h3>Profil Mahasiswa</h3>
                <div class="profile-container">
                    <div>
                        <img src="${fotoProfil}" alt="Foto Profil" style="width: 120px; height: 120px; border-radius: 50%; object-fit: cover; border: 3px solid var(--primary-color);">
                    </div>                           
                    <div><div class="profile-biodata-grid">
                        <p><strong>Nama:</strong> ${mhs.nama_lengkap || '-'}</p>
                        <p><strong>NIM:</strong> ${mhs.nim || '-'}</p>
                        <p><strong>Universitas:</strong> ${mhs.universitas || '-'}</p>
                        <p><strong>Semester:</strong> ${mhs.semester || '-'}</p>
                        <p><strong>Periode Mulai:</strong> ${formatDate(mhs.periode_mulai)}</p>
                        <p><strong>Periode Selesai:</strong> ${formatDate(mhs.periode_selesai)}</p>
                    </div></div>
                </div>
            </div>
            <div class="page-container">
                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <h3>Penilaian Tugas Harian</h3>
                    <strong>Rata-rata: <span id="rata-rata-display" style="font-size:1.2em;">${mhs.nilai_tugas || 'N/A'}</span></strong>
                </div>
                <div class="table-wrapper"><table style="min-width:600px; table-layout: fixed;"><thead><tr><th style="width: 5%;">No</th><th style="width: 20%;">Tanggal</th><th>Nama Kegiatan</th><th style="width: 15%;">Nilai</th></tr></thead><tbody>${kegiatanHarianHTML}</tbody></table></div>
                <div style="text-align:right; margin-top:20px;"><button class="btn-primary" id="simpan-semua-nilai-btn" data-userid="${mhs.id_user}"><i class="fa-solid fa-save"></i> Simpan Nilai Tugas</button></div>
            </div>
            <div class="page-container">
                <h3>Penilaian Laporan Magang</h3>
                <strong>Rata-rata: <span id="rata-rata-laporan-display" style="font-size:1.2em;">${rataRataLaporan}</span></strong>
                <div class="table-wrapper"><table style="min-width:600px; table-layout: fixed;"><thead><tr><th style="width: 25%;">File</th><th style="width: 15%;">Tanggal Kirim</th><th style="width: 15%;">Status</th><th style="width: 15%;">Nilai</th><th>Deskripsi/Catatan</th></tr></thead><tbody>${laporanHTML}</tbody></table></div>
                <div style="text-align:right; margin-top:20px;"><button class="btn-primary" id="simpan-nilai-laporan-btn" data-userid="${mhs.id_user}"><i class="fa-solid fa-save"></i> Simpan Nilai Laporan</button></div>
            </div>
            <div class="page-container">
            <h3>Dokumen Pendukung</h3>
            <div class="table-wrapper">
                <table style="min-width:600px;">
                <thead><tr><th style="width:5%;">No</th><th style="width:30%;">Nama Dokumen</th><th>Deskripsi</th><th style="width:15%;">File</th></tr></thead>
                <tbody>${dokumenPendukungHTML}</tbody>
                </table>
            </div>
            </div>
        `;
        const validateNilaiInput = (e) => {
            let value = parseInt(e.target.value, 10);
            if (isNaN(value) || value < 0) {
                e.target.value = 0;
            } else if (value > 100) {
                e.target.value = 100;
            }
        };
        detailMahasiswaView.querySelectorAll('.nilai-kegiatan-input, .nilai-laporan-input').forEach(input => {
            input.addEventListener('change', validateNilaiInput);
        });         
        document.getElementById('back-to-list-btn').addEventListener('click', () => {
            navigateToPage('daftar-mhs');
        });
    }

    if(mahasiswaTableBody) {
        mahasiswaTableBody.addEventListener('click', (e) => {
            if (e.target.classList.contains('fa-magnifying-glass')) {
                showDetailMahasiswaView(e.target.closest('tr').dataset.id);
            }
        });
    }

    sidebarItems.forEach(item => {
        const pageName = item.dataset.page;
        if (pageName) {
            item.addEventListener('click', () => navigateToPage(pageName));
        }
    });

    detailMahasiswaView.addEventListener('click', function(e) {
        if (e.target.id === 'simpan-semua-nilai-btn') {
            const userId = e.target.dataset.userid;
            const scores = Array.from(detailMahasiswaView.querySelectorAll('.nilai-kegiatan-input'))
                .reduce((acc, input) => {
                    acc[input.dataset.kegiatanId] = input.value;
                    return acc;
                }, {});

            const formData = new FormData();
            formData.append('id_user', userId);
            Object.keys(scores).forEach(key => formData.append(`scores[${key}]`, scores[key]));

            fetch(`${BASE_PATH}api/update_nilai_kegiatan.php`, { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    showToast(data.message, data.success ? 'success' : 'error');
                    if (data.success) {
                        document.getElementById('rata-rata-display').textContent = data.rata_rata_baru ?? 'N/A';
                        mahasiswaData.find(m => m.id_user == userId).nilai_tugas = data.rata_rata_baru;
                    }
                });
        }
        if (e.target.id === 'simpan-nilai-laporan-btn') {
            const userId = e.target.dataset.userid;
            const semuaLaporanInputs = detailMahasiswaView.querySelectorAll('.nilai-laporan-input');
            if (semuaLaporanInputs.length === 0) {
                showToast("Tidak ada laporan yang bisa dinilai.", 'info');
                return;
            }        
            const semuaLaporanData = Array.from(semuaLaporanInputs).map(input => {
                const laporanId = input.dataset.laporanId;
                return {
                    id: laporanId,
                    nilai: input.value,
                    deskripsi: detailMahasiswaView.querySelector(`.deskripsi-laporan-input[data-laporan-id="${laporanId}"]`).value,
                    status: detailMahasiswaView.querySelector(`.status-laporan-select[data-laporan-id="${laporanId}"]`).value
                };
            });
            fetch(`${BASE_PATH}api/update_nilai_laporan.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ laporanData: semuaLaporanData })
            })
            .then(res => res.json())
            .then(data => {
                showToast(data.message, data.success ? 'success' : 'error');
                if(data.success) {
                   loadMahasiswaData().then(() => {
                        showDetailMahasiswaView(userId);
                   });
                }
            });
        }
    });

    const uploadPanduanForm = document.getElementById('upload-panduan-form');
    if (uploadPanduanForm) {
        uploadPanduanForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const fileInput = document.getElementById('panduan-pdf-input');
            const submitBtn = document.getElementById('upload-panduan-btn');

            if (!fileInput.files || fileInput.files.length === 0) {
                showToast('Pilih file PDF terlebih dahulu.', 'error');
                return;
            }

            const formData = new FormData();
            formData.append('panduan_pdf', fileInput.files[0]);

            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Mengunggah...';

            fetch(`${BASE_PATH}api/upload_panduan.php`, {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                showToast(data.message, data.success ? 'success' : 'error');
                if (data.success) {
                    const statusText = document.getElementById('panduan-status-text');
                    const previewLink = document.getElementById('panduan-preview-link');
                    if (statusText) {
                        statusText.textContent = `Tersedia (${data.size_kb || '-'} KB, diperbarui ${data.updated_at || 'baru saja'})`;
                    }
                    if (previewLink) {
                        previewLink.style.display = 'inline-flex';
                    }
                    fileInput.value = '';
                }
            })
            .catch(err => {
                console.error('Upload panduan error:', err);
                showToast('Gagal mengunggah file panduan.', 'error');
            })
            .finally(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fa-solid fa-upload"></i> Upload Panduan PDF';
            });
        });
    }
        
    document.getElementById('logout-btn-admin').addEventListener('click', () => {
        if (confirm("Yakin ingin logout?")) window.location.href = `${BASE_PATH}api/logout.php`;
    });
    navigateToPage('persetujuan-mhs');

});
</script>
</body>
</html>