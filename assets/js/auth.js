const BASE_PATH = window.location.pathname.startsWith('/magang3515') ? '/magang3515' : '';
const loginForm = document.getElementById('login-form');
const registerForm = document.getElementById('register-form');
const showRegisterLink = document.getElementById('showRegister');
const showLoginLink = document.getElementById('showLogin');
const togglePassword = document.getElementById('togglePassword');
const passwordInput = document.getElementById('password');
const formContainer = document.querySelector('.form-container');

function showLogin() {
    loginForm.classList.remove('hide');
    registerForm.classList.remove('show');
    requestAnimationFrame(() => {
        formContainer.style.height = loginForm.offsetHeight + 'px';
    });
}

function showRegister() {
    loginForm.classList.add('hide');
    registerForm.classList.add('show');
    requestAnimationFrame(() => {
        formContainer.style.height = registerForm.offsetHeight + 'px';
    });
}

showRegisterLink.addEventListener('click', (e) => {
    e.preventDefault();
    showRegister();
});

showLoginLink.addEventListener('click', (e) => {
    e.preventDefault();
    showLogin();
});

formContainer.style.height = loginForm.offsetHeight + 'px';

togglePassword.addEventListener('click', function() {
    const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
    passwordInput.setAttribute('type', type);
    this.classList.toggle('fa-eye');
    this.classList.toggle('fa-eye-slash');
});

function loginHandler() {
    const emailValue = document.getElementById('email').value.trim();
    const passwordValue = document.getElementById('password').value;
    if (!emailValue || !passwordValue) {
        Swal.fire({
            icon: 'warning',
            title: 'Data Belum Lengkap',
            text: 'Email dan Password harus diisi!',
            confirmButtonColor: '#D65A7F'
        });
        return;
    }
    const formData = new FormData();
    formData.append('email', emailValue);
    formData.append('password', passwordValue);

    fetch(`${BASE_PATH}/api/login.php`, { method: 'POST', body: formData })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Login Berhasil!',
                    text: 'Mengalihkan ke dashboard...',
                    timer: 1200,
                    showConfirmButton: false
                }).then(() => {
                    if (data.role === 'admin') {
                        window.location.href = 'admin.php';
                    } else if (data.role === 'pembimbing') {
                        window.location.href = 'pembimbing.php';
                    } else {
                        window.location.href = 'magang.php';
                    }
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Login Gagal',
                    text: data.message,
                    confirmButtonColor: '#D65A7F'
                });
            }
        })
        .catch(error => {
            console.error('Error:', error);
            Swal.fire({
                icon: 'error',
                title: 'Kesalahan Server',
                text: 'Terjadi masalah saat mencoba login. Pastikan server berjalan dan struktur folder sudah benar.',
                confirmButtonColor: '#D65A7F'
            });
        });
}

function registerHandler() {
    const regRole = document.getElementById('reg-role').value;
    const regName = document.getElementById('reg-name').value.trim();
    const regEmail = document.getElementById('reg-email').value.trim();
    const regPassword = document.getElementById('reg-password').value;

    if (!regRole || !regName || !regEmail || !regPassword) {
        Swal.fire({
            icon: 'warning',
            title: 'Data Belum Lengkap',
            text: 'Semua kolom wajib diisi!',
            confirmButtonColor: '#D65A7F'
        });
        return;
    }

    const formData = new FormData();
    formData.append('role', regRole);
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
            Swal.fire({
                icon: 'success',
                title: 'Pendaftaran Berhasil!',
                text: data.message,
                confirmButtonColor: '#D65A7F'
            }).then(() => {
                document.getElementById('reg-role').value = 'mahasiswa';
                document.getElementById('reg-name').value = '';
                document.getElementById('reg-email').value = '';
                document.getElementById('reg-password').value = '';
                showLogin();
                document.getElementById('email').focus();
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Pendaftaran Gagal',
                text: data.message,
                confirmButtonColor: '#D65A7F'
            });
        }
    })
    .catch(error => {
        console.error('Error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Kesalahan Server',
            text: 'Terjadi masalah saat mendaftar. Pastikan server berjalan.',
            confirmButtonColor: '#D65A7F'
        });
    });
}