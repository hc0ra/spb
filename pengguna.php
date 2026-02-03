<?php
session_start();
include 'database/conn.php';

// 1. Check if user is logged in
if (!isset($_SESSION['IDPengguna'])) {
    header("Location: logMasuk.php");
    exit();
}

$id_user = $_SESSION['IDPengguna'];

// 2. INTERNAL DELETE LOGIC
if (isset($_GET['delete_id'])) {
    $deleteID = $_GET['delete_id'];
    
    // Security check: ensure user owns the report
    $stmtDelete = $conn->prepare("DELETE FROM laporan_keselamatan WHERE IDLaporan = ? AND IDPengguna = ?");
    $stmtDelete->bind_param("ii", $deleteID, $id_user);
    
    if ($stmtDelete->execute()) {
        echo "<script>alert('Laporan berjaya dipadam.'); window.location.href='pengguna.php';</script>";
    } else {
        echo "<script>alert('Ralat: Gagal memadam laporan.');</script>";
    }
    $stmtDelete->close();
}

// 3. Get user data
$namaPengguna = $_SESSION['namaPengguna'];
$jawatan = isset($_SESSION['jawatan']) ? $_SESSION['jawatan'] : '';
$gredJawatan = isset($_SESSION['gredJawatan']) ? $_SESSION['gredJawatan'] : '';
$jenisAkaun = $_SESSION['jenisAkaun'];
$bahagian = isset($_SESSION['bahagian']) ? $_SESSION['bahagian'] : '';

// 4. Fetch reports & Count for Stats
$sql_all = "SELECT * FROM laporan_keselamatan WHERE IDPengguna = ? ORDER BY tarikh_hantar DESC";
$stmt = $conn->prepare($sql_all);
$stmt->bind_param("i", $id_user);
$stmt->execute();
$result_reports = $stmt->get_result();

$total_reports = $result_reports->num_rows;
$pending_count = 0;
$selesai_count = 0;

$reports_array = [];
while ($row = $result_reports->fetch_assoc()) {
    $reports_array[] = $row;
    
    // LOGIK DIUBAH: Guna kolum 'status' untuk pengiraan stats
    $status_laporan = isset($row['status']) ? strtoupper(trim($row['status'])) : '';
    if ($status_laporan == 'SELESAI') {
        $selesai_count++;
    } else {
        $pending_count++;
    }
}
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Pengguna | SPB MBPJ</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        /* MAKE TEXT UNCLICKABLE */
        body {
            user-select: none; 
            -webkit-user-select: none;
            -moz-user-select: none;
            -ms-user-select: none;
            overflow-x: hidden;
        }

        /* --- SIDEBAR TOGGLE LOGIC (FIXED) --- */
        #dashboardMainContainer {
            display: flex;
            width: 100%;
            min-height: 100vh;
        }

        .container-sidebar {
            width: 280px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            flex-shrink: 0;
            z-index: 1000;
        }

        .dashboard-content-container {
            flex-grow: 1;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            width: 100%; /* Changed from calc to allow full width */
            min-width: 0;
        }

        /* COLLAPSED STATE: Full Hide to prevent floating icons */
        .sidebar-collapsed .container-sidebar {
            margin-left: -280px;
        }

        /* REMOVE ARROW FOR KESELURUHAN STATUS */
        .overall-select {
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
            background-image: none !important;
            cursor: default;
        }

        /* REST OF YOUR ORIGINAL DESIGN */
        a, button, .icon-btn, #toggleBtn, .scroll-container, details, summary {
            pointer-events: auto !important;
        }

        h1, h3, p, span:not(.stat-value), label {
            pointer-events: none;
        }

        .report-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: rgba(255, 255, 255, 0.05);
            padding: 16px 20px;
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
            margin-bottom: 12px;
        }

        .report-item:hover {
            background: rgba(255, 255, 255, 0.08);
            transform: translateX(5px);
            border-color: rgba(37, 117, 252, 0.4);
        }

        .report-id {
            font-weight: 600; color: #fff; font-size: 14px; letter-spacing: 0.5px;
        }

        .report-date { color: #a1a1a1; font-size: 12px; display: block; }

        .status-badge {
            padding: 4px 12px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .action-group { display: flex; gap: 8px; align-items: center; }

        .icon-btn {
            width: 38px; height: 38px;
            display: flex; align-items: center; justify-content: center;
            border-radius: 10px; text-decoration: none;
            font-size: 1.2rem; transition: all 0.2s ease;
            background: transparent; border: none;
        }

        .btn-view { color: rgba(255, 255, 255, 0.6); }
        .btn-view:hover { color: #2575fc; background: rgba(37, 117, 252, 0.1); }

        .btn-delete { color: rgba(255, 255, 255, 0.6); }
        .btn-delete:hover { color: #ff4d4d; background: rgba(255, 77, 77, 0.1); }

        .scroll-container::-webkit-scrollbar { width: 6px; }
        .scroll-container::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
        }
        
        .stats-container {
            display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-top: 20px;
        }
        .stat-card {
            background: rgba(255, 255, 255, 0.1);
            padding: 15px; border-radius: 12px;
            display: flex; align-items: center; gap: 12px;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        .stat-icon {
            width: 40px; height: 40px; border-radius: 8px;
            display: flex; align-items: center; justify-content: center; font-size: 1.2rem;
        }
        .stat-info .stat-value { display: block; font-size: 18px; font-weight: 600; color: #fff; }
        .stat-info .stat-label { font-size: 11px; color: rgba(255,255,255,0.6); text-transform: uppercase; letter-spacing: 0.5px; }

        .dashboard-sidebar-user {
            padding: 20px; margin: 10px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 15px; overflow: hidden;
        }

        .info-detail-row {
            font-size: 10px; opacity: 0.8; display: flex; 
            align-items: flex-start; gap: 6px; margin-bottom: 4px;
        }

        .info-detail-text { white-space: normal; word-break: break-word; line-height: 1.4; flex: 1; }

        .dashboard-menu-lists li a.log-keluar-link:hover {
            background-color: #ff4757 !important; color: #ffffff !important; border-radius: 8px;
        }
        @media print {
            body { background: white !important; color: black !important; }
            .container-sidebar, .back-btn, .menu-logout, #toggleBtn, .btn-kemaskini-container { display: none !important; }
            .dashboard-content-container { margin: 0 !important; width: 100% !important; }
            .dashboard-content { background: white !important; padding: 0 !important; color: black !important; }
            h2, p, span, div, .info-label, .info-value { color: black !important; opacity: 1 !important; }
            .report-header, .detail-card { 
                background: white !important; 
                border: 1px solid #ddd !important; 
                box-shadow: none !important; 
                color: black !important;
            }
        }
    </style>
</head>
<body>

<div id="dashboardMainContainer"> 
    <aside class="container-sidebar" id="container_sidebar">
        <div class="sidebar-brand">
             <img src="assets/img/mbpj-logo.png" alt="System Logo" class="logo">
        </div>
        
        <div class="dashboard-sidebar-user">
            <div class="user-avatar"><i class="bi bi-person-circle"></i></div>
            <div class="user-info">
                <span class="user-name" style="display: block; font-weight: 600; color: #fff;"><?php echo htmlspecialchars($namaPengguna); ?></span>
                <span class="user-role" style="display: block; font-size: 12px; color: rgba(255,255,255,0.6);"><?php echo htmlspecialchars(ucfirst($jenisAkaun)); ?></span>
                
                <?php if (!empty($jawatan) || !empty($bahagian)): ?>
                    <details style="margin-top: 5px; cursor: pointer;">
                        <summary style="font-size: 10px; opacity: 0.6; list-style: none; display: flex; align-items: center; gap: 4px; outline: none;">
                             <i class="bi bi-chevron-down" style="font-size: 8px; transition: transform 0.2s;"></i>
                        </summary>
                        <div style="margin-top: 8px; display: flex; flex-direction: column; gap: 6px;">
                            <?php if (!empty($jawatan)): ?>
                                <div class="info-detail-row">
                                    <i class="bi bi-briefcase" style="font-size: 11px; color: #2575fc; margin-top: 2px;"></i>
                                    <span class="info-detail-text"><?php echo htmlspecialchars($jawatan); ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($bahagian)): ?>
                                <div class="info-detail-row">
                                    <i class="bi bi-building" style="font-size: 11px; color: #2575fc; margin-top: 2px;"></i>
                                    <span class="info-detail-text"><?php echo htmlspecialchars($bahagian); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </details>
                <?php endif; ?>
            </div>
        </div>

        <nav class="dashboard-sidebar-menu">
            <ul class="dashboard-menu-lists">
                <li class="menuActive"><a href="pengguna.php"><i class="bi bi-house-door"></i> <span>Dashboard</span></a></li>
                <li><a href="laporanBaru.php"><i class="bi bi-file-earmark-text"></i> <span>Laporan Baru</span></a></li>
                <li><a href="profil.php"><i class="bi bi-person"></i> <span>Profil</span></a></li>
                
                <li style="margin-top: 200px;"><a href="index.php" onclick="return confirm('Log Keluar?');" class="log-keluar-link" style="color: #ff7675;"><i class="bi bi-box-arrow-left"></i> <span>Log Keluar</span></a></li>
            </ul>   
        </nav>
    </aside>

    <div class="dashboard-content-container">
        <header class="dashboard-topNav">
            <div class="nav-left"><a href="#" id="toggleBtn"><i class="bi bi-list"></i></a></div>
            <div class="nav-right" style="color: white; display: flex; gap: 20px; align-items: center;">
                <div style="display: flex; align-items: center; gap: 8px;">
                    <i class="bi bi-clock"></i>
                    <span id="realTimeClock" style="font-weight: 500;">--:--</span>
                </div>
                <span style="font-size: 0.85rem; color: #a1a1a1;"><?php echo date('d M Y'); ?></span>
            </div>
        </header>

        <main class="dashboard-content">
            <div class="dashboard-content-main"> 
                <div class="welcome-box" style="padding: 25px;">
                    <h1 style="margin: 0; font-size: 24px;">Status Laporan</h1>
                    <p style="font-size: 12px; opacity: 0.8; margin-top: 5px;">Ringkasan maklumat dan rekod aktiviti laporan keselamatan anda.</p>

                    <div class="stats-container">
                        <div class="stat-card">
                            <div class="stat-icon" style="background: rgba(0, 0, 0, 0.2); color: #2575fc;"><i class="bi bi-files"></i></div>
                            <div class="stat-info">
                                <span class="stat-value"><?php echo $total_reports; ?></span>
                                <span class="stat-label">Jumlah Laporan</span>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon" style="background: rgba(0, 0, 0, 0.2); color: #f39c12;"><i class="bi bi-hourglass-split"></i></div>
                            <div class="stat-info">
                                <span class="stat-value"><?php echo $pending_count; ?></span>
                                <span class="stat-label">Belum Selesai</span>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon" style="background: rgba(0, 0, 0, 0.2); color: #28a745;"><i class="bi bi-check-circle"></i></div>
                            <div class="stat-info">
                                <span class="stat-value"><?php echo $selesai_count; ?></span>
                                <span class="stat-label">Selesai</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div style="margin-top: 30px;">
                    <h3 style="font-size: 18px; color: #fff; margin-bottom: 20px; font-weight: 500;">
                        <i class="bi bi-clock-history" style="color: #2575fc; margin-right: 10px;"></i> Rekod Laporan
                    </h3>

                    <div class="scroll-container" style="max-height: 400px; overflow-y: auto; padding-right: 10px;">
                        <?php if (count($reports_array) > 0): ?>
                            <?php foreach ($reports_array as $report): 
                                $tahun = date("Y", strtotime($report['tarikh_hantar']));
                                $reportID = $report['IDLaporan']; 
                                $displayID = "MBPJ-" . $tahun . "-" . str_pad($reportID, 4, '0', STR_PAD_LEFT);
                                
                                // LOGIK DIUBAH: Guna kolum 'status' untuk paparan Badge
                                $isSelesai = (isset($report['status']) && strtoupper($report['status']) == 'SELESAI');
                            ?>
                                <div class="report-item">
                                    <div>
                                        <span class="report-id"><?php echo $displayID; ?></span>
                                        <span class="report-date"><?php echo date("d M Y • h:i A", strtotime($report['tarikh_hantar'])); ?></span>
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 20px">
                                        <span class="status-badge" style="background: <?php echo $isSelesai ? 'rgba(40,167,69,0.1)' : 'rgba(243,156,18,0.1)'; ?>; color: <?php echo $isSelesai ? '#28a745' : '#f39c12'; ?>; border: 1px solid <?php echo $isSelesai ? 'rgba(40,167,69,0.3)' : 'rgba(243,156,18,0.3)'; ?>;">
                                            <i class="bi <?php echo $isSelesai ? 'bi-check-circle-fill' : 'bi-hourglass-split'; ?>"></i>
                                            <?php echo $isSelesai ? 'SELESAI' : 'BELUM SELESAI'; ?>
                                        </span>
                                        <div class="action-group">
                                            <a href="lihatLaporan.php?id=<?php echo $reportID; ?>" class="icon-btn btn-view" title="Lihat Laporan"><i class="bi bi-eye"></i></a>
                                            <a href="pengguna.php?delete_id=<?php echo $reportID; ?>" class="icon-btn btn-delete" title="Padam Laporan" onclick="return confirm('Padam laporan ini secara kekal?');"><i class="bi bi-trash3"></i></a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div style="text-align: center; padding: 50px; opacity: 0.5;">
                                <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                                <p>Tiada rekod dijumpai.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
    function updateClock() {
        const now = new Date();
        const hours = String(now.getHours()).padStart(2, '0');
        const minutes = String(now.getMinutes()).padStart(2, '0');
        const clockEl = document.getElementById('realTimeClock');
        if(clockEl) clockEl.textContent = `${hours}:${minutes}`;
    }
    setInterval(updateClock, 1000);
    updateClock();

    const toggleBtn = document.getElementById('toggleBtn');
    const mainWrap = document.getElementById('dashboardMainContainer');
    
    if(toggleBtn) {
        toggleBtn.addEventListener('click', (e) => {
            e.preventDefault();
            mainWrap.classList.toggle('sidebar-collapsed');
        });
    }

    // Handle responsiveness
    document.addEventListener('click', (e) => {
        if (window.innerWidth <= 768) {
            const sidebar = document.getElementById('container_sidebar');
            if (mainWrap.classList.contains('sidebar-collapsed') && 
                !sidebar.contains(e.target) && 
                e.target !== toggleBtn && 
                !toggleBtn.contains(e.target)) {
                mainWrap.classList.remove('sidebar-collapsed');
            }
        }
    });
</script>
</body>
</html>