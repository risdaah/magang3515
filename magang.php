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
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css">
    <script type="text/javascript" src="https://cdn.jsdelivr.net/npm/toastify-js"></script>    
<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap');
    :root {
        --primary-color: #E684A0; 
        --accent-color: #BE97C6; 
        --primary-grad: linear-gradient(135deg, #E684A0 0%, #BE97C6 100%);
        --primary-bg: rgba(230, 132, 160, 0.1);

        --background-color: #FDFBFE; 
        --card-bg: #FFFFFF;
        --white-color: #FFFFFF;
        
        --text-primary: #1F2937; 
        --text-secondary: #6B7280; 
        
        --border-color: #F3F4F6; /* Abu-abu sangat terang */
        --shadow-color: rgba(230, 132, 160, 0.1); /* Bayangan dengan warna pink */
        
        --backdrop-blur: blur(10px);
        
        /* Warna status yang disesuaikan dengan tema pink */
        --success-color: #4CAF50; /* Hijau yang lebih kalem */
        --danger-color: #EF4444; /* Merah tetap standar untuk peringatan */
        --warning-color: #FBBF24; /* Kuning keemasan yang hangat */
        --pending-color: #2DD4BF; /* Teal yang cocok dengan pink */
        
        --success-bg: rgba(76, 175, 80, 0.1);
        --danger-bg: rgba(239, 68, 68, 0.1);
        --warning-bg: rgba(251, 191, 36, 0.1);
        --pending-bg: rgba(45, 212, 191, 0.1);

        --border-radius-md: 12px;
        --border-radius-lg: 16px;
        --transition-main: all 0.25s ease-in-out;
    }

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
        background-color: rgba(30, 30, 30, 0.7); /* Ubah transparansi untuk sidebar & header */
    }

    body.dark-mode .form-group input, 
    body.dark-mode .form-group select, 
    body.dark-mode .form-group textarea {
        background-color: #252525;
        color: var(--text-primary);
    }

    body.dark-mode thead th {
        background-color: #1a1a1a;
    }
    /* [FIX] PERBAIKAN DARK MODE UNTUK ELEMEN SPESIFIK */
    body.dark-mode .modal-footer,
    body.dark-mode .pagination-controls select {
        background-color: #252525;
        color: var(--text-primary);
    }

    body.dark-mode .profile-biodata-grid input:disabled, 
    body.dark-mode .profile-biodata-grid select:disabled {
        background-color: transparent !important; /* Pastikan tetap transparan */
        color: var(--text-primary);
    }
    body.dark-mode .flatpickr-calendar {
        background: var(--card-bg);
        border: 1px solid var(--border-color);
        box-shadow: 0 3px 15px rgba(0,0,0,0.2);
    }

    body.dark-mode .flatpickr-month,
    body.dark-mode .flatpickr-weekday,
    body.dark-mode .flatpickr-day,
    body.dark-mode span.flatpickr-weekday,
    body.dark-mode .numInput {
        color: var(--text-primary);
    }

    body.dark-mode .flatpickr-day:hover {
        background: var(--border-color);
    }

    body.dark-mode .flatpickr-day.selected,
    body.dark-mode .flatpickr-day.today {
        background: var(--primary-color);
        border-color: var(--primary-color);
        color: var(--white-color);
    }

    body.dark-mode .flatpickr-rContainer .flatpickr-weekdays {
        border-bottom: 1px solid var(--border-color);
    }

    body.dark-mode .flatpickr-current-month .numInputWrapper:hover,
    body.dark-mode .flatpickr-current-month .numInput:hover {
        background: var(--border-color);
    }
    /* --- [BARU] STYLE UNTUK TOMBOL TOGGLE --- */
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

    .theme-switch input {
        display:none;
    }

    .slider {
        background-color: #ccc;
        bottom: 0;
        cursor: pointer;
        left: 0;
        position: absolute;
        right: 0;
        top: 0;
        transition: .4s;
        border-radius: 34px;
    }

    .slider:before {
        background-color: #fff;
        bottom: 4px;
        content: "";
        height: 16px;
        left: 4px;
        position: absolute;
        transition: .4s;
        width: 16px;
        border-radius: 50%;
    }

    input:checked + .slider {
        background: var(--primary-grad);
    }

    input:checked + .slider:before {
        transform: translateX(26px);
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
        font-family: 'Inter', 'Poppins', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        margin: 0;
        background-color: var(--background-color);
        display: flex;
        color: var(--text-primary);
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
        overscroll-behavior: contain;
    }

    /* --- SIDEBAR --- */
    .sidebar {
        width: 260px;
        background-color: rgba(255, 255, 255, 0.7);
        backdrop-filter: var(--backdrop-blur);
        -webkit-backdrop-filter: var(--backdrop-blur);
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

    .sidebar-menu {
        list-style: none;
        padding: 0 15px;
        margin: 0;
        flex-grow: 1;
    }

    .sidebar-menu li {
        padding: 14px 20px;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 15px;
        font-weight: 500;
        border-radius: var(--border-radius-md);
        margin-bottom: 5px;
        transition: var(--transition-main);
        color: var(--text-secondary);
        position: relative;
    }

    .sidebar-menu li:hover {
        background-color: var(--primary-bg);
        color: var(--primary-color);
    }

    .sidebar-menu li.active {
        background: var(--primary-grad);
        color: var(--white-color);
        font-weight: 600;
        box-shadow: 0 6px 20px var(--shadow-color);
    }
    
    .sidebar-submenu {
      display: none; 
      list-style: none;
      padding-left: 30px;
      margin: 0;
    }

    .sidebar-submenu li {
        font-size: 14px;
        padding: 10px 15px;
    }


    .sidebar-menu li i {
        font-size: 18px;
        width: 20px;
        text-align: center;
    }

    /* --- MAIN CONTENT & HEADER --- */
    .main-content {
        flex-grow: 1;
        padding: 25px;
        display: flex;
        flex-direction: column;
        max-height: 100vh;
        overflow-y: auto;
        box-sizing: border-box;
    }

    .header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        background-color: rgba(255, 255, 255, 0.75);
        backdrop-filter: var(--backdrop-blur);
        -webkit-backdrop-filter: var(--backdrop-blur);
        padding: 15px 25px;
        border-radius: var(--border-radius-lg);
        margin-bottom: 25px;
        border: 1px solid var(--border-color);
        position: sticky;
        top: 0;
        z-index: 5;
    }
    
    .header .header-title {
        font-size: 22px;
        font-weight: 600;
        margin: 0;
    }
    
    .user-info {
        display: flex;
        align-items: center;
        gap: 12px;
        font-weight: 500;
    }
    
    .user-info img {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid var(--border-color);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .user-info img:hover {
        transform: scale(1.1);
        box-shadow: 0 0 0 3px var(--primary-color);
    }
    
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(15px); }
        to { opacity: 1; transform: translateY(0); }
    }
    
    .main-page-content.active {
        display: block;
        animation: fadeIn 0.4s ease-out forwards;
    }

    /* --- DESAIN KARTU MODERN --- */
    .page-container, .modal-content, .stat-card, .progress-card, .shortcut-card {
        background-color: var(--card-bg);
        padding: 25px;
        border-radius: var(--border-radius-lg);
        box-shadow: 0 1px 2px rgba(0,0,0,0.02), 0 4px 12px rgba(0,0,0,0.03);
        border: 1px solid var(--border-color);
        transition: var(--transition-main);
    }

    .page-container:hover, .stat-card:hover, .progress-card:hover, .shortcut-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.03), 0 8px 24px var(--shadow-color);
    }
    
    .page-container {
        margin-bottom: 25px;
    }

    /* --- STATS & BERANDA --- */
    .welcome-title { font-size: 28px; font-weight: 700; margin-bottom: 5px; }
    .welcome-subtitle { font-size: 16px; color: var(--text-secondary); margin-top: 0; margin-bottom: 30px; }
    
    .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
    
    .stat-card { display: flex; align-items: center; gap: 16px; padding: 20px; }
    .stat-card__icon { width: 48px; height: 48px; border-radius: 50%; display: grid; place-items: center; font-size: 20px; }
    .stat-card__info { display: flex; flex-direction: column; }
    .stat-card__title { color: var(--text-secondary); font-size: 14px; }
    .stat-card__value { font-size: 22px; font-weight: 700; }
    
    .progress-card { padding: 20px; margin-bottom: 30px; }
    .progress-header { display: flex; justify-content: space-between; align-items: center; font-weight: 600; margin-bottom: 10px; }
    .progress-bar-container { width: 100%; background-color: var(--border-color); border-radius: 99px; height: 10px; overflow: hidden; }
    .progress-bar-inner { height: 100%; background: var(--primary-grad); border-radius: 99px; transition: width 0.5s ease-out; }

    .shortcut-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-top: 15px; }
    .shortcut-card { padding: 20px; text-decoration: none; color: var(--text-primary); }
    .shortcut-card:hover { color: var(--primary-color); }
    .shortcut-card__icon-wrapper {
        width: 50px;
        height: 50px;
        border-radius: var(--border-radius-md);
        background: var(--primary-grad);
        color: white;
        display: grid;
        place-items: center;
        font-size: 22px;
        margin-bottom: 15px;
    }
    .shortcut-card h3 { margin: 0 0 5px 0; font-size: 16px; }
    .shortcut-card p { margin: 0; font-size: 14px; color: var(--text-secondary); }


    /* --- TOMBOL --- */
    .btn-primary, .btn-secondary {
        border: none;
        padding: 12px 24px;
        border-radius: var(--border-radius-md);
        cursor: pointer;
        font-size: 14px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: var(--transition-main);
    }
    
    .btn-primary {
        background: var(--primary-grad);
        color: var(--white-color);
        background-size: 200% auto;
    }
    .btn-primary:hover {
        background-position: right center;
        box-shadow: 0 6px 20px var(--shadow-color);
        transform: translateY(-2px);
    }
    
    .btn-secondary {
        background-color: var(--card-bg);
        color: var(--text-primary);
        border: 1px solid var(--border-color);
    }
    .btn-secondary:hover {
        border-color: var(--primary-color);
        color: var(--primary-color);
        transform: translateY(-2px);
    }

    /* --- FORM --- */
    .form-group { margin-bottom: 20px; }
    .form-group label { display: block; font-weight: 600; margin-bottom: 8px; font-size: 14px; }
    .form-group input, .form-group select, .form-group textarea {
        width: 100%;
        padding: 12px;
        border: 1px solid var(--border-color);
        border-radius: var(--border-radius-md);
        font-size: 14px;
        box-sizing: border-box;
        transition: var(--transition-main);
        background-color: #F9FAFB; /* Sedikit berbeda dari background utama */
        font-family: 'Inter', sans-serif;
    }
    .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
        outline: none;
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px var(--primary-bg);
        background-color: var(--card-bg);
    }

    /* --- TABEL --- */
    .table-wrapper {
        overflow-x: auto;
        border: 1px solid var(--border-color);
        border-radius: var(--border-radius-lg);
        background: var(--card-bg);
    }
    table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
        min-width: 900px;
    }
    th, td {
        padding: 15px;
        border-bottom: 1px solid var(--border-color);
        font-size: 14px;
        vertical-align: middle;
    }
    thead th {
        font-weight: 600;
        background-color: #F9FAFB;
        color: var(--text-secondary);
        text-align: center;
    }
    tbody tr { transition: background-color 0.15s ease; }
    tbody tr:hover { background-color: var(--primary-bg); }
    tbody tr:last-child td { border-bottom: none; }
    
    .table-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 15px;
        font-size: 14px;
        color: var(--text-secondary);
        flex-wrap: wrap;
        gap: 15px;
    }
    .pagination-controls { display: flex; align-items: center; gap: 15px; }
    .pagination-controls select { padding: 5px 8px; border-radius: 6px; border: 1px solid var(--border-color); font-family: 'Inter', sans-serif; }
    .pagination-nav { display: flex; gap: 8px; }
    .pagination-nav button { background: var(--card-bg); border: 1px solid var(--border-color); width: 32px; height: 32px; border-radius: 6px; cursor: pointer; transition: var(--transition-main); }
    .pagination-nav button:hover { background-color: var(--primary-bg); color: var(--primary-color); border-color: var(--primary-color); }
    .pagination-nav button:disabled { opacity: 0.5; cursor: not-allowed; background-color: transparent; color: inherit; }

    /* --- STATUS & AKSI --- */
    td .status { padding: 5px 12px; border-radius: 99px; font-weight: 500; font-size: 12px; text-transform: capitalize; display: inline-flex; align-items: center; gap: 6px; }
    td .status::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background-color: currentColor; }
    td .status.tepat-waktu, td .status.diterima { background-color: var(--success-bg); color: var(--success-color); }
    td .status.terlambat, td .status.ditolak { background-color: var(--danger-bg); color: var(--danger-color); }
    td .status.pending { background-color: var(--pending-bg); color: var(--pending-color); }
    .action-icons i { cursor: pointer; margin: 0 8px; font-size: 18px; transition: var(--transition-main); color: var(--text-secondary); }
    .action-icons .fa-pencil:hover { color: var(--warning-color); transform: scale(1.2); }
    .action-icons .fa-trash-can:hover { color: var(--danger-color); transform: scale(1.2); }
    
    /* --- PROFIL --- */
    .profile-container { display: grid; grid-template-columns: 1fr 2.5fr; gap: 40px; align-items: start; }
    .profile-picture-section { text-align: center; }
    .profile-picture-wrapper {
        width: 160px;
        height: 160px;
        border-radius: 50%;
        margin: 0 auto 15px auto;
        overflow: hidden;
        position: relative;
        cursor: pointer;
        border: 4px solid var(--border-color);
        box-shadow: 0 6px 20px var(--shadow-color);
        transition: transform 0.3s ease;
    }
    .profile-picture-wrapper:hover { transform: scale(1.05) rotate(3deg); }
    .profile-picture-wrapper img { width: 100%; height: 100%; object-fit: cover; }
    .profile-picture-wrapper .overlay { position: absolute; inset: 0; background-color: rgba(0, 0, 0, 0.6); color: white; display: flex; justify-content: center; align-items: center; opacity: 0; transition: opacity 0.3s ease; border-radius: 50%; font-size: 24px; }
    .profile-picture-wrapper:hover .overlay { opacity: 1; }
    .profile-biodata-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px 25px; }
    .profile-biodata-grid .form-group { margin-bottom: 0; }
    .profile-biodata-grid input:disabled, .profile-biodata-grid select:disabled { background-color: transparent; border-color: transparent; padding-left: 0; color: var(--text-primary); cursor: default; -webkit-appearance: none; -moz-appearance: none; appearance: none; }

    /* --- TABS --- */
    .tabs { display: flex; gap: 5px; border-bottom: 1px solid var(--border-color); margin-bottom: 25px; }
    .tab-item {
        padding: 10px 20px;
        cursor: pointer;
        font-weight: 600;
        border-bottom: 3px solid transparent;
        transition: var(--transition-main);
        color: var(--text-secondary);
        border-radius: 8px 8px 0 0;
    }
    .tab-item:hover { background-color: var(--primary-bg); color: var(--primary-color); }
    .tab-item.active { color: var(--primary-color); border-bottom-color: var(--primary-color); }
    
    .tab-content { display: none; }
    .tab-content.active { display: block; animation: fadeIn 0.4s ease-out; }

    /* --- PRESENSI & HALAMAN SPESIFIK --- */
    .presensi-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; align-items: center; }
    .presensi-grid__waktu, .presensi-grid__lokasi { display: flex; flex-direction: column; align-items: center; text-align: center; }
    #tandaiButton { width: 80%; max-width: 280px; padding: 15px 30px; font-size: 18px; }
    .alert-box i { margin-right: 8px; }
    
    #alert-box-location { width: 90%; max-width: 390px; box-sizing: border-box; max-height: min-content; margin-bottom: 20px; }
    .map-container { width: 100%; max-width: 400px; height: 200px; border-radius: var(--border-radius-lg); overflow: hidden; border: 1px solid var(--border-color); }
    #realtime-clock {
        font-size: 48px;
        font-weight: 700;
        margin-bottom: 5px;
        background: var(--primary-grad);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    .alert-box { padding: 12px 16px; border-radius: var(--border-radius-md); margin-bottom: 15px; font-size: 14px; font-weight: 500; border-left: 4px solid; display: flex; align-items: center; }
    
    /* --- MODAL --- */
    @keyframes modal-fade-in { from { background: rgba(0,0,0,0); } to { background: rgba(23, 27, 32, 0.7); } }
    @keyframes modal-scale-up { from { transform: translateY(20px) scale(0.95); opacity: 0; } to { transform: translateY(0) scale(1); opacity: 1; } }
    .modal-overlay {
        display: none;
        position: fixed;
        z-index: 1000;
        inset: 0;
        background-color: rgba(23, 27, 32, 0.7);
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
        justify-content: center;
        align-items: center;
        animation: modal-fade-in 0.3s ease-out forwards;
        padding: 20px;
    }
    .modal-content {
        display:flex;
        flex-direction: column;
        padding: 0;
        width: 100%;
        max-width: 550px;
        max-height: 90vh;
        animation: modal-scale-up 0.3s ease-out forwards;
    }

    .modal-header { padding: 20px 25px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-color); font-size: 18px; font-weight: 600; }
    .modal-body { padding: 25px; overflow-y: auto; }
    .modal-footer { padding: 20px 25px; text-align: right; border-top: 1px solid var(--border-color); background-color: var(--background-color); border-radius: 0 0 var(--border-radius-lg) var(--border-radius-lg); }

    /* --- DRAG & DROP ZONE --- */
    .drop-zone {
        border: 2px dashed var(--border-color);
        border-radius: var(--border-radius-lg);
        padding: 40px;
        text-align: center;
        cursor: pointer;
        background-color: var(--background-color);
        color: var(--text-secondary);
        transition: var(--transition-main);
    }
    .drop-zone:hover, .drop-zone.drag-over {
        background-color: var(--primary-bg);
        border-color: var(--primary-color);
        color: var(--primary-color);
    }
    .drop-zone__icon { font-size: 48px; }
    .drop-zone__text { margin-top: 10px; font-weight: 500; }
    .drop-zone__input { display: none; }
    
    /* --- SORTABLE TABLE HEADER --- */
    thead th.sortable { cursor: pointer; position: relative; padding-right: 25px; }
    thead th.sortable::after {
        font-family: "Font Awesome 6 Free";
        font-weight: 900;
        content: "\f0dc";
        position: absolute;
        right: 10px;
        top: 50%;
        transform: translateY(-50%);
        color: #cccccc;
        transition: color 0.2s;
    }
    /* --- TOMBOL AKSI DI DALAM TABEL --- */
    .action-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 5px 10px;
        font-size: 12px;
        font-weight: 500;
        text-decoration: none;
        border-radius: var(--border-radius-md);
        transition: var(--transition-main);
        cursor: pointer;
        gap: 6px; /* Memberi jarak antara ikon dan teks */
    }

    .action-button.primary {
        background-color: var(--primary-bg);
        color: var(--primary-color);
        border: 1px solid var(--primary-color);
    }
    .action-button.primary:hover {
        background: var(--primary-grad);
        color: var(--white-color);
        border-color: transparent;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px var(--shadow-color);
    }    
    thead th.sortable:hover::after { color: var(--primary-color); }
    thead th.sortable.asc::after { content: "\f0de"; color: var(--primary-color); }
    thead th.sortable.desc::after { content: "\f0dd"; color: var(--primary-color); }
    
    /* --- CONFIRMATION BOX --- */
    .confirmation-box { padding: 25px; border-radius: var(--border-radius-lg); text-align: center; border: 1px solid var(--warning-color); background-color: var(--warning-bg); color: #B45309; }
    .confirmation-box h4 { margin-top: 0; font-size: 1.2em; color: var(--text-primary); }
    .confirmation-box .feedback-text { background-color: rgba(255, 255, 255, 0.5); padding: 15px; border-radius: 8px; margin: 15px 0; font-style: italic; color: var(--text-primary); }
    .confirmation-box .buttons { margin-top: 20px; display: flex; justify-content: center; gap: 15px; }
    
    /* --- MISC & HELPERS --- */
    .main-page-content { display: none; }
    .no-records { text-align: center; padding: 50px; color: var(--text-secondary); }
    .no-records i { font-size: 48px; margin-bottom: 15px; color: #ccc; }

    /* --- RESPONSIVE ADJUSTMENTS --- */
    @media (max-width: 768px) {
        .presensi-grid { grid-template-columns: 1fr; }
        .profile-container { grid-template-columns: 1fr; }
        .sidebar { position: fixed; left: -260px; } /* Sembunyikan sidebar di mobile, butuh JS untuk toggle */
        .main-content { padding: 15px; }
        .header { border-radius: 0; margin: -15px -15px 15px -15px; }
    }
</style>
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
    document.addEventListener('DOMContentLoaded', function() {
        const BASE_PATH = window.location.pathname.startsWith('/magang3515') ? '/magang3515' : '';   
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
        function showToast(message, type = 'success') {
            const colors = {
                success: 'linear-gradient(135deg, #FF85A2, #A779E9)',
                error: 'linear-gradient(to right, #ff5f6d, #ffc371)',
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
        function checkAccountStatus() {
            const isCurrentlyAccepted = <?php echo json_encode($show_full_menu); ?>;
            if (!isCurrentlyAccepted) {
                return;
            }

            fetch(`${BASE_PATH}/api/get_current_user_status.php`)
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.status_akun !== 'Diterima') {
                        alert('Status akun Anda telah diubah oleh admin. Anda akan diarahkan ke halaman login.');
                        window.location.href = `${BASE_PATH}/api/logout.php`;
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
        function handleHapusKegiatan(id) {
            if (confirm('Apakah Anda yakin ingin menghapus kegiatan ini?')) {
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


        let laporanMagangData = [], dokumenPendukungData = [];
        let updateAndRenderBulanan = () => {};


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

        const isDiterimaDanSetuju = <?php echo json_encode($show_full_menu); ?>;
        const butuhKonfirmasi = <?php echo json_encode($needs_confirmation); ?>;

        const injectHTML = () => {
            const berandaPage = document.getElementById('beranda-page');
            if (berandaPage) berandaPage.innerHTML = `
                <h2 class="welcome-title">Selamat Datang, <span id="beranda-user-name">Mahasiswa</span>!✨</h2>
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
            
            if (!clockElement || !dateElement || !tandaiButton || !mapFrame || !alertBox) return;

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
                        todayPresensi = presensiData.find(p => p.tanggal === today);

                        if (todayPresensi) {
                            tandaiButton.innerHTML = '<i class="fa-solid fa-right-from-bracket"></i> Tandai Pulang';
                            tandaiButton.dataset.action = 'pulang';
                            tandaiButton.disabled = false; 

                        } else {
                            tandaiButton.innerHTML = '<i class="fa-solid fa-right-to-bracket"></i> Tandai Datang';
                            tandaiButton.dataset.action = 'datang';
                            tandaiButton.disabled = false; 
                        }
                        } else {
                            presensiData = [];
                            renderPresensiTable();
                            todayPresensi = null;
                            tandaiButton.innerHTML = '<i class="fa-solid fa-right-to-bracket"></i> Tandai Datang';
                            tandaiButton.dataset.action = 'datang';
                            tandaiButton.disabled = false;
                        }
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
            navigator.geolocation.getCurrentPosition( (position) => {
                const { latitude, longitude } = position.coords;
                mapFrame.src = `https://maps.google.com/maps?q=${latitude},${longitude}&z=15&output=embed`;
                const distance = calculateDistance(latitude, longitude, officeLat, officeLon);
                
                if (distance > toleranceDistance) {
                    alertBox.style.cssText = "background-color: var(--danger-bg); border-color: var(--danger-color); color: var(--danger-color);";
                    alertBox.innerHTML = `Anda di luar lokasi magang (${distance.toFixed(2)} km)`;
                    tandaiButton.disabled = true;
                } else {
                    alertBox.style.cssText = "background-color: var(--success-bg); border-color: var(--success-color); color: var(--success-color);";
                    alertBox.innerHTML = `Anda di dalam lokasi magang (${distance.toFixed(2)} km)`;
                            if (tandaiButton.dataset.action !== 'selesai') {
            tandaiButton.disabled = false;
        }
                    if (todayPresensi && todayPresensi.waktu_pulang !== null) {
                        tandaiButton.disabled = true;
                    } else {
                        tandaiButton.disabled = false;
                    }
                }
            }, () => {  
                alertBox.innerHTML = `Tidak dapat mengakses lokasi Anda. Mohon aktifkan izin lokasi.`;
                tandaiButton.disabled = true;
            }, { timeout: 10000 });
            tandaiButton.addEventListener('click', function() {
                const action = this.dataset.action;
                if (!action || action === 'selesai') {
                    return;
                }

                const now = new Date();
                const timeString = now.toLocaleTimeString('it-IT', { hour12: false });
                const formData = new FormData();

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
                    showToast('Semua field wajib diisi!.', 'error');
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
                    kirimBtn.textContent = 'Simpan';
                });
            });
            tableBody.addEventListener('click', e => {
                if (e.target.classList.contains('fa-trash-can')) {
                    const id = e.target.dataset.id;
                    if (confirm('Yakin ingin menghapus pengajuan ini?')) {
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
                        if (!response.ok) {
                            throw new Error(`Server error: ${response.status}`);
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.success) {
                            if (data.data && Array.isArray(data.data) && data.data.length > 0) {
                                izinTableBody.innerHTML = '';
                                data.data.forEach((izin, index) => {
                                    const row = izinTableBody.insertRow();
                                    row.innerHTML = `
                                        <td>${index + 1}</td>
                                        <td>${izin.tanggal_izin}</td>
                                        <td>${izin.jenis_izin}</td>
                                        <td>${izin.keterangan}</td>
                                        <td style="text-align:center;">
                                            ${izin.bukti_file ? `<a href="${BASE_PATH}/${izin.bukti_file}" target="_blank" class="action-button primary"><i class="fa-solid fa-file-lines"></i> Lihat Bukti</a>` : '<span>-</span>'}</td>
                                        <td><span class="status">${izin.status_izin}</span></td>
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
                    showToast('Kolom Tanggal, Jenis Izin, dan Keterangan harus diisi!', 'error');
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
                    if (!response.ok) {
                        throw new Error('Respons server tidak valid. Status: ' + response.status);
                    }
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
                    if (valA < valB) {
                        return harianSortConfig.direction === 'asc' ? -1 : 1;
                    }
                    if (valA > valB) {
                        return harianSortConfig.direction === 'asc' ? 1 : -1;
                    }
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
                    showToast('Nama kegiatan dan tanggal wajib diisi!', 'error');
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
                alert(`Target untuk "${namaKegiatan}" berhasil disimpan: ${targetValue}`);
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
                        alert('Gagal memuat data penilaian: ' + (result.message || 'Tidak ada pesan error.'));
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
                    showToast('Mohon lengkapi Tanggal, dan pilih File Laporan!', 'error');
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
            laporanTableBody.addEventListener('click', function(e) {
                if (e.target.classList.contains('delete-btn')) {
                    const id_laporan = e.target.dataset.id;
                    
                    if (confirm('Apakah Anda yakin ingin menghapus laporan ini? Aksi ini tidak dapat dibatalkan.')) {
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
        function calculateWorkdays(startDate, endDate) {
            let count = 0;
            const curDate = new Date(startDate.getTime());
            while (curDate <= endDate) {
                const dayOfWeek = curDate.getDay();
                if (dayOfWeek !== 0 && dayOfWeek !== 6) {
                    count++;
                }
                curDate.setDate(curDate.getDate() + 1);
            }
            return count;
        }
        function updateBerandaStats(profil) {
            const elDaysElapsed = document.getElementById('days-elapsed');
            const elDaysRemaining = document.getElementById('days-remaining');
            const elProgressBar = document.getElementById('progress-bar');
            const elProgressPercent = document.getElementById('progress-percentage');
            const elTotalKegiatan = document.getElementById('total-kegiatan');
            if(!elDaysElapsed) return;
            fetch(`${BASE_PATH}/api/get_kegiatan.php`)
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        elTotalKegiatan.textContent = data.data.length;
                    } else {
                        elTotalKegiatan.textContent = '0';
                    }
                });
            if (!profil || !profil.periode_mulai || !profil.periode_selesai) {
                elDaysElapsed.textContent = 'Belum Diatur';
                elDaysRemaining.textContent = 'Belum Diatur';
                elProgressBar.style.width = '0%';
                elProgressPercent.textContent = '0%';
                return;
            }
            const startDate = new Date(profil.periode_mulai);
            const endDate = new Date(profil.periode_selesai);
            const today = new Date();
            startDate.setHours(0, 0, 0, 0);
            endDate.setHours(0, 0, 0, 0);
            today.setHours(0, 0, 0, 0);
            if (isNaN(startDate.getTime()) || isNaN(endDate.getTime()) || startDate > endDate) {
                console.error("Format tanggal periode magang tidak valid");
                elDaysElapsed.textContent = 'Error';
                elDaysRemaining.textContent = 'Error';
                return;
            }
            const totalWorkdays = calculateWorkdays(startDate, endDate);
            if (today > endDate) {
                elDaysElapsed.innerHTML = `${totalWorkdays} <small style="font-weight:500;">Hari Kerja</small>`;
                elDaysRemaining.textContent = 'Selesai';
                elProgressBar.style.width = '100%';
                elProgressPercent.textContent = '100%';
            } else if (today < startDate) {
                const workdaysUntilStart = calculateWorkdays(today, new Date(startDate.getTime() - 1));
                elDaysElapsed.textContent = 'Belum Mulai';
                elDaysRemaining.innerHTML = `${workdaysUntilStart} <small style="font-weight:500;">Hari Kerja Lagi</small>`;
                elProgressBar.style.width = '0%';
                elProgressPercent.textContent = '0%';
            } else {
                const workdaysPassed = calculateWorkdays(startDate, today);
                const workdaysLeft = calculateWorkdays(new Date(today.getTime() + 86400000), endDate);

                elDaysElapsed.innerHTML = `${workdaysPassed} <small style="font-weight:500;">Hari Kerja</small>`;
                elDaysRemaining.innerHTML = `${workdaysLeft} <small style="font-weight:500;">Hari Kerja</small>`;

                let percentage = totalWorkdays > 0 ? (workdaysPassed / totalWorkdays) * 100 : 0;
                percentage = Math.max(0, Math.min(100, percentage));
                elProgressBar.style.width = `${percentage.toFixed(2)}%`;
                elProgressPercent.textContent = `${Math.round(percentage)}%`;
            }
        }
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
                    showToast('Semua kolom wajib diisi.', 'error');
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

            dokumenTableBody.addEventListener('click', function(e) {
                if (e.target.classList.contains('delete-dokumen-btn')) {
                    const id_dokumen = e.target.dataset.id;
                    
                    if (confirm('Apakah Anda yakin ingin menghapus dokumen ini?')) {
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

            function handleKonfirmasi(action) {
                if (!confirm(`Apakah Anda yakin ingin ${action === 'setuju' ? 'menyetujui' : 'menolak'} perubahan periode ini?`)) {
                    return;
                }

                fetch(`${BASE_PATH}/api/konfirmasi_periode.php`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: action })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        showToast(data.message, 'success');
                        setTimeout(() => {
                            if (action === 'tidak_setuju') {
                                window.location.href = 'index.php';
                                window.location.reload();
                            }
                        }, 2000);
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
        if (isDiterimaDanSetuju) {
            navigateToPage('beranda');
        } else {
            navigateToPage('profil');
        }       
        document.getElementById('logout-btn-user').addEventListener('click', () => {
            if (confirm("Apakah Anda yakin ingin logout?")) {
                window.location.href = 'api/logout.php';
            }
        });    
        const isDiterima = <?php echo json_encode($show_full_menu); ?>;
        
        if (isDiterima) {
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
    </script>
</body>
</html>