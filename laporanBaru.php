<?php
session_start();
include 'database/conn.php';

// Check login
if (!isset($_SESSION['IDPengguna'])) {
    header("Location: logMasuk.php");
    exit();
}

$namaPengguna = $_SESSION['namaPengguna'];
$jenisAkaun = $_SESSION['jenisAkaun'];
$currentUserID = $_SESSION['IDPengguna'];

// Get additional info for sidebar
$jawatan = isset($_SESSION['jawatan']) ? $_SESSION['jawatan'] : '';
$bahagian = isset($_SESSION['bahagian']) ? $_SESSION['bahagian'] : '';

if (isset($_POST['submit_laporan'])) {

    // --- SEMAKAN HAD SEKALI SEHARI ---
    $check_query = "SELECT IDLaporan FROM laporan_keselamatan WHERE IDPengguna = ? AND DATE(tarikh_hantar) = CURDATE()";
    $check_stmt = $conn->prepare($check_query);
    $check_stmt->bind_param("i", $currentUserID);
    $check_stmt->execute();
    $check_stmt->store_result();

    if ($check_stmt->num_rows > 0) {
        echo "<script>alert('Anda telah pun menghantar laporan untuk hari ini. Had maksimum adalah satu laporan sehari.'); window.location.href='pengguna.php';</script>";
        exit();
    }

    // 1. Retrieve form data
    $pintu_status = $_POST['pintu_status'];
    $pintu_catatan = $_POST['pintu_catatan'];
    $tingkap_status = $_POST['tingkap_status'];
    $tingkap_catatan = $_POST['tingkap_catatan'];
    $kelengkapan_status = $_POST['kelengkapan_status'];
    $kelengkapan_catatan = $_POST['kelengkapan_catatan'];
    
    // Automatic Logic PHP: Fizikal
    $keseluruhan_fizikal = ($pintu_status == "Tidak Normal" || $tingkap_status == "Tidak Normal" || $kelengkapan_status == "Tidak Normal") ? "Tidak Baik" : "Baik";

    $kebersihan_lantai_status = $_POST['kebersihan_lantai_status'];
    $kebersihan_lantai_catatan = $_POST['kebersihan_lantai_catatan'];
    $tong_sampah_status = $_POST['tong_sampah_status'];
    $tong_sampah_catatan = $_POST['tong_sampah_catatan'];
    
    // Automatic Logic PHP: Kebersihan
    $keseluruhan_kebersihan = ($kebersihan_lantai_status == "Kotor" || $tong_sampah_status == "Perlu Tindakan") ? "Tidak Baik" : "Baik";

    $fail_status = $_POST['fail_status'];
    $fail_catatan = $_POST['fail_catatan'];
    $kabinet_status = $_POST['kabinet_status'];
    $kabinet_catatan = $_POST['kabinet_catatan'];
    
    // Automatic Logic PHP: Dokumen
    $keseluruhan_dokumen = ($fail_status == "Tidak" || $kabinet_status == "Tidak") ? "Tidak Baik" : "Baik";

    $pelawat_status = $_POST['pelawat_status'];
    $pelawat_catatan = $_POST['pelawat_catatan'];
    
    // Automatic Logic PHP: Personel (Update logic to match request)
    $keseluruhan_personel = ($pelawat_status == "Pelawat Ada") ? "Tidak Baik" : "Baik";
    
    $status_laporan = "BARU";

    // 2. Insert data into database
    $query = "INSERT INTO laporan_keselamatan (
        IDPengguna, pintu_status, pintu_catatan, tingkap_status, tingkap_catatan, 
        kelengkapan_status, kelengkapan_catatan, keseluruhan_fizikal, 
        kebersihan_lantai_status, kebersihan_lantai_catatan, tong_sampah_status, 
        tong_sampah_catatan, keseluruhan_kebersihan, fail_status, fail_catatan, 
        kabinet_status, kabinet_catatan, 
        keseluruhan_dokumen, pelawat_status, pelawat_catatan, keseluruhan_personel, status, tarikh_hantar
    ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?, NOW())";

    $stmt = $conn->prepare($query);
    $stmt->bind_param("isssssssssssssssssssss", 
        $currentUserID, $pintu_status, $pintu_catatan, $tingkap_status, $tingkap_catatan, 
        $kelengkapan_status, $kelengkapan_catatan, $keseluruhan_fizikal, 
        $kebersihan_lantai_status, $kebersihan_lantai_catatan, $tong_sampah_status, 
        $tong_sampah_catatan, $keseluruhan_kebersihan, $fail_status, $fail_catatan, 
        $kabinet_status, $kabinet_catatan, 
        $keseluruhan_dokumen, $pelawat_status, $pelawat_catatan, $keseluruhan_personel, $status_laporan
    );

    if ($stmt->execute()) {
        $aktiviti = "Menghantar Laporan Keselamatan & Kebersihan Baru";
        $status_log = "Berjaya";
        $log_query = "INSERT INTO log_aktiviti (IDPengguna, aktiviti, status) VALUES (?, ?, ?)";
        $log_stmt = $conn->prepare($log_query);
        $log_stmt->bind_param("iss", $currentUserID, $aktiviti, $status_log);
        $log_stmt->execute();
        echo "<script>alert('Laporan berjaya dihantar.'); window.location.href='pengguna.php';</script>";
    } else {
        echo "<script>alert('Ralat: " . $conn->error . "');</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Senarai Laporan Keselamatan | SPB MBPJ</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        #dashboardMainContainer { display: flex; transition: all 0.3s ease; }
        .container-sidebar { width: 280px; flex-shrink: 0; transition: all 0.3s ease; }
        .dashboard-content-container { flex-grow: 1; width: 100%; transition: all 0.3s ease; min-width: 0; }
        .dashboard-sidebar-user { padding: 20px; display: flex; flex-direction: column; align-items: flex-start; text-align: left; gap: 10px; }
        .user-info { overflow: hidden; word-wrap: break-word; }
        .user-name { display: block; font-weight: 600; white-space: normal; }
        .sidebar-collapsed .container-sidebar { margin-left: -280px; }
        .dashboard-content { background: rgba(26,26,46,0.95); padding: 30px; min-height: 100vh; }
        .laporan-container { max-width: 950px; margin: 0 auto; background: rgba(255, 255, 255, 0.05); padding: 40px; border-radius: 16px; box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05); }
        header h2 { color: #ffff; font-weight: 700; font-size: 24px; margin-bottom: 5px; letter-spacing: -0.5px; }
        .header-sub { color: #a1a1a1ff; font-size: 14px; margin-bottom: 30px; display: block; }
        .form-section { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; margin-bottom: 30px; overflow: hidden; }
        .section-header-bar { background: #f8fafc; padding: 15px 25px; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; gap: 12px; }
        .section-header-bar i { font-size: 1.2rem; color: #2575fc; }
        .section-header-bar span { font-weight: 600; color: #334155; text-transform: uppercase; font-size: 14px; }
        .checklist-row { display: grid; grid-template-columns: 2fr 1fr 1.5fr; padding: 20px 25px; border-bottom: 1px solid #f1f5f9; align-items: center; transition: background 0.2s ease; }
        .checklist-row:hover { background: #fcfdff; }
        .item-text { font-size: 14px; color: #475569; font-weight: 500; line-height: 1.4; }
        .status-box { display: flex; flex-direction: column; gap: 8px; }
        .radio-label { display: flex; align-items: center; gap: 8px; font-size: 13px; color: #64748b; cursor: pointer; transition: color 0.2s; }
        .radio-label:hover { color: #2575fc; }
        .radio-label input[type="radio"] { accent-color: #2575fc; width: 16px; height: 16px; }
        .catatan-input { width: 100%; padding: 10px 14px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 13px; transition: all 0.3s ease; background: #f8fafc; }
        .section-footer { background: #f1f5f9; padding: 15px 25px; display: flex; justify-content: space-between; align-items: center; }
        .section-footer label { font-size: 13px; font-weight: 700; color: #475569; }
        .overall-select { padding: 8px 12px; border-radius: 6px; border: 1px solid #cbd5e0; font-family: 'Poppins', sans-serif; font-size: 13px; font-weight: 600; cursor: pointer; pointer-events: none; background-color: #e9ecef; appearance: none; }
        .btn-hantar { margin-top: 10px; padding: 14px 45px; background: linear-gradient(135deg, #2575fc 0%, #6a11cb 100%); color: white; border: none; border-radius: 10px; cursor: pointer; font-weight: 600; font-size: 15px; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(37, 117, 252, 0.3); display: inline-flex; align-items: center; gap: 10px; }
        .btn-hantar:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(37, 117, 252, 0.4); filter: brightness(1.1); }
        .dashboard-menu-lists li a.log-keluar-link:hover { background-color: #ff4757 !important; color: #ffffff !important; border-radius: 8px; }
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
                    <li class="menuActive"><a href="laporanBaru.php"><i class="bi bi-file-earmark-text"></i> <span>Laporan Baru</span></a></li>
                    <li><a href="profil.php"><i class="bi bi-person"></i> <span>Profil</span></a></li>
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

            <main class="dashboard-content">
                <div class="laporan-container">
                    <header style="text-align: center;">
                        <h2>SENARAI SEMAK KESELAMATAN & KEBERSIHAN</h2>
                        <span class="header-sub">Sila lengkapkan semua maklumat pemantauan di bawah secara teliti.</span>
                    </header>

                    <form id="formLaporan" action="laporanBaru.php" method="POST">
                        <div class="form-section">
                            <div class="section-header-bar"><i class="bi bi-shield-check"></i><span>1. Keselamatan Fizikal</span></div>
                            <div class="checklist-row">
                                <div class="item-text">Pintu Utama / Pintu Pejabat</div>
                                <div class="status-box">
                                    <label class="radio-label"><input type="radio" name="pintu_status" value="Normal" required> Normal</label>
                                    <label class="radio-label"><input type="radio" name="pintu_status" value="Tidak Normal"> Tidak Normal</label>
                                </div>
                                <div><input type="text" name="pintu_catatan" class="catatan-input" placeholder="Catatan..."></div>
                            </div>
                            <div class="checklist-row">
                                <div class="item-text">Tingkap / Cermin Pejabat</div>
                                <div class="status-box">
                                    <label class="radio-label"><input type="radio" name="tingkap_status" value="Normal" required> Normal</label>
                                    <label class="radio-label"><input type="radio" name="tingkap_status" value="Tidak Normal"> Tidak Normal</label>
                                </div>
                                <div><input type="text" name="tingkap_catatan" class="catatan-input" placeholder="Catatan..."></div>
                            </div>
                            <div class="checklist-row">
                                <div class="item-text">Kelengkapan Pejabat</div>
                                <div class="status-box">
                                    <label class="radio-label"><input type="radio" name="kelengkapan_status" value="Normal" required> Normal</label>
                                    <label class="radio-label"><input type="radio" name="kelengkapan_status" value="Tidak Normal"> Tidak Normal</label>
                                </div>
                                <div><input type="text" name="kelengkapan_catatan" class="catatan-input" placeholder="Catatan..."></div>
                            </div>
                            <div class="section-footer">
                                <label>KESELURUHAN FIZIKAL:</label>
                                <select name="keseluruhan_fizikal" id="keseluruhan_fizikal" class="overall-select">
                                    <option value="Baik">✅ BAIK</option>
                                    <option value="Tidak Baik">❌ TIDAK BAIK</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-section">
                            <div class="section-header-bar"><i class="bi bi-stars"></i><span>2. Kebersihan Pejabat</span></div>
                            <div class="checklist-row">
                                <div class="item-text">Lantai, Ruang Kerja & Meja</div>
                                <div class="status-box">
                                    <label class="radio-label"><input type="radio" name="kebersihan_lantai_status" value="Bersih" required> Bersih</label>
                                    <label class="radio-label"><input type="radio" name="kebersihan_lantai_status" value="Kotor"> Kotor</label>
                                </div>
                                <div><input type="text" name="kebersihan_lantai_catatan" class="catatan-input" placeholder="Catatan..."></div>
                            </div>
                            <div class="checklist-row">
                                <div class="item-text">Tong Sampah</div>
                                <div class="status-box">
                                    <label class="radio-label"><input type="radio" name="tong_sampah_status" value="Teratur" required> Teratur</label>
                                    <label class="radio-label"><input type="radio" name="tong_sampah_status" value="Perlu Tindakan"> Perlu Tindakan</label>
                                </div>
                                <div><input type="text" name="tong_sampah_catatan" class="catatan-input" placeholder="Catatan..."></div>
                            </div>
                            <div class="section-footer">
                                <label>KESELURUHAN KEBERSIHAN:</label>
                                <select name="keseluruhan_kebersihan" id="keseluruhan_kebersihan" class="overall-select">
                                    <option value="Baik">✅ BAIK</option>
                                    <option value="Tidak Baik">❌ TIDAK BAIK</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-section">
                            <div class="section-header-bar"><i class="bi bi-file-earmark-lock"></i><span>3. Keselamatan Dokumen</span></div>
                            <div class="checklist-row">
                                <div class="item-text">Fail Terperingkat disimpan di Kabinet Berkunci</div>
                                <div class="status-box">
                                    <label class="radio-label"><input type="radio" name="fail_status" value="Ya" required> Ya</label>
                                    <label class="radio-label"><input type="radio" name="fail_status" value="Tidak"> Tidak</label>
                                </div>
                                <div><input type="text" name="fail_catatan" class="catatan-input" placeholder="Catatan..."></div>
                            </div>
                            <div class="checklist-row">
                                <div class="item-text">Kabinet Berkunci dalam keadaan baik</div>
                                <div class="status-box">
                                    <label class="radio-label"><input type="radio" name="kabinet_status" value="Ya" required> Ya</label>
                                    <label class="radio-label"><input type="radio" name="kabinet_status" value="Tidak"> Tidak</label>
                                </div>
                                <div><input type="text" name="kabinet_catatan" class="catatan-input" placeholder="Catatan..."></div>
                            </div>
                            <div class="section-footer">
                                <label>KESELURUHAN DOKUMEN:</label>
                                <select name="keseluruhan_dokumen" id="keseluruhan_dokumen" class="overall-select">
                                    <option value="Baik">✅ BAIK</option>
                                    <option value="Tidak Baik">❌ TIDAK BAIK</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-section">
                            <div class="section-header-bar"><i class="bi bi-people"></i><span>4. Keselamatan Personel & Pelawat</span></div>
                            <div class="checklist-row">
                                <div class="item-text">Pemantauan Aktiviti Pelawat</div>
                                <div class="status-box">
                                    <label class="radio-label"><input type="radio" name="pelawat_status" value="Pelawat Ada" required> Pelawat Ada</label>
                                    <label class="radio-label"><input type="radio" name="pelawat_status" value="Pelawat Tiada"> Pelawat Tiada</label>
                                </div>
                                <div><input type="text" name="pelawat_catatan" class="catatan-input" placeholder="Catatan..."></div>
                            </div>
                            <div class="section-footer">
                                <label>KESELURUHAN PERSONEL:</label>
                                <select name="keseluruhan_personel" id="keseluruhan_personel" class="overall-select">
                                    <option value="Baik">✅ BAIK</option>
                                    <option value="Tidak Baik">❌ TIDAK BAIK</option>
                                </select>
                            </div>
                        </div>

                        <div style="text-align: right; padding-bottom: 20px;">
                            <button type="submit" name="submit_laporan" class="btn-hantar">
                                <i class="bi bi-send-check"></i> Hantar
                            </button>
                        </div>
                    </form>
                </div>
            </main>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('formLaporan');
            
            function autoUpdateOverall() {
                const fd = new FormData(form);

                // 1. Fizikal
                const fizikalVal = (fd.get('pintu_status') === 'Tidak Normal' || 
                                    fd.get('tingkap_status') === 'Tidak Normal' || 
                                    fd.get('kelengkapan_status') === 'Tidak Normal') ? 'Tidak Baik' : 'Baik';
                document.getElementById('keseluruhan_fizikal').value = fizikalVal;

                // 2. Kebersihan
                const kebersihanVal = (fd.get('kebersihan_lantai_status') === 'Kotor' || 
                                      fd.get('tong_sampah_status') === 'Perlu Tindakan') ? 'Tidak Baik' : 'Baik';
                document.getElementById('keseluruhan_kebersihan').value = kebersihanVal;

                // 3. Dokumen
                const dokumenVal = (fd.get('fail_status') === 'Tidak' || 
                                    fd.get('kabinet_status') === 'Tidak') ? 'Tidak Baik' : 'Baik';
                document.getElementById('keseluruhan_dokumen').value = dokumenVal;

                // 4. Personel (Updated logic)
                const personelVal = (fd.get('pelawat_status') === 'Pelawat Ada') ? 'Tidak Baik' : 'Baik';
                document.getElementById('keseluruhan_personel').value = personelVal;
            }

            form.querySelectorAll('input[type="radio"]').forEach(radio => {
                radio.addEventListener('change', autoUpdateOverall);
            });

            const toggleBtn = document.getElementById('toggleBtn');
            const mainContainer = document.getElementById('dashboardMainContainer');
            if (toggleBtn) {
                toggleBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    mainContainer.classList.toggle('sidebar-collapsed');
                });
            }

            function updateClock() {
                const clockElement = document.getElementById('realTimeClock');
                const now = new Date();
                const hours = String(now.getHours()).padStart(2, '0');
                const minutes = String(now.getMinutes()).padStart(2, '0');
                clockElement.textContent = `${hours}:${minutes}`;
            }
            updateClock();
            setInterval(updateClock, 60000);
        });
    </script>
</body>
</html>