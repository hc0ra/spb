<?php
session_start();
include 'database/conn.php';

// Kawalan akses: Hanya pentadbir sahaja
if (!isset($_SESSION['IDPengguna']) || $_SESSION['jenisAkaun'] !== 'pentadbir') {
    header("Location: logMasuk.php");
    exit();
}

$namaPengguna = isset($_SESSION['namaPengguna']) ? $_SESSION['namaPengguna'] : 'Pentadbir';
$jenisAkaun   = isset($_SESSION['jenisAkaun']) ? $_SESSION['jenisAkaun'] : '';

// --- LOGIK CARIAN ---
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';

// Query untuk mendapatkan data log dengan nama penuh pengguna (Tanpa Status)
$query = "SELECT l.*, p.namaPengguna
          FROM log_aktiviti l 
          LEFT JOIN pengguna p ON l.IDPengguna = p.IDPengguna ";

if ($search != '') {
    $query .= " WHERE p.namaPengguna LIKE '%$search%' 
                OR l.aktiviti LIKE '%$search%' ";
}

$query .= " ORDER BY l.tarikh_masa DESC";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Aktiviti | SPB MBPJ</title>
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
        .sidebar-collapsed .sidebar-brand img,
        .sidebar-collapsed .header-title p { 
            display: none; 
        }
        
        .sidebar-collapsed .dashboard-menu-lists li a { justify-content: center; }

        .dashboard-content-container { 
            flex-grow: 1; 
            min-width: 0; 
            display: flex; 
            flex-direction: column; 
            overflow-x: hidden;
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

        /* Gaya Kad Log */
        .log-section { 
            background: var(--card-bg); 
            border: 1px solid var(--border-color); 
            padding: 25px; 
            border-radius: 15px; 
            backdrop-filter: blur(10px);
            animation: fadeIn 0.8s ease-out;
        }

        /* Gaya Jadual */
        .custom-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .custom-table th { text-align: left; padding: 15px; color: var(--admin-purple); border-bottom: 2px solid var(--border-color); font-size: 0.9rem; }
        .custom-table td { padding: 15px; color: #fff; border-bottom: 1px solid var(--border-color); font-size: 0.85rem; }
        
        /* Penapis/Carian */
        .filter-row { 
            display: flex; gap: 10px; align-items: center; margin-bottom: 20px; 
            background: var(--card-bg); padding: 12px; border-radius: 10px; border: 1px solid var(--border-color); 
        }
        .filter-row input { background: #1a1d21; color: white; border: 1px solid var(--border-color); padding: 8px 15px; border-radius: 5px; font-size: 0.85rem; width: 300px; }
        .filter-row button { background: var(--admin-purple); color: white; border: none; padding: 8px 20px; border-radius: 5px; cursor: pointer; font-size: 0.85rem; }

        @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body>

<div id="dashboardMainContainer"> 
    <aside class="container-sidebar">
        <div class="sidebar-brand"><img src="assets/img/mbpj-logo.png" alt="Logo" class="logo"></div>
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
                <li><a href="urusLaporan.php"><i class="bi bi-file-earmark-text"></i> <span>Laporan</span></a></li>
                <li><a href="urusPengguna.php"><i class="bi bi-people"></i> <span>Pengguna</span></a></li>
                <li class="menuActive"><a href="logAktiviti.php"><i class="bi bi-clock-history"></i> <span>Log Aktiviti</span></a></li>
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
            <div class="header-title" style="margin-bottom: 20px;">
                <h2 style="color: white; font-weight: 600;">Log Aktiviti Sistem</h2>
                <p style="color: #a1a1a1; font-size: 0.85rem;">Jejak audit aktiviti semua pengguna dalam sistem.</p>
            </div>

            <form method="GET" class="filter-row">
                <input type="text" name="search" placeholder="Cari nama pengguna atau aktiviti..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit">Cari</button>
                <a href="logAktiviti.php" style="color:#a1a1a1; text-decoration:none; font-size:0.8rem; margin-left:10px;">Reset</a>
            </form>

            <div class="log-section">
                <div style="overflow-x: auto;">
                    <table class="custom-table">
                        <thead>
                            <tr>
                                <th>Tarikh & Masa</th>
                                <th>Pengguna</th>
                                <th>Aktiviti</th>
                                </tr>
                        </thead>
                        <tbody>
                            <?php if ($result && $result->num_rows > 0): ?>
                                <?php while($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td style="color: #a1a1a1;"><?php echo date('d/m/Y, h:i A', strtotime($row['tarikh_masa'])); ?></td>
                                        <td>
                                            <div style="display:flex; align-items:center; gap:8px;">
                                                <i class="bi bi-person" style="color: var(--admin-purple);"></i>
                                                <strong><?php echo htmlspecialchars($row['namaPengguna'] ? $row['namaPengguna'] : 'Sistem'); ?></strong>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['aktiviti']); ?></td>
                                        </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" style="text-align: center; padding: 50px; color: #ff7675;">Tiada rekod log aktiviti ditemui.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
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
        const clock = document.getElementById('realTimeClock');
        if(clock) clock.textContent = String(now.getHours()).padStart(2, '0') + ":" + String(now.getMinutes()).padStart(2, '0');
    }
    setInterval(updateTime, 1000); 
    updateTime();
</script>

</body>
</html>