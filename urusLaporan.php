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

// --- LOGIK PADAM LAPORAN ---
if (isset($_GET['delete_id'])) {
    $deleteID = $_GET['delete_id'];
    $stmtDelete = $conn->prepare("DELETE FROM laporan_keselamatan WHERE IDLaporan = ?");
    $stmtDelete->bind_param("i", $deleteID);
    if ($stmtDelete->execute()) {
        echo "<script>alert('Laporan berjaya dipadam.'); window.location.href='urusLaporan.php';</script>";
    }
    $stmtDelete->close();
}

// --- QUERY SENARAI LAPORAN ---
$query = "SELECT l.*, p.namaPengguna 
          FROM laporan_keselamatan l 
          JOIN pengguna p ON l.IDPengguna = p.IDPengguna 
          ORDER BY l.tarikh_hantar DESC";
$result = $conn->query($query);

// Fungsi untuk kriteria keselamatan (Pintu, Tingkap, dll)
function paparkanStatus($status) {
    if ($status == 'N/A' || empty($status)) {
        return '<span style="color: rgba(255,255,255,0.3);">-</span>';
    }
    $statusPositif = ['Normal', 'Bersih', 'Teratur', 'Ya', 'BAIK', 'Pelawat Tiada', 'Berjaya'];
    $warnaAwan = in_array($status, $statusPositif) ? 'bg-success' : 'bg-danger';
    return '<span class="badge ' . $warnaAwan . '">' . $status . '</span>';
}

// Fungsi khusus untuk lajur Status Laporan (BARU/SELESAI)
function paparkanStatusLaporan($status) {
    if (strtoupper($status) == 'BARU') {
        return '<span class="badge" style="background: rgba(255, 118, 117, 0.15); color: #ff7675; border: 1px solid rgba(255, 118, 117, 0.3);">BARU</span>';
    } else if (strtoupper($status) == 'SELESAI' || $status == 'Berjaya') {
        return '<span class="badge" style="background: rgba(0, 184, 148, 0.15); color: #00b894; border: 1px solid rgba(0, 184, 148, 0.3);">SELESAI</span>';
    } else {
        return '<span class="badge" style="background: rgba(255,255,255,0.1); color: white;">' . $status . '</span>';
    }
}
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Urus Laporan | SPB MBPJ</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        :root {
            --admin-purple: #6f42c1;
            --bg-dark: #1a1d21;
            --sidebar-bg: #111827;
            --card-bg: rgba(255, 255, 255, 0.03);
            --border-color: rgba(255, 255, 255, 0.1);
        }

        #dashboardMainContainer { display: flex; width: 100%; min-height: 100vh; overflow-x: hidden; background: var(--bg-dark); }
        
        .container-sidebar { 
            width: 260px; 
            min-height: 100vh; 
            transition: all 0.3s ease; 
            flex-shrink: 0; 
            background: var(--sidebar-bg);
        }
        
        .sidebar-collapsed .container-sidebar { width: 80px; }
        
        .dashboard-content-container { 
            flex-grow: 1; 
            min-width: 0; 
            display: flex; 
            flex-direction: column; 
            background: var(--bg-dark);
            transition: all 0.3s ease;
        }

        .sidebar-collapsed .user-info, 
        .sidebar-collapsed .dashboard-menu-lists span, 
        .sidebar-collapsed .sidebar-brand img { 
            display: none; 
        }
        .sidebar-collapsed .dashboard-menu-lists li a { justify-content: center; }

        .dashboard-content { padding: 30px; }
        .welcome-box {
            background: linear-gradient(135deg, var(--admin-purple) 0%, #8e44ad 100%) !important;
            color: white; padding: 25px; border-radius: 15px; margin-bottom: 25px;
        }

        .report-table-wrapper { 
            background: var(--card-bg); 
            border: 1px solid var(--border-color); 
            border-radius: 15px; 
            padding: 20px; 
            overflow-x: auto; 
            width: 100%;
        }

        table { width: 100%; border-collapse: collapse; min-width: 1400px; color: white; }
        th { text-align: left; padding: 15px; border-bottom: 2px solid var(--border-color); color: var(--admin-purple); font-size: 0.8rem; text-transform: uppercase; }
        td { padding: 15px; border-bottom: 1px solid var(--border-color); font-size: 0.85rem; color: rgba(255,255,255,0.8); }

        .badge { padding: 6px 12px; border-radius: 6px; font-size: 0.75rem; font-weight: 600; display: inline-block; white-space: nowrap; }
        .bg-success { background: rgba(0, 184, 148, 0.15); color: #00b894; border: 1px solid rgba(0, 184, 148, 0.3); }
        .bg-danger { background: rgba(255, 118, 117, 0.15); color: #ff7675; border: 1px solid rgba(255, 118, 117, 0.3); }

        .btn-delete { color: #ff7675; background: rgba(255, 118, 117, 0.1); border: 1px solid rgba(255, 118, 117, 0.2); padding: 8px; border-radius: 8px; transition: 0.3s; }
        .btn-delete:hover { background: #ff7675; color: white; }

        .dashboard-menu-lists li a { transition: all 0.3s ease; padding: 12px 20px; display: flex; align-items: center; text-decoration: none; color: rgba(255, 255, 255, 0.7); gap: 10px; }
        .dashboard-menu-lists li a:hover, .dashboard-menu-lists li.menuActive a { background-color: var(--admin-purple) !important; color: white !important; border-radius: 10px; }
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
                <li><a href="pentadbir.php"><i class="bi bi-house-door"></i> <span>Dashboard</span></a></li>
                <li class="menuActive"><a href="urusLaporan.php"><i class="bi bi-file-earmark-text"></i> <span>Laporan</span></a></li>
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
                <div class="live-clock">
                    <i class="bi bi-clock" style="color: var(--admin-purple);"></i>
                    <span id="realTimeClock">--:--</span>
                    <span style="font-size:0.85rem; color:#a1a1a1;">| <?php echo date('d M Y'); ?></span>
                </div>
            </div>
        </header>

        <main class="dashboard-content">
            <div class="welcome-box">
                <h2>Laporan Keselamatan</h2>
                <p>Urus dan semak rekod pemantauan pejabat secara terperinci.</p>
            </div>

            <div class="report-table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Tarikh</th>
                            <th>Nama</th>
                            <th>Pintu</th>
                            <th>Tingkap</th>
                            <th>Kelengkapan</th>
                            <th>Lantai</th>
                            <th>Sampah</th>
                            <th>Fail</th>
                            <th>Kabinet</th>
                            <th>Pelawat</th>
                            <th>Status Laporan</th>
                            <th style="text-align:center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result && $result->num_rows > 0): ?>
                            <?php while($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo date('d/m/Y', strtotime($row['tarikh_hantar'])); ?></td>
                                    <td><strong><?php echo htmlspecialchars($row['namaPengguna']); ?></strong></td>
                                    <td><?php echo paparkanStatus($row['pintu_status']); ?></td>
                                    <td><?php echo paparkanStatus($row['tingkap_status']); ?></td>
                                    <td><?php echo paparkanStatus($row['kelengkapan_status']); ?></td> 
                                    <td><?php echo paparkanStatus($row['kebersihan_lantai_status']); ?></td>
                                    <td><?php echo paparkanStatus($row['tong_sampah_status']); ?></td>
                                    <td><?php echo paparkanStatus($row['fail_status']); ?></td>
                                    <td><?php echo paparkanStatus($row['kabinet_status']); ?></td>
                                    <td><?php echo paparkanStatus($row['pelawat_status']); ?></td>
                                    <td><?php echo paparkanStatusLaporan($row['status']); ?></td>
                                    <td style="text-align:center;">
                                        <a href="urusLaporan.php?delete_id=<?php echo $row['IDLaporan']; ?>" 
                                           class="btn-delete" onclick="return confirm('Padam laporan ini?');">
                                            <i class="bi bi-trash3"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="12" style="text-align: center; padding: 40px; color: #a1a1a1;">Tiada rekod.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</div>

<script>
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
</script>
</body>
</html>