<?php
    session_start();
    if (!isset($_SESSION['id_user'])) {
        header("Location: index.php");
        exit();
    }
    if (($_SESSION['role'] ?? '') !== 'admin') {
        header("Location: " . ($_SESSION['role'] === 'pembimbing' ? 'pembimbing.php' : 'magang.php'));
        exit();
    }
    $admin_email_display = $_SESSION['email'] ?? 'admin@bps.go.id';
    $admin_nama_display = $_SESSION['nama_lengkap'] ?? 'Super Admin BPS';
    $admin_foto_display = $_SESSION['foto_profil'] ?? 'https://placehold.co/32x32/f0f0f0/cccccc?text=SA'; 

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
    <title>Super Admin SIPEMUDA</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/admin.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
            <li class="sidebar-menu-item" data-page="kelola-pembimbing">
                <i class="fa-solid fa-user-tie"></i> Kelola Pembimbing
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

        <!-- 1. PERSETUJUAN PENDAFTARAN & ASSIGN PEMBIMBING -->
        <div id="persetujuan-mhs-page" class="main-page-content active">
            <div class="page-container">
                <h2>Persetujuan Pendaftaran Akun</h2>
                <p style="color: var(--text-secondary); margin-top: -10px; margin-bottom: 20px;">
                    Verifikasi pendaftaran mahasiswa maupun pembimbing baru sebelum akun dapat digunakan secara penuh.
                </p>
                <div class="table-wrapper">
                    <table id="persetujuan-table">
                        <thead>
                            <tr>
                                <th style="width: 6%;">No</th>
                                <th class="sortable" data-sort="nama_lengkap">Nama Pendaftar</th>
                                <th class="sortable" data-sort="role" style="width: 14%;">Role</th>
                                <th class="sortable" data-sort="universitas">Universitas / Email</th>
                                <th class="sortable" data-sort="status_akun" style="width: 14%;">Status</th>                               
                                <th style="width: 16%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- 2. DAFTAR MAHASISWA AKTIF (MONITORING SUPER ADMIN) -->
        <div id="daftar-mhs-page" class="main-page-content">
            <div class="page-container">
                <h2>Daftar Mahasiswa Aktif</h2>
                <p style="color: var(--text-secondary); margin-top: -10px; margin-bottom: 20px;">
                    Daftar seluruh peserta magang aktif beserta pembimbing yang ditugaskan. Penilaian harian dan laporan dikelola oleh masing-masing pembimbing.
                </p>
                <div class="table-wrapper">
                    <table id="mahasiswa-table">
                        <thead>
                            <tr>
                                <th style="width: 5%;">No</th>
                                <th class="sortable" data-sort="nama_lengkap">Nama Mahasiswa</th>
                                <th class="sortable" data-sort="nim">NIM</th>
                                <th class="sortable" data-sort="universitas">Universitas</th>
                                <th class="sortable" data-sort="nama_pembimbing">Pembimbing</th>
                                <th class="sortable" data-sort="periode_mulai">Periode Mulai</th>
                                <th class="sortable" data-sort="periode_selesai">Periode Selesai</th>
                                <th style="width: 8%;">Detail</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- 3. KELOLA PEMBIMBING -->
        <div id="kelola-pembimbing-page" class="main-page-content">
            <div class="page-container">
                <h2>Tambah Akun Pembimbing</h2>
                <p style="color: var(--text-secondary); margin-top: -10px; margin-bottom: 20px;">
                    Buat akun baru untuk pegawai pembimbing agar dapat mengelola presensi dan menilai mahasiswa bimbingannya.
                </p>
                <form id="tambah-pembimbing-form">
                    <div class="form-grid-3">
                        <div class="form-group">
                            <label for="pembimbing-nama">Nama Lengkap & Gelar</label>
                            <input type="text" id="pembimbing-nama" required placeholder="Contoh: Budi Santoso, S.ST">
                        </div>
                        <div class="form-group">
                            <label for="pembimbing-email">Email</label>
                            <input type="email" id="pembimbing-email" required placeholder="nama@bps.go.id">
                        </div>
                        <div class="form-group">
                            <label for="pembimbing-password">Password Awal</label>
                            <input type="password" id="pembimbing-password" required placeholder="Minimal 6 karakter">
                        </div>
                    </div>
                    <button type="submit" class="btn-primary" id="btn-simpan-pembimbing">
                        <i class="fa-solid fa-user-plus"></i> Buat Akun Pembimbing
                    </button>
                </form>
            </div>

            <div class="page-container">
                <h2>Daftar Pembimbing Terdaftar</h2>
                <div class="table-wrapper">
                    <table id="pembimbing-table">
                        <thead>
                            <tr>
                                <th style="width: 6%;">No</th>
                                <th>Nama Pembimbing</th>
                                <th>Email</th>
                                <th style="width: 16%;">Mahasiswa Bimbingan</th>
                                <th style="width: 12%;">Status</th>
                                <th style="width: 18%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- 4. PANDUAN PENGGUNA PDF -->
        <div id="panduan-pdf-page" class="main-page-content">
            <div class="page-container">
                <h2>Panduan Pengguna (PDF)</h2>
                <p style="color: var(--text-secondary); margin-top: -10px; margin-bottom: 20px;">
                    Unggah file panduan pengguna berformat PDF agar dapat dibuka atau diunduh langsung dari halaman login utama.
                </p>

                <div class="panduan-info-box">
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
                    <a href="download_panduan.php" target="_blank" rel="noopener noreferrer" id="panduan-preview-link" class="btn-secondary" style="<?php echo $panduanAda ? '' : 'display:none;'; ?>">
                        <i class="fa-solid fa-book-open"></i> Buka / Cek PDF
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

        <!-- DETAIL MAHASISWA (ADMINISTRATIF SUPER ADMIN) -->
        <div id="detail-mahasiswa-page" class="main-page-content"></div>
    </div>
    <div id="modal-container" class="modal-container"></div>

    <script src="assets/js/admin.js"></script>
</body>
</html>