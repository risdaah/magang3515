<?php
    session_start();
    if (isset($_SESSION['id_user'])) {
        if ($_SESSION['role'] === 'admin') {
            $redirect_page = 'admin.php';
        } elseif ($_SESSION['role'] === 'pembimbing') {
            $redirect_page = 'pembimbing.php';
        } else {
            $redirect_page = 'magang.php';
        }
        header("Location: " . $redirect_page);
        exit();
    }
    $panduanTersedia = file_exists(__DIR__ . '/uploads/panduan/panduan-pengguna.pdf');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SIPEMUDA</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/auth.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <div class="particles">
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
    </div>    

    <div class="form-container">
        <div id="login-form">
            <div class="logo">
                <h2>SIPEMUDA</h2>
                <p>Sistem Presensi Magang Unit Data Sidoarjo</p>
            </div>
            <form onsubmit="loginHandler(); return false;">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" required placeholder="contoh@email.com">
                    <i class="fa-solid fa-envelope input-icon"></i>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" required placeholder="Masukkan password">
                    <i class="fa-solid fa-lock input-icon"></i>
                    <i class="fa-solid fa-eye input-icon toggle-password" id="togglePassword"></i>
                </div>
                <button type="submit" class="btn-submit">Masuk</button>
            </form>
            <p class="switch-form-text">Belum punya akun? <a href="#" id="showRegister">Daftar di sini</a></p>
        </div>

        <div id="register-form">
            <div class="logo">
                <h2>Buat Akun Baru</h2>
                <p>Pilih peran Anda untuk mendaftar</p>
            </div>
            <form onsubmit="registerHandler(); return false;">
                <div class="form-group">
                    <label for="reg-role">Daftar Sebagai</label>
                    <select id="reg-role" required>
                        <option value="mahasiswa" selected>Mahasiswa Magang</option>
                        <option value="pembimbing">Pembimbing Magang</option>
                    </select>
                    <i class="fa-solid fa-id-badge input-icon"></i>
                </div>
                <div class="form-group">
                    <label for="reg-name">Nama Lengkap</label>
                    <input type="text" id="reg-name" required placeholder="Masukkan nama lengkap">
                    <i class="fa-solid fa-user input-icon"></i>
                </div>
                <div class="form-group">
                    <label for="reg-email">Email</label>
                    <input type="email" id="reg-email" required placeholder="contoh@email.com">
                    <i class="fa-solid fa-envelope input-icon"></i>
                </div>
                <div class="form-group">
                    <label for="reg-password">Password</label>
                    <input type="password" id="reg-password" required placeholder="Buat password yang kuat">
                    <i class="fa-solid fa-lock input-icon"></i>
                </div>
                <button type="submit" class="btn-submit">Daftar</button>
            </form>
            <p class="switch-form-text">Sudah punya akun? <a href="#" id="showLogin">Masuk di sini</a></p>
        </div>
    </div>

    <?php if ($panduanTersedia): ?>
        <a href="download_panduan.php" target="_blank" rel="noopener noreferrer" class="guide-download-btn">
            <i class="fa-solid fa-file-pdf"></i>
            <span>Panduan Pengguna</span>
        </a>
    <?php endif; ?>

    <script src="assets/js/auth.js"></script>
</body>
</html>