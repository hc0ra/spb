<?php
session_start();
include 'database/conn.php';

// 1. Check login session
if (!isset($_SESSION['IDPengguna'])) {
    header("Location: logMasuk.php");
    exit();
}

// Get user data from session for display
$namaPengguna = $_SESSION['namaPengguna'];
$jawatan = $_SESSION['jawatan'];
$gredJawatan = $_SESSION['gredJawatan'];
$jenisAkaun = $_SESSION['jenisAkaun'];
$bahagian = $_SESSION['bahagian'];

$id_user = $_SESSION['IDPengguna'];

// 2. Check if ID is provided in URL
if (!isset($_GET['id'])) {
    header("Location: pengguna.php");
    exit();
}

$reportID = $_GET['id'];
$currentUserID = $_SESSION['IDPengguna'];

// 3. Fetch specific report details (ensure user can only see their own report)
$query = "SELECT * FROM laporan_keselamatan WHERE IDLaporan = ? AND IDPengguna = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $reportID, $currentUserID);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "<script>alert('Laporan tidak ditemui atau anda tidak mempunyai akses.'); window.location.href='pengguna.php';</script>";
    exit();
}

$report = $result->fetch_assoc();

// Format ID display
$tahun = date("Y", strtotime($report['tarikh_hantar']));
$displayID = "MBPJ-" . $tahun . "-" . str_pad($report['IDLaporan'], 4, '0', STR_PAD_LEFT);
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Butiran Laporan | SPB MBPJ</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
    :root {
        --primary: #2575fc;
        --success: #28a745;
        --danger: #dc3545;
        --warning: #f39c12;
        --glass: rgba(252, 252, 252, 0.03);
        --glass-border: rgba(255, 255, 255, 0.08);
    }
    .dashboard-sidebar-user {
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            text-align: left;
            gap: 10px;
        }

        .user-info {
            overflow: hidden;
            word-wrap: break-word;
        }

        .user-name {
            display: block;
            font-weight: 600;
            white-space: normal;
        }

        .sidebar-collapsed .container-sidebar {
            margin-left: -280px;
        }
        .section-footer label { font-size: 13px; font-weight: 700; color: #475569; }
        .overall-select { padding: 8px 12px; border-radius: 6px; border: 1px solid #cbd5e0; font-family: 'Poppins', sans-serif; font-size: 13px; font-weight: 600; cursor: pointer; pointer-events: none; background-color: #e9ecef;-webkit-appearance: none;
    -moz-appearance: none;
    appearance: none;
    background-image: none; }
    

    .dashboard-content { 
        padding: 40px; 
        background: radial-gradient(circle at top right, #111, #000); 
        min-height: 100vh; 
        color: white; 
        font-family: 'Poppins', sans-serif;
    }

    .back-btn { 
        display: inline-flex; 
        align-items: center; 
        gap: 10px; 
        color: #a1a1a1; 
        text-decoration: none; 
        margin-bottom: 30px; 
        font-size: 14px; 
        transition: all 0.3s ease; 
    }
    .back-btn:hover { color: var(--primary); transform: translateX(-5px); }

    .report-header { 
        background: linear-gradient(135deg, rgba(37, 117, 252, 0.1) 0%, rgba(255, 255, 255, 0.02) 100%);
        padding: 30px; 
        border-radius: 20px; 
        border: 1px solid var(--glass-border); 
        margin-bottom: 30px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.5);
    }
    .report-header h2 { margin: 0; font-size: 24px; font-weight: 600; letter-spacing: 0.5px; }
    .report-header p { margin: 8px 0 0; color: rgba(255,255,255,0.5); font-size: 13px; }

    /* New Verification Badge Design */
    .verification-status {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-top: 15px;
        padding: 10px 15px;
        background: rgba(255, 255, 255, 0.05);
        border-radius: 12px;
        width: fit-content;
        border: 1px solid var(--glass-border);
    }

    .details-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 25px; }

    .detail-card { 
        background: var(--glass); 
        backdrop-filter: blur(10px);
        border: 1px solid var(--glass-border); 
        border-radius: 18px; 
        padding: 25px; 
        transition: all 0.3s ease;
    }

    .card-title { 
        font-size: 12px; 
        font-weight: 700; 
        color: var(--primary); 
        text-transform: uppercase; 
        margin-bottom: 20px; 
        display: flex; 
        align-items: center; 
        gap: 12px; 
    }

    .info-row { 
        display: flex; 
        justify-content: space-between; 
        align-items: center;
        margin-bottom: 15px; 
        font-size: 14px; 
    }
    .info-label { color: rgba(255,255,255,0.4); }
    .info-value { color: #fff; font-weight: 500; }

    .catatan-box { 
        background: rgba(0, 0, 0, 0.3); 
        padding: 12px 15px; 
        border-radius: 10px; 
        font-size: 13px; 
        color: rgba(255,255,255,0.7); 
        border-left: 3px solid var(--primary); 
        margin-top: 5px; 
        margin-bottom: 15px;
    }

    .status-pill { 
        padding: 5px 14px; 
        border-radius: 30px; 
        font-size: 11px; 
        font-weight: 700; 
        text-transform: uppercase;
        pointer-events: none;
        user-select: none;
        cursor: default;
    }
    .pill-baik { background: rgba(40, 167, 69, 0.1); color: #4ade80; border: 1px solid rgba(74, 222, 128, 0.3); }
    .pill-tidak { background: rgba(220, 53, 69, 0.1); color: #f87171; border: 1px solid rgba(248, 113, 113, 0.3); }
    .pill-selesai { background: rgba(40, 167, 69, 0.2); color: #4ade80; border: 1px solid #4ade80; }
    .pill-pending { background: rgba(243, 156, 18, 0.1); color: #f39c12; border: 1px solid rgba(243, 156, 18, 0.3); }

    /* Print Header - Hidden by default */
    #print-header {
        display: none;
    }

    @media print {
        @page { 
            size: A4; 
            margin: 0; 
        }
        
        body { 
            background: white !important; 
            color: #000 !important; 
            font-family: 'Arial', sans-serif !important; 
            margin: 0;
            padding: 0;
        }
        
        /* Hide screen elements */
        .container-sidebar,
        .back-btn,
        .btn-kemaskini-container,
        .verification-status {
            display: none !important;
        }

        .dashboard-content-container {
            margin-left: 0 !important;
        }

        .dashboard-content {
            padding: 0 !important;
            background: white !important;
            color: #000 !important;
        }

        /* Show and style print header */
        #print-header { 
            display: block !important;
            page-break-inside: avoid;
        }

        /* Professional letterhead design */
        .print-header-top {
            background: linear-gradient(135deg, #0a3d62 0%, #1e3799 50%, #2575fc 100%);
            padding: 25px 40px;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .print-header-top::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 300px;
            height: 300px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 50%;
        }

        .print-header-content {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            position: relative;
            z-index: 1;
            gap: 25px;
        }

        .print-logo-wrapper {
            background: white;
            padding: 15px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .print-logo { 
            width: 80px; 
            height: auto;
        }

        .print-org-info {
            flex: 1;
            margin-left: 25px;
        }

        .print-org-info h1 { 
            margin: 0; 
            font-size: 22px; 
            font-weight: bold;
            text-transform: uppercase; 
            color: white;
            letter-spacing: 1.5px;
            text-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }

        .print-org-info .tagline {
            font-size: 11px;
            color: rgba(255,255,255,0.9);
            margin-top: 5px;
            font-style: italic;
            letter-spacing: 0.5px;
        }

        .print-qr-section {
            background: white;
            padding: 12px;
            border-radius: 8px;
            text-align: center;
            font-size: 8px;
            color: #666;
        }

        /* Document info bar */
        .print-doc-info {
            background: #f8f9fa;
            padding: 20px 40px;
            border-bottom: 3px solid #2575fc;
        }

        .print-doc-title {
            text-align: center;
            margin-bottom: 15px;
        }

        .print-doc-title h2 {
            margin: 0;
            font-size: 16px;
            color: #1e3799;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .print-doc-title .doc-id {
            display: inline-block;
            background: #2575fc;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            margin-top: 8px;
        }

        .print-meta-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-top: 15px;
        }

        .print-meta-item {
            background: white;
            padding: 10px;
            border-radius: 6px;
            border-left: 3px solid #2575fc;
        }

        .print-meta-item .label {
            font-size: 9px;
            color: #666;
            text-transform: uppercase;
            font-weight: bold;
            margin-bottom: 4px;
            display: block;
        }

        .print-meta-item .value {
            font-size: 11px;
            color: #000;
            font-weight: 600;
        }

        /* Content wrapper */
        .print-content-wrapper {
            padding: 30px 40px;
        }

        /* Report header in print */
        .report-header {
            background: #f8f9fa !important;
            border: 2px solid #2575fc !important;
            border-radius: 8px !important;
            padding: 20px !important;
            margin-bottom: 20px !important;
            box-shadow: none !important;
            page-break-inside: avoid;
        }

        .report-header h2 {
            color: #2575fc !important;
            font-size: 18px !important;
            margin-bottom: 8px !important;
        }

        .report-header p {
            color: #555 !important;
            font-size: 11px !important;
        }

        /* Detail cards in print */
        .details-grid {
            display: block !important;
        }

        .detail-card {
            background: white !important;
            border: 1px solid #ddd !important;
            border-radius: 6px !important;
            padding: 15px !important;
            margin-bottom: 15px !important;
            page-break-inside: avoid;
        }

        .card-title {
            color: #2575fc !important;
            font-size: 12px !important;
            font-weight: bold !important;
            border-bottom: 2px solid #2575fc;
            padding-bottom: 8px;
            margin-bottom: 12px !important;
        }

        .info-row {
            font-size: 11px !important;
            margin-bottom: 10px !important;
            border-bottom: 1px dotted #e0e0e0;
            padding-bottom: 6px;
        }

        .info-label {
            color: #666 !important;
            font-weight: normal;
        }

        .info-value {
            color: #000 !important;
            font-weight: 600;
        }

        .catatan-box {
            background: #fff8e1 !important;
            border-left: 3px solid #f39c12 !important;
            color: #000 !important;
            padding: 10px !important;
            font-size: 10px !important;
            margin: 8px 0 !important;
        }

        .status-pill {
            padding: 4px 10px !important;
            font-size: 9px !important;
            border-radius: 3px !important;
        }

        .pill-baik {
            background: #d4edda !important;
            color: #155724 !important;
            border: 1px solid #28a745 !important;
        }

        .pill-tidak {
            background: #f8d7da !important;
            color: #721c24 !important;
            border: 1px solid #dc3545 !important;
        }

        .pill-selesai {
            background: #d4edda !important;
            color: #155724 !important;
            border: 1px solid #28a745 !important;
        }

        .pill-pending {
            background: #fff3cd !important;
            color: #856404 !important;
            border: 1px solid #f39c12 !important;
        }

        /* Footer */
        .print-footer {
            display: block !important;
            margin-top: 30px;
            padding-top: 15px;
            border-top: 2px solid #ddd;
            font-size: 9px;
            color: #888;
            text-align: center;
        }
    }

    /* Print footer - hidden by default */
    .print-footer {
        display: none;
    }

    .dashboard-menu-lists li a.log-keluar-link {
            transition: all 0.3s ease;
        }

        .dashboard-menu-lists li a.log-keluar-link:hover {
            background-color: #ff4757 !important;
            color: #ffffff !important;
            border-radius: 8px;
        }

        .dashboard-menu-lists li a.log-keluar-link:hover i,
        .dashboard-menu-lists li a.log-keluar-link:hover span {
            color: #ffffff !important;
        }
</style>
</head>
<body>
    <!-- Print Header (only visible when printing) -->
    <div id="print-header">
        <!-- Professional Letterhead Header -->
        <div class="print-header-top">
            <div class="print-header-content">
                <div class="print-logo-wrapper">
                    <img src="assets/img/mbpj-logo.png" alt="Logo MBPJ" class="print-logo">
                </div>
                <div class="print-org-info">
                    <h1>Majlis Bandaraya Petaling Jaya</h1>
                    <p class="tagline">Petaling Jaya City Council</p>
                </div>
            </div>
        </div>

        <!-- Document Information Bar -->
        <div class="print-doc-info">
            <div class="print-doc-title">
                <h2>Laporan Keselamatan Bilik Operasi</h2>
                <span class="doc-id"><?php echo $displayID; ?></span>
            </div>
            
            <div class="print-meta-grid">
                <div class="print-meta-item">
                    <span class="label">Tarikh Hantar</span>
                    <span class="value"><?php echo date("d/m/Y", strtotime($report['tarikh_hantar'])); ?></span>
                </div>
                <div class="print-meta-item">
                    <span class="label">Masa Hantar</span>
                    <span class="value"><?php echo date("h:i A", strtotime($report['tarikh_hantar'])); ?></span>
                </div>
                <div class="print-meta-item">
                    <span class="label">Pelapor</span>
                    <span class="value"><?php echo htmlspecialchars($namaPengguna); ?></span>
                </div>
                <div class="print-meta-item">
                    <span class="label">Tarikh Cetak</span>
                    <span class="value"><?php echo date("d/m/Y h:i A"); ?></span>
                </div>
            </div>
        </div>
    </div>

    <div class="print-content-wrapper">

    <div id="dashboardMainContainer"> 
        <aside class="container-sidebar" id="container_sidebar">
        <div class="sidebar-brand">
             <img src="assets/img/mbpj-logo.png" alt="Logo" class="logo">
        </div>
        
        <div class="dashboard-sidebar-user">
            <div class="user-avatar"><i class="bi bi-person-circle"></i></div>
            <div class="user-info">
                <span class="user-name"><?php echo htmlspecialchars($namaPengguna); ?></span>
                <span class="user-role"><?php echo htmlspecialchars(ucfirst($jenisAkaun)); ?></span>
                
                <?php if (!empty($jawatan) || !empty($bahagian)): ?>
                    <details style="margin-top: 5px; cursor: pointer;">
                        <summary style="font-size: 10px; opacity: 0.6; list-style: none; display: flex; align-items: center; gap: 4px; outline: none; color: #fff;">
                             <i class="bi bi-chevron-down" style="font-size: 8px;"></i>
                        </summary>
                        <div style="margin-top: 8px; display: flex; flex-direction: column; gap: 6px;">
                            <?php if (!empty($jawatan)): ?>
                                <div style="display: flex; align-items: flex-start; gap: 6px;">
                                    <i class="bi bi-briefcase" style="font-size: 11px; color: #2575fc; margin-top: 2px;"></i>
                                    <span style="font-size: 10px; color: #fff; opacity: 0.8; line-height: 1.4;"><?php echo htmlspecialchars($jawatan); ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($bahagian)): ?>
                                <div style="display: flex; align-items: flex-start; gap: 6px;">
                                    <i class="bi bi-building" style="font-size: 11px; color: #2575fc; margin-top: 2px;"></i>
                                    <span style="font-size: 10px; color: #fff; opacity: 0.8; line-height: 1.4;"><?php echo htmlspecialchars($bahagian); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </details>
                <?php endif; ?>
            </div>
        </div>
        
        <nav class="dashboard-sidebar-menu">
            <ul class="dashboard-menu-lists">
                <li><a href="pengguna.php"><i class="bi bi-house-door"></i> Dashboard</a></li>
                 <li><a href="laporanBaru.php"><i class="bi bi-file-earmark-text"></i> Laporan Baru</a></li>
                <li><a href="profil.php"><i class="bi bi-person"></i> Profil</a></li>
                <li style="margin-top: 120px;"><a href="index.php" onclick="return confirm('Log Keluar?');" class="log-keluar-link" style="color: #ff7675;"><i class="bi bi-box-arrow-left"></i> <span>Log Keluar</span></a></li>
            </ul>   
        </nav>
    </aside>

        <div class="dashboard-content-container">
            <main class="dashboard-content">
                <a href="pengguna.php" class="back-btn"><i class="bi bi-arrow-left"></i> Kembali </a>

                <div class="report-header">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                        <div>
                            <h2>Butiran Laporan: <?php echo $displayID; ?></h2>
                            <p><i class="bi bi-calendar3"></i> Tarikh Dihantar: <?php echo date("d F Y, h:i A", strtotime($report['tarikh_hantar'])); ?></p>
                            
                            <div class="verification-status">
                                <span style="font-size: 11px; font-weight: 600; color: rgba(255,255,255,0.6);">STATUS SISTEM:</span>
                                <?php 
                                if(isset($report['status']) && strtoupper($report['status']) == 'SELESAI'): ?>
                                    <span class="status-pill pill-selesai"><i class="bi bi-patch-check-fill"></i> SUDAH SELESAI</span>
                                <?php else: ?>
                                    <span class="status-pill pill-pending"><i class="bi bi-hourglass-split"></i> BELUM SELESAI</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <button onclick="window.print()" class="back-btn" style="background:none; border:none; cursor:pointer; color:var(--primary); font-weight:600;">
                            <i class="bi bi-printer"></i> Cetak PDF
                        </button>
                    </div>
                </div>

                <div class="details-grid">
                    <div class="detail-card">
                        <div class="card-title"><i class="bi bi-shield-lock"></i> 1. Fizikal</div>
                        <div class="info-row">
                            <span class="info-label">Pintu Utama:</span>
                            <span class="info-value"><?php echo $report['pintu_status']; ?></span>
                        </div>
                        <?php if(!empty($report['pintu_catatan'])): ?>
                            <div class="catatan-box">Catatan: <?php echo htmlspecialchars($report['pintu_catatan']); ?></div>
                        <?php endif; ?>

                        <div class="info-row">
                            <span class="info-label">Tingkap:</span>
                            <span class="info-value"><?php echo $report['tingkap_status']; ?></span>
                        </div>
                        <?php if(!empty($report['tingkap_catatan'])): ?>
                            <div class="catatan-box">Catatan: <?php echo htmlspecialchars($report['tingkap_catatan']); ?></div>
                        <?php endif; ?>

                        <div class="info-row">
                            <span class="info-label">Kelengkapan:</span>
                            <span class="info-value"><?php echo $report['kelengkapan_status']; ?></span>
                        </div>
                        <?php if(!empty($report['kelengkapan_catatan'])): ?>
                            <div class="catatan-box">Catatan: <?php echo htmlspecialchars($report['kelengkapan_catatan']); ?></div>
                        <?php endif; ?>
                        <div class="info-row" style="margin-top:15px; border-top: 1px solid var(--glass-border); padding-top:10px;">
                            <span class="info-label">KESELURUHAN FIZIKAL:</span>
                            <span class="status-pill <?php echo (strtoupper($report['keseluruhan_fizikal']) == 'BAIK') ? 'pill-baik' : 'pill-tidak'; ?>">
                                <?php echo htmlspecialchars($report['keseluruhan_fizikal']); ?>
                            </span>
                        </div>
                    </div>

                    <div class="detail-card">
                        <div class="card-title"><i class="bi bi-stars"></i> 2. Kebersihan</div>
                        <div class="info-row">
                            <span class="info-label">Lantai & Meja:</span>
                            <span class="info-value"><?php echo $report['kebersihan_lantai_status']; ?></span>
                        </div>
                        <?php if(!empty($report['kebersihan_lantai_catatan'])): ?>
                            <div class="catatan-box">Catatan: <?php echo htmlspecialchars($report['kebersihan_lantai_catatan']); ?></div>
                        <?php endif; ?>

                        <div class="info-row">
                            <span class="info-label">Tong Sampah:</span>
                            <span class="info-value"><?php echo $report['tong_sampah_status']; ?></span>
                        </div>
                        <?php if(!empty($report['tong_sampah_catatan'])): ?>
                            <div class="catatan-box">Catatan: <?php echo htmlspecialchars($report['tong_sampah_catatan']); ?></div>
                        <?php endif; ?>

                        <div class="info-row" style="margin-top:15px; border-top: 1px solid var(--glass-border); padding-top:10px;">
                            <span class="info-label">KESELURUHAN KEBERSIHAN:</span>
                            <span class="status-pill <?php echo (strtoupper($report['keseluruhan_kebersihan']) == 'BAIK') ? 'pill-baik' : 'pill-tidak'; ?>">
                                <?php echo htmlspecialchars($report['keseluruhan_kebersihan']); ?>
                            </span>
                        </div>
                    </div>

                    <div class="detail-card">
                        <div class="card-title"><i class="bi bi-file-earmark-lock"></i> 3. Dokumen</div>
                        <div class="info-row">
                            <span class="info-label">Status Fail:</span>
                            <span class="info-value"><?php echo $report['fail_status']; ?></span>
                        </div>
                        <?php if(!empty($report['fail_catatan'])): ?>
                             <div class="catatan-box">Catatan: <?php echo htmlspecialchars($report['fail_catatan']); ?></div>
                        <?php endif; ?>

                        <div class="info-row">
                            <span class="info-label">Status Kabinet:</span>
                            <span class="info-value"><?php echo isset($report['kabinet_status']) ? $report['kabinet_status'] : 'N/A'; ?></span>
                        </div>
                        <?php if(!empty($report['kabinet_catatan'])): ?>
                             <div class="catatan-box">Catatan: <?php echo htmlspecialchars($report['kabinet_catatan']); ?></div>
                        <?php endif; ?>

                        <div class="info-row" style="margin-top:15px; border-top: 1px solid var(--glass-border); padding-top:10px;">
                            <span class="info-label">KESELURUHAN DOKUMEN:</span>
                            <span class="status-pill <?php echo (strtoupper($report['keseluruhan_dokumen']) == 'BAIK') ? 'pill-baik' : 'pill-tidak'; ?>">
                                <?php echo htmlspecialchars($report['keseluruhan_dokumen']); ?>
                            </span>
                        </div>
                    </div>

                    <div class="detail-card">
                        <div class="card-title"><i class="bi bi-people"></i> 4. Personel</div>
                        <div class="info-row">
                            <span class="info-label">Pematuhan Aktiviti Pelawat:</span>
                            <span class="info-value"><?php echo $report['pelawat_status']; ?></span>
                        </div>
                        <div class="info-row" style="margin-top:15px; border-top: 1px solid var(--glass-border); padding-top:10px;">
                            <span class="info-label">KESELURUHAN PERSONEL:</span>
                            <span class="status-pill <?php echo (strtoupper($report['keseluruhan_personel']) == 'BAIK') ? 'pill-baik' : 'pill-tidak'; ?>">
                                <?php echo htmlspecialchars($report['keseluruhan_personel']); ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Print Footer -->
                <div class="print-footer">
                    <p>Dokumen ini dijana secara automatik oleh Sistem Pemantauan Bilik (SPB) MBPJ</p>
                    <p>© <?php echo date("Y"); ?> Majlis Bandaraya Petaling Jaya. Hak Cipta Terpelihara.</p>
                </div>

                <div class="btn-kemaskini-container" style="margin-top: 30px; text-align: center;">
                    <a href="kemaskiniLaporan.php?id=<?php echo $reportID; ?>" style="text-decoration: none; padding: 12px 25px; border-radius: 8px; background: #f39c12; color: #fff; font-weight: 600;">
                        <i class="bi bi-pencil-square"></i> Kemaskini 
                    </a>
                </div>
            </main>
        </div>
    </div>
</body>
</html>