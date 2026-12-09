<?php
    session_start();
    if (isset($_SESSION['id_user'])) {
        $redirect_page = $_SESSION['role'] === 'admin' ? 'admin.php' : 'magang.php';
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
<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap');
    
    :root {
        --primary-color: #E684A0; /* Soft Rose Pink */
        --accent-color: #BE97C6; /* Soft Lavender */
        --primary-grad: linear-gradient(135deg, #E684A0 0%, #BE97C6 100%);
        --primary-bg: rgba(230, 132, 160, 0.1);

        --background-color: #FDFBFE; /* Off-white dengan sentuhan pinkish */
        --card-bg: #FFFFFF;
        --white-color: #FFFFFF;
        
        --text-primary: #1F2937; /* Abu-abu gelap netral */
        --text-secondary: #6B7280; /* Abu-abu medium */
        
        --border-color: #F3F4F6; /* Abu-abu sangat terang */
        --shadow-color: rgba(230, 132, 160, 0.1); /* Bayangan dengan warna pink */
    }
    
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(15px); }
        to { opacity: 1; transform: translateY(0); }
    }

    body {
        font-family: 'Inter', 'Poppins', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        margin: 0;
        background-color: var(--background-color);
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        gap: 14px;
        min-height: 100vh;
        color: var(--text-primary);
        padding: 20px;
        box-sizing: border-box;
        position: relative;
        overflow-x: hidden;
        overflow-y: auto;
    }
    body::before, body::after {
        content: '';
        position: fixed;
        left: 50%;
        top: 50%;
        width: 100vmin;
        height: 100vmin;
        border-radius: 50%;
        opacity: 0.15;
        z-index: -1;
        filter: blur(100px);
        will-change: transform;
    }
    .particles {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        z-index: -1;
        overflow: hidden;
    }

    .particle {
        position: absolute;
        background-color: var(--primary-color);
        border-radius: 50%;
        opacity: 0.4;
        animation: float 25s infinite ease-in-out;
    }

    .particle:nth-child(1) { width: 10px; height: 10px; left: 15%; animation-duration: 20s; }
    .particle:nth-child(2) { width: 20px; height: 20px; left: 35%; animation-duration: 30s; animation-delay: -5s; }
    .particle:nth-child(3) { width: 8px; height: 8px; left: 55%; animation-duration: 18s; animation-delay: -10s; }
    .particle:nth-child(4) { width: 15px; height: 15px; left: 75%; animation-duration: 28s; animation-delay: -3s; }
    .particle:nth-child(5) { width: 12px; height: 12px; left: 85%; animation-duration: 22s; animation-delay: -15s; }
    .particle:nth-child(6) { width: 18px; height: 18px; left: 5%; background-color: var(--accent-color); animation-duration: 35s; }
    .particle:nth-child(7) { width: 7px; height: 7px; left: 25%; background-color: var(--accent-color); animation-duration: 17s; animation-delay: -2s; }
    .particle:nth-child(8) { width: 22px; height: 22px; left: 45%; background-color: var(--accent-color); animation-duration: 26s; animation-delay: -8s; }
    .particle:nth-child(9) { width: 14px; height: 14px; left: 65%; background-color: var(--accent-color); animation-duration: 21s; animation-delay: -12s; }
    .particle:nth-child(10) { width: 9px; height: 9px; left: 95%; background-color: var(--accent-color); animation-duration: 24s; animation-delay: -6s; }


    @keyframes float {
        0% {
            transform: translateY(100vh) scale(1);
        }
        50% {
            transform: translateY(50vh) scale(1.5);
            opacity: 0.8;
        }
        100% {
            transform: translateY(0vh) scale(1);
            opacity: 0;
        }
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

    /* --- Kontainer Form Utama --- */
    .form-container {
        background-color: rgba(255, 255, 255, 0.75);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        padding: 40px;
        border-radius: 16px;
        box-shadow: 0 8px 32px var(--shadow-color);
        border: 1px solid rgba(255, 255, 255, 0.2);
        width: 100%;
        max-width: 400px;
        animation: fadeIn 0.5s ease-out forwards;
        position: relative;
        overflow: hidden;
        transition: height 0.4s ease-in-out;        
    }

    /* --- Logo --- */
    .logo {
        text-align: center;
        margin-bottom: 25px;
    }

    .logo h2 {
        font-size: 32px;
        font-weight: 700;
        margin: 0 0 5px 0;
        background: var(--primary-grad);
        -webkit-background-clip: text;
        background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .logo p {
        margin: 0;
        font-size: 14px;
        color: var(--text-secondary);
    }

    /* --- Styling Grup Form --- */
    .form-group {
        margin-bottom: 20px;
        position: relative;
    }

    .form-group label {
        display: block;
        font-weight: 600;
        margin-bottom: 8px;
        font-size: 14px;
    }

    .form-group input {
        width: 100%;
        padding: 12px 15px 12px 45px;
        border: 1px solid var(--border-color);
        border-radius: 12px;
        font-size: 14px;
        box-sizing: border-box;
        transition: all 0.2s ease;
        font-family: 'Inter', 'Poppins', sans-serif;
        background-color: #F9FAFB;
    }

    /* --- Efek Fokus Input --- */
    .form-group input:focus {
        outline: none;
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px var(--primary-bg);
        background-color: var(--white-color);
    }

    /* --- Ikon di dalam Input --- */
    .input-icon {
        position: absolute;
        top: calc(100% - 24px);
        transform: translateY(-50%);
        left: 15px;
        color: #C1C7D0;
        transition: color 0.2s;
        pointer-events: none; 
    }
        
    .toggle-password {
        pointer-events: auto;
        left: auto;
        right: 15px;
        cursor: pointer;
    }

    .form-group input:focus ~ .input-icon,
    .form-group input:not(:placeholder-shown) ~ .input-icon {
        color: var(--primary-color);
    }

    .btn-submit {
        width: 100%;
        padding: 12px;
        background: var(--primary-grad);
        color: var(--white-color);
        border: none;
        border-radius: 12px;
        font-size: 16px;
        font-weight: 600;
        font-family: 'Inter', 'Poppins', sans-serif;
        cursor: pointer;
        transition: all 0.3s ease;
        box-shadow: 0 4px 15px var(--shadow-color);
        background-size: 200% auto;
    }

    .btn-submit:hover {
        transform: translateY(-3px);
        box-shadow: 0 6px 20px rgba(230, 132, 160, 0.4);
        background-position: right center;
    }

    .switch-form-text {
        text-align: center;
        margin-top: 25px;
        font-size: 14px;
        color: var(--text-secondary);
    }

    .switch-form-text a {
        color: var(--primary-color);
        text-decoration: none;
        font-weight: 600;
        transition: text-decoration 0.2s;
    }

    .switch-form-text a:hover {
        text-decoration: underline;
    }
    
    #login-form, #register-form {
        position: absolute;
        width: 100%;
        padding: 40px;
        box-sizing: border-box;
        top: 0;
        left: 0;
        transition: opacity 0.4s ease-in-out, transform 0.4s ease-in-out;
    }

    #register-form {
        opacity: 0;
        transform: translateX(100%);
        pointer-events: none;
    }
    #login-form.hide {
        opacity: 0;
        transform: translateX(-100%);
        pointer-events: none;
    }

    #register-form.show {
        opacity: 1;
        transform: translateX(0);
        pointer-events: auto;
    }

    /* --- Tombol Panduan Pengguna --- */
        .guide-download-btn {
        position: fixed;
        top: 20px;
        right: 24px;
        z-index: 20;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 9px 16px;
        background: rgba(255, 255, 255, 0.8);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border: 1px solid rgba(230, 132, 160, 0.35);
        border-radius: 99px;
        color: var(--text-primary);
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        box-shadow: 0 4px 15px var(--shadow-color);
        transition: all 0.25s ease;
    }

    .guide-download-btn i {
        color: var(--primary-color);
        font-size: 14px;
    }

    .guide-download-btn:hover {
        background: var(--primary-grad);
        color: var(--white-color);
        border-color: transparent;
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(230, 132, 160, 0.35);
    }

    .guide-download-btn:hover i {
        color: var(--white-color);
    }
</style>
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
                <p>Daftar untuk memulai magang Anda</p>
            </div>
            <form onsubmit="registerHandler(); return false;">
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
            <!-- <i class="fa-solid fa-file-pdf"></i> -->
            <span>Panduan Pengguna</span>
        </a>
    <?php endif; ?>

    <script>
        const BASE_PATH = window.location.pathname.startsWith('/magang3515') ? '/magang3515' : '';
        const loginForm = document.getElementById('login-form');
        const registerForm = document.getElementById('register-form');
        const showRegisterLink = document.getElementById('showRegister');
        const showLoginLink = document.getElementById('showLogin');
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');

        const formContainer = document.querySelector('.form-container');

        function switchForms() {
            loginForm.classList.toggle('hide');
            registerForm.classList.toggle('show');

            setTimeout(() => {
                if (registerForm.classList.contains('show')) {
                    formContainer.style.height = registerForm.offsetHeight + 'px';
                } else {
                    formContainer.style.height = loginForm.offsetHeight + 'px';
                }
            }, 50); 
        }

        showRegisterLink.addEventListener('click', (e) => {
            e.preventDefault();
            switchForms();
        });

        showLoginLink.addEventListener('click', (e) => {
            e.preventDefault();
            switchForms();
        });
        formContainer.style.height = loginForm.offsetHeight + 'px';
        
        togglePassword.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });
        function loginHandler() {
            const emailValue = document.getElementById('email').value;
            const passwordValue = document.getElementById('password').value;
            if (!emailValue || !passwordValue) {
                alert('Email dan Password harus diisi!');
                return;
            }
            const formData = new FormData();
            formData.append('email', emailValue);
            formData.append('password', passwordValue);
            fetch(`${BASE_PATH}/api/login.php`, { method: 'POST', body: formData })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Login berhasil!');
                        window.location.href = data.role === 'admin' ? 'admin.php' : 'magang.php';
                    } else {
                        alert(data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Terjadi masalah saat mencoba login. Pastikan server berjalan dan struktur folder sudah benar.');
                });
        }
        function registerHandler() {
            const regName = document.getElementById('reg-name').value;
            const regEmail = document.getElementById('reg-email').value;
            const regPassword = document.getElementById('reg-password').value;

            if (!regName || !regEmail || !regPassword) {
                alert('Semua kolom harus diisi!');
                return;
            }

            const formData = new FormData();
            formData.append('nama_lengkap', regName);
            formData.append('email', regEmail);
            formData.append('password', regPassword);

            fetch(`${BASE_PATH}/api/register.php`, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    showLoginLink.click();
                } else {
                    alert('Gagal: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Terjadi masalah saat mendaftar. Pastikan server berjalan.');
            });
        }
    </script>
</body>
</html>