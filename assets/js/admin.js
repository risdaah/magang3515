function sanitizeHTML(text) {
    const temp = document.createElement('div');
    temp.textContent = text;
    return temp.innerHTML;
}

async function fetchJSON(url, options = {}) {
    const res = await fetch(url, options);
    const text = await res.text();
    try {
        return JSON.parse(text);
    } catch (err) {
        console.error('Respons server bukan JSON:', text);
        throw new Error(text.replace(/<[^>]*>/g, '').trim() || `HTTP Error ${res.status}`);
    }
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
    if (currentTheme) applyTheme(currentTheme);
    themeToggle.addEventListener('change', function() {
        localStorage.setItem('theme', this.checked ? 'dark' : 'light');
        applyTheme(this.checked ? 'dark' : 'light');
    });

    const BASE_PATH = window.location.pathname.startsWith('/magang3515') ? '/magang3515/' : '/'; 

    const SwalToast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true,
        didOpen: (toast) => {
            toast.onmouseenter = Swal.stopTimer;
            toast.onmouseleave = Swal.resumeTimer;
        }
    });

    function showToast(message, type = 'success') {
        SwalToast.fire({
            icon: ['success', 'error', 'warning', 'info'].includes(type) ? type : 'info',
            title: message
        });
    }

    async function showConfirmDialog({ title, text, icon = 'question', confirmText = 'Ya, Lanjutkan', confirmColor = '#E684A0' }) {
        const result = await Swal.fire({
            title,
            text,
            icon,
            showCancelButton: true,
            confirmButtonColor: confirmColor,
            cancelButtonColor: '#6B7280',
            confirmButtonText: confirmText,
            cancelButtonText: 'Batal',
            reverseButtons: true
        });
        return result.isConfirmed;
    }

    const mainPages = document.querySelectorAll('.main-page-content');
    const pageTitle = document.getElementById('page-title');
    const sidebarItems = document.querySelectorAll('.sidebar-menu-item');
    let mahasiswaData = [];
    let pendaftarData = [];
    let pembimbingList = [];

    const mahasiswaTableBody = document.querySelector('#mahasiswa-table tbody');
    const detailMahasiswaView = document.getElementById('detail-mahasiswa-page');

    const pages = {
        'persetujuan-mhs': { title: 'Persetujuan Pendaftaran', init: () => { loadPembimbingData(); loadPersetujuanData(); } },
        'daftar-mhs': { title: 'Daftar Mahasiswa', init: loadMahasiswaData },
        'kelola-pembimbing': { title: 'Kelola Pembimbing', init: loadPembimbingData },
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
        
        if (pageName !== 'detail-mahasiswa') {
            pageTitle.textContent = pages[pageName]?.title || 'Dashboard';
        }
        if (pages[pageName]?.init) pages[pageName].init();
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
            const direction = (sortConfig.key === sortKey && sortConfig.direction === 'asc') ? 'desc' : 'asc';
            sortConfig = { key: sortKey, direction };

            newTableHeader.querySelectorAll('th.sortable').forEach(h => h.classList.remove('asc', 'desc'));
            th.classList.add(direction);

            dataArray.sort((a, b) => {
                let valA = (a[sortKey] ?? '').toString().toLowerCase();
                let valB = (b[sortKey] ?? '').toString().toLowerCase();
                if (valA < valB) return direction === 'asc' ? -1 : 1;
                if (valA > valB) return direction === 'asc' ? 1 : -1;
                return 0;
            });
            renderFunction(dataArray);
        });
    }

    function loadPembimbingData() {
        return fetchJSON(`${BASE_PATH}api/get_pembimbing.php`)
            .then(data => {
                if (data.success) {
                    pembimbingList = data.data || [];
                    renderPembimbingTable(pembimbingList);
                } else {
                    showToast(data.message || 'Gagal memuat daftar pembimbing.', 'error');
                }
            })
            .catch(err => console.error('Error fetching pembimbing:', err));
    }

    function renderPembimbingTable(data) {
        const tbody = document.querySelector('#pembimbing-table tbody');
        if (!tbody) return;
        tbody.innerHTML = '';
        if (!data || data.length === 0) {
            tbody.innerHTML = `<tr><td colspan="6" class="no-records"><i class="fa-solid fa-user-tie"></i><p>Belum ada akun pembimbing yang aktif.</p></td></tr>`;
            return;
        }
        data.forEach((p, idx) => {
            const row = tbody.insertRow();
            row.innerHTML = `
                <td style="text-align:center;">${idx + 1}</td>
                <td>${sanitizeHTML(p.nama_lengkap)}</td>
                <td>${sanitizeHTML(p.email)}</td>
                <td style="text-align:center;">${p.jumlah_mahasiswa} mahasiswa</td>
                <td style="text-align:center;"><span class="status diterima">${sanitizeHTML(p.status_akun)}</span></td>
                <td style="text-align:center;">
                    <div style="display:flex; gap:6px; justify-content:center;">
                        <button type="button" class="action-button primary" onclick="showEditPembimbingModal(${p.id_user})" title="Ubah Data">
                            <i class="fa-solid fa-pen-to-square"></i> Ubah
                        </button>
                        <button type="button" class="action-button danger" onclick="deletePembimbing(${p.id_user})" title="Hapus Pembimbing">
                            <i class="fa-solid fa-trash"></i> Hapus
                        </button>
                    </div>
                </td>
            `;
        });
    }

    const tambahPembimbingForm = document.getElementById('tambah-pembimbing-form');
    if (tambahPembimbingForm) {
        tambahPembimbingForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const btn = document.getElementById('btn-simpan-pembimbing');
            const formData = new FormData();
            formData.append('nama_lengkap', document.getElementById('pembimbing-nama').value);
            formData.append('email', document.getElementById('pembimbing-email').value);
            formData.append('password', document.getElementById('pembimbing-password').value);

            btn.disabled = true;
            fetchJSON(`${BASE_PATH}api/tambah_pembimbing.php`, { method: 'POST', body: formData })
                .then(data => {
                    showToast(data.message, data.success ? 'success' : 'error');
                    if (data.success) {
                        tambahPembimbingForm.reset();
                        loadPembimbingData();
                    }
                })
                .catch(err => showToast(err.message || 'Gagal terhubung ke server.', 'error'))
                .finally(() => { btn.disabled = false; });
        });
    }

    window.showEditPembimbingModal = function(id_user) {
        const p = pembimbingList.find(item => item.id_user == id_user);
        if (!p) return;
        const modalContainer = document.getElementById('modal-container');
        modalContainer.innerHTML = `
            <div class="modal-content" style="max-width: 500px;">
                <div class="modal-header">
                    <h2>Ubah Data Pembimbing</h2>
                    <span class="close-btn" onclick="closeModal()">&times;</span>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="edit-pembimbing-nama">Nama Lengkap & Gelar</label>
                        <input type="text" id="edit-pembimbing-nama" value="${sanitizeHTML(p.nama_lengkap)}" required>
                    </div>
                    <div class="form-group">
                        <label for="edit-pembimbing-email">Email</label>
                        <input type="email" id="edit-pembimbing-email" value="${sanitizeHTML(p.email)}" required>
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label for="edit-pembimbing-password">Password Baru (Kosongkan jika tidak diubah)</label>
                        <input type="password" id="edit-pembimbing-password" placeholder="Minimal 6 karakter">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="closeModal()">Batal</button>
                    <button type="button" class="btn-primary" onclick="submitEditPembimbing(${p.id_user})">
                        <i class="fa-solid fa-save"></i> Simpan Perubahan
                    </button>
                </div>
            </div>
        `;
        modalContainer.classList.add('show');
    };

    window.submitEditPembimbing = function(id_user) {
        const nama_lengkap = document.getElementById('edit-pembimbing-nama').value.trim();
        const email = document.getElementById('edit-pembimbing-email').value.trim();
        const password = document.getElementById('edit-pembimbing-password').value;

        if (!nama_lengkap || !email) {
            showToast('Nama dan email wajib diisi.', 'warning');
            return;
        }

        fetchJSON(`${BASE_PATH}api/update_pembimbing.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id_user, nama_lengkap, email, password })
        })
        .then(data => {
            showToast(data.message, data.success ? 'success' : 'error');
            if (data.success) {
                closeModal();
                loadPembimbingData();
            }
        })
        .catch(err => showToast(err.message || 'Gagal terhubung ke server.', 'error'));
    };

    window.deletePembimbing = async function(id_user) {
        const p = pembimbingList.find(item => item.id_user == id_user);
        const nama = p ? p.nama_lengkap : 'pembimbing ini';
        const confirmed = await showConfirmDialog({
            title: 'Hapus Akun Pembimbing?',
            text: `Yakin ingin menghapus akun "${nama}"? Mahasiswa yang terhubung akan dilepas dari pembimbing ini.`,
            icon: 'warning',
            confirmText: 'Ya, Hapus',
            confirmColor: '#EF4444'
        });
        if (!confirmed) return;

        fetchJSON(`${BASE_PATH}api/delete_pembimbing.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id_user })
        })
        .then(data => {
            showToast(data.message, data.success ? 'success' : 'error');
            if (data.success) {
                loadPembimbingData();
            }
        })
        .catch(err => showToast(err.message || 'Gagal terhubung ke server.', 'error'));
    };

    function loadPersetujuanData() {
        const tableBody = document.querySelector('#persetujuan-table tbody');
        tableBody.innerHTML = `<tr><td colspan="6" style="text-align:center;">Memuat data pendaftar...</td></tr>`;
        fetchJSON(`${BASE_PATH}api/get_pendaftar_mahasiswa.php`)
            .then(data => {
                if (data.success) {
                    pendaftarData = data.data; 
                    renderPersetujuanTable(pendaftarData);
                    addSortFunctionality('persetujuan-table', pendaftarData, renderPersetujuanTable);
                } else {
                    tableBody.innerHTML = `<tr><td colspan="6" class="no-records"><p>${data.message}</p></td></tr>`;
                }
            })
            .catch(err => {
                tableBody.innerHTML = `<tr><td colspan="6" class="no-records"><p>${err.message || 'Gagal memuat data.'}</p></td></tr>`;
            });
    }

    function renderPersetujuanTable(data) {
        const tableBody = document.querySelector('#persetujuan-table tbody');
        tableBody.innerHTML = '';
        if (!data || data.length === 0) {
            tableBody.innerHTML = `<tr><td colspan="6" class="no-records"><i class="fa-solid fa-inbox"></i><p>Tidak ada pendaftar baru.</p></td></tr>`;
            return;
        }
        data.forEach((pendaftar, index) => {
            const row = tableBody.insertRow();
            const statusClass = (pendaftar.status_akun || 'diajukan').replace(/\s/g, '-').toLowerCase();
            const isPembimbing = pendaftar.role === 'pembimbing';
            const roleLabel = isPembimbing ? 'Pembimbing' : 'Mahasiswa';
            const infoKolom = isPembimbing
                ? sanitizeHTML(pendaftar.email || '-')
                : sanitizeHTML(pendaftar.universitas || 'Belum diisi');

            row.innerHTML = `
                <td style="text-align:center;">${index + 1}</td>
                <td>${sanitizeHTML(pendaftar.nama_lengkap) || 'Belum diisi'}</td>
                <td style="text-align:center;"><strong>${roleLabel}</strong></td>
                <td>${infoKolom}</td>
                <td style="text-align:center;"><span class="status ${statusClass}">${sanitizeHTML(pendaftar.status_akun) || 'Diajukan'}</span></td>
                <td style="text-align:center;">
                    <button type="button" class="btn-primary" style="padding: 6px 12px; font-size: 12px;" onclick="showPersetujuanDetailModal(${pendaftar.id_user})">
                        <i class="fa-solid fa-search"></i> Detail & Proses
                    </button>
                </td>
            `;
        });
    }

    window.showPersetujuanDetailModal = function(id_user) {
        const pendaftar = pendaftarData.find(p => p.id_user == id_user);
        if (!pendaftar) return;
        const modalContainer = document.getElementById('modal-container');
        const fotoProfil = pendaftar.foto_profil ? `${BASE_PATH}${pendaftar.foto_profil}` : 'https://placehold.co/150x150/f0f0f0/cccccc?text=NO+IMAGE';

        if (pendaftar.role === 'pembimbing') {
            modalContainer.innerHTML = `
                <div class="modal-content" style="max-width: 550px;">
                    <div class="modal-header">
                        <h2>Detail Calon Pembimbing Magang</h2>
                        <span class="close-btn" onclick="closeModal()">&times;</span>
                    </div>
                    <div class="modal-body">
                        <div class="page-container" style="margin-bottom: 0; padding: 15px;">
                            <div class="profile-container">
                                <div>
                                    <img src="${fotoProfil}" alt="Foto Profil" style="width: 90px; height: 90px; border-radius: 50%; object-fit: cover; border: 3px solid var(--primary-color);">
                                </div>
                                <div class="profile-biodata-grid" style="grid-template-columns: 1fr;">
                                    <p><strong>Nama Lengkap:</strong> ${sanitizeHTML(pendaftar.nama_lengkap) || '-'}</p>
                                    <p><strong>Email:</strong> ${sanitizeHTML(pendaftar.email) || '-'}</p>
                                    <p><strong>Role Pendaftaran:</strong> Pembimbing Magang</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-secondary" style="background-color: var(--danger-bg); color: var(--danger-color); border-color: var(--danger-color);" onclick="processApproval(${pendaftar.id_user}, 'Ditolak')">
                            <i class="fa-solid fa-times"></i> Tolak Pendaftaran
                        </button>
                        <button type="button" class="btn-primary" onclick="processApproval(${pendaftar.id_user}, 'Diterima')">
                            <i class="fa-solid fa-check"></i> Setujui Akun Pembimbing
                        </button>
                    </div>
                </div>
            `;
            modalContainer.classList.add('show');
            return;
        }

        const pembimbingOptions = pembimbingList.length > 0
            ? `<option value="">-- Pilih Pembimbing Magang --</option>` + pembimbingList.map(p =>
                `<option value="${p.id_user}" ${pendaftar.id_pembimbing == p.id_user ? 'selected' : ''}>${sanitizeHTML(p.nama_lengkap)} (${p.jumlah_mahasiswa} mhs)</option>`
              ).join('')
            : `<option value="">Belum ada akun pembimbing (buat di menu Kelola Pembimbing)</option>`;

        const dokumenPendukungHTML = pendaftar.dokumenPendukung?.length > 0
            ? pendaftar.dokumenPendukung.map((doc, i) => `
                <tr>
                    <td style="text-align:center;">${i + 1}</td>
                    <td>${sanitizeHTML(doc.nama_dokumen) || '-'}</td>
                    <td>${sanitizeHTML(doc.deskripsi) || '-'}</td>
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
                                <p><strong>Nama:</strong> ${sanitizeHTML(pendaftar.nama_lengkap) || '-'}</p>
                                <p><strong>NIM:</strong> ${sanitizeHTML(pendaftar.nim) || '-'}</p>
                                <p><strong>Universitas:</strong> ${sanitizeHTML(pendaftar.universitas) || '-'}</p>
                                <p><strong>Semester:</strong> ${sanitizeHTML(pendaftar.semester) || '-'}</p>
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
                        <h4>Penempatan Pembimbing & Periode Magang</h4>
                        <div class="form-group">
                            <label for="id_pembimbing_input">Tugaskan ke Pembimbing (Wajib jika disetujui)</label>
                            <select id="id_pembimbing_input">${pembimbingOptions}</select>
                        </div>
                        <div class="profile-biodata-grid">
                           <div class="form-group">
                                <label for="periode_mulai_input">Periode Mulai</label>
                                <input type="date" id="periode_mulai_input" value="${pendaftar.periode_mulai || ''}">
                           </div>
                           <div class="form-group">
                                <label for="periode_selesai_input">Periode Selesai</label>
                                <input type="date" id="periode_selesai_input" value="${pendaftar.periode_selesai || ''}">
                           </div>
                        </div>
                        <div class="form-group">
                            <label for="feedback_admin_input">Feedback / Catatan untuk Mahasiswa (Opsional)</label>
                            <textarea id="feedback_admin_input" placeholder="Contoh: Selamat bergabung, silakan berkoordinasi dengan pembimbing Anda.">${sanitizeHTML(pendaftar.feedback_admin || '')}</textarea>
                        </div>                      
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" style="background-color: var(--danger-bg); color: var(--danger-color); border-color: var(--danger-color);" onclick="processApproval(${pendaftar.id_user}, 'Ditolak')">
                        <i class="fa-solid fa-times"></i> Tolak Pendaftaran
                    </button>
                    <button type="button" class="btn-primary" onclick="processApproval(${pendaftar.id_user}, 'Diterima')">
                        <i class="fa-solid fa-check"></i> Setujui & Assign Pembimbing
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
        const pendaftar = pendaftarData.find(p => p.id_user == id_user);
        if (!pendaftar) return;

        if (pendaftar.role === 'pembimbing') {
            updateStatusAkun(id_user, status);
            return;
        }

        const periodeMulai = document.getElementById('periode_mulai_input').value;
        const periodeSelesai = document.getElementById('periode_selesai_input').value;
        const feedbackAdmin = document.getElementById('feedback_admin_input').value;
        const idPembimbing = document.getElementById('id_pembimbing_input').value;

        if (status === 'Diterima') {
            if (!idPembimbing) {
                showToast('Pilih pembimbing magang terlebih dahulu sebelum menyetujui.', 'warning');
                return;
            }
            if (!periodeMulai || !periodeSelesai) {
                showToast('Periode mulai dan selesai magang wajib diisi.', 'warning');
                return;
            }
        }
        updateStatusAkun(id_user, status, periodeMulai, periodeSelesai, feedbackAdmin, idPembimbing);
    }

    window.updateStatusAkun = async function(id_user, status, periodeMulai = null, periodeSelesai = null, feedbackAdmin = '', idPembimbing = null) {
        const isApprove = status === 'Diterima';
        const confirmed = await showConfirmDialog({
            title: isApprove ? 'Setujui Pendaftaran?' : 'Tolak Pendaftaran?',
            text: isApprove
                ? 'Akun pendaftar akan diaktifkan dan dapat langsung digunakan untuk login.'
                : 'Pengajuan pendaftaran akun ini akan ditolak.',
            icon: isApprove ? 'question' : 'warning',
            confirmText: isApprove ? 'Ya, Setujui' : 'Ya, Tolak',
            confirmColor: isApprove ? '#10B981' : '#EF4444'
        });
        if (!confirmed) return;

        let bodyPayload = {
            id_user: id_user,
            status_akun: status,
            feedback_admin: feedbackAdmin,
            id_pembimbing: idPembimbing
        };
        if (periodeMulai && periodeSelesai) {
            bodyPayload.periode_mulai = periodeMulai;
            bodyPayload.periode_selesai = periodeSelesai;
        }
        fetchJSON(`${BASE_PATH}api/update_status_akun.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(bodyPayload)
        })
        .then(data => {
            showToast(data.message, data.success ? 'success' : 'error');
            if (data.success) {
                closeModal();
                loadPembimbingData();
                loadPersetujuanData(); 
            }
        })
        .catch(err => showToast(err.message || 'Terjadi kesalahan pada sistem.', 'error'));
    }

    function loadMahasiswaData() {
        if (!mahasiswaTableBody) return;
        mahasiswaTableBody.innerHTML = `<tr><td colspan="8" style="text-align:center;">Memuat data...</td></tr>`;
        fetchJSON(`${BASE_PATH}api/get_mahasiswa.php`) 
            .then(data => {
                if (data.success) {
                    mahasiswaData = data.data;
                    renderMahasiswaTable(mahasiswaData);
                    addSortFunctionality('mahasiswa-table', mahasiswaData, renderMahasiswaTable); 
                } else {
                    mahasiswaTableBody.innerHTML = `<tr><td colspan="8" class="no-records"><p>${data.message}</p></td></tr>`;
                }
            })
            .catch(err => {
                mahasiswaTableBody.innerHTML = `<tr><td colspan="8" class="no-records"><p>${err.message || 'Gagal memuat data.'}</p></td></tr>`;
            });
    }

    function renderMahasiswaTable(data) {
        if (!mahasiswaTableBody) return;
        mahasiswaTableBody.innerHTML = '';
        if (!data || data.length === 0) {
            mahasiswaTableBody.innerHTML = `<tr><td colspan="8" class="no-records"><i class="fa-solid fa-users"></i><p>Belum ada data mahasiswa yang disetujui.</p></td></tr>`;
            return;
        }
        const formatDate = (dateString) => {
            if (!dateString) return '-';
            const [year, month, day] = dateString.split('-');
            return `${day}-${month}-${year}`;
        };
        data.forEach((mhs, index) => {
            const row = mahasiswaTableBody.insertRow();
            row.dataset.id = mhs.id_user; 
            row.innerHTML = `
                <td style="text-align:center;">${index + 1}</td>
                <td>${sanitizeHTML(mhs.nama_lengkap) || '-'}</td>
                <td style="text-align:center;">${sanitizeHTML(mhs.nim) || '-'}</td>
                <td>${sanitizeHTML(mhs.universitas) || '-'}</td>
                <td>${sanitizeHTML(mhs.nama_pembimbing) || '<span style="color:var(--danger-color);">Belum ditentukan</span>'}</td>
                <td style="text-align:center;">${formatDate(mhs.periode_mulai)}</td>
                <td style="text-align:center;">${formatDate(mhs.periode_selesai)}</td>
                <td style="text-align:center;">
                    <i class="fa-solid fa-magnifying-glass" style="cursor:pointer;" title="Lihat Profil & Dokumen"></i>
                </td>
            `;
        });
    }

    function showDetailMahasiswaView(id_user) {
        const mhs = mahasiswaData.find(m => m.id_user == id_user);
        if (!mhs) return;
        navigateToPage('detail-mahasiswa');
        pageTitle.textContent = `Profil Mahasiswa - ${mhs.nama_lengkap}`;

        const dokumenPendukungHTML = mhs.dokumenPendukung?.length > 0
            ? mhs.dokumenPendukung.map((doc, i) => `
                <tr>
                    <td style="text-align:center;">${i + 1}</td>
                    <td>${sanitizeHTML(doc.nama_dokumen) || '-'}</td>
                    <td>${sanitizeHTML(doc.deskripsi) || '-'}</td>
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
            <button type="button" class="btn-secondary" id="back-to-list-btn" style="margin-bottom:20px;"><i class="fa-solid fa-arrow-left"></i> Kembali ke Daftar</button>
            <div class="page-container">
                <h3>Profil Administratif Mahasiswa</h3>
                <div class="profile-container">
                    <div>
                        <img src="${fotoProfil}" alt="Foto Profil" style="width: 120px; height: 120px; border-radius: 50%; object-fit: cover; border: 3px solid var(--primary-color);">
                    </div>                           
                    <div><div class="profile-biodata-grid">
                        <p><strong>Nama:</strong> ${sanitizeHTML(mhs.nama_lengkap) || '-'}</p>
                        <p><strong>NIM:</strong> ${sanitizeHTML(mhs.nim) || '-'}</p>
                        <p><strong>Universitas:</strong> ${sanitizeHTML(mhs.universitas) || '-'}</p>
                        <p><strong>Pembimbing Magang:</strong> ${sanitizeHTML(mhs.nama_pembimbing) || 'Belum ditentukan'}</p>
                        <p><strong>Periode Mulai:</strong> ${formatDate(mhs.periode_mulai)}</p>
                        <p><strong>Periode Selesai:</strong> ${formatDate(mhs.periode_selesai)}</p>
                    </div></div>
                </div>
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
        document.getElementById('back-to-list-btn').addEventListener('click', () => navigateToPage('daftar-mhs'));
    }

    if (mahasiswaTableBody) {
        mahasiswaTableBody.addEventListener('click', (e) => {
            if (e.target.classList.contains('fa-magnifying-glass')) {
                showDetailMahasiswaView(e.target.closest('tr').dataset.id);
            }
        });
    }

    sidebarItems.forEach(item => {
        const pageName = item.dataset.page;
        if (pageName) item.addEventListener('click', () => navigateToPage(pageName));
    });

    const uploadPanduanForm = document.getElementById('upload-panduan-form');
    if (uploadPanduanForm) {
        uploadPanduanForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const fileInput = document.getElementById('panduan-pdf-input');
            const submitBtn = document.getElementById('upload-panduan-btn');
            if (!fileInput.files || fileInput.files.length === 0) return;

            const formData = new FormData();
            formData.append('panduan_pdf', fileInput.files[0]);

            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Mengunggah...';

            fetchJSON(`${BASE_PATH}api/upload_panduan.php`, { method: 'POST', body: formData })
                .then(data => {
                    showToast(data.message, data.success ? 'success' : 'error');
                    if (data.success) {
                        document.getElementById('panduan-status-text').textContent = `Tersedia (${data.size_kb || '-'} KB, diperbarui ${data.updated_at || 'baru saja'})`;
                        document.getElementById('panduan-preview-link').style.display = 'inline-flex';
                        fileInput.value = '';
                    }
                })
                .catch(err => showToast(err.message || 'Gagal mengunggah file panduan.', 'error'))
                .finally(() => {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="fa-solid fa-upload"></i> Upload Panduan PDF';
                });
        });
    }

    document.getElementById('logout-btn-admin').addEventListener('click', async () => {
        const confirmed = await showConfirmDialog({
            title: 'Logout dari Sistem?',
            text: 'Sesi Anda akan diakhiri.',
            icon: 'question',
            confirmText: 'Ya, Logout',
            confirmColor: '#EF4444'
        });
        if (confirmed) window.location.href = `${BASE_PATH}api/logout.php`;
    });

    navigateToPage('persetujuan-mhs');
});