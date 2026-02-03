<?php
session_start();
include 'database/conn.php';

if (!isset($_SESSION['IDPengguna'])) {
    header("Location: logMasuk.php");
    exit();
}

$id_user = $_SESSION['IDPengguna'];
$message = "";

// Ambil data terkini pengguna
$query = "SELECT * FROM pengguna WHERE IDPengguna = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $id_user);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Get session data for sidebar display
$namaPengguna = $_SESSION['namaPengguna'];
$jawatan = isset($_SESSION['jawatan']) ? $_SESSION['jawatan'] : '';
$jenisAkaun = $_SESSION['jenisAkaun'];
$bahagian = isset($_SESSION['bahagian']) ? $_SESSION['bahagian'] : '';

// Proses Kemaskini Profil
if (isset($_POST['update_profile'])) {
    $nama = $_POST['namaPengguna'];
    $email = $_POST['emelPengguna'];
    $password = $_POST['kataLaluanPengguna'];

    $update_success = false;

    if (!empty($password)) {
        if (strlen($password) < 8) {
            $message = "<div class='status-pill pill-tidak'>Ralat: Kata laluan mestilah sekurang-kurangnya 8 aksara</div>";
        } 
        else if (password_verify($password, $user['katalaluanPengguna'])) {
            $message = "<div class='status-pill pill-tidak'>Ralat: Kata laluan baru tidak boleh sama dengan kata laluan lama</div>";
        } 
        else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT); 
            $update_query = "UPDATE pengguna SET namaPengguna = ?, emelPengguna = ?, katalaluanPengguna = ? WHERE IDPengguna = ?";
            $up_stmt = $conn->prepare($update_query);
            $up_stmt->bind_param("sssi", $nama, $email, $hashed_password, $id_user);
            $aktiviti = "Mengemaskini profil dan kata laluan";
            $update_success = $up_stmt->execute();
        }
    } else {
        $update_query = "UPDATE pengguna SET namaPengguna = ?, emelPengguna = ? WHERE IDPengguna = ?";
        $up_stmt = $conn->prepare($update_query);
        $up_stmt->bind_param("ssi", $nama, $email, $id_user);
        $aktiviti = "Mengemaskini maklumat profil";
        $update_success = $up_stmt->execute();
    }

    if ($update_success) {
        $status_log = "Berjaya";
        $log_stmt = $conn->prepare("INSERT INTO log_aktiviti (IDPengguna, aktiviti, status) VALUES (?, ?, ?)");
        $log_stmt->bind_param("iss", $id_user, $aktiviti, $status_log);
        $log_stmt->execute();

        $_SESSION['namaPengguna'] = $nama;
        $message = "<div class='status-pill pill-baik'>Profil Berjaya Dikemaskini</div>";
        header("Refresh:1");
    } else if (empty($message)) {
        $message = "<div class='status-pill pill-tidak'>Ralat: Gagal Mengemaskini</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil | SPB MBPJ</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="style.css"> 
    <style>
        /* --- FIXED SIDEBAR DIMENSIONS --- */
        #dashboardMainContainer {
            display: flex;
            transition: all 0.3s ease;
            min-height: 100vh;
        }
        
        .container-sidebar {
            width: 280px;
            flex-shrink: 0;
            transition: all 0.3s ease;
        }

        .dashboard-content-container {
            flex-grow: 1;
            width: 100%;
            min-width: 0;
            transition: all 0.3s ease;
        }

        .sidebar-collapsed .container-sidebar {
            margin-left: -280px;
        }

        /* --- REMOVED BOX STYLING TO MATCH DASHBOARD --- */
        .dashboard-sidebar-user {
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            text-align: left;
            gap: 10px;
            /* Removed background, margin, and border-radius to match dashboard */
        }

        .user-avatar { font-size: 40px; color: #fff; }

        .user-info {
            width: 100%;
            overflow: hidden;
            word-wrap: break-word;
        }

        .user-name {
            display: block;
            font-weight: 600;
            color: #fff;
            white-space: normal;
        }

        .user-role {
            display: block;
            font-size: 12px;
            color: rgba(255,255,255,0.6);
        }

        /* --- PROFILE CARD CONTENT --- */
        .profile-card {
            background: rgba(255, 255, 255, 0.03);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 20px;
            padding: 40px;
            max-width: 700px;
            margin: 0 auto;
        }

        .form-group { margin-bottom: 25px; }
        .form-group label {
            display: block;
            color: rgba(255, 255, 255, 0.6);
            font-size: 13px;
            margin-bottom: 10px;
            font-weight: 500;
        }

        .form-input {
            width: 100%;
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            padding: 12px 15px;
            color: #fff;
            font-size: 14px;
        }

        .status-pill {
            padding: 12px;
            border-radius: 10px;
            text-align: center;
            font-size: 14px;
            margin-bottom: 25px;
        }
        .pill-baik { background: rgba(40, 167, 69, 0.1); color: #4ade80; border: 1px solid rgba(74, 222, 128, 0.2); }
        .pill-tidak { background: rgba(220, 53, 69, 0.1); color: #f87171; border: 1px solid rgba(248, 113, 113, 0.2); }

        .btn-update {
            background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%);
            color: white;
            border: none;
            padding: 14px 25px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .dashboard-menu-lists li a.log-keluar-link {
            transition: all 0.3s ease;
        }

        .dashboard-menu-lists li a.log-keluar-link:hover {
            background-color: #ff4757 !important;
            color: #ffffff !important; /* Memastikan teks dan ikon menjadi putih */
            border-radius: 8px;
        }

        .dashboard-menu-lists li a.log-keluar-link:hover i,
        .dashboard-menu-lists li a.log-keluar-link:hover span {
            color: #ffffff !important;
        }

        summary::-webkit-details-marker { display: none; }

        
    </style>
</head>
<body>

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
                <li><a href="pengguna.php"><i class="bi bi-house-door"></i> <span>Dashboard</span></a></li>
                <li><a href="laporanBaru.php"><i class="bi bi-file-earmark-text"></i> <span>Laporan Baru</span></a></li>
                <li class="menuActive"><a href="profil.php"><i class="bi bi-person"></i> <span>Profil</span></a></li>
                
                <li style="margin-top: 120px;"><a href="index.php" onclick="return confirm('Log Keluar?');" class="log-keluar-link" style="color: #ff7675;"><i class="bi bi-box-arrow-left"></i> <span>Log Keluar</span></a></li>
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

        <main class="dashboard-content" style="padding: 30px;">
            <div class="profile-card">
                <?php echo $message; ?>
                <form action="" method="POST">
                    <div class="form-group">
                        <label>Nama Penuh</label>
                        <input type="text" name="namaPengguna" class="form-input" value="<?php echo htmlspecialchars($user['namaPengguna']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Alamat Emel</label>
                        <input type="email" name="emelPengguna" class="form-input" value="<?php echo htmlspecialchars($user['emelPengguna']); ?>" required>
                    </div>
                    <div style="border-top: 1px solid rgba(255,255,255,0.1); margin: 30px 0; padding-top: 20px;">
                        <h3 style="font-size: 16px; margin-bottom: 15px; color: #fff;">Tukar Kata Laluan</h3>
                        <div class="form-group">
                            <label>Kata Laluan Baru</label>
                            <input type="password" name="kataLaluanPengguna" class="form-input" placeholder="••••••••" minlength="8">
                        </div>
                    </div>
                    <button type="submit" name="update_profile" class="btn-update">
                        <i class="bi bi-check-circle"></i> Simpan Perubahan
                    </button>
                </form>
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

    document.getElementById('toggleBtn').addEventListener('click', function(e) {
        e.preventDefault();
        document.getElementById('dashboardMainContainer').classList.toggle('sidebar-collapsed');
    });
</script>
</body>
</html>