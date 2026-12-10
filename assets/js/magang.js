document.addEventListener('DOMContentLoaded', function() {
    // const BASE_PATH = window.location.pathname.startsWith('/magang3515') ? '/magang3515' : '';
    const BASE_PATH = window.location.pathname.startsWith('/magang3515') ? '/magang3515/' : '/'; 
    const { isDiterimaDanSetuju, butuhKonfirmasi } = window.MAGANG_CONFIG || {
        isDiterimaDanSetuju: false,
        butuhKonfirmasi: false
    };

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

    function checkAccountStatus() {
        if (!isDiterimaDanSetuju) {
            return;
        }

        fetch(`${BASE_PATH}/api/get_current_user_status.php`)
            .then(res => res.json())
            .then(data => {
                if (data.success && data.status_akun !== 'Diterima') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Status Akun Berubah',
                        text: 'Status akun Anda telah diubah oleh admin. Anda akan diarahkan ke halaman login.',
                        confirmButtonColor: '#E684A0',
                        allowOutsideClick: false
                    }).then(() => {
                        window.location.href = `${BASE_PATH}/api/logout.php`;
                    });
                }
            })
            .catch(error => console.error('Gagal mengecek status akun:', error));
    }
    setInterval(checkAccountStatus, 30000);   

    let kegiatanHarianData = [], presensiData = [], kegiatanBulananData = [];
    let harianSortConfig = {
        key: 'tanggal', 
        direction: 'desc'
    };
    
    let harianPagination = {
        currentPage: 1,
        recordsPerPage: 10,
    };
    let presensiPagination = {
        currentPage: 1,
        recordsPerPage: 10,
    };
    let bulananPagination = {
        currentPage: 1,
        recordsPerPage: 10,
    };

    const sidebarMenuItems = document.querySelectorAll('.sidebar-menu-item');
    const mainPages = document.querySelectorAll('.main-page-content');
    const pageTitle = document.getElementById('page-title');
    const pages = {
        'beranda': { title: 'Beranda' },
        'presensi': { title: 'Presensi' },
        'kegiatan-harian': { title: 'Kegiatan Harian' },
        'kegiatan-bulanan': { title: 'Kegiatan Bulanan' },
        'laporan-magang': { title: 'Laporan Magang' },
        'penilaian': { title: 'Penilaian' },
        'profil': { title: 'Profil' }
    };

    function loadKegiatanHarian() {
        fetch(`${BASE_PATH}/api/get_kegiatan.php`)  
            .then(response => {
                if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    kegiatanHarianData = data.data;
                    harianPagination.currentPage = 1;
                    renderHarianTable();  
                } else {
                    console.error('Gagal memuat kegiatan:', data.message);
                    const tableBody = document.querySelector('#kegiatan-harian-table tbody');
                    if(tableBody) tableBody.innerHTML = `<tr class="no-records-row"><td colspan="12"><div class="no-records"><p>Gagal memuat data: ${data.message}</p></div></td></tr>`;
                }
            })
            .catch(error => {
                console.error('Error fetching kegiatan:', error);
                const tableBody = document.querySelector('#kegiatan-harian-table tbody');
                if(tableBody) tableBody.innerHTML = `<tr class="no-records-row"><td colspan="12"><div class="no-records"><p>Gagal memuat data. Periksa koneksi atau path API.</p></div></td></tr>`;
            });
    }

    function handleEditKegiatan(id) {
        const kegiatan = kegiatanHarianData.find(k => k.id_kegiatan == id);
        if (!kegiatan) {
            showToast('Data kegiatan tidak ditemukan!', 'error');
            return;
        }
        const modal = document.getElementById('tambah-kegiatan-modal');
        modal.querySelector('#kegiatan-tanggal')._flatpickr.setDate(kegiatan.tanggal, true, 'Y-m-d');
        modal.querySelector('#kegiatan-nama').value = kegiatan.nama_kegiatan;
        modal.querySelector('#kegiatan-deskripsi').value = kegiatan.deskripsi;
        modal.querySelector('#kegiatan-volume').value = kegiatan.volume;
        modal.querySelector('#kegiatan-satuan').value = kegiatan.satuan;
        modal.querySelector('#kegiatan-durasi').value = kegiatan.durasi;
        modal.querySelector('#kegiatan-pemberi-tugas').value = kegiatan.pemberi_tugas;
        modal.querySelector('#kegiatan-tim-kerja').value = kegiatan.tim_kerja;
        modal.querySelector('#kegiatan-status').value = kegiatan.status_penyelesaian;
        modal.querySelector('h3').textContent = 'Ubah Kegiatan';
        const simpanBtn = modal.querySelector('#simpan-kegiatan-button');
        simpanBtn.textContent = 'Update';
        simpanBtn.dataset.editId = id;
        modal.style.display = 'flex';
    }

    async function handleHapusKegiatan(id) {
        const confirmed = await showConfirmDialog({
            title: 'Hapus Kegiatan?',
            text: 'Apakah Anda yakin ingin menghapus kegiatan ini?',
            icon: 'warning',
            confirmText: 'Ya, Hapus',
            confirmColor: '#EF4444'
        });
        if (!confirmed) return;

        fetch(`${BASE_PATH}/api/delete_kegiatan.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ id_kegiatan: id }),
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast('Kegiatan berhasil dihapus.', 'success');
                loadKegiatanHarian();
            } else {
                showToast('Gagal menghapus kegiatan: ' + data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('Terjadi kesalahan saat menghapus data.', 'error');
        });
    }       
    
    function renderHarianTable() {
        const tableBody = document.querySelector('#kegiatan-harian-table tbody');
        const tableFooter = document.getElementById('kegiatan-table-footer');
        if (!tableBody || !tableFooter) return;
        tableBody.innerHTML = '';

        if (!kegiatanHarianData || kegiatanHarianData.length === 0) {
            tableBody.innerHTML = `<tr class="no-records-row"><td colspan="12"><div class="no-records"><i class="fa-solid fa-list-check"></i><p>Belum ada kegiatan yang dicatat.</p></div></td></tr>`;
            tableFooter.style.display = 'none';
            return;
        }

        tableFooter.style.display = 'flex';
        
        const startIndex = (harianPagination.currentPage - 1) * harianPagination.recordsPerPage;
        const endIndex = startIndex + harianPagination.recordsPerPage;
        const paginatedData = kegiatanHarianData.slice(startIndex, endIndex);
        
        paginatedData.forEach((kegiatan, index) => {
            const row = tableBody.insertRow();
            row.dataset.id = kegiatan.id_kegiatan;  
            row.innerHTML = `
                <td style="text-align:center;">${startIndex + index + 1}</td>
                <td>${kegiatan.tanggal || '-'}</td>
                <td>${kegiatan.nama_kegiatan || '-'}</td>
                <td>${kegiatan.deskripsi || '-'}</td>
                <td style="text-align:center;">${kegiatan.volume || '-'}</td>
                <td>${kegiatan.satuan || '-'}</td>
                <td style="text-align:center;">${kegiatan.durasi || '-'} jam</td>
                <td>${kegiatan.pemberi_tugas || '-'}</td>
                <td>${kegiatan.tim_kerja || '-'}</td>
                <td style="text-align:center;">${kegiatan.status_penyelesaian || '0'}%</td>
                <td class="action-icons" style="text-align:center;">
                    <i class="fa-solid fa-pencil" title="Ubah"></i>
                    <i class="fa-solid fa-trash-can" title="Hapus"></i>
                </td>
            `;
        });
        updateHarianPaginationControls();
    }

    function updateHarianPaginationControls() {
        const pageInfo = document.getElementById('harian-page-info');
        const prevBtn = document.getElementById('harian-prev-btn');
        const nextBtn = document.getElementById('harian-next-btn');

        if (!pageInfo || !prevBtn || !nextBtn) return;

        const totalRecords = kegiatanHarianData.length;
        const totalPages = Math.ceil(totalRecords / harianPagination.recordsPerPage);

        if (totalPages <= 1) {
            if (pageInfo.parentElement.parentElement) pageInfo.parentElement.parentElement.style.display = 'none';
            return;
        }
        
        if (pageInfo.parentElement.parentElement) pageInfo.parentElement.parentElement.style.display = 'flex';
        pageInfo.textContent = `Halaman ${harianPagination.currentPage} dari ${totalPages}`;
        prevBtn.disabled = harianPagination.currentPage === 1;
        nextBtn.disabled = harianPagination.currentPage === totalPages;
    }

    function navigateToPage(pageName) {
        sidebarMenuItems.forEach(i => i.classList.remove('active'));
        mainPages.forEach(p => p.classList.remove('active'));

        const targetItem = document.querySelector(`.sidebar-menu-item[data-page="${pageName}"]`);
        const targetPage = document.getElementById(pageName + '-page');
        
        if (targetItem) targetItem.classList.add('active');
        if (targetPage) targetPage.classList.add('active');
        
        pageTitle.textContent = pages[pageName]?.title || 'Halaman Tidak Ditemukan';
        if (pageName === 'beranda') {
            berandaLogic();
        } else if (pageName === 'kegiatan-harian') {
            loadKegiatanHarian();
        }            
        if (pages[pageName]?.init) {
            pages[pageName].init();
        }
    }

    function loadKegiatanBulanan(month) {
        const formattedMonth = `${month.getFullYear()}-${String(month.getMonth() + 1).padStart(2, '0')}`;
        const tableBody = document.querySelector('#kegiatan-bulanan-table tbody');
        if (!tableBody) return;
        fetch(`${BASE_PATH}/api/get_kegiatan_bulanan.php?bulan=${formattedMonth}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    kegiatanBulananData = data.data;
                    bulananPagination.currentPage = 1;
                    renderBulananTable();
                } else {
                    tableBody.innerHTML = `<tr class="no-records-row"><td colspan="5"><div class="no-records"><p>Gagal memuat data.</p></div></td></tr>`;
                }
            })
            .catch(error => {
                console.error('Error fetching data bulanan:', error);
                tableBody.innerHTML = `<tr class="no-records-row"><td colspan="5"><div class="no-records"><p>Gagal memuat data bulanan. Periksa koneksi/API.</p></div></td></tr>`;
            });
    }

    function renderBulananTable() {
        const tableBody = document.querySelector('#kegiatan-bulanan-table tbody');
        const tableFooter = document.getElementById('kegiatan-bulanan-footer');
        if (!tableBody || !tableFooter) return;
        tableBody.innerHTML = '';

        if (!kegiatanBulananData || kegiatanBulananData.length === 0) {
            tableBody.innerHTML = `<tr class="no-records-row"><td colspan="5"><div class="no-records"><i class="fa-solid fa-calendar-xmark"></i><p>Tidak ada kegiatan yang tercatat di bulan ini.</p></div></td></tr>`;
            tableFooter.style.display = 'none';
        } else {
            tableFooter.style.display = 'flex';
            
            const startIndex = (bulananPagination.currentPage - 1) * bulananPagination.recordsPerPage;
            const endIndex = startIndex + bulananPagination.recordsPerPage;
            const paginatedData = kegiatanBulananData.slice(startIndex, endIndex);

            paginatedData.forEach((kegiatan, index) => {
                const row = tableBody.insertRow();
                row.innerHTML = `
                    <td style="text-align:center;">${startIndex + index + 1}</td>
                    <td>${kegiatan.nama_kegiatan}</td>
                    <td style="text-align:center;">${kegiatan.satuan}</td>
                    <td style="text-align:center;">${kegiatan.realisasi_volume || 0}</td>
                    <td style="text-align:center;">${kegiatan.total_durasi || 0}</td>
                `;
            });
            updateBulananPaginationControls();
        }
    }

    function updateBulananPaginationControls() {
        const pageInfo = document.getElementById('bulanan-page-info');
        const prevBtn = document.getElementById('bulanan-prev-btn');
        const nextBtn = document.getElementById('bulanan-next-btn');

        if (!pageInfo || !prevBtn || !nextBtn) return;

        const totalRecords = kegiatanBulananData.length;
        const totalPages = Math.ceil(totalRecords / bulananPagination.recordsPerPage);

        if (totalPages <= 1) {
            if (pageInfo.parentElement.parentElement) pageInfo.parentElement.parentElement.style.display = 'none';
            return;
        }
        
        if (pageInfo.parentElement.parentElement) pageInfo.parentElement.parentElement.style.display = 'flex';
        pageInfo.textContent = `Halaman ${bulananPagination.currentPage} dari ${totalPages}`;
        prevBtn.disabled = bulananPagination.currentPage === 1;
        nextBtn.disabled = bulananPagination.currentPage === totalPages;
    }

    sidebarMenuItems.forEach(item => {
        item.addEventListener('click', function() {
            const pageName = this.dataset.page;
            if (!pageName) {
                const submenu = this.nextElementSibling;
                if (submenu && submenu.classList.contains('sidebar-submenu')) {
                    submenu.style.display = submenu.style.display === 'block' ? 'none' : 'block';
                }
                return;
            }
            mainPages.forEach(p => p.classList.remove('active'));
            const targetPage = document.getElementById(pageName + '-page');
            if (targetPage) {
                targetPage.classList.add('active');
            }
            sidebarMenuItems.forEach(i => i.classList.remove('active'));
            this.classList.add('active');
            pageTitle.textContent = this.textContent.trim();
            if (pageName === 'kegiatan-harian') {
                loadKegiatanHarian();
            } else if (pageName === 'kegiatan-bulanan') {
                kegiatanBulananLogic();
            }             
        });
    });

    const injectHTML = () => {
        const berandaPage = document.getElementById('beranda-page');
        if (berandaPage) berandaPage.innerHTML = `
            <h2 class="welcome-title">Selamat Datang, <span id="beranda-user-name">Mahasiswa</span>!</h2>
            <div class="shortcut-cards">
                <a href="#" class="shortcut-card" data-shortcut="presensi">
                    <div class="shortcut-card__icon-wrapper"><i class="fa-solid fa-clock"></i></div>
                    <h3>Presensi</h3>
                    <p>Tandai kehadiran magang Anda</p>
                </a>
                <a href="#" class="shortcut-card" data-shortcut="kegiatan-harian">
                    <div class="shortcut-card__icon-wrapper"><i class="fa-solid fa-calendar-day"></i></div>
                    <h3>Catatan Kegiatan</h3>
                    <p>Catat kegiatan harian Anda</p>
                </a>
                <a href="#" class="shortcut-card" data-shortcut="laporan-magang">
                    <div class="shortcut-card__icon-wrapper"><i class="fa-solid fa-file-signature"></i></div>
                    <h3>Laporan Magang</h3>
                    <p>Upload laporan akhir magang</p>
                </a>
            </div>`;     

        const presensiPage = document.getElementById('presensi-page');
        if (presensiPage) presensiPage.innerHTML = `
            <div class="tabs">
                <div class="tab-item active" data-tab="realtime-content">Presensi Real-time</div>
                <div class="tab-item" data-tab="manual-content">Ajukan Presensi Manual</div>
                <div class="tab-item" data-tab="perizinan-content">Ajukan Perizinan</div>
            </div>

            <div id="realtime-content" class="tab-content active">
                <div class="page-container">
                    <div class="presensi-grid">
                        <div class="presensi-grid__waktu">
                            <h2 id="realtime-clock">00:00:00</h2>
                            <p id="presensi-realtime-date" style="color:var(--font-color-light); margin-top:0;">Memuat tanggal...</p>
                            
                            <div id="alert-box-location" class="alert-box" style="margin-bottom: 20px;">
                                <i class="fa-solid fa-location-crosshairs"></i> Mengecek lokasi Anda...
                            </div>

                            <button id="tandaiButton" class="btn-primary" disabled>
                                <i class="fa-solid fa-spinner fa-spin"></i> Memuat...
                            </button>
                        </div>

                        <div class="presensi-grid__lokasi">
                            <p style="font-weight: 500; color: var(--font-color-light); max-height:400px ;margin-bottom:15px;"></p>
                            <div class="map-container">
                                <iframe id="map-frame" width="100%" height="100%" frameborder="0" style="border:0;" allowfullscreen="" aria-hidden="false" tabindex="0"></iframe>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="page-container">
                    <h3>Riwayat Kehadiran</h3>
                    <div class="table-wrapper">
                        <table id="attendanceTable" style="min-width:600px;">
                            <thead><tr><th>Tanggal</th><th>Datang</th><th>Pulang</th><th>Status</th><th>Durasi Kerja</th></tr></thead>
                            <tbody></tbody>
                        </table>
                    </div>
                    <div class="table-footer" id="presensi-table-footer" style="display: none;">
                        <div class="pagination-controls"><span>Data per halaman:</span><select id="presensi-rpp-select"><option value="10">10</option><option value="25">25</option><option value="50">50</option></select></div>
                        <div class="pagination-controls"><span id="presensi-page-info">Halaman 1 dari 1</span><div class="pagination-nav"><button id="presensi-prev-btn"><i class="fa-solid fa-chevron-left"></i></button><button id="presensi-next-btn"><i class="fa-solid fa-chevron-right"></i></button></div></div>
                    </div>
                </div>
            </div>
            
            <div id="manual-content" class="tab-content">
                <div class="page-container"><h3>Form Pengajuan Presensi Manual</h3><p>Gunakan form ini jika Anda lupa melakukan presensi real-time (datang/pulang).</p><div class="form-group"><label>Tanggal</label><input type="text" id="manual-tanggal" placeholder="Pilih tanggal..."></div><div class="form-group"><label for="manual-keterangan">Keterangan</label><select id="manual-keterangan"><option value="" disabled selected>Pilih jenis keterangan</option><option value="Sistem Error">Sistem Error</option><option value="Tugas Luar Kantor">Tugas Luar Kantor</option><option value="Perangkat Bermasalah">Perangkat Bermasalah</option><option value="Lainnya">Lainnya</option></select></div><div class="form-group"><label>Bukti Pendukung (Screenshot, dll)</label><input type="file" id="manual-bukti"></div><div style="text-align:right;"><button class="btn-primary" id="kirim-manual-btn">Kirim Pengajuan</button></div></div>
                <div class="page-container"><h3>Riwayat Pengajuan Manual</h3><div class="table-wrapper"><table id="manual-table"><thead><tr><th>No</th><th>Tanggal</th><th>Keterangan</th><th>Bukti</th><th>Status</th><th>Aksi</th></tr></thead><tbody></tbody></table></div></div>
            </div>
            <div id="perizinan-content" class="tab-content">
                <div class="page-container"><h3>Form Pengajuan Izin</h3><p>Gunakan form ini untuk mengajukan izin tidak masuk (sakit, urusan keluarga, dll).</p><div class="form-group"><label for="tanggal-izin">Tanggal Izin</label><input type="text" id="tanggal-izin" placeholder="Pilih tanggal..."></div><div class="form-group"><label for="jenis-izin">Jenis Izin</label><select id="jenis-izin"><option value="" disabled selected>Pilih jenis perizinan</option><option>Hari Libur Nasional dan Cuti Bersama</option><option>Sakit dengan rawat inap</option><option>Dispensasi dari Direktur</option><option>Izin karena keperluan penting</option><option>Sakit dengan rawat jalan</option></select></div><div class="form-group"><label for="keterangan-izin">Keterangan</label><textarea id="keterangan-izin" rows="3" placeholder="Jelaskan alasan izin Anda..."></textarea></div><div class="form-group"><label for="bukti-izin">Bukti Pendukung (opsional)</label><input type="file" id="bukti-izin"></div><div style="text-align:right;"><button id="kirimIzinButton" class="btn-primary">Kirim Permohonan Izin</button></div></div>
               <div class="page-container"><h3>Riwayat Perizinan</h3><div class="table-wrapper"><table id="izinTable" style="min-width:600px;"><thead><tr><th>No</th><th>Tanggal</th><th>Jenis</th><th>Keterangan</th><th>Bukti</th><th>Status</th></tr></thead><tbody></tbody></table></div></div>
            </div>`;

        const kegiatanHarianPage = document.getElementById('kegiatan-harian-page');
        if (kegiatanHarianPage) kegiatanHarianPage.innerHTML = `
            <div class="page-container">
                <div class="page-header-controls" style="margin-bottom: 20px;">
                     <button class="btn-primary" id="tambah-kegiatan-button"><i class="fa-solid fa-plus"></i> Tambah Kegiatan</button>
                </div>
                <div class="table-wrapper">
                    <table id="kegiatan-harian-table">
                        <thead>
                            <tr>
                                <th rowspan="2">No</th><th rowspan="2" class="sortable" data-sort="tanggal">Tanggal</th><th rowspan="2" class="sortable" data-sort="nama_kegiatan">Nama Kegiatan</th><th rowspan="2">Deskripsi</th>
                                <th colspan="2">Kuantitas</th><th rowspan="2" class="sortable" data-sort="durasi">Durasi</th><th rowspan="2" class="sortable" data-sort="pemberi_tugas">Pemberi Tugas</th>
                                <th rowspan="2">Tim Kerja</th><th rowspan="2" class="sortable" data-sort="status_penyelesaian">Penyelesaian</th><th rowspan="2">Aksi</th>
                            </tr>
                            <tr><th>Volume</th><th>Satuan</th></tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
                <div class="table-footer" id="kegiatan-table-footer" style="display: none;">
                    <div class="pagination-controls">
                        <span>Data per halaman:</span>
                        <select id="harian-rpp-select">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                        </select>
                    </div>
                    <div class="pagination-controls">
                        <span id="harian-page-info">Halaman 1 dari 1</span>
                        <div class="pagination-nav">
                            <button id="harian-prev-btn"><i class="fa-solid fa-chevron-left"></i></button>
                            <button id="harian-next-btn"><i class="fa-solid fa-chevron-right"></i></button>
                        </div>
                    </div>
                </div>
            </div>`;

        const kegiatanBulananPage = document.getElementById('kegiatan-bulanan-page');
        if (kegiatanBulananPage) kegiatanBulananPage.innerHTML = `
            <div class="page-container">
                <div class="page-header-controls" style="display: flex; gap: 15px; align-items: center;">
                    <label for="month-picker" style="font-weight: bold;">Pilih Bulan:</label>
                    <input type="text" id="month-picker" placeholder="Pilih bulan dan tahun...">
                </div>
                <div class="table-wrapper">
                    <table id="kegiatan-bulanan-table">
                        <thead>
                            <tr>
                                <th style="width: 5%;">No</th><th>Nama Kegiatan</th><th>Satuan</th>
                                <th>Realisasi (Volume)</th><th>Total Durasi (Jam)</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
                <div class="table-footer" id="kegiatan-bulanan-footer" style="display: none;">
                    <div class="pagination-controls">
                        <span>Data per halaman:</span>
                        <select id="bulanan-rpp-select">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                        </select>
                    </div>
                    <div class="pagination-controls">
                        <span id="bulanan-page-info">Halaman 1 dari 1</span>
                        <div class="pagination-nav">
                            <button id="bulanan-prev-btn"><i class="fa-solid fa-chevron-left"></i></button>
                            <button id="bulanan-next-btn"><i class="fa-solid fa-chevron-right"></i></button>
                        </div>
                    </div>
                </div>
            </div>`;     

        const laporanMagangPage = document.getElementById('laporan-magang-page');
        if (laporanMagangPage) laporanMagangPage.innerHTML = `<div class="page-container"><h3>Laporan Magang</h3><div class="form-group"><label for="laporan-tanggal">Tanggal Pengumpulan</label><input type="text" id="laporan-tanggal" readonly style="background-color: #f0f0f0; cursor: not-allowed;"></div><div class="form-group"><label for="laporan-file">File Laporan</label><div class="drop-zone" id="laporan-drop-zone"><input type="file" class="drop-zone__input" id="laporan-file-input"><i class="fa-solid fa-file-arrow-up drop-zone__icon"></i><p class="drop-zone__text">Tarik file ke sini atau klik untuk memilih file</p><small>File tidak boleh melebihi 20MB</small></div></div><div style="text-align: right;"><button class="btn-primary" id="kirim-laporan-btn">Kirim</button></div></div><div class="page-container"><h3>Riwayat Pengumpulan Laporan</h3><div class="table-wrapper"><table id="laporan-table"><thead><tr><th>Tanggal Kirim</th><th>Nama File</th><th>Status</th><th>Nilai</th><th>Deskripsi Admin</th><th>Aksi</th></tr></thead><tbody><tr class="no-records-row"><td colspan="6"><div class="no-records"><i class="fa-solid fa-file-zipper"></i><p>Belum ada laporan yang dikumpulkan</p></div></td></tr></tbody></table></div></div>`;

        const penilaianPage = document.getElementById('penilaian-page');
        if (penilaianPage) penilaianPage.innerHTML = `<div class="page-container"><h3>Penilaian Magang</h3><div class="table-wrapper"><table id="penilaian-table" style="min-width: 600px;"><thead><tr><th>Komponen Penilaian</th><th style="text-align:center;">Bobot</th><th style="text-align:center;">Nilai</th><th style="text-align:center;">Skor</th></tr></thead><tbody><tr><td>Penilaian Kehadiran</td><td style="text-align:center;">30%</td><td style="text-align:center;" id="nilai-kehadiran">-</td><td style="text-align:center;" id="skor-kehadiran">-</td></tr><tr><td>Laporan Magang</td><td style="text-align:center;">40%</td><td style="text-align:center;" id="nilai-laporan">-</td><td style="text-align:center;" id="skor-laporan">-</td></tr><tr><td>Penilaian Pemberi Tugas (Rata-rata Kegiatan)</td><td style="text-align:center;">30%</td><td style="text-align:center;" id="nilai-tugas">-</td><td style="text-align:center;" id="skor-tugas">-</td></tr><tr style="font-weight: bold; background-color: #f9f9f9;"><td colspan="3" style="text-align:right;">SKOR AKHIR</td><td style="text-align:center;" id="skor-akhir">-</td></tr></tbody></table></div></div>`;

        document.getElementById('profil-page').innerHTML = `<div class="page-container"><div id="confirmation-container" style="display: none; margin-bottom: 25px;"><div class="confirmation-box"><h4><i class="fa-solid fa-triangle-exclamation"></i> Konfirmasi Perubahan Periode</h4><p>Admin telah mengubah periode magang yang Anda ajukan. Mohon periksa detail di bawah dan berikan konfirmasi Anda.</p><div class="buttons"><button class="btn-primary btn-success" id="btn-setuju-periode"><i class="fa-solid fa-check"></i> Setuju & Lanjutkan</button><button class="btn-primary btn-danger" id="btn-tolak-periode"><i class="fa-solid fa-times"></i> Saya Tidak Setuju</button></div></div></div><h3>Profil Mahasiswa</h3><div class="profile-container"><div class="profile-picture-section"><div class="profile-picture-wrapper" id="pfp-wrapper"><img src="https://placehold.co/150" alt="Foto Profil" id="pfp-image"><div class="overlay"><i class="fa-solid fa-camera"></i></div></div><input type="file" id="pfp-input" style="display:none;" accept="image/*"><p style="font-weight:bold;" id="profile-name-display">Nama Mahasiswa</p><small style="color:#666;" id="profile-nim-display">NIM Mahasiswa</small></div><div class="profile-biodata-section"><div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 20px;"><h4>Biodata</h4><div><button class="btn-primary btn-secondary" id="edit-biodata-btn"><i class="fa-solid fa-pencil"></i> Edit Biodata</button><button class="btn-primary" id="simpan-biodata-btn" style="display:none;"><i class="fa-solid fa-save"></i> Simpan</button></div></div><div class="profile-biodata-grid"><div class="form-group" style="grid-column: span 2;"><label>Nama Lengkap</label><input type="text" id="bio-nama" value="Nama Mahasiswa" disabled></div><div class="form-group"><label>NIM</label><input type="text" id="bio-nim" value="222212926" disabled></div><div class="form-group"><label>Jenis Kelamin</label><select id="bio-gender" disabled><option>Laki-laki</option><option>Perempuan</option></select></div><div class="form-group"><label>Semester</label><input type="text" id="bio-semester" value="8" disabled></div><div class="form-group"><label>Universitas Asal</label><input type="text" id="bio-univ" value="Politeknik Statistika STIS" disabled></div><div class="form-group"><label>Periode Mulai</label><input type="text" id="bio-periode-mulai" placeholder="Belum diatur" disabled></div><div class="form-group"><label>Periode Selesai</label><input type="text" id="bio-periode-selesai" placeholder="Belum diatur" disabled></div></div></div></div></div>    <div class="page-container" id="feedback-container" style="display: none;"><h3><i class="fa-solid fa-message" style="margin-right: 8px;"></i> Catatan dari Admin</h3><p id="feedback-content" style="background: var(--primary-bg); color: var(--primary-color); padding: 15px; border-radius: 8px; border-left: 4px solid var(--primary-color); font-style: italic; box-shadow: 0 4px 15px rgba(167, 121, 233, 0.2);"></p></div><div class="page-container"><div style="display:flex; justify-content:space-between; align-items:center;"><h3>Dokumen Pendukung</h3><button class="btn-primary" id="tambah-dokumen-btn"><i class="fa-solid fa-plus"></i> Tambah Dokumen</button></div><div class="table-wrapper"><table id="dokumen-table" style="min-width: 600px;"><thead><tr><th>Nama Dokumen</th><th>Deskripsi</th><th>File</th><th>Aksi</th></tr></thead><tbody><tr class="no-records-row"><td colspan="4"><div class="no-records"><i class="fa-solid fa-file-zipper"></i><p>Belum ada dokumen</p></div></td></tr></tbody></table></div></div>`;
        document.getElementById('tambah-kegiatan-modal').innerHTML = `<div class="modal-content"><div class="modal-header"><h3>Tambah Kegiatan</h3><button class="modal-close">×</button></div><div class="modal-body"><div class="form-group"><label>Tanggal</label><input type="text" id="kegiatan-tanggal" placeholder="Pilih tanggal kegiatan..."></div><div class="form-group"><label>Nama Kegiatan</label><input type="text" id="kegiatan-nama" placeholder="Masukkan nama kegiatan..."></div><div class="form-group"><label>Deskripsi</label><textarea id="kegiatan-deskripsi" placeholder="Deskripsi kegiatan yang dilakukan"></textarea></div><div class="form-group"><label>Volume</label><input type="number" min="0" id="kegiatan-volume" class="numeric-input" placeholder="Isikan dalam angka"></div><div class="form-group"><label>Satuan</label><input type="text" id="kegiatan-satuan" placeholder="Contoh: dokumen, baris, responden"></div><div class="form-group"><label>Durasi</label><input type="number" min="0" id="kegiatan-durasi" class="numeric-input" placeholder="Durasi kegiatan dalam jam"></div><div class="form-group"><label>Pemberi Tugas</label><input type="text" id="kegiatan-pemberi-tugas" placeholder="Jabatan dalam tim kerja"></div><div class="form-group"><label>Tim Kerja</label><select id="kegiatan-tim-kerja"><option value="" disabled selected>Pilih Tim/Unit...</option><option value="Tim Kerja Sub Bagian Umum">Tim Kerja Sub Bagian Umum</option><option value="Tim Kerja Statistik Distribusi dan Harga">Tim Kerja Statistik Distribusi dan Harga</option><option value="Tim Kerja Keuangan Teknologi Informasi dan Pariwisata">Tim Kerja Keuangan Teknologi Informasi dan Pariwisata</option><option value="Tim Kerja Statistik Produksi">Tim Kerja Statistik Produksi</option><option value="Tim Kerja Statistik Sosial">Tim Kerja Statistik Sosial</option><option value="Tim Pengolahan dan TI">Tim Pengolahan dan TI</option><option value="Tim Diseminasi Statistik">Tim Diseminasi Statistik</option><option value="Tim Pembinaan Statistik Sektoral">Tim Pembinaan Statistik Sektoral</option><option value="Tim Kerja Neraca Wilayah dan Analisis Statistik">Tim Kerja Neraca Wilayah dan Analisis Statistik</option><option value="Tim Kerja ZI/RB">Tim Kerja ZI/RB</option><option value="Tim SAKIP">Tim SAKIP</option><option value="Unit Pendukung PPID">Unit Pendukung PPID</option><option value="Tim Pengendalian Gratifikasi">Tim Pengendalian Gratifikasi</option><option value="Tim Pelaksana SPIP">Tim Pelaksana SPIP</option><option value="Tim Penanganan Pengaduan Masyarakat dan Whistleblowingsystem (WBS)">Tim Penanganan Pengaduan Masyarakat dan Whistleblowingsystem (WBS)</option><option value="Lainnya">Lainnya</option></select></div><div class="form-group"><label>Status Penyelesaian</label><input type="number" min="0" max="100" id="kegiatan-status" class="numeric-input" placeholder="Status penyelesaian kegiatan dalam persen"></div></div><div class="modal-footer"><button class="btn-secondary modal-cancel">Batal</button><button class="btn-primary" id="simpan-kegiatan-button">Simpan</button></div></div>`;
        document.getElementById('ubah-bulanan-modal').innerHTML = `<div class="modal-content"><div class="modal-header"><h3>Ubah Data Kegiatan Bulanan</h3><button class="modal-close">×</button></div><div class="modal-body"><div class="form-group"><label>Nama Kegiatan</label><input type="text" id="bulanan-uraian" readonly></div><div class="form-group"><label>Satuan</label><input type="text" id="bulanan-satuan" readonly></div><div class="form-group"><label>Target</label><input type="text" id="bulanan-target" class="numeric-input"></div><div class="form-group"><label>Realisasi</label><input type="text" id="bulanan-realisasi" class="numeric-input" readonly></div></div><div class="modal-footer"><button class="btn-secondary modal-cancel">Batal</button><button class="btn-primary" id="simpan-bulanan-button">Simpan</button></div></div>`;
        document.getElementById('tambah-dokumen-modal').innerHTML = `<div class="modal-content"><div class="modal-header"><h3>Tambah Dokumen Pendukung</h3><button class="modal-close">×</button></div><div class="modal-body"><form id="dokumen-form"><div class="form-group"><label>Nama Dokumen</label><input type="text" id="dokumen-nama" placeholder="Contoh: Surat Pengantar Kampus"></div><div class="form-group"><label>Deskripsi</label><textarea id="dokumen-deskripsi" placeholder="Deskripsi singkat mengenai dokumen"></textarea></div><div class="form-group"><label>Upload File</label><input type="file" id="dokumen-file"></div></form></div><div class="modal-footer"><button class="btn-secondary modal-cancel">Batal</button><button class="btn-primary" id="simpan-dokumen-btn">Simpan</button></div></div>`;        

        if (berandaPage) {
            berandaPage.addEventListener('click', (e) => {
                const shortcut = e.target.closest('.shortcut-card');
                if (shortcut) {
                    e.preventDefault();
                    const page = shortcut.dataset.shortcut;
                    navigateToPage(page);
                }
            });   
        }
    };       
    injectHTML();             

    const presensiLogic = () => {
        const presensiPage = document.getElementById('presensi-page');
        if (!presensiPage) return;
        const presensiTabs = presensiPage.querySelectorAll('.tab-item');
        presensiTabs.forEach(tab => {
            tab.addEventListener('click', function(){
                if(this.classList.contains('active')) return;
                const targetId = this.dataset.tab;
                presensiPage.querySelectorAll('.tab-item').forEach(t => t.classList.remove('active'));
                presensiPage.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
                this.classList.add('active');
                const targetContent = document.getElementById(targetId);
                if (targetContent) {
                    targetContent.classList.add('active');
                }
            });
        });
        const clockElement = document.getElementById('realtime-clock');
        const dateElement = document.getElementById('presensi-realtime-date');
        const tandaiButton = document.getElementById('tandaiButton');
        const mapFrame = document.getElementById('map-frame');
        const alertBox = document.querySelector('#realtime-content .alert-box');
        let todayPresensi = null;
        let isLocationAllowed = false;
        let deviceMode = 'unknown';
        
        if (!clockElement || !dateElement || !tandaiButton || !mapFrame || !alertBox) return;

        const isMobileDevice = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);

        function syncButtonState() {
            if (!isLocationAllowed) {
                tandaiButton.disabled = true;
                return;
            }
            if (todayPresensi && todayPresensi.waktu_pulang !== null) {
                tandaiButton.innerHTML = '<i class="fa-solid fa-check-double"></i> Sudah Presensi Hari Ini';
                tandaiButton.dataset.action = 'selesai';
                tandaiButton.disabled = true;
            } else if (todayPresensi) {
                tandaiButton.innerHTML = '<i class="fa-solid fa-right-from-bracket"></i> Tandai Pulang';
                tandaiButton.dataset.action = 'pulang';
                tandaiButton.disabled = false;
            } else {
                tandaiButton.innerHTML = '<i class="fa-solid fa-right-to-bracket"></i> Tandai Datang';
                tandaiButton.dataset.action = 'datang';
                tandaiButton.disabled = false;
            }
        }

        function loadAndRenderPresensi() {
            fetch(`${BASE_PATH}/api/get_presensi.php`)
                .then(response => {
                    if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        presensiData = data.data;
                        presensiPagination.currentPage = 1;
                        renderPresensiTable();
                        const today = new Date().toISOString().split('T')[0];
                        todayPresensi = presensiData.find(p => p.tanggal === today) || null;
                    } else {
                        presensiData = [];
                        renderPresensiTable();
                        todayPresensi = null;
                    }
                    syncButtonState();
                })
                .catch(error => {
                    console.error("Error fetching presensi data:", error);
                    const attendanceTableBody = document.querySelector('#attendanceTable tbody');
                    if(attendanceTableBody) attendanceTableBody.innerHTML = `<tr class="no-records-row"><td colspan="5"><div class="no-records"><p>Gagal memuat riwayat presensi.</p></div></td></tr>`;
                });
        }

        function renderPresensiTable() {
            const tableBody = document.querySelector('#attendanceTable tbody');
            const tableFooter = document.getElementById('presensi-table-footer');
            if (!tableBody || !tableFooter) return;
            tableBody.innerHTML = '';
            if (!presensiData || presensiData.length === 0) {
                tableBody.innerHTML = `<tr class="no-records-row"><td colspan="5"><div class="no-records"><i class="fa-solid fa-list-check"></i><p>Belum ada data presensi</p></div></td></tr>`;
                tableFooter.style.display = 'none';
                return;
            }
            tableFooter.style.display = 'flex';
            const startIndex = (presensiPagination.currentPage - 1) * presensiPagination.recordsPerPage;
            const endIndex = startIndex + presensiPagination.recordsPerPage;
            const paginatedData = presensiData.slice(startIndex, endIndex);
            paginatedData.forEach(presensi => {
                const row = tableBody.insertRow();
                let durasiText = '-';
                if (presensi.waktu_datang && presensi.waktu_pulang) {
                    const datang = new Date(`1970-01-01T${presensi.waktu_datang}`);
                    const pulang = new Date(`1970-01-01T${presensi.waktu_pulang}`);
                    const diffMs = pulang - datang;
                    const diffHours = (diffMs / 3600000).toFixed(2);
                    durasiText = `${diffHours} jam`;
                } 
                let statusClass = 'pending';
                const statusTextLower = (presensi.status_kehadiran || '').toLowerCase();
                if (statusTextLower.includes('tepat')) statusClass = 'tepat-waktu';
                else if (statusTextLower.includes('terlambat')) statusClass = 'terlambat';
                row.innerHTML = `
                    <td>${presensi.tanggal_formatted || '-'}</td>
                    <td>${presensi.waktu_datang || '-'}</td>
                    <td>${presensi.waktu_pulang || '-'}</td>
                    <td><span class="status ${statusClass}">${presensi.status_kehadiran || '-'}</span></td>
                    <td>${durasiText}</td>
                `;
            });
            updatePresensiPaginationControls();
        }

        function updatePresensiPaginationControls() {
            const pageInfo = document.getElementById('presensi-page-info');
            const prevBtn = document.getElementById('presensi-prev-btn');
            const nextBtn = document.getElementById('presensi-next-btn');
            if (!pageInfo) return;
            const totalRecords = presensiData.length;
            const totalPages = Math.ceil(totalRecords / presensiPagination.recordsPerPage);

            const footer = pageInfo.closest('.table-footer');
            if (totalPages <= 1) {
                if (footer) footer.style.display = 'none';
                return;
            }   
            if (footer) footer.style.display = 'flex';
            pageInfo.textContent = `Halaman ${presensiPagination.currentPage} dari ${totalPages}`;
            prevBtn.disabled = presensiPagination.currentPage === 1;
            nextBtn.disabled = presensiPagination.currentPage === totalPages;
        }

        function updateTime() {
            const now = new Date();
            dateElement.textContent = now.toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
            clockElement.textContent = now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        }
        setInterval(updateTime, 1000);
        updateTime();

        function calculateDistance(lat1, lon1, lat2, lon2) {
            const R = 6371;
            const dLat = (lat2 - lat1) * Math.PI / 180;
            const dLon = (lon2 - lon1) * Math.PI / 180;
            const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) + Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) * Math.sin(dLon / 2) * Math.sin(dLon / 2);
            return R * (2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));
        }
        const officeLat = -7.448259595396038;
        const officeLon = 112.70390921651996;
        const toleranceDistance = 2.0;

        function allowDesktopFallback(reasonText) {
            deviceMode = 'desktop';
            isLocationAllowed = true;
            mapFrame.src = `https://maps.google.com/maps?q=${officeLat},${officeLon}&z=16&output=embed`;
            alertBox.style.cssText = "background-color: var(--success-bg); border-color: var(--success-color); color: var(--success-color);";
            alertBox.innerHTML = `<i class="fa-solid fa-desktop"></i> ${reasonText}`;
            syncButtonState();
        }

        if (!navigator.geolocation) {
            if (!isMobileDevice) {
                allowDesktopFallback('Perangkat PC/Desktop terdeteksi — Presensi diizinkan');
            } else {
                alertBox.innerHTML = `Browser Anda tidak mendukung GPS.`;
                tandaiButton.disabled = true;
            }
        } else {
            navigator.geolocation.getCurrentPosition((position) => {
                const { latitude, longitude, accuracy } = position.coords;
                const distance = calculateDistance(latitude, longitude, officeLat, officeLon);

                if (isMobileDevice) {
                    deviceMode = 'mobile_gps';
                    mapFrame.src = `https://maps.google.com/maps?q=${latitude},${longitude}&z=15&output=embed`;
                    if (distance > toleranceDistance) {
                        isLocationAllowed = false;
                        alertBox.style.cssText = "background-color: var(--danger-bg); border-color: var(--danger-color); color: var(--danger-color);";
                        alertBox.innerHTML = `Anda di luar lokasi magang (${distance.toFixed(2)} km)`;
                    } else {
                        isLocationAllowed = true;
                        alertBox.style.cssText = "background-color: var(--success-bg); border-color: var(--success-color); color: var(--success-color);";
                        alertBox.innerHTML = `Anda di dalam lokasi magang (${distance.toFixed(2)} km)`;
                    }
                    syncButtonState();
                } else {
                    if (distance <= toleranceDistance) {
                        deviceMode = 'desktop_gps';
                        isLocationAllowed = true;
                        mapFrame.src = `https://maps.google.com/maps?q=${latitude},${longitude}&z=16&output=embed`;
                        alertBox.style.cssText = "background-color: var(--success-bg); border-color: var(--success-color); color: var(--success-color);";
                        alertBox.innerHTML = `Anda di dalam lokasi magang (${distance.toFixed(2)} km)`;
                        syncButtonState();
                    } else {
                        allowDesktopFallback(`Perangkat PC/Desktop terdeteksi (akurasi IP ±${Math.round(accuracy)}m) — Presensi diizinkan`);
                    }
                }
            }, () => {  
                if (!isMobileDevice) {
                    allowDesktopFallback('Perangkat PC/Desktop terdeteksi — Presensi diizinkan');
                } else {
                    isLocationAllowed = false;
                    alertBox.style.cssText = "background-color: var(--danger-bg); border-color: var(--danger-color); color: var(--danger-color);";
                    alertBox.innerHTML = `Tidak dapat mengakses lokasi GPS Anda. Mohon aktifkan izin lokasi di HP.`;
                    syncButtonState();
                }
            }, { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 });
        }

        tandaiButton.addEventListener('click', function() {
            const action = this.dataset.action;
            if (!action || action === 'selesai') {
                return;
            }

            const now = new Date();
            const timeString = now.toLocaleTimeString('it-IT', { hour12: false });
            const formData = new FormData();
            formData.append('device_mode', deviceMode);

            if (action === 'datang') {
                const hours = now.getHours();
                const minutes = now.getMinutes();
                let statusText = '';
                if (hours < 7 || (hours === 7 && minutes <= 30)) { statusText = 'TEPAT WAKTU';
                } else if (hours === 7 && minutes <= 40) { statusText = 'TERLAMBAT A';
                } else if (hours === 7 && minutes <= 50) { statusText = 'TERLAMBAT B';
                } else { statusText = 'TERLAMBAT C'; }
                
                formData.append('tipe', 'datang');
                formData.append('status', statusText);
                formData.append('waktu', timeString);
                tandaiButton.disabled = true;
                tandaiButton.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Memproses...';

                fetch(`${BASE_PATH}/api/simpan_presensi.php`, { method: 'POST', body: formData })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showToast('Presensi datang berhasil dicatat!', 'success');
                        loadAndRenderPresensi();
                    } else {
                        showToast('Gagal mencatat presensi datang: ' + data.message, 'error');
                        loadAndRenderPresensi(); 
                    }                       
                })
                .catch(error => {
                    console.error('Error:', error);
                    showToast('Terjadi kesalahan menyimpan presensi datang.', 'error');
                    loadAndRenderPresensi();
                });

            } else if (action === 'pulang') {  
                const today = new Date().toISOString().split('T')[0];
                todayPresensi = presensiData.find(p => p.tanggal === today);

                if (todayPresensi && todayPresensi.id_presensi) {
                    formData.append('tipe', 'pulang');
                    formData.append('id_presensi', todayPresensi.id_presensi);
                    formData.append('waktu', timeString);
                    tandaiButton.disabled = true;
                    tandaiButton.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Memproses...';
                    fetch(`${BASE_PATH}/api/simpan_presensi.php`, { method: 'POST', body: formData })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showToast('Presensi pulang berhasil dicatat!', 'success');
                            loadAndRenderPresensi();
                        } else {
                            showToast('Gagal mencatat presensi pulang: ' + data.message, 'error');
                            loadAndRenderPresensi();
                        }                                       
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showToast('Terjadi kesalahan menyimpan presensi pulang.', 'error');
                        loadAndRenderPresensi();
                    });
                } else {
                    showToast('Anda belum melakukan presensi datang hari ini.', 'error');
                }
            }
        });
        loadAndRenderPresensi();
    };

    const presensiManualLogic = () => {
        const manualContent = document.getElementById('manual-content');
        if (!manualContent) return;
        const tanggalInput = manualContent.querySelector('#manual-tanggal');
        const keteranganInput = manualContent.querySelector('#manual-keterangan');
        const buktiInput = manualContent.querySelector('#manual-bukti');
        const kirimBtn = manualContent.querySelector('#kirim-manual-btn');
        const tableBody = manualContent.querySelector('#manual-table tbody');
        if(!tanggalInput || !kirimBtn || !tableBody) return;
        flatpickr(tanggalInput, { dateFormat: "Y-m-d", altInput: true, altFormat: "d F Y" });

        function loadAndRenderManual() {
            tableBody.innerHTML = `<tr><td colspan="6" style="text-align:center;">Memuat riwayat...</td></tr>`;
            fetch(`${BASE_PATH}/api/get_presensi_manual.php`)
                .then(res => res.json())
                .then(data => {
                    tableBody.innerHTML = '';
                    if (data.success && data.data.length > 0) {
                        data.data.forEach((item, index) => {
                            const row = tableBody.insertRow();
                            row.innerHTML = `
                                <td style="text-align:center;">${index + 1}</td>
                                <td>${item.tanggal_formatted}</td>
                                <td>${item.keterangan}</td>
                                <td style="text-align:center;">
                                    <a href="${BASE_PATH}/api/${item.bukti_file}" target="_blank" class="action-button primary">
                                        <i class="fa-solid fa-file-lines"></i> Lihat Bukti
                                    </a>
                                </td>
                                <td style="text-align:center;"><span class="status ${item.status.toLowerCase()}">${item.status}</span></td>
                                <td style="text-align:center;" class="action-icons">
                                    <i class="fa-solid fa-trash-can" data-id="${item.id_manual}" title="Hapus"></i>
                                </td>
                            `;
                        });
                    } else {
                        tableBody.innerHTML = `<tr><td colspan="6" class="no-records"><p>Belum ada pengajuan presensi manual.</p></td></tr>`;
                    }
                });
        }       

        kirimBtn.addEventListener('click', () => {
            if (!tanggalInput.value || !keteranganInput.value || buktiInput.files.length === 0) {
                showToast('Semua field wajib diisi!', 'warning');
                return;
            }             
            const formData = new FormData();
            formData.append('tanggal', tanggalInput.value);
            formData.append('keterangan', keteranganInput.value);
            formData.append('bukti', buktiInput.files[0]);
            kirimBtn.disabled = true;
            kirimBtn.textContent = 'Mengirim...';
            fetch(`${BASE_PATH}/api/simpan_presensi_manual.php`, {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                showToast(data.message, data.success ? 'success' : 'error');
                if (data.success) {
                    tanggalInput._flatpickr.clear();
                    keteranganInput.value = '';
                    buktiInput.value = '';
                    loadAndRenderManual();
                }
            })
            .finally(() => {
                kirimBtn.disabled = false;
                kirimBtn.textContent = 'Kirim Pengajuan';
            });
        });

        tableBody.addEventListener('click', async e => {
            if (e.target.classList.contains('fa-trash-can')) {
                const id = e.target.dataset.id;
                const confirmed = await showConfirmDialog({
                    title: 'Hapus Pengajuan?',
                    text: 'Yakin ingin menghapus pengajuan presensi manual ini?',
                    icon: 'warning',
                    confirmText: 'Ya, Hapus',
                    confirmColor: '#EF4444'
                });
                if (confirmed) {
                    fetch(`${BASE_PATH}/api/hapus_presensi_manual.php`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ id_manual: id })
                    })
                    .then(res => res.json())
                    .then(data => {
                        showToast(data.message, data.success ? 'success' : 'error');
                        if (data.success) {
                            loadAndRenderManual();
                        }
                    });
                }
            }
        });
        loadAndRenderManual();
    };

    const perizinanLogic = () => {
        const perizinanContent = document.getElementById('perizinan-content');
        if (!perizinanContent) return;
        const kirimIzinButton = perizinanContent.querySelector('#kirimIzinButton');
        const izinTableBody = perizinanContent.querySelector('#izinTable tbody');
        if(!kirimIzinButton || !izinTableBody) return;
        flatpickr("#tanggal-izin", { dateFormat: "Y-m-d", altInput: true, altFormat: "d F Y" });

        function fetchAndRenderPerizinan() {
            izinTableBody.innerHTML = `<tr class="no-records-row"><td colspan="6"><div class="no-records"><p>Memuat data...</p></div></td></tr>`;
            fetch(`${BASE_PATH}/api/get_perizinan.php`)
                .then(response => {
                    if (!response.ok) throw new Error(`Server error: ${response.status}`);
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        if (data.data && Array.isArray(data.data) && data.data.length > 0) {
                            izinTableBody.innerHTML = '';
                            data.data.forEach((izin, index) => {
                                const row = izinTableBody.insertRow();
                                const statusClass = (izin.status_izin || 'diajukan').toLowerCase();
                                row.innerHTML = `
                                    <td>${index + 1}</td>
                                    <td>${izin.tanggal_izin}</td>
                                    <td>${izin.jenis_izin}</td>
                                    <td>${izin.keterangan}</td>
                                    <td style="text-align:center;">
                                        ${izin.bukti_file ? `<a href="${BASE_PATH}/${izin.bukti_file}" target="_blank" class="action-button primary"><i class="fa-solid fa-file-lines"></i> Lihat Bukti</a>` : '<span>-</span>'}
                                    </td>
                                    <td><span class="status ${statusClass}">${izin.status_izin}</span></td>
                                `;
                            });
                        } else {
                            izinTableBody.innerHTML = `<tr class="no-records-row"><td colspan="6"><div class="no-records"><i class="fa-solid fa-file-circle-xmark"></i><p>Belum ada perizinan</p></div></td></tr>`;
                        }
                    } else {
                        console.error('Gagal mengambil data perizinan:', data.message);
                        izinTableBody.innerHTML = `<tr class="no-records-row"><td colspan="6"><div class="no-records"><p>Gagal memuat data: ${data.message}</p></div></td></tr>`;
                    }
                })
                .catch(error => {
                    console.error('Error fetching perizinan data:', error);
                    izinTableBody.innerHTML = `<tr class="no-records-row"><td colspan="6"><div class="no-records"><p>Terjadi kesalahan saat memuat data. Periksa koneksi atau console log.</p></div></td></tr>`;
                });
        }

        kirimIzinButton.addEventListener('click', function(event) {
            event.preventDefault();
            const tanggal = document.getElementById('tanggal-izin').value;
            const jenis = document.getElementById('jenis-izin').value;
            const keterangan = document.getElementById('keterangan-izin').value;
            const buktiFile = document.getElementById('bukti-izin').files[0];

            if (!tanggal || !jenis || !keterangan) {
                showToast('Kolom Tanggal, Jenis Izin, dan Keterangan harus diisi!', 'warning');
                return;
            }
            const formData = new FormData();
            formData.append('tanggal', tanggal);
            formData.append('jenis', jenis);
            formData.append('keterangan', keterangan);
            if (buktiFile) {
                formData.append('bukti', buktiFile);
            }

            fetch(`${BASE_PATH}/api/simpan_perizinan.php`, {
                method: 'POST',
                body: formData,
            })
            .then(response => {
                if (!response.ok) throw new Error('Respons server tidak valid. Status: ' + response.status);
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    showToast('Perizinan berhasil diajukan!', 'success');
                    fetchAndRenderPerizinan();
                } else {
                    showToast('Gagal mengirim perizinan: ' + data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('Terjadi kesalahan saat mengirim perizinan.', 'error');
            });
        });

        fetchAndRenderPerizinan();
    };      

    const kegiatanLogic = () => {
        const tambahBtn = document.getElementById('tambah-kegiatan-button');
        const modal = document.getElementById('tambah-kegiatan-modal');
        const simpanBtn = document.getElementById('simpan-kegiatan-button');
        if (!tambahBtn || !modal || !simpanBtn) return;
        const tableBody = document.querySelector('#kegiatan-harian-table tbody'); 
        if(!tableBody) return;

        tableBody.addEventListener('click', function(e) {
            if (e.target.classList.contains('fa-pencil')) {
                const baris = e.target.closest('tr');  
                const idKegiatan = baris.dataset.id;  
                handleEditKegiatan(idKegiatan);
            }
            if (e.target.classList.contains('fa-trash-can')) {
                const baris = e.target.closest('tr');
                const idKegiatan = baris.dataset.id;
                handleHapusKegiatan(idKegiatan);
            }
        });

        const tableHeader = document.querySelector('#kegiatan-harian-table thead');
        if (!tableHeader) return;
        tableHeader.addEventListener('click', e => {
            const th = e.target.closest('th.sortable');
            if (!th) return;

            const sortKey = th.dataset.sort;
            let direction = 'asc';
            if (harianSortConfig.key === sortKey && harianSortConfig.direction === 'asc') {
                direction = 'desc';
            }
            harianSortConfig.key = sortKey;
            harianSortConfig.direction = direction;
            tableHeader.querySelectorAll('th.sortable').forEach(header => {
                header.classList.remove('asc', 'desc');
            });
            th.classList.add(direction);
            kegiatanHarianData.sort((a, b) => {
                let valA = a[harianSortConfig.key];
                let valB = b[harianSortConfig.key];
                if (harianSortConfig.key === 'tanggal') {
                    valA = a['tanggal_sortable']; 
                    valB = b['tanggal_sortable']; 
                }
                if (typeof valA === 'number' || typeof valB === 'number') {
                    valA = parseFloat(valA) || 0;
                    valB = parseFloat(valB) || 0;
                } else {
                    valA = (valA || '').toString().toLowerCase();
                    valB = (valB || '').toString().toLowerCase();
                }
                if (valA < valB) return harianSortConfig.direction === 'asc' ? -1 : 1;
                if (valA > valB) return harianSortConfig.direction === 'asc' ? 1 : -1;
                return 0;
            });                
            harianPagination.currentPage = 1;
            renderHarianTable();
        });            

        flatpickr("#kegiatan-tanggal", { dateFormat: "Y-m-d", altInput: true, altFormat: "d F Y", defaultDate: "today" });
        tambahBtn.addEventListener('click', () => modal.style.display = 'flex');
        modal.querySelectorAll('.modal-close, .modal-cancel').forEach(btn => btn.addEventListener('click', () => modal.style.display = 'none'));    

        simpanBtn.addEventListener('click', () => {
            const isEditMode = !!simpanBtn.dataset.editId;
            const url = isEditMode ? `${BASE_PATH}/api/update_kegiatan.php` : `${BASE_PATH}/api/simpan_kegiatan.php`;
            const formData = new FormData();
            formData.append('tanggal', document.getElementById('kegiatan-tanggal').value);
            formData.append('nama', document.getElementById('kegiatan-nama').value.trim());
            formData.append('deskripsi', document.getElementById('kegiatan-deskripsi').value.trim());
            formData.append('volume', document.getElementById('kegiatan-volume').value);
            formData.append('satuan', document.getElementById('kegiatan-satuan').value.trim());
            formData.append('durasi', document.getElementById('kegiatan-durasi').value);
            formData.append('pemberi_tugas', document.getElementById('kegiatan-pemberi-tugas').value.trim());
            formData.append('tim_kerja', document.getElementById('kegiatan-tim-kerja').value);
            formData.append('status_penyelesaian', document.getElementById('kegiatan-status').value);
            if (isEditMode) {
                formData.append('id_kegiatan', simpanBtn.dataset.editId);
            }       
            if (!formData.get('nama') || !formData.get('tanggal')) {
                showToast('Nama kegiatan dan tanggal wajib diisi!', 'warning');
                return;
            }
            fetch(url, { method: 'POST', body: formData })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showToast(data.message, 'success');  
                        modal.style.display = 'none';
                        const modalContent = modal.querySelector('.modal-content');
                        if(modalContent) {
                            modalContent.querySelector('h3').textContent = 'Tambah Kegiatan';
                            modalContent.querySelector('#simpan-kegiatan-button').textContent = 'Simpan';
                            delete modalContent.querySelector('#simpan-kegiatan-button').dataset.editId;
                            const form = modal.querySelector('.modal-body');
                            if (form) {
                                form.querySelectorAll('input, textarea, select').forEach(el => el.value = '');
                                document.getElementById('kegiatan-tanggal')._flatpickr.setDate(new Date());
                            }
                        }
                        loadKegiatanHarian();
                    } else {
                        showToast('Gagal: ' + data.message, 'error');
                    }
                })
                .catch(error => console.error('Error:', error));
        });
    };

    const kegiatanBulananLogic = () => {
        const monthPickerInput = document.getElementById('month-picker');
        const tableBody = document.querySelector('#kegiatan-bulanan-table tbody');
        const modal = document.getElementById('ubah-bulanan-modal');
        if (!monthPickerInput || !tableBody || !modal) return;
        flatpickr(monthPickerInput, {
            plugins: [
                new monthSelectPlugin({ 
                    shorthand: true,
                    dateFormat: "F Y",
                })
            ],
            defaultDate: new Date(),
            onChange: function(selectedDates) {
                if (selectedDates.length > 0) {
                    loadKegiatanBulanan(selectedDates[0]);
                }
            },
        });
        modal.querySelectorAll('.modal-close, .modal-cancel').forEach(btn => {
            btn.addEventListener('click', () => {
                modal.style.display = 'none';
            });
        });
        modal.querySelector('#simpan-bulanan-button').addEventListener('click', () => {
            const targetValue = modal.querySelector('#bulanan-target').value;
            const namaKegiatan = modal.querySelector('#bulanan-uraian').value;
            showToast(`Target untuk "${namaKegiatan}" berhasil disimpan: ${targetValue}`, 'success');
            modal.style.display = 'none';
            loadKegiatanBulanan(new Date(monthPickerInput.value));
        });
        loadKegiatanBulanan(new Date());
    };    
    kegiatanBulananLogic();

    function injectPenilaianHTML() {
        const penilaianPage = document.getElementById('penilaian-page');
        if(penilaianPage) {
            penilaianPage.innerHTML = `
            <div class="page-container">
                <h3>Penilaian Magang</h3>
                <div class="table-wrapper">
                    <table id="penilaian-table" style="min-width: 600px;">
                        <thead>
                            <tr>
                                <th>Komponen Penilaian</th>
                                <th style="text-align:center;">Bobot</th>
                                <th style="text-align:center;">Nilai</th>
                                <th style="text-align:center;">Skor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Penilaian Kehadiran</td>
                                <td style="text-align:center;">30%</td>
                                <td style="text-align:center;" id="nilai-kehadiran">-</td>
                                <td style="text-align:center;" id="skor-kehadiran">-</td>
                            </tr>
                            <tr>
                                <td>Laporan Magang</td>
                                <td style="text-align:center;">40%</td>
                                <td style="text-align:center;" id="nilai-laporan">-</td>
                                <td style="text-align:center;" id="skor-laporan">-</td>
                            </tr>
                            <tr>
                                <td>Penilaian Pemberi Tugas (Rata-rata Kegiatan)</td>
                                <td style="text-align:center;">30%</td>
                                <td style="text-align:center;" id="nilai-tugas">-</td>
                                <td style="text-align:center;" id="skor-tugas">-</td>
                            </tr>
                            <tr style="font-weight: bold; background-color: #f9f9f9;">
                                <td colspan="3" style="text-align:right;">SKOR AKHIR</td>
                                <td style="text-align:center;" id="skor-akhir">-</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>`;
        }
    }          

    function penilaianLogic() {
        const penilaianPage = document.getElementById('penilaian-page');
        if(!penilaianPage) return;
        injectPenilaianHTML();
        const elNilaiKehadiran = document.getElementById('nilai-kehadiran');
        const elSkorKehadiran = document.getElementById('skor-kehadiran');
        const elNilaiLaporan = document.getElementById('nilai-laporan');
        const elSkorLaporan = document.getElementById('skor-laporan');
        const elNilaiTugas = document.getElementById('nilai-tugas');
        const elSkorTugas = document.getElementById('skor-tugas');
        const elSkorAkhir = document.getElementById('skor-akhir');
        if(!elNilaiKehadiran) return;
        elNilaiKehadiran.textContent = 'Memuat...';
        elNilaiLaporan.textContent = 'Memuat...';
        elNilaiTugas.textContent = 'Memuat...';
        fetch(`${BASE_PATH}/api/get_penilaian_data.php`)
            .then(res => res.ok ? res.json() : Promise.reject(res))
            .then(result => {
                if (result.success && result.data) {
                    const data = result.data;
                    const bobot = { kehadiran: 0.30, laporan: 0.40, tugas: 0.30 };
                    const nilaiKehadiran = data.nilai_kehadiran ?? 0;
                    const nilaiLaporan = data.nilai_laporan ?? 0;
                    const nilaiTugas = data.nilai_tugas ?? 0;
                    const skorKehadiran = nilaiKehadiran * bobot.kehadiran;
                    const skorLaporan = nilaiLaporan * bobot.laporan;
                    const skorTugas = nilaiTugas * bobot.tugas;
                    const skorAkhir = skorKehadiran + skorLaporan + skorTugas;
                    elNilaiKehadiran.textContent = nilaiKehadiran;
                    elSkorKehadiran.textContent = skorKehadiran.toFixed(2);
                    elNilaiLaporan.textContent = nilaiLaporan;
                    elSkorLaporan.textContent = skorLaporan.toFixed(2);
                    elNilaiTugas.textContent = nilaiTugas;
                    elSkorTugas.textContent = skorTugas.toFixed(2);
                    elSkorAkhir.textContent = skorAkhir.toFixed(2);
                } else {
                    showToast('Gagal memuat data penilaian: ' + (result.message || 'Tidak ada pesan error.'), 'error');
                }
            })
            .catch(err => {
                console.error("Error fetching penilaian data:", err);
                showToast('Terjadi kesalahan saat mengambil data penilaian.', 'error');
            });
    }

    const laporanLogic = () => {
        const laporanPage = document.getElementById('laporan-magang-page');
        if (!laporanPage) return;
        flatpickr("#laporan-tanggal", {
            dateFormat: "d-m-Y",
            defaultDate: "today",
            enable: [new Date()]
        });
        const dropZone = laporanPage.querySelector('#laporan-drop-zone');
        const fileInput = laporanPage.querySelector('#laporan-file-input');
        const dropZoneText = dropZone.querySelector('.drop-zone__text');
        const kirimBtn = laporanPage.querySelector('#kirim-laporan-btn');
        const laporanTableBody = laporanPage.querySelector('#laporan-table tbody');
        
        if (!dropZone || !fileInput || !kirimBtn || !laporanTableBody) return;

        function updateDropZoneText(file) {
            if (file) {
                dropZoneText.innerHTML = `File terpilih: <strong>${file.name}</strong>`;
            } else {
                dropZoneText.innerHTML = 'Tarik file ke sini atau klik untuk memilih file';
            }
        }
        dropZone.addEventListener('click', () => fileInput.click());
        fileInput.addEventListener('change', (e) => {
            if (e.target.files.length) {
                updateDropZoneText(e.target.files[0]);
            }
        });
        dropZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropZone.classList.add('drag-over');
        });
        ['dragleave', 'dragend'].forEach(type => {
            dropZone.addEventListener(type, () => {
                dropZone.classList.remove('drag-over');
            });
        });
        dropZone.addEventListener('drop', (e) => {
            e.preventDefault();
            if (e.dataTransfer.files.length) {
                fileInput.files = e.dataTransfer.files;
                updateDropZoneText(e.dataTransfer.files[0]);
            }
            dropZone.classList.remove('drag-over');
        });

        const fetchLaporanData = () => {
            fetch(`${BASE_PATH}/api/get_laporan_data.php`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        renderLaporanTable(data.laporan);
                    } else {
                        console.error('Gagal memuat riwayat laporan:', data.message);
                    }
                })
                .catch(error => console.error('Error fetching riwayat laporan:', error));
        };

        function renderLaporanTable(laporanMagangData) {
            laporanTableBody.innerHTML = '';
            if (!laporanMagangData || laporanMagangData.length === 0) {
                laporanTableBody.innerHTML = `<tr class="no-records-row"><td colspan="6"><div class="no-records"><i class="fa-solid fa-file-zipper"></i><p>Belum ada laporan yang dikumpulkan</p></div></td></tr>`;
                return;
            }
            laporanMagangData.forEach((data) => {
                const row = laporanTableBody.insertRow();
                row.innerHTML = `
                    <td>${data.tanggal_kirim}</td>
                    <td style="text-align:center;">
                        <a href="${BASE_PATH}/${data.file_path}" target="_blank" class="action-button primary">
                            <i class="fa-solid fa-file-lines"></i>
                            <span>${data.file_path.split('/').pop()}</span>
                        </a>
                    </td>
                    <td><span class="status diterima">${data.status}</span></td>
                    <td>${data.nilai}</td>
                    <td>${data.deskripsi_admin || '-'}</td>
                    <td class="action-icons" style="text-align:center;"><i class="fa-solid fa-trash-can delete-btn" data-id="${data.id_laporan}" title="Hapus"></i></td>
                `;
            });
        }

        kirimBtn.addEventListener('click', () => {
            const tanggal = laporanPage.querySelector('#laporan-tanggal').value;
            const file = fileInput.files[0];
            if (!tanggal || !file) {
                showToast('Mohon lengkapi Tanggal dan pilih File Laporan!', 'warning');
                return;
            }
            const formData = new FormData();
            formData.append('tanggal', tanggal);
            formData.append('laporan_file', file);

            fetch(`${BASE_PATH}/api/save_laporan.php`, {
                method: 'POST',
                body: formData,
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('Laporan berhasil dikirim!', 'success');
                    laporanPage.querySelector('#laporan-tanggal')._flatpickr.clear();
                    fileInput.value = '';
                    updateDropZoneText(null);
                    fetchLaporanData();
                } else {
                    showToast('Gagal mengirim laporan: ' + data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('Terjadi kesalahan saat mengirim laporan.', 'error');
            });
        });

        laporanTableBody.addEventListener('click', async function(e) {
            if (e.target.classList.contains('delete-btn')) {
                const id_laporan = e.target.dataset.id;
                const confirmed = await showConfirmDialog({
                    title: 'Hapus Laporan?',
                    text: 'Apakah Anda yakin ingin menghapus laporan ini? Aksi ini tidak dapat dibatalkan.',
                    icon: 'warning',
                    confirmText: 'Ya, Hapus',
                    confirmColor: '#EF4444'
                });
                if (confirmed) {
                    fetch(`${BASE_PATH}/api/delete_laporan.php`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({ id_laporan: id_laporan })
                    })
                    .then(response => response.json())
                    .then(data => {
                        showToast(data.message, data.success ? 'success' : 'error');
                        if (data.success) {
                            fetchLaporanData();
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showToast('Terjadi kesalahan saat mencoba menghapus laporan.', 'error');
                    });
                }
            }
        });     
        fetchLaporanData();
    };  

    function berandaLogic() {
        fetch(`${BASE_PATH}/api/get_magang_data.php`)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.profil) {
                    const profil = data.profil;
                    const userNameElement = document.getElementById('beranda-user-name');
                    if (userNameElement) {
                        const namaDepan = profil.nama_lengkap.split(' ')[0];
                        userNameElement.textContent = namaDepan || 'Mahasiswa';
                    }
                } else {
                    console.error('Gagal memuat data profil untuk beranda.');
                }
            })
            .catch(error => {
                console.error('Error fetching profil for beranda:', error);
            });
    }

    const profilLogic = () => {
        const profilPage = document.getElementById('profil-page');
        if (!profilPage) return;
        flatpickr("#bio-periode-mulai", {
            dateFormat: "Y-m-d",
            altInput: true,
            altFormat: "d F Y",
            allowInput: true
        });
        flatpickr("#bio-periode-selesai", {
            dateFormat: "Y-m-d",
            altInput: true,
            altFormat: "d F Y",
            allowInput: true
        });     
        const pfpImage = profilPage.querySelector('#pfp-image');
        const headerProfileIcon = document.getElementById('profile-icon-img');
        const pfpInput = profilPage.querySelector('#pfp-input');
        const editBtn = profilPage.querySelector('#edit-biodata-btn');
        const simpanBtn = profilPage.querySelector('#simpan-biodata-btn');
        const inputs = profilPage.querySelectorAll('.profile-biodata-grid input, .profile-biodata-grid select');
        const tambahDokumenBtn = profilPage.querySelector('#tambah-dokumen-btn');
        const dokumenModal = document.getElementById('tambah-dokumen-modal');
        const simpanDokumenBtn = dokumenModal.querySelector('#simpan-dokumen-btn');
        const dokumenTableBody = profilPage.querySelector('#dokumen-table tbody');
        let dokumenPendukungData = [];  

        function loadProfileData() {
            fetch('api/get_magang_data.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.profil) {
                        const profil = data.profil;
                        document.getElementById('bio-nama').value = profil.nama_lengkap || '';
                        document.getElementById('bio-nim').value = profil.nim || '';
                        document.getElementById('bio-gender').value = profil.jenis_kelamin || '';
                        document.getElementById('bio-semester').value = profil.semester || '';
                        document.getElementById('bio-univ').value = profil.universitas || '';
                        if (profil.periode_mulai) {
                            document.getElementById('bio-periode-mulai')._flatpickr.setDate(profil.periode_mulai);
                        }
                        if (profil.periode_selesai) {
                            document.getElementById('bio-periode-selesai')._flatpickr.setDate(profil.periode_selesai);
                        }   
                        document.getElementById('profile-name-display').textContent = profil.nama_lengkap || 'Nama Mahasiswa';
                        document.getElementById('profile-nim-display').textContent = profil.nim || 'NIM Mahasiswa';
                        document.getElementById('user-name-header').textContent = profil.nama_lengkap || 'Nama Mahasiswa';
                        const berandaUserName = document.getElementById('beranda-user-name');
                        if (berandaUserName) {
                            const namaDepan = profil.nama_lengkap.split(' ')[0];
                            berandaUserName.textContent = namaDepan || 'Mahasiswa';
                        }                                       
                        if (profil.foto_profil) {
                            pfpImage.src = profil.foto_profil;
                            headerProfileIcon.src = profil.foto_profil;
                        } else {
                            pfpImage.src = 'https://placehold.co/150x150/f0f0f0/cccccc?text=NO+IMAGE';   
                            headerProfileIcon.src = 'https://placehold.co/32x32/f0f0f0/cccccc?text=NO+IMAGE';
                        }
                        const feedbackAdmin = profil.feedback_admin;
                        const feedbackDitolakContainer = document.getElementById('feedback-display-ditolak');
                        if (feedbackDitolakContainer && feedbackAdmin) {
                            feedbackDitolakContainer.querySelector('p').textContent = feedbackAdmin;
                        } else if (feedbackDitolakContainer) {
                            feedbackDitolakContainer.style.display = 'none';
                        }
                        const feedbackContainer = document.getElementById('feedback-container');
                        const feedbackContent = document.getElementById('feedback-content');
                        if (feedbackContainer && feedbackContent && feedbackAdmin) {
                            feedbackContent.textContent = feedbackAdmin;
                            feedbackContainer.style.display = 'block';
                        } else if (feedbackContainer) {
                            feedbackContainer.style.display = 'none';
                        }
                        if (butuhKonfirmasi) {
                            const container = document.getElementById('confirmation-container');
                            if(container) {
                                container.style.display = 'block';
                            }
                        }
                    } else {
                        console.error('Gagal memuat data profil:', data.message);
                    }
                })
                .catch(error => console.error('Error fetching profile data:', error));
        }
        loadProfileData();

        editBtn.addEventListener('click', () => {
            inputs.forEach(input => input.disabled = false);
            editBtn.style.display = 'none';
            simpanBtn.style.display = 'inline-flex';
        });

        simpanBtn.addEventListener('click', () => {
            const formData = new FormData();
            formData.append('bio_nama', document.getElementById('bio-nama').value);
            formData.append('bio_nim', document.getElementById('bio-nim').value);
            formData.append('bio_gender', document.getElementById('bio-gender').value);
            formData.append('bio_semester', document.getElementById('bio-semester').value);
            formData.append('bio_univ', document.getElementById('bio-univ').value);
            formData.append('periode_mulai', document.getElementById('bio-periode-mulai').value);
            formData.append('periode_selesai', document.getElementById('bio-periode-selesai').value);
            if (pfpInput.files[0]) {
                formData.append('foto_profil', pfpInput.files[0]);
            }                     
              
            fetch('api/update_biodata.php', { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('Biodata berhasil diperbarui!', 'success');
                    loadProfileData();
                } else {
                    showToast('Gagal memperbarui biodata: ' + data.message, 'error');
                }             
            })
            .catch(error => console.error('Error:', error))
            .finally(() => {
                inputs.forEach(input => input.disabled = true);
                simpanBtn.style.display = 'none';
                editBtn.style.display = 'inline-flex';
            });
        });

        pfpImage.parentElement.addEventListener('click', () => pfpInput.click());
        pfpInput.addEventListener('change', () => {
            if (pfpInput.files && pfpInput.files[0]) {
                const reader = new FileReader();
                reader.onload = (e) => { pfpImage.src = e.target.result; };
                reader.readAsDataURL(pfpInput.files[0]);
            }
        });

        function fetchDokumenData() {
            fetch('api/get_dokumen_data.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        dokumenPendukungData = data.dokumenPendukung;  
                        renderDokumenTable();
                    } else {
                        console.error('Gagal memuat dokumen:', data.message);
                        dokumenTableBody.innerHTML = `<tr><td colspan="4" class="no-records"><p>${data.message}</p></td></tr>`;
                    }
                })
                .catch(error => console.error('Error fetching dokumen:', error));
        }

        function renderDokumenTable() {
            dokumenTableBody.innerHTML = '';
            if (dokumenPendukungData.length === 0) {
                dokumenTableBody.innerHTML = `<tr class="no-records-row"><td colspan="4"><div class="no-records"><i class="fa-solid fa-file-zipper"></i><p>Belum ada dokumen</p></div></td></tr>`;
                return;
            }
            dokumenPendukungData.forEach((doc, index) => {
                const row = dokumenTableBody.insertRow();
                row.dataset.index = index;
                row.innerHTML = `
                    <td>${doc.nama_dokumen}</td>
                    <td>${doc.deskripsi}</td>
                    <td style="text-align:center;">
                        <a href="${doc.file_path}" target="_blank" class="action-button primary">
                            <i class="fa-solid fa-file-lines"></i>
                            <span>${doc.file_path.split('/').pop()}</span>
                        </a>
                    </td>
                    <td class="action-icons" style="text-align:center;"><i class="fa-solid fa-trash-can delete-dokumen-btn" data-id="${doc.id_dokumen}" title="Hapus"></i></td>
                `;
            });
        }

        const showDokumenModal = () => dokumenModal.style.display = 'flex';
        const hideDokumenModal = () => {
            dokumenModal.querySelector('#dokumen-form')?.reset();
            dokumenModal.style.display = 'none';
        };
        tambahDokumenBtn.addEventListener('click', showDokumenModal);
        dokumenModal.querySelectorAll('.modal-close, .modal-cancel').forEach(btn => btn.addEventListener('click', hideDokumenModal));

        simpanDokumenBtn.addEventListener('click', () => {
            const namaInput = dokumenModal.querySelector('#dokumen-nama');
            const deskripsiInput = dokumenModal.querySelector('#dokumen-deskripsi');
            const fileInput = dokumenModal.querySelector('#dokumen-file');
            const nama_dokumen = namaInput.value.trim();
            const deskripsi = deskripsiInput.value.trim();
            const file = fileInput.files[0];
            if (!nama_dokumen || !deskripsi || !file) {
                showToast('Semua kolom wajib diisi.', 'warning');
                return;
            }
            const formData = new FormData();
            formData.append('nama_dokumen', nama_dokumen);
            formData.append('deskripsi', deskripsi);
            formData.append('dokumen_file', file);
            simpanDokumenBtn.disabled = true;
            simpanDokumenBtn.textContent = 'Menyimpan...';
            fetch(`${BASE_PATH}/api/save_dokumen.php`, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                showToast(data.message, data.success ? 'success' : 'error');
                if (data.success) {
                    hideDokumenModal();
                    fetchDokumenData();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('Terjadi kesalahan. Cek console log.', 'error');  
            })
            .finally(() => {
                simpanDokumenBtn.disabled = false;
                simpanDokumenBtn.textContent = 'Simpan';
            });
        });

        dokumenTableBody.addEventListener('click', async function(e) {
            if (e.target.classList.contains('delete-dokumen-btn')) {
                const id_dokumen = e.target.dataset.id;
                const confirmed = await showConfirmDialog({
                    title: 'Hapus Dokumen?',
                    text: 'Apakah Anda yakin ingin menghapus dokumen ini?',
                    icon: 'warning',
                    confirmText: 'Ya, Hapus',
                    confirmColor: '#EF4444'
                });
                if (confirmed) {
                    fetch(`${BASE_PATH}/api/delete_dokumen.php`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ id_dokumen: id_dokumen })
                    })
                    .then(response => response.json())
                    .then(data => {
                        showToast(data.message, data.success ? 'success' : 'error');
                        if (data.success) {
                            fetchDokumenData();
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showToast('Gagal menghapus dokumen.', 'error');
                    });
                }
            }
        });  

        const btnSetuju = document.getElementById('btn-setuju-periode');
        const btnTolak = document.getElementById('btn-tolak-periode');

        if (btnSetuju && btnTolak) {
            btnSetuju.addEventListener('click', () => handleKonfirmasi('setuju'));
            btnTolak.addEventListener('click', () => handleKonfirmasi('tidak_setuju'));
        }

        async function handleKonfirmasi(action) {
            const isSetuju = action === 'setuju';
            const confirmed = await showConfirmDialog({
                title: isSetuju ? 'Setujui Perubahan Periode?' : 'Tolak Perubahan Periode?',
                text: isSetuju
                    ? 'Anda menyetujui jadwal periode magang yang ditetapkan admin.'
                    : 'Menolak perubahan periode akan membatalkan pengajuan magang Anda.',
                icon: isSetuju ? 'question' : 'warning',
                confirmText: isSetuju ? 'Ya, Setujui' : 'Ya, Tolak',
                confirmColor: isSetuju ? '#10B981' : '#EF4444'
            });
            if (!confirmed) return;

            fetch(`${BASE_PATH}/api/konfirmasi_periode.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: action })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: data.message,
                        timer: 1800,
                        showConfirmButton: false
                    }).then(() => {
                        if (action === 'tidak_setuju') {
                            window.location.href = 'index.php';
                        } else {
                            window.location.reload();
                        }
                    });
                } else {
                    showToast(data.message, 'error');
                }
            })
            .catch(err => {
                console.error('Error konfirmasi:', err);
                showToast('Terjadi kesalahan pada sistem.', 'error');
            });
        }

        loadProfileData();
        fetchDokumenData();
    };

    document.getElementById('logout-btn-user').addEventListener('click', async () => {
        const confirmed = await showConfirmDialog({
            title: 'Logout dari Sistem?',
            text: 'Sesi Anda akan diakhiri.',
            icon: 'question',
            confirmText: 'Ya, Logout',
            confirmColor: '#EF4444'
        });
        if (confirmed) {
            window.location.href = `${BASE_PATH}/api/logout.php`;
        }
    });    

    if (isDiterimaDanSetuju) {
        navigateToPage('beranda');
    } else {
        navigateToPage('profil');
        const statusPage = document.getElementById('status-check-page');
        if (statusPage) {
            statusPage.classList.add('active');
        }
    }       

    document.getElementById('profile-icon-img').addEventListener('click', () => {
        navigateToPage('profil');
    });      

    function setupPaginationEventListeners() {
        document.body.addEventListener('change', (e) => {
            if(e.target.id === 'harian-rpp-select') {
                harianPagination.recordsPerPage = parseInt(e.target.value, 10);
                harianPagination.currentPage = 1;
                renderHarianTable();
            }
            if(e.target.id === 'presensi-rpp-select') {
                presensiPagination.recordsPerPage = parseInt(e.target.value, 10);
                presensiPagination.currentPage = 1;
                renderPresensiTable();
            }
            if(e.target.id === 'bulanan-rpp-select') {
                bulananPagination.recordsPerPage = parseInt(e.target.value, 10);
                bulananPagination.currentPage = 1;
                renderBulananTable();
            }
        });
        document.body.addEventListener('click', (e) => {
            if(e.target.closest('#harian-prev-btn')) {
                if (harianPagination.currentPage > 1) {
                    harianPagination.currentPage--;
                    renderHarianTable();
                }
            }
            if(e.target.closest('#harian-next-btn')) {
                const totalPages = Math.ceil(kegiatanHarianData.length / harianPagination.recordsPerPage);
                if (harianPagination.currentPage < totalPages) {
                    harianPagination.currentPage++;
                    renderHarianTable();
                }
            }
            if(e.target.closest('#presensi-prev-btn')) {
                if (presensiPagination.currentPage > 1) {
                    presensiPagination.currentPage--;
                    renderPresensiTable();
                }
            }
            if(e.target.closest('#presensi-next-btn')) {
                const totalPages = Math.ceil(presensiData.length / presensiPagination.recordsPerPage);
                if (presensiPagination.currentPage < totalPages) {
                    presensiPagination.currentPage++;
                    renderPresensiTable();
                }
            }
            if(e.target.closest('#bulanan-prev-btn')) {
                if (bulananPagination.currentPage > 1) {
                    bulananPagination.currentPage--;
                    renderBulananTable();
                }
            }
            if(e.target.closest('#bulanan-next-btn')) {
                const totalPages = Math.ceil(kegiatanBulananData.length / bulananPagination.recordsPerPage);
                if (bulananPagination.currentPage < totalPages) {
                    bulananPagination.currentPage++;
                    renderBulananTable();
                }
            }
        });
    }       

    profilLogic();  
    if (isDiterimaDanSetuju) {
        presensiLogic();
        presensiManualLogic();
        perizinanLogic();
        kegiatanLogic();
        laporanLogic();
        penilaianLogic();
    }
    setupPaginationEventListeners();
});