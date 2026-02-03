<?php
session_start();
include 'database/conn.php';

// Kawalan akses: Hanya pentadbir sahaja
if (!isset($_SESSION['IDPengguna']) || $_SESSION['jenisAkaun'] !== 'pentadbir') {
    header("Location: logMasuk.php");
    exit();
}

$namaPenggunaLogmasuk = isset($_SESSION['namaPengguna']) ? $_SESSION['namaPengguna'] : 'Pentadbir';
$jenisAkaunLogmasuk  = isset($_SESSION['jenisAkaun']) ? $_SESSION['jenisAkaun'] : '';

// --- LOGIK DAFTAR PENGGUNA BARU ---
if (isset($_POST['daftar_pengguna'])) {
    $nama = $_POST['namaPengguna'];
    $kataLaluan = password_hash($_POST['kataLaluanPengguna'], PASSWORD_DEFAULT);
    $bahagian = $_POST['bahagian'];
    $jawatan = $_POST['jawatan'];
    $gred = $_POST['gredJawatan'];
    $jenis = $_POST['jenisAkaun'];
    $noPekerja = $_POST['IDPengguna'];
    $emel = $_POST['emelPengguna'];
    $tarikhDaftar = $_POST['tarikhDaftar'];

    $stmtInsert = $conn->prepare("INSERT INTO pengguna (namaPengguna, kataLaluanPengguna, bahagian, jawatan, gredJawatan, jenisAkaun, IDPengguna, emelPengguna, tarikhDaftar) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmtInsert->bind_param("sssssssss", $nama, $kataLaluan, $bahagian, $jawatan, $gred, $jenis, $noPekerja, $emel, $tarikhDaftar);
    
    if ($stmtInsert->execute()) {
        echo "<script>alert('Pengguna baru berjaya didaftarkan.'); window.location.href='urusPengguna.php';</script>";
    } else {
        echo "<script>alert('Ralat: Pendaftaran gagal.');</script>";
    }
    $stmtInsert->close();
}

// --- LOGIK PADAM PENGGUNA ---
if (isset($_GET['delete_user_id'])) {
    $deleteID = $_GET['delete_user_id'];
    $checkUser = $conn->prepare("SELECT jenisAkaun FROM pengguna WHERE IDPengguna = ?");
    $checkUser->bind_param("i", $deleteID);
    $checkUser->execute();
    $res = $checkUser->get_result()->fetch_assoc();

    if ($res && $res['jenisAkaun'] !== 'pentadbir') {
        $stmtDelete = $conn->prepare("DELETE FROM pengguna WHERE IDPengguna = ?");
        $stmtDelete->bind_param("i", $deleteID);
        $stmtDelete->execute();
        echo "<script>alert('Pengguna berjaya dipadam.'); window.location.href='urusPengguna.php';</script>";
    } else {
        echo "<script>alert('Akaun pentadbir tidak boleh dipadam!'); window.location.href='urusPengguna.php';</script>";
    }
}

// --- LOGIK CARIAN ---
if (isset($_GET['search'])) {
    $search = "%" . $_GET['search'] . "%";
    $stmtSearch = $conn->prepare("SELECT * FROM pengguna WHERE namaPengguna LIKE ? OR IDPengguna LIKE ? ORDER BY jenisAkaun ASC");
    $stmtSearch->bind_param("ss", $search, $search);
    $stmtSearch->execute();
    $result = $stmtSearch->get_result();
} else {
    $query = "SELECT * FROM pengguna ORDER BY jenisAkaun ASC, namaPengguna ASC";
    $result = $conn->query($query);
}
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Urus Pengguna | SPB MBPJ</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        :root {
            --admin-purple: #6f42c1;
            --bg-dark: #1a1d21;
            --card-bg: rgba(255, 255, 255, 0.03);
            --border-color: rgba(255, 255, 255, 0.1);
            --sidebar-bg: #111827; 
        }

        #dashboardMainContainer { display: flex; transition: all 0.3s ease; width: 100%; min-height: 100vh; overflow-x: hidden; }
        
        .container-sidebar { width: 260px; min-height: 100vh; transition: all 0.3s ease; flex-shrink: 0; background: var(--sidebar-bg); overflow: hidden; }
        .sidebar-collapsed .container-sidebar { width: 80px; }
        
        .sidebar-collapsed .user-info, 
        .sidebar-collapsed .dashboard-menu-lists span, 
        .sidebar-collapsed .sidebar-brand img { display: none; }
        .sidebar-collapsed .dashboard-menu-lists li a { justify-content: center; padding: 12px 0; }
        .sidebar-collapsed .dashboard-sidebar-user { margin: 10px; padding: 10px; }
        .sidebar-collapsed .dashboard-sidebar-user i { font-size: 1.8rem; }

        .dashboard-menu-lists li a { transition: all 0.3s ease; padding: 12px 20px; display: flex; align-items: center; text-decoration: none; color: rgba(255, 255, 255, 0.7); gap: 10px; }
        .dashboard-menu-lists li a:hover, .dashboard-menu-lists li.menuActive a { background-color: var(--admin-purple) !important; color: white !important; border-radius: 10px; }
        
        .dashboard-content-container { flex-grow: 1; min-width: 0; display: flex; flex-direction: column; background: var(--bg-dark); transition: all 0.3s ease; }
        .dashboard-content { padding: 30px; }
        
        .welcome-box { background: linear-gradient(135deg, var(--admin-purple) 0%, #8e44ad 100%) !important; color: white; padding: 25px; border-radius: 15px; margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; }
        .btn-daftar { background: white; color: var(--admin-purple); border: none; padding: 10px 20px; border-radius: 10px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 8px; font-family: 'Poppins', sans-serif; }
        .btn-daftar:hover { background: #f0f0f0; transform: translateY(-3px); box-shadow: 0 4px 15px rgba(0,0,0,0.2); }
        .search-container { margin-bottom: 20px; display: flex; gap: 10px; }
        .search-input { background: var(--card-bg); border: 1px solid var(--border-color); color: white; padding: 10px 15px; border-radius: 10px; width: 300px; outline: none; }
        .btn-search { background: var(--admin-purple); color: white; border: none; padding: 10px 15px; border-radius: 10px; cursor: pointer; }
        .table-wrapper { background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 15px; padding: 20px; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 1000px; color: white; }
        th { text-align: left; padding: 15px; border-bottom: 2px solid var(--border-color); color: var(--admin-purple); font-size: 0.8rem; text-transform: uppercase; }
        td { padding: 15px; border-bottom: 1px solid var(--border-color); font-size: 0.85rem; color: rgba(255,255,255,0.8); }
        
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); align-items: center; justify-content: center; padding: 20px; }
        .modal-content { background: #25282c; padding: 25px; border-radius: 20px; width: 100%; max-width: 600px; border: 1px solid var(--border-color); position: relative; color: white; }
        .close-modal { position: absolute; right: 25px; top: 20px; font-size: 1.5rem; cursor: pointer; color: #a1a1a1; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 15px; }
        .form-control { width: 100%; padding: 10px; background: #1a1d21; border: 1px solid var(--border-color); border-radius: 8px; color: white; outline: none; font-size: 0.85rem; }
        .btn-submit { background: var(--admin-purple); color: white; border: none; width: 100%; padding: 12px; border-radius: 10px; font-weight: 600; cursor: pointer; margin-top: 20px; font-size: 0.9rem; transition: 0.3s; }
        
        /* WARNA AKSES AKSES */
        .badge-role { padding: 4px 10px; border-radius: 20px; font-size: 0.7rem; font-weight: 600; text-transform: uppercase; border: 1px solid transparent; }
        .role-pentadbir { background: rgba(111, 66, 193, 0.2); color: #a29bfe; border-color: #6f42c1; }
        .role-sistem { background: rgba(255, 118, 117, 0.2); color: #ff7675; border-color: #ff7675; }
        .role-kakitangan { background: rgba(0, 184, 148, 0.2); color: #55efc4; border-color: #00b894; }
        
        .btn-delete { color: #ff7675; background: rgba(255, 118, 117, 0.1); border: 1px solid rgba(255, 118, 117, 0.2); padding: 8px; border-radius: 8px; }
    </style>
</head>
<body>

<div id="dashboardMainContainer"> 
    <aside class="container-sidebar">
        <div class="sidebar-brand" style="text-align: center; padding: 20px 0;">
            <img src="assets/img/mbpj-logo.png" alt="MBPJ Logo" style="width: 80px;">
        </div>
        <div class="dashboard-sidebar-user" style="padding: 20px; background: rgba(255,255,255,0.05); border-radius: 15px; margin: 0 15px 20px;">
            <div style="display: flex; align-items: center; gap: 12px;">
                <i class="bi bi-person-circle" style="font-size: 2.5rem; color: #a1a1a1;"></i>
                <div class="user-info">
                    <div style="font-weight: 600; color: white; white-space: nowrap;"><?php echo htmlspecialchars($namaPenggunaLogmasuk); ?></div>
                    <div style="font-size: 0.75rem; color: #a1a1a1;"><?php echo htmlspecialchars(ucfirst($jenisAkaunLogmasuk)); ?></div>
                </div>
            </div>
        </div>
        <nav class="dashboard-sidebar-menu">
            <ul class="dashboard-menu-lists" style="list-style: none; padding: 0 15px;">
                <li><a href="pentadbir.php"><i class="bi bi-house-door"></i> <span>Dashboard</span></a></li>
                <li><a href="urusLaporan.php"><i class="bi bi-file-earmark-text"></i> <span>Laporan</span></a></li>
                <li class="menuActive"><a href="urusPengguna.php"><i class="bi bi-people"></i> <span>Pengguna</span></a></li>
                <li><a href="logAktiviti.php"><i class="bi bi-clock-history"></i> <span>Log Aktiviti</span></a></li>
                <hr style="border: 0; border-top: 1px solid var(--border-color); margin: 15px 0;">
                <li style="margin-top: 20px;"><a href="index.php" onclick="return confirm('Log Keluar?');" style="color: #ff7675;"><i class="bi bi-box-arrow-left"></i> <span>Log Keluar</span></a></li>
            </ul>   
        </nav>
    </aside>

    <div class="dashboard-content-container">
        <header class="dashboard-topNav">
            <div class="nav-left"><a href="javascript:void(0)" id="toggleBtn" style="color:white; font-size: 1.5rem;"><i class="bi bi-list"></i></a></div>
            <div class="nav-right">
                <div class="live-clock">
                    <i class="bi bi-clock" style="color: var(--admin-purple);"></i>
                    <span id="realTimeClock">--:--:--</span>
                    <span style="font-size:0.85rem; color:#a1a1a1;">| <?php echo date('d M Y'); ?></span>
                </div>
            </div>
        </header>

        <main class="dashboard-content">
            <div class="welcome-box">
                <div>
                    <h2>Pengguna</h2>
                    <p>Urus maklumat kakitangan dan kawalan akses sistem.</p>
                </div>
                <button class="btn-daftar" onclick="openModal()"><i class="bi bi-person-plus-fill"></i> Daftar Pengguna</button>
            </div>

            <form action="urusPengguna.php" method="GET" class="search-container">
                <input type="text" name="search" class="search-input" placeholder="Cari nama atau no. pekerja..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                <button type="submit" class="btn-search"><i class="bi bi-search"></i> Cari</button>
                <?php if(isset($_GET['search'])): ?>
                    <a href="urusPengguna.php" style="color: #a1a1a1; display: flex; align-items: center; font-size: 0.8rem; margin-left: 10px; text-decoration: none;">Reset</a>
                <?php endif; ?>
            </form>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Nama Pengguna</th>
                            <th>Bahagian</th>
                            <th>Jawatan</th>
                            <th>Akses</th>
                            <th>Tarikh Daftar</th>
                            <th style="text-align: center;">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result && $result->num_rows > 0): ?>
                            <?php while($user = $result->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($user['namaPengguna']); ?></strong><br><small style="color:#a1a1a1">ID: <?php echo htmlspecialchars($user['IDPengguna']); ?></small></td>
                                    <td><?php echo htmlspecialchars($user['bahagian']); ?></td>
                                    <td><?php echo htmlspecialchars($user['jawatan']); ?> (<?php echo htmlspecialchars($user['gredJawatan']); ?>)</td>
                                    <td>
    <?php 
        // Set a default to prevent empty badges
        $roleClass = 'role-kakitangan';
        $roleDisplay = 'pengguna'; // Default display text

        if ($user['jenisAkaun'] == 'pentadbir') {
            $roleClass = 'role-pentadbir';
            $roleDisplay = 'pentadbir';
        } elseif ($user['jenisAkaun'] == 'sistem') {
            $roleClass = 'role-sistem';
            $roleDisplay = 'sistem';
        }
        // If it's 'kakitangan' or anything else, it will now default to 'pengguna'
    ?>
    <span class="badge-role <?php echo $roleClass; ?>"><?php echo $roleDisplay; ?></span>
</td>
                                    <td><i class="bi bi-calendar3 me-2" style="font-size: 0.8rem; color: var(--admin-purple);"></i> <?php echo isset($user['tarikhDaftar']) ? date('d/m/Y', strtotime($user['tarikhDaftar'])) : '-'; ?></td>
                                    <td style="text-align: center;">
                                        <?php if ($user['jenisAkaun'] !== 'pentadbir'): ?>
                                            <a href="urusPengguna.php?delete_user_id=<?php echo $user['IDPengguna']; ?>" class="btn-delete" onclick="return confirm('Padam pengguna?');"><i class="bi bi-trash"></i></a>
                                        <?php else: ?>
                                            <span style="opacity:0.3"><i class="bi bi-shield-lock"></i></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="6" style="text-align:center; padding: 30px;">Tiada rekod dijumpai.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</div>

<div id="daftarModal" class="modal">
    <div class="modal-content">
        <span class="close-modal" onclick="closeModal()">&times;</span>
        <h3 style="margin-bottom: 5px; color: var(--admin-purple); font-size: 1.2rem;">Pendaftaran Baru</h3>
        <p style="color: #a1a1a1; font-size: 0.8rem; margin-bottom: 15px;">Lengkapkan maklumat kakitangan MBPJ.</p>
        <form action="urusPengguna.php" method="POST">
            <div class="form-grid">
                <div class="form-group">
                    <label style="font-size: 0.7rem; color: #a1a1a1;">No. Pekerja</label>
                    <input type="text" name="IDPengguna" class="form-control" placeholder="Contoh: 1234" required>
                </div>
                <div class="form-group">
                    <label style="font-size: 0.7rem; color: #a1a1a1;">Nama Pengguna</label>
                    <input type="text" name="namaPengguna" class="form-control" placeholder="Nama Penuh" required>
                </div>
                <div class="form-group">
                    <label style="font-size: 0.7rem; color: #a1a1a1;">Emel Rasmi</label>
                    <input type="email" name="emelPengguna" class="form-control" placeholder="user@mbpj.gov.my" required>
                </div>
                <div class="form-group">
                    <label style="font-size: 0.7rem; color: #a1a1a1;">Tarikh Daftar</label>
                    <input type="date" name="tarikhDaftar" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="form-group">
                    <label style="font-size: 0.7rem; color: #a1a1a1;">Kata Laluan</label>
                    <input type="password" name="kataLaluanPengguna" class="form-control" required>
                </div>
                <div class="form-group">
                    <label style="font-size: 0.7rem; color: #a1a1a1;">Gred Jawatan</label>
                    <input type="text" name="gredJawatan" class="form-control" placeholder="Contoh: JA29" required>
                </div>
                <div class="form-group">
                    <label style="font-size: 0.7rem; color: #a1a1a1;">Bahagian</label>
                    <input type="text" name="bahagian" class="form-control" placeholder="Bahagian IT" required>
                </div>
                <div class="form-group">
                    <label style="font-size: 0.7rem; color: #a1a1a1;">Jawatan</label>
                    <input type="text" name="jawatan" class="form-control" placeholder="Jawatan" required>
                </div>
                <div class="form-group">
                    <label style="font-size: 0.7rem; color: #a1a1a1;">Jenis Akaun</label>
                    <select name="jenisAkaun" class="form-control" required>
                        <option value="kakitangan">Kakitangan</option>
                        <option value="sistem">Sistem</option>
                        <option value="pentadbir">Pentadbir</option>
                    </select>
                </div>
            </div>
            <button type="submit" name="daftar_pengguna" class="btn-submit">Daftar Pengguna Sekarang</button>
        </form>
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

    const modal = document.getElementById('daftarModal');
    function openModal() { modal.style.display = 'flex'; }
    function closeModal() { modal.style.display = 'none'; }
    window.onclick = function(event) { if (event.target == modal) closeModal(); }

    function updateTime() {
        const now = new Date();
        document.getElementById('realTimeClock').textContent = String(now.getHours()).padStart(2, '0') + ":" + String(now.getMinutes()).padStart(2, '0') + ":" + String(now.getSeconds()).padStart(2, '0');
    }
    setInterval(updateTime, 1000); updateTime();
</script>

</body>
</html>