<?php
session_start();
include 'database/conn.php';

// 1. Kawalan Akses
if (!isset($_SESSION['IDPengguna']) || $_SESSION['jenisAkaun'] !== 'sistem') {
    header("Location: logMasuk.php");
    exit();
}

// 2. Logik Pengesahan & Rekod Log
if (isset($_POST['confirm_id'])) {
    $confirmID = $_POST['confirm_id'];
    $userID = $_SESSION['IDPengguna'];
    
    // Ambil maklumat laporan sedia ada untuk tujuan log yang lebih spesifik
    $stmtCheck = $conn->prepare("SELECT tarikh_hantar FROM laporan_keselamatan WHERE IDLaporan = ?");
    $stmtCheck->bind_param("i", $confirmID);
    $stmtCheck->execute();
    $resCheck = $stmtCheck->get_result()->fetch_assoc();
    $tahun = date("Y", strtotime($resCheck['tarikh_hantar']));
    $formattedID = "MBPJ-" . $tahun . "-" . str_pad($confirmID, 4, '0', STR_PAD_LEFT);
    $stmtCheck->close();

    // A. Kemaskini status laporan kepada 'SELESAI'
    $stmtConfirm = $conn->prepare("UPDATE laporan_keselamatan SET status = 'SELESAI', keseluruhan_fizikal = 'SELESAI' WHERE IDLaporan = ?");
    $stmtConfirm->bind_param("i", $confirmID);
    
    if ($stmtConfirm->execute()) {
        
        // B. Rekodkan aktiviti ke dalam jadual log_aktiviti
        $aktivitiLog = "Mengesahkan tugasan selesai bagi Laporan: " . $formattedID;
        $statusLog = "Berjaya";
        
        $stmtLog = $conn->prepare("INSERT INTO log_aktiviti (IDPengguna, aktiviti, status, tarikh_masa) VALUES (?, ?, ?, NOW())");
        $stmtLog->bind_param("iss", $userID, $aktivitiLog, $statusLog);
        $stmtLog->execute();
        $stmtLog->close();

        echo "<script>alert('Tugasan $formattedID telah disahkan selesai dan log telah direkodkan.'); window.location.href='sistem.php';</script>";
    } else {
        echo "<script>alert('Ralat sistem: Gagal mengemaskini maklumat.');</script>";
    }
    $stmtConfirm->close();
}

$namaPengguna = $_SESSION['namaPengguna'];

// 3. Ambil Semua Laporan
$sql_all = "SELECT l.*, p.namaPengguna as pengadu, p.bahagian 
            FROM laporan_keselamatan l 
            JOIN pengguna p ON l.IDPengguna = p.IDPengguna 
            ORDER BY (l.status = 'SELESAI') ASC, l.tarikh_hantar DESC";
$result_reports = $conn->query($sql_all);

// Statistik Ringkas
$totalPending = $conn->query("SELECT COUNT(*) as total FROM laporan_keselamatan WHERE status != 'SELESAI' OR status IS NULL")->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Dashboard | MBPJ</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="style.css"> 
    <style>
        :root {
            --primary-blue: #3b82f6;
            --glass: rgba(255, 255, 255, 0.03);
            --glass-border: rgba(255, 255, 255, 0.08);
            --text-main: #f1f5f9;
        }

        body { background-color: #0f172a; color: var(--text-main); font-family: 'Poppins', sans-serif; margin: 0; overflow-x: hidden; }
        
        #dashboardMainContainer { display: flex; width: 100%; min-height: 100vh; }
        
        .container-sidebar { 
            width: 260px; min-width: 260px; background: #111827; display: flex; flex-direction: column;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); overflow: hidden; white-space: nowrap; z-index: 100;
        }

        .sidebar-collapsed .container-sidebar { width: 0; min-width: 0; opacity: 0; pointer-events: none; }

        .dashboard-content-container { flex-grow: 1; display: flex; flex-direction: column; min-width: 0; width: 100%; }
        
        .dashboard-topNav {
            display: flex; justify-content: space-between; align-items: center; padding: 15px 30px;
            background: #111827; border-bottom: 1px solid var(--glass-border); height: 70px;
        }

        .welcome-card {
            background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%);
            padding: 30px; border-radius: 20px; margin-bottom: 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        
        .report-card {
            background: var(--glass); border: 1px solid var(--glass-border); padding: 20px; border-radius: 15px; 
            margin-bottom: 15px; display: flex; justify-content: space-between; align-items: center;
            transition: 0.3s; backdrop-filter: blur(10px);
        }
        
        .report-card:hover { border-color: var(--primary-blue); transform: translateX(5px); }
        
        .status-pill {
            padding: 5px 12px; border-radius: 8px; font-size: 11px; font-weight: 600;
            text-transform: uppercase; display: flex; align-items: center; gap: 6px;
        }
        .pill-pending { background: rgba(245, 158, 11, 0.1); color: #f59e0b; border: 1px solid rgba(245, 158, 11, 0.2); }
        .pill-done { background: rgba(16, 185, 129, 0.1); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.2); }

        .btn-action {
            background: var(--primary-blue); color: white; border: none; padding: 8px 18px; 
            border-radius: 10px; font-weight: 600; cursor: pointer; transition: 0.2s;
        }
        .btn-action:hover { background: #2563eb; transform: scale(1.05); }
    </style>
</head>
<body>

<div id="dashboardMainContainer"> 
    <aside class="container-sidebar">
        <div class="sidebar-brand"><img src="assets/img/mbpj-logo.png" alt="MBPJ Logo" class="logo"></div>
        <div class="dashboard-sidebar-user">
            <div class="user-avatar"><i class="bi bi-person-circle"></i></div>
            <div class="user-info">
                <span class="user-name"><?php echo htmlspecialchars($namaPengguna); ?></span>
                <span class="user-role"><i> Staf Sistem</i></span>
            </div>
        </div>
        <nav class="dashboard-sidebar-menu">
            <ul class="dashboard-menu-lists">
                <li class="menuActive"><a href="sistem.php"><i class="bi bi-clipboard-data"></i> Senarai Laporan</a></li>
                <hr style="border: 0; border-top: 1px solid var(--border-color); margin: 15px 20px;">
                <li style="margin-top: 340px;">
                    <a href="index.php" onclick="return confirm('Log Keluar?');" style="color: #ff7675; display: flex; align-items: center; padding: 10px 20px; text-decoration: none;">
                        <i class="bi bi-box-arrow-left" style="margin-right: 10px;"></i> <span>Log Keluar</span>
                    </a>
                </li>
            </ul>   
        </nav>
    </aside>

    <div class="dashboard-content-container">
        <header class="dashboard-topNav">
            <div class="nav-left">
                <a href="#" id="toggleBtn" style="color: white; font-size: 1.5rem;"><i class="bi bi-list"></i></a>
            </div>
            <div class="nav-right" style="color: white; display: flex; gap: 20px; align-items: center;">
                <div style="display: flex; align-items: center; gap: 8px;">
                    <i class="bi bi-clock"></i>
                    <span id="realTimeClock" style="font-weight: 500;">--:--</span>
                </div>
                <span style="font-size: 0.85rem; color: #a1a1a1;"><?php echo date('d M Y'); ?></span>
            </div>
        </header>

        <main class="dashboard-content" style="padding: 30px;">
            <div class="welcome-card">
                <h2 style="font-weight: 700; color: white;">Portal Pengesahan Kerja</h2>
                <p style="color: rgba(255,255,255,0.8);">Sila semak laporan fizikal dan sahkan tugasan yang telah selesai.</p>
                <div style="margin-top: 15px; font-size: 12px; background: rgba(255,255,255,0.1); display: inline-block; padding: 6px 15px; border-radius: 30px;">
                    <i class="bi bi-info-circle"></i> <?php echo $totalPending; ?> Tugasan Belum Selesai
                </div>
            </div>

            <div class="report-grid">
                <?php if ($result_reports->num_rows > 0): ?>
                    <?php while ($report = $result_reports->fetch_assoc()): 
                        $tahun = date("Y", strtotime($report['tarikh_hantar']));
                        $displayID = "MBPJ-" . $tahun . "-" . str_pad($report['IDLaporan'], 4, '0', STR_PAD_LEFT);
                        $isSelesai = (isset($report['status']) && strtoupper($report['status']) == 'SELESAI');
                    ?>
                        <div class="report-card">
                            <div>
                                <span style="color: var(--primary-blue); font-weight: 700; font-size: 13px;"><?php echo $displayID; ?></span>
                                <h2 style="font-size: 16px; font-weight: 600; margin: 4px 0;"><?php echo htmlspecialchars($report['pengadu']); ?></h2>
                                <p style="font-size: 12px; color: #94a3b8;"><?php echo htmlspecialchars($report['bahagian']); ?> • <?php echo date("d/m/y", strtotime($report['tarikh_hantar'])); ?></p>
                            </div>

                            <div style="display: flex; align-items: center; gap: 24px;">
                                <span class="status-pill <?php echo $isSelesai ? 'pill-done' : 'pill-pending'; ?>">
                                    <i class="bi <?php echo $isSelesai ? 'bi-check-all' : 'bi-hourglass-split'; ?>"></i>
                                    <?php echo $isSelesai ? 'SELESAI' : 'BELUM SELESAI'; ?>
                                </span>

                                <div style="display: flex; gap: 10px;">
                                    <?php if (!$isSelesai): ?>
                                        <form method="POST" style="margin:0;" onsubmit="return confirm('Sahkan tugasan ini telah selesai?');">
                                            <input type="hidden" name="confirm_id" value="<?php echo $report['IDLaporan']; ?>">
                                            <button type="submit" class="btn-action">Sah Selesai</button>
                                        </form>
                                    <?php endif; ?>
                                    <a href="lihatLaporanSistem.php?id=<?php echo $report['IDLaporan']; ?>" title="Lihat Laporan" style="color: white; background: var(--glass); width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; border-radius: 12px; border: 1px solid var(--glass-border);">
                                        <i class="bi bi-chevron-right"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div style="text-align: center; padding: 100px; opacity: 0.5;">
                        <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                        <p>Tiada laporan masuk buat masa ini.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>

<script>
    function updateClock() {
        const now = new Date();
        const clock = document.getElementById('realTimeClock');
        if(clock) clock.textContent = String(now.getHours()).padStart(2, '0') + ":" + String(now.getMinutes()).padStart(2, '0');
    }
    setInterval(updateClock, 1000);
    updateClock();

    const toggleBtn = document.getElementById('toggleBtn');
    const mainWrap = document.getElementById('dashboardMainContainer');
    
    toggleBtn.addEventListener('click', (e) => { 
        e.preventDefault();
        mainWrap.classList.toggle('sidebar-collapsed');
    });
</script>

</body>
</html>