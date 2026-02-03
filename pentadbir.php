<?php
session_start();
include 'database/conn.php';

// Kawalan akses: Hanya pentadbir sahaja
if (!isset($_SESSION['IDPengguna']) || $_SESSION['jenisAkaun'] !== 'pentadbir') {
    header("Location: logMasuk.php");
    exit();
}

$namaPengguna = isset($_SESSION['namaPengguna']) ? $_SESSION['namaPengguna'] : 'Pentadbir';
$jenisAkaun  = isset($_SESSION['jenisAkaun']) ? $_SESSION['jenisAkaun'] : '';

// --- LOGIK PENAPIS ---
$selectedMonth = isset($_GET['fMonth']) ? $_GET['fMonth'] : '';
$selectedYear = isset($_GET['fYear']) ? $_GET['fYear'] : date('Y');

$whereClause = "WHERE YEAR(l.tarikh_hantar) = '$selectedYear'";
if ($selectedMonth != '') {
    $whereClause .= " AND MONTH(l.tarikh_hantar) = '$selectedMonth'";
}

// --- PENGIRAAN STATISTIK KOTAK ---
$res1 = $conn->query("SELECT COUNT(*) as total FROM pengguna");
$totalPengguna = ($res1 && $res1->num_rows > 0) ? $res1->fetch_assoc()['total'] : 0;

$res2 = $conn->query("SELECT COUNT(*) as total FROM laporan_keselamatan ");
$totalLaporan = ($res2 && $res2->num_rows > 0) ? $res2->fetch_assoc()['total'] : 0;

// Penyelarasan logik status 'Pending' dan 'Selesai' berdasarkan kolum 'status'
$res3 = $conn->query("SELECT COUNT(*) as total FROM laporan_keselamatan WHERE status = 'Baru' OR status = 'BARU'");
$laporanPending = ($res3 && $res3->num_rows > 0) ? $res3->fetch_assoc()['total'] : 0;

$res4 = $conn->query("SELECT COUNT(*) as total FROM laporan_keselamatan WHERE status = 'SELESAI'");
$laporanSelesai = ($res4 && $res4->num_rows > 0) ? $res4->fetch_assoc()['total'] : 0;

// --- DATA UNTUK GRAF BAHAGIAN ---
$deptLabels = array(); $deptCounts = array();
$deptData = $conn->query("SELECT p.bahagian, COUNT(l.IDLaporan) as jumlah FROM laporan_keselamatan l JOIN pengguna p ON l.IDPengguna = p.IDPengguna $whereClause GROUP BY p.bahagian ORDER BY p.bahagian ASC");
if($deptData){
    while($row = $deptData->fetch_assoc()) {
        $deptLabels[] = !empty($row['bahagian']) ? $row['bahagian'] : 'Lain-lain';
        $deptCounts[] = (int)$row['jumlah'];
    }
}

// --- DATA UNTUK TREND ---
$trendLabels = array(); $trendCounts = array();
$months = array("January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December");
$dataMap = array_fill_keys($months, 0);

$trendQuery = "SELECT MONTHNAME(tarikh_hantar) as label, COUNT(*) as jumlah 
               FROM laporan_keselamatan 
               WHERE YEAR(tarikh_hantar) = '$selectedYear' 
               GROUP BY MONTH(tarikh_hantar) 
               ORDER BY MONTH(tarikh_hantar) ASC";

$trendRes = $conn->query($trendQuery);
if($trendRes){
    while($row = $trendRes->fetch_assoc()) {
        $dataMap[$row['label']] = (int)$row['jumlah'];
    }
}
$trendLabels = array_keys($dataMap);
$trendCounts = array_values($dataMap);

// --- DATA UNTUK CARTA JAWATAN ---
$jawatanLabels = array(); $jawatanCounts = array(); $jawatanDepts = array();
$jawatanData = $conn->query("SELECT p.jawatan, p.bahagian, COUNT(l.IDLaporan) as jumlah FROM laporan_keselamatan l JOIN pengguna p ON l.IDPengguna = p.IDPengguna $whereClause GROUP BY p.jawatan, p.bahagian");
if($jawatanData){
    while($row = $jawatanData->fetch_assoc()) {
        $jawatanLabels[] = $row['jawatan'];
        $jawatanCounts[] = (int)$row['jumlah'];
        $jawatanDepts[] = !empty($row['bahagian']) ? $row['bahagian'] : 'Lain-lain';
    }
}

// --- DATA UNTUK KATEGORI MASALAH ---
$catLabels = ['Fizikal', 'Kebersihan', 'Dokumen', 'Pelawat'];
$catCounts = [0, 0, 0, 0];
$qF = $conn->query("SELECT COUNT(*) as t FROM laporan_keselamatan l $whereClause AND l.keseluruhan_fizikal != 'BAIK'");
if($qF) $catCounts[0] = (int)$qF->fetch_assoc()['t'];
$qP = $conn->query("SELECT COUNT(*) as t FROM laporan_keselamatan l $whereClause AND l.keseluruhan_kebersihan != 'BAIK'");
if($qP) $catCounts[1] = (int)$qP->fetch_assoc()['t'];
$qD = $conn->query("SELECT COUNT(*) as t FROM laporan_keselamatan l $whereClause AND l.keseluruhan_dokumen != 'BAIK'");
if($qD) $catCounts[2] = (int)$qD->fetch_assoc()['t'];
$qS = $conn->query("SELECT COUNT(*) as t FROM laporan_keselamatan l $whereClause AND l.keseluruhan_personel != 'BAIK'");
if($qS) $catCounts[3] = (int)$qS->fetch_assoc()['t'];
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pentadbir | SPB MBPJ</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="style.css">
    <style>
        :root { 
            --admin-purple: #6f42c1; 
            --bg-dark: #1a1d21; 
            --sidebar-bg: #111827; 
            --card-bg: rgba(255, 255, 255, 0.03); 
            --border-color: rgba(255, 255, 255, 0.1); 
        }

        #dashboardMainContainer { display: flex; width: 100%; min-height: 100vh; background: var(--bg-dark); transition: all 0.3s ease; }
        
        /* SIDEBAR STYLING */
        .container-sidebar { 
            width: 260px; 
            min-height: 100vh; 
            background: var(--sidebar-bg); 
            transition: all 0.3s ease; 
            flex-shrink: 0; 
            z-index: 1000;
        }
        
        .sidebar-collapsed .container-sidebar { width: 80px; }
        
        .sidebar-collapsed .user-info, 
        .sidebar-collapsed .dashboard-menu-lists span, 
        .sidebar-collapsed .sidebar-brand img { 
            display: none; 
        }
        
        .sidebar-collapsed .dashboard-menu-lists li a { justify-content: center; }

        .dashboard-content-container { 
            flex-grow: 1; 
            min-width: 0; 
            display: flex; 
            flex-direction: column; 
        }

        .dashboard-menu-lists li a { 
            transition: all 0.3s ease; 
            padding: 12px 20px; 
            display: flex; 
            align-items: center; 
            text-decoration: none; 
            color: rgba(255, 255, 255, 0.7); 
            gap: 10px;
        }
        
        .dashboard-menu-lists li a:hover, .dashboard-menu-lists li.menuActive a { 
            background-color: var(--admin-purple) !important; 
            color: white !important; 
            border-radius: 10px; 
        }

        /* STATS & CHARTS */
        .stats-container { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 25px; }
        .stat-card { background: var(--card-bg); border: 1px solid var(--border-color); padding: 15px; border-radius: 12px; display: flex; align-items: center; gap: 12px; backdrop-filter: blur(10px); }
        .stat-icon { width: 45px; height: 45px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; color: white; background: var(--admin-purple); flex-shrink: 0; }
        .stat-info h3 { font-size: 1.2rem; color: #fff; margin: 0; }
        .stat-info p { color: #a1a1a1; margin: 0; font-size: 0.75rem; white-space: nowrap; }
        
        .charts-wrapper { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; animation: fadeIn 0.8s ease-out; }
        .chart-section { background: var(--card-bg); border: 1px solid var(--border-color); padding: 20px; border-radius: 15px; position: relative; }
        .chart-container { width: 100%; height: 250px; position: relative; }
        .no-data-overlay { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); color: #ff7675; font-size: 0.8rem; text-align: center; pointer-events: none; z-index: 10; }
        
        .filter-row { display: flex; gap: 10px; align-items: center; margin-bottom: 20px; background: var(--card-bg); padding: 12px; border-radius: 10px; border: 1px solid var(--border-color); }
        .filter-row select { background: #1a1d21; color: white; border: 1px solid var(--border-color); padding: 5px 10px; border-radius: 5px; font-size: 0.85rem; }
        .filter-row button { background: var(--admin-purple); color: white; border: none; padding: 5px 15px; border-radius: 5px; cursor: pointer; font-size: 0.85rem; }
        
        @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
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
                <span class="user-role"><?php echo htmlspecialchars(ucfirst($jenisAkaun)); ?></span>
            </div>
        </div>
        <nav class="dashboard-sidebar-menu">
            <ul class="dashboard-menu-lists">
                <li class="menuActive"><a href="pentadbir.php"><i class="bi bi-house-door"></i> <span>Dashboard</span></a></li>
                <li><a href="urusLaporan.php"><i class="bi bi-file-earmark-text"></i> <span>Laporan</span></a></li>
                <li><a href="urusPengguna.php"><i class="bi bi-people"></i> <span>Pengguna</span></a></li>
                <li><a href="logAktiviti.php"><i class="bi bi-clock-history"></i> <span>Log Aktiviti</span></a></li>
                <hr style="border: 0; border-top: 1px solid var(--border-color); margin: 15px 20px;">
                <li><a href="index.php" onclick="return confirm('Log Keluar?');" style="color: #ff7675;"><i class="bi bi-box-arrow-left"></i> <span>Log Keluar</span></a></li>
            </ul>   
        </nav>
    </aside>

    <div class="dashboard-content-container">
        <header class="dashboard-topNav">
            <div class="nav-left"><a href="javascript:void(0)" id="toggleBtn" style="color:white; font-size: 1.5rem;"><i class="bi bi-list"></i></a></div>
            <div class="nav-right">
                <div class="live-clock" style="color: white; display: flex; align-items: center; gap: 10px;">
                    <i class="bi bi-clock" style="color: var(--admin-purple);"></i>
                    <span id="realTimeClock">--:--</span>
                    <span style="font-size:0.85rem; color:#a1a1a1;">| <?php echo date('d M Y'); ?></span>
                </div>
            </div>
        </header>

        <main class="dashboard-content" style="padding: 20px;">
            <form method="GET" class="filter-row">
                <span style="color:white; font-size:0.85rem;">Carian:</span>
                <select name="fMonth">
                    <option value="">Semua Bulan</option>
                    <?php for($m=1; $m<=12; $m++): 
                        $sel = ($selectedMonth == $m) ? 'selected' : '';
                        echo "<option value='$m' $sel>".date('F', mktime(0,0,0,$m,1))."</option>";
                    endfor; ?>
                </select>
                <select name="fYear">
                    <?php for($y=2026; $y>=2025; $y--): 
                        $sel = ($selectedYear == $y) ? 'selected' : '';
                        echo "<option value='$y' $sel>$y</option>";
                    endfor; ?>
                </select>
                <button type="submit">Cari</button>
                <a href="pentadbir.php" style="color:#a1a1a1; text-decoration:none; font-size:0.8rem; margin-left:10px;">Reset</a>
            </form>

            <div class="stats-container">
                <div class="stat-card">
                    <div class="stat-icon"><i class="bi bi-people-fill"></i></div>
                    <div class="stat-info"><h3><?php echo $totalPengguna; ?></h3><p>Jumlah Pengguna</p></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background: #00b894;"><i class="bi bi-file-earmark-text-fill"></i></div>
                    <div class="stat-info"><h3><?php echo $totalLaporan; ?></h3><p>Jumlah Laporan </p></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background: #fdcb6e;"><i class="bi bi-exclamation-circle-fill"></i></div>
                    <div class="stat-info"><h3><?php echo $laporanPending; ?></h3><p>Belum Selesai</p></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background: #0984e3;"><i class="bi bi-check-circle-fill"></i></div>
                    <div class="stat-info"><h3><?php echo $laporanSelesai; ?></h3><p>Laporan Selesai</p></div>
                </div>
            </div>

            <div class="charts-wrapper">
                <div class="chart-section">
                    <h3 style="color: white; font-size: 0.9rem; margin-bottom:15px;">Trend Laporan (<?php echo $selectedYear; ?>)</h3>
                    <div class="chart-container"><canvas id="trendChart"></canvas></div>
                </div>
                <div class="chart-section">
                    <h3 style="color: white; font-size: 0.9rem; margin-bottom:15px;"> Jawatan</h3>
                    <?php if(empty($jawatanLabels)) echo '<div class="no-data-overlay">Tiada data ditemui</div>'; ?>
                    <div class="chart-container"><canvas id="jawatanChart"></canvas></div>
                </div>
                <div class="chart-section">
                    <h3 style="color: white; font-size: 0.9rem; margin-bottom:15px;"> Bahagian</h3>
                    <?php if(empty($deptLabels)) echo '<div class="no-data-overlay">Tiada data ditemui</div>'; ?>
                    <div class="chart-container"><canvas id="bahagianChart"></canvas></div>
                </div>
                <div class="chart-section">
                    <h3 style="color: white; font-size: 0.9rem; margin-bottom:15px;">Kategori Masalah</h3>
                    <?php if($totalLaporan == 0) echo '<div class="no-data-overlay">Tiada data ditemui</div>'; ?>
                    <div class="chart-container"><canvas id="radarKategoriChart"></canvas></div>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
    // Sidebar Logic
    const mainWrap = document.getElementById('dashboardMainContainer');
    if (localStorage.getItem('sidebarStatus') === 'collapsed') {
        mainWrap.classList.add('sidebar-collapsed');
    }

    document.getElementById('toggleBtn').addEventListener('click', () => { 
        mainWrap.classList.toggle('sidebar-collapsed'); 
        localStorage.setItem('sidebarStatus', mainWrap.classList.contains('sidebar-collapsed') ? 'collapsed' : 'expanded');
    });

    function updateTime() {
        const now = new Date();
        document.getElementById('realTimeClock').textContent = String(now.getHours()).padStart(2, '0') + ":" + String(now.getMinutes()).padStart(2, '0');
    }
    setInterval(updateTime, 1000); updateTime();

    // Chart Logic
    const palette = ['#6f42c1', '#00b894', '#fdcb6e', '#0984e3', '#ff7675', '#e84393', '#00cec9', '#fab1a0', '#a29bfe', '#55efc4'];
    const deptLabels = <?php echo json_encode($deptLabels); ?>;
    const deptColorMap = {};
    deptLabels.forEach((dept, index) => { deptColorMap[dept] = palette[index % palette.length]; });

    const bahagianColors = deptLabels.map(dept => deptColorMap[dept]);
    const jawatanDeptMapping = <?php echo json_encode($jawatanDepts); ?>;
    const jawatanColors = jawatanDeptMapping.map(dept => deptColorMap[dept]);

    var commonOptions = { 
        responsive: true, maintainAspectRatio: false, 
        plugins: { legend: { display: false } }, 
        scales: { 
            y: { beginAtZero: true, grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#636e72', stepSize: 1 } }, 
            x: { ticks: { color: '#636e72' } } 
        } 
    };

    new Chart(document.getElementById('trendChart'), {
        type: 'line',
        data: { labels: <?php echo json_encode($trendLabels); ?>, datasets: [{ data: <?php echo json_encode($trendCounts); ?>, borderColor: '#6f42c1', backgroundColor: 'rgba(111, 66, 193, 0.1)', fill: true, tension: 0.4 }] },
        options: commonOptions
    });

    new Chart(document.getElementById('jawatanChart'), {
        type: 'bar',
        data: { labels: <?php echo json_encode($jawatanLabels); ?>, datasets: [{ data: <?php echo json_encode($jawatanCounts); ?>, backgroundColor: jawatanColors, maxBarThickness: 50 }] },
        options: commonOptions
    });

    new Chart(document.getElementById('bahagianChart'), {
        type: 'bar',
        data: { labels: deptLabels, datasets: [{ data: <?php echo json_encode($deptCounts); ?>, backgroundColor: bahagianColors, maxBarThickness: 50 }] },
        options: commonOptions
    });

    new Chart(document.getElementById('radarKategoriChart'), {
        type: 'radar',
        data: {
            labels: <?php echo json_encode($catLabels); ?>,
            datasets: [{
                label: 'Jumlah Masalah',
                data: <?php echo json_encode($catCounts); ?>,
                fill: true,
                backgroundColor: 'rgba(232, 67, 147, 0.2)',
                borderColor: '#e84393',
                pointBackgroundColor: '#e84393'
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { r: { grid: { color: 'rgba(255,255,255,0.1)' }, pointLabels: { color: '#a1a1a1' }, ticks: { display: false, stepSize: 1 } } }
        }
    });
</script>
</body>
</html>