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
    if (currentTheme === 'dark') { document.body.classList.add('dark-mode'); themeToggle.checked = true; }
    themeToggle.addEventListener('change', function() {
        localStorage.setItem('theme', this.checked ? 'dark' : 'light');
        document.body.classList.toggle('dark-mode', this.checked);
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
            confirmText,
            cancelButtonText: 'Batal',
            reverseButtons: true
        });
        return result.isConfirmed;
    }

    const mainPages = document.querySelectorAll('.main-page-content');
    const pageTitle = document.getElementById('page-title');
    const sidebarItems = document.querySelectorAll('.sidebar-menu-item');
    let mahasiswaData = [];
    let perizinanData = [];
    let manualData = [];

    const mahasiswaTableBody = document.querySelector('#mahasiswa-table tbody');
    const detailMahasiswaView = document.getElementById('detail-mahasiswa-page');

    const pages = {
        'daftar-mhs': { title: 'Mahasiswa Bimbingan', init: loadMahasiswaData },
        'perizinan-mhs': { title: 'Konfirmasi Perizinan', init: loadPerizinanData },
        'manual-mhs': { title: 'Konfirmasi Presensi Manual', init: loadPresensiManualData },
        'detail-mahasiswa': { title: 'Penilaian Mahasiswa', init: null }
    };

    function navigateToPage(pageName) {
        mainPages.forEach(p => p.classList.remove('active'));
        const el = document.getElementById(pageName + '-page');
        if (el) el.classList.add('active');

        sidebarItems.forEach(item => item.classList.remove('active'));
        const menuItem = document.querySelector(`[data-page="${pageName}"]`);
        if (menuItem) menuItem.classList.add('active');

        if (pageName !== 'detail-mahasiswa') pageTitle.textContent = pages[pageName]?.title || 'Dashboard';
        if (pages[pageName]?.init) pages[pageName].init();
    }

    function loadMahasiswaData() {
        mahasiswaTableBody.innerHTML = `<tr><td colspan="9" style="text-align:center;">Memuat data...</td></tr>`;
        return fetchJSON(`${BASE_PATH}api/get_mahasiswa.php`)
            .then(data => {
                if (data.success) {
                    mahasiswaData = data.data;
                    renderMahasiswaTable(mahasiswaData);
                } else {
                    mahasiswaTableBody.innerHTML = `<tr><td colspan="9" class="no-records"><p>${data.message}</p></td></tr>`;
                }
            })
            .catch(err => {
                mahasiswaTableBody.innerHTML = `<tr><td colspan="9" class="no-records"><p>${err.message || 'Gagal memuat data.'}</p></td></tr>`;
            });
    }

    function renderMahasiswaTable(data) {
        mahasiswaTableBody.innerHTML = '';
        if (!data || data.length === 0) {
            mahasiswaTableBody.innerHTML = `<tr><td colspan="9" class="no-records"><i class="fa-solid fa-users"></i><p>Belum ada mahasiswa bimbingan yang ditugaskan kepada Anda.</p></td></tr>`;
            return;
        }
        const formatDate = (d) => { if (!d) return '-'; const [y, m, day] = d.split('-'); return `${day}-${m}-${y}`; };
        data.forEach((mhs, index) => {
            const latestReport = mhs.laporanMagang?.[0] || { status: 'belum ada' };
            const statusClass = (latestReport.status || 'belum-ada').replace(/\s/g, '-').toLowerCase();
            let durasiText = '-';
            if (mhs.periode_mulai && mhs.periode_selesai) {
                let start = new Date(mhs.periode_mulai);
                const end = new Date(mhs.periode_selesai);
                let hariKerja = 0;
                while (start <= end) {
                    if (start.getDay() !== 0 && start.getDay() !== 6) hariKerja++;
                    start.setDate(start.getDate() + 1);
                }
                durasiText = `${hariKerja} hari kerja`;
            }
            const row = mahasiswaTableBody.insertRow();
            row.dataset.id = mhs.id_user;
            row.innerHTML = `
                <td style="text-align:center;">${index + 1}</td>
                <td>${sanitizeHTML(mhs.nama_lengkap) || '-'}</td>
                <td style="text-align:center;">${sanitizeHTML(mhs.nim) || '-'}</td>
                <td>${sanitizeHTML(mhs.universitas) || '-'}</td>
                <td style="text-align:center;">${formatDate(mhs.periode_mulai)}</td>
                <td style="text-align:center;">${formatDate(mhs.periode_selesai)}</td>
                <td style="text-align:center;">${durasiText}</td>
                <td style="text-align:center;"><span class="status ${statusClass}">${sanitizeHTML(latestReport.status)}</span></td>
                <td style="text-align:center;"><i class="fa-solid fa-magnifying-glass" style="cursor:pointer;" title="Lihat Detail & Nilai"></i></td>
            `;
        });
    }

    function loadPerizinanData() {
        const tableBody = document.querySelector('#perizinan-table tbody');
        tableBody.innerHTML = `<tr><td colspan="7" style="text-align:center;">Memuat data perizinan...</td></tr>`;
        fetchJSON(`${BASE_PATH}api/get_all_perizinan.php`)
            .then(data => {
                if (data.success && data.data.length > 0) {
                    perizinanData = data.data;
                    tableBody.innerHTML = '';
                    perizinanData.forEach((izin, index) => {
                        const row = tableBody.insertRow();
                        const statusOptions = ['Diajukan', 'Disetujui', 'Ditolak'].map(s => `<option value="${s}" ${s === izin.status_izin ? 'selected' : ''}>${s}</option>`).join('');
                        const buktiLink = izin.bukti_file ? `<a href="${BASE_PATH}${izin.bukti_file}" target="_blank" class="action-button primary"><i class="fa-solid fa-file-lines"></i> Bukti</a>` : '<span>Tidak ada</span>';
                        row.innerHTML = `
                            <td style="text-align:center;">${index + 1}</td>
                            <td>${sanitizeHTML(izin.nama_lengkap)}</td>
                            <td style="text-align:center;">${izin.tanggal_izin_formatted || '-'}</td>
                            <td>${sanitizeHTML(izin.jenis_izin)}</td>
                            <td>${sanitizeHTML(izin.keterangan)}</td>
                            <td style="text-align:center;">${buktiLink}</td>
                            <td style="text-align:center;"><select class="status-select" data-id="${izin.id_izin}">${statusOptions}</select></td>
                        `;
                    });
                } else {
                    tableBody.innerHTML = `<tr><td colspan="7" class="no-records"><p>Tidak ada pengajuan izin dari mahasiswa bimbingan.</p></td></tr>`;
                }
            })
            .catch(err => {
                tableBody.innerHTML = `<tr><td colspan="7" class="no-records"><p>${err.message || 'Gagal memuat data perizinan.'}</p></td></tr>`;
            });
    }

    document.getElementById('perizinan-mhs-page').addEventListener('change', async function(e) {
        if (e.target.classList.contains('status-select')) {
            const id_izin = e.target.dataset.id;
            const new_status = e.target.value;
            const confirmed = await showConfirmDialog({
                title: 'Ubah Status Perizinan?',
                text: `Status izin ini akan diubah menjadi "${new_status}".`,
                icon: 'question',
                confirmText: 'Ya, Ubah'
            });
            if (confirmed) {
                fetchJSON(`${BASE_PATH}api/update_status_izin.php`, {
                    method: 'POST', headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id_izin, status_izin: new_status })
                })
                .then(data => {
                    showToast(data.message, data.success ? 'success' : 'error');
                    if (data.success) {
                        const idx = perizinanData.findIndex(i => i.id_izin == id_izin);
                        if (idx !== -1) perizinanData[idx].status_izin = new_status;
                    } else {
                        loadPerizinanData();
                    }
                })
                .catch(err => {
                    showToast(err.message || 'Gagal memperbarui status.', 'error');
                    loadPerizinanData();
                });
            } else {
                const orig = perizinanData.find(i => i.id_izin == id_izin)?.status_izin;
                if (orig) e.target.value = orig;
            }
        }
    });

    function loadPresensiManualData() {
        const tableBody = document.querySelector('#manual-admin-table tbody');
        tableBody.innerHTML = `<tr><td colspan="6" style="text-align:center;">Memuat data...</td></tr>`;
        fetchJSON(`${BASE_PATH}api/get_all_presensi_manual.php`)
            .then(data => {
                if (data.success && data.data.length > 0) {
                    manualData = data.data;
                    tableBody.innerHTML = '';
                    manualData.forEach((item, index) => {
                        const row = tableBody.insertRow();
                        const statusOptions = ['Menunggu', 'Disetujui', 'Ditolak'].map(s => `<option value="${s}" ${s === item.status ? 'selected' : ''}>${s}</option>`).join('');
                        row.innerHTML = `
                            <td style="text-align:center;">${index + 1}</td>
                            <td>${sanitizeHTML(item.nama_lengkap)}</td>
                            <td style="text-align:center;">${item.tanggal_formatted}</td>
                            <td>${sanitizeHTML(item.keterangan)}</td>
                            <td style="text-align:center;"><a href="${BASE_PATH}api/${item.bukti_file}" target="_blank" class="action-button primary"><i class="fa-solid fa-file-lines"></i> Bukti</a></td>
                            <td style="text-align:center;"><select class="status-select-manual" data-id="${item.id_manual}">${statusOptions}</select></td>
                        `;
                    });
                } else {
                    tableBody.innerHTML = `<tr><td colspan="6" class="no-records"><p>Belum ada pengajuan presensi manual.</p></td></tr>`;
                }
            })
            .catch(err => {
                tableBody.innerHTML = `<tr><td colspan="6" class="no-records"><p>${err.message || 'Gagal memuat data.'}</p></td></tr>`;
            });
    }

    document.getElementById('manual-mhs-page').addEventListener('change', async function(e) {
        if (e.target.classList.contains('status-select-manual')) {
            const id = e.target.dataset.id;
            const status = e.target.value;
            const confirmed = await showConfirmDialog({
                title: 'Ubah Status Presensi Manual?',
                text: `Status pengajuan ini akan diubah menjadi "${status}".`,
                icon: 'question',
                confirmText: 'Ya, Ubah'
            });
            if (confirmed) {
                fetchJSON(`${BASE_PATH}api/update_status_manual.php`, {
                    method: 'POST', headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id_manual: id, status })
                })
                .then(data => {
                    showToast(data.message, data.success ? 'success' : 'error');
                    if (data.success) {
                        const idx = manualData.findIndex(i => i.id_manual == id);
                        if (idx !== -1) manualData[idx].status = status;
                    } else {
                        loadPresensiManualData();
                    }
                })
                .catch(err => {
                    showToast(err.message || 'Gagal memperbarui status.', 'error');
                    loadPresensiManualData();
                });
            } else {
                const orig = manualData.find(i => i.id_manual == id)?.status;
                if (orig) e.target.value = orig;
            }
        }
    });

    function showDetailMahasiswaView(id_user) {
        const mhs = mahasiswaData.find(m => m.id_user == id_user);
        if (!mhs) return;
        navigateToPage('detail-mahasiswa');
        pageTitle.textContent = `Penilaian Mahasiswa - ${mhs.nama_lengkap}`;

        const kegiatanHarianHTML = mhs.kegiatanHarian?.length > 0
            ? mhs.kegiatanHarian.map((k, i) => `
                <tr>
                    <td style="text-align:center;">${i + 1}</td>
                    <td>${k.tanggal || '-'}</td>
                    <td>${sanitizeHTML(k.nama_kegiatan) || '-'}</td>
                    <td style="text-align:center;"><input type="number" class="nilai-kegiatan-input" min="0" max="100" data-kegiatan-id="${k.id_kegiatan}" value="${k.nilai_kegiatan ?? ''}" placeholder="0-100" style="width:80px; text-align:center;"></td>
                </tr>`).join('')
            : `<tr><td colspan="4" class="no-records"><p>Belum ada kegiatan harian.</p></td></tr>`;

        let rataRataLaporan = 'N/A';
        if (mhs.laporanMagang?.length > 0) {
            const dinilai = mhs.laporanMagang.filter(l => l.nilai !== null && l.nilai !== '');
            if (dinilai.length > 0) {
                rataRataLaporan = (dinilai.reduce((s, l) => s + parseInt(l.nilai, 10), 0) / dinilai.length).toFixed(2);
            }
        }

        const laporanHTML = mhs.laporanMagang?.length > 0
            ? [...mhs.laporanMagang].sort((a, b) => new Date(b.tanggal_upload) - new Date(a.tanggal_upload)).map(laporan => {
                const statusOptions = ['pending', 'revisi', 'diterima', 'ditolak'].map(s => `<option value="${s}" ${s === laporan.status ? 'selected' : ''}>${s.charAt(0).toUpperCase() + s.slice(1)}</option>`).join('');
                return `<tr>
                    <td style="text-align:center;"><a href="${BASE_PATH}${laporan.file_path}" target="_blank" class="action-button primary"><i class="fa-solid fa-file-lines"></i> Lihat Laporan</a></td>
                    <td style="text-align:center;">${laporan.tanggal_upload || '-'}</td>
                    <td><select class="status-laporan-select" data-laporan-id="${laporan.id_laporan}" style="width:100%;">${statusOptions}</select></td>
                    <td style="text-align:center;"><input type="number" class="nilai-laporan-input" min="0" max="100" data-laporan-id="${laporan.id_laporan}" value="${laporan.nilai ?? ''}" placeholder="0-100" style="width:80px; text-align:center;"></td>
                    <td><input type="text" class="deskripsi-laporan-input" data-laporan-id="${laporan.id_laporan}" value="${sanitizeHTML(laporan.deskripsi_admin || '')}" placeholder="Catatan/revisi..." style="width:100%;"></td>
                </tr>`;
            }).join('')
            : `<tr><td colspan="5" class="no-records"><p>Belum ada laporan magang.</p></td></tr>`;

        const formatDate = (d) => { if (!d) return '-'; const [y, m, day] = d.split('-'); return `${day}-${m}-${y}`; };
        const fotoProfil = mhs.foto_profil ? `${BASE_PATH}${mhs.foto_profil}` : 'https://placehold.co/150x150/f0f0f0/cccccc?text=NO+IMAGE';
        const rekap = mhs.rekapKehadiran || { total_hari_kerja: 0, hadir: 0, izin: 0, tanpa_keterangan: 0, nilai_kehadiran: 0 };

        detailMahasiswaView.innerHTML = `
            <button type="button" class="btn-secondary" id="back-to-list-btn" style="margin-bottom:20px;"><i class="fa-solid fa-arrow-left"></i> Kembali ke Daftar</button>
            <div class="page-container">
                <h3>Profil Mahasiswa Bimbingan</h3>
                <div class="profile-container">
                    <div><img src="${fotoProfil}" alt="Foto Profil" style="width: 110px; height: 110px; border-radius: 50%; object-fit: cover; border: 3px solid var(--primary-color);"></div>
                    <div class="profile-biodata-grid">
                        <p><strong>Nama:</strong> ${sanitizeHTML(mhs.nama_lengkap) || '-'}</p>
                        <p><strong>NIM:</strong> ${sanitizeHTML(mhs.nim) || '-'}</p>
                        <p><strong>Universitas:</strong> ${sanitizeHTML(mhs.universitas) || '-'}</p>
                        <p><strong>Semester:</strong> ${sanitizeHTML(mhs.semester) || '-'}</p>
                        <p><strong>Periode Mulai:</strong> ${formatDate(mhs.periode_mulai)}</p>
                        <p><strong>Periode Selesai:</strong> ${formatDate(mhs.periode_selesai)}</p>
                    </div>
                </div>
            </div>
            <div class="page-container">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:15px;">
                    <div>
                        <h3 style="margin:0;">Penilaian Kehadiran (Otomatis)</h3>
                        <small style="color:var(--text-secondary);">Dihitung otomatis dari presensi & izin disetujui (hanya tanpa keterangan yang mengurangi nilai).</small>
                    </div>
                    <strong>Nilai Kehadiran: <span style="font-size:1.2em; color:var(--primary-color);">${rekap.nilai_kehadiran}</span></strong>
                </div>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Total Hari Kerja</th>
                                <th>Hadir (Real-time / Manual)</th>
                                <th>Izin Disetujui</th>
                                <th>Tanpa Keterangan</th>
                                <th>Nilai Akhir (30%)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td style="text-align:center;">${rekap.total_hari_kerja} hari</td>
                                <td style="text-align:center;">${rekap.hadir} hari</td>
                                <td style="text-align:center;">${rekap.izin} hari</td>
                                <td style="text-align:center; color:${rekap.tanpa_keterangan > 0 ? 'var(--danger-color)' : 'inherit'}; font-weight:${rekap.tanpa_keterangan > 0 ? '600' : 'normal'};">${rekap.tanpa_keterangan} hari</td>
                                <td style="text-align:center; font-weight:700;">${rekap.nilai_kehadiran}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="page-container">
                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <h3>Penilaian Tugas Harian</h3>
                    <strong>Rata-rata: <span id="rata-rata-display" style="font-size:1.2em;">${mhs.nilai_tugas || 'N/A'}</span></strong>
                </div>
                <div class="table-wrapper"><table><thead><tr><th style="width:5%;">No</th><th style="width:20%;">Tanggal</th><th>Nama Kegiatan</th><th style="width:15%;">Nilai</th></tr></thead><tbody>${kegiatanHarianHTML}</tbody></table></div>
                <div style="text-align:right; margin-top:20px;"><button type="button" class="btn-primary" id="simpan-semua-nilai-btn" data-userid="${mhs.id_user}"><i class="fa-solid fa-save"></i> Simpan Nilai Tugas</button></div>
            </div>
            <div class="page-container">
                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <h3>Penilaian Laporan Magang</h3>
                    <strong>Rata-rata: <span id="rata-rata-laporan-display" style="font-size:1.2em;">${rataRataLaporan}</span></strong>
                </div>
                <div class="table-wrapper"><table><thead><tr><th style="width:20%;">File</th><th style="width:18%;">Tanggal Kirim</th><th style="width:15%;">Status</th><th style="width:12%;">Nilai</th><th>Deskripsi/Catatan</th></tr></thead><tbody>${laporanHTML}</tbody></table></div>
                <div style="text-align:right; margin-top:20px;"><button type="button" class="btn-primary" id="simpan-nilai-laporan-btn" data-userid="${mhs.id_user}"><i class="fa-solid fa-save"></i> Simpan Nilai Laporan</button></div>
            </div>
        `;
        document.getElementById('back-to-list-btn').addEventListener('click', () => navigateToPage('daftar-mhs'));
    }

    mahasiswaTableBody.addEventListener('click', (e) => {
        if (e.target.classList.contains('fa-magnifying-glass')) {
            showDetailMahasiswaView(e.target.closest('tr').dataset.id);
        }
    });

    detailMahasiswaView.addEventListener('click', function(e) {
        if (e.target.id === 'simpan-semua-nilai-btn') {
            const userId = e.target.dataset.userid;
            const formData = new FormData();
            formData.append('id_user', userId);
            detailMahasiswaView.querySelectorAll('.nilai-kegiatan-input').forEach(input => {
                formData.append(`scores[${input.dataset.kegiatanId}]`, input.value);
            });
            fetchJSON(`${BASE_PATH}api/update_nilai_kegiatan.php`, { method: 'POST', body: formData })
                .then(data => {
                    showToast(data.message, data.success ? 'success' : 'error');
                    if (data.success) document.getElementById('rata-rata-display').textContent = data.rata_rata_baru ?? 'N/A';
                })
                .catch(err => showToast(err.message || 'Gagal menyimpan nilai tugas.', 'error'));
        }
        if (e.target.id === 'simpan-nilai-laporan-btn') {
            const userId = e.target.dataset.userid;
            const inputs = detailMahasiswaView.querySelectorAll('.nilai-laporan-input');
            if (inputs.length === 0) return;
            const laporanData = Array.from(inputs).map(input => {
                const id = input.dataset.laporanId;
                return {
                    id,
                    nilai: input.value,
                    deskripsi: detailMahasiswaView.querySelector(`.deskripsi-laporan-input[data-laporan-id="${id}"]`).value,
                    status: detailMahasiswaView.querySelector(`.status-laporan-select[data-laporan-id="${id}"]`).value
                };
            });
            fetchJSON(`${BASE_PATH}api/update_nilai_laporan.php`, {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ laporanData })
            })
            .then(data => {
                showToast(data.message, data.success ? 'success' : 'error');
                if (data.success) loadMahasiswaData().then(() => showDetailMahasiswaView(userId));
            })
            .catch(err => showToast(err.message || 'Gagal menyimpan nilai laporan.', 'error'));
        }
    });

    sidebarItems.forEach(item => {
        if (item.dataset.page) item.addEventListener('click', () => navigateToPage(item.dataset.page));
    });
    document.getElementById('logout-btn-pembimbing').addEventListener('click', async () => {
        const confirmed = await showConfirmDialog({
            title: 'Logout dari Sistem?',
            text: 'Sesi Anda akan diakhiri.',
            icon: 'question',
            confirmText: 'Ya, Logout',
            confirmColor: '#EF4444'
        });
        if (confirmed) window.location.href = `${BASE_PATH}api/logout.php`;
    });

    navigateToPage('daftar-mhs');
});