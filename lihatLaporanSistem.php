<?php
session_start();
include 'database/conn.php';

// Kod PHP kekal sama
if (!isset($_SESSION['IDPengguna']) || $_SESSION['jenisAkaun'] !== 'sistem') {
    header("Location: logMasuk.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: sistem.php");
    exit();
}

$reportID = $_GET['id'];

$sql = "SELECT l.*, p.namaPengguna, p.bahagian 
        FROM laporan_keselamatan l 
        JOIN pengguna p ON l.IDPengguna = p.IDPengguna 
        WHERE l.IDLaporan = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $reportID);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();

if (!$data) {
    echo "<script>alert('Laporan tidak dijumpai.'); window.location.href='sistem.php';</script>";
    exit();
}

$tahun = date("Y", strtotime($data['tarikh_hantar']));
$displayID = "MBPJ-" . $tahun . "-" . str_pad($data['IDLaporan'], 4, '0', STR_PAD_LEFT);
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Butiran Laporan | <?php echo $displayID; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --primary: #6366f1;
            --bg: #0f172a;
            --card: rgba(30, 41, 59, 0.7);
            --border: rgba(255, 255, 255, 0.1);
            --text: #f8fafc;
        }

        body {
            background-color: var(--bg);
            color: var(--text);
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 30px 15px;
            font-size: 13px;
        }

        .container { max-width: 750px; margin: 0 auto; }

        .top-nav { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
        
        .btn-back {
            text-decoration: none; color: var(--text);
            background: rgba(255,255,255,0.05);
            padding: 8px 16px; border-radius: 8px;
            font-size: 12px; border: 1px solid var(--border);
            transition: 0.2s;
        }
        .btn-back:hover { background: var(--primary); }

        .main-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 16px;
            overflow: hidden;
            backdrop-filter: blur(10px);
        }

        .header-section {
            background: linear-gradient(to right, #4f46e5, #7c3aed);
            padding: 15px 25px;
        }

        .meta-grid {
            display: grid; grid-template-columns: repeat(3, 1fr);
            padding: 12px 25px; background: rgba(0,0,0,0.2);
            border-bottom: 1px solid var(--border);
        }

        .meta-item span { display: block; font-size: 9px; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.5px; }
        .meta-item strong { font-size: 12px; }

        .section { padding: 15px 25px; border-bottom: 1px solid var(--border); }
        .section:last-child { border-bottom: none; }
        
        .section-title {
            display: flex; align-items: center; gap: 10px;
            margin-bottom: 12px; color: var(--primary);
            font-weight: 600; font-size: 12px; text-transform: uppercase;
        }

        /* Penjajaran Tetap (Fixed Alignment) */
        .data-table { 
            width: 100%; 
            border-collapse: collapse; 
            table-layout: fixed; /* Memaksa lebar kolom konsisten */
        }
        
        .data-table td { 
            padding: 8px 0; 
            border-bottom: 1px solid rgba(255,255,255,0.03);
            vertical-align: middle;
        }

        /* Set lebar kolom secara spesifik */
        .col-label { width: 35%; }
        .col-status { width: 20%; }
        .col-catatan { width: 45%; }

        .badge {
            padding: 4px 10px; border-radius: 6px; font-size: 10px; font-weight: 600;
            display: inline-block; min-width: 70px; text-align: center;
        }
        .badge-success { background: rgba(16, 185, 129, 0.15); color: #10b981; }
        .badge-danger { background: rgba(239, 68, 68, 0.15); color: #ef4444; }

        .catatan { color: #94a3b8; font-size: 11px; padding-left: 10px; }
        
    </style>
</head>
<body>

<div class="container">
    <div class="top-nav">
        <a href="sistem.php" class="btn-back"><i class="bi bi-arrow-left"></i> Kembali</a>
        <div style="text-align: right">
            <span style="font-size: 9px; color: #94a3b8">NO. RUJUKAN</span>
            <div style="font-weight: 600; color: var(--primary)"><?php echo $displayID; ?></div>
        </div>
    </div>

    <div class="main-card">
        <div class="header-section">
            <h2 style="margin:0; font-size: 16px; font-weight: 600;">Ringkasan Laporan</h2>
        </div>

        <div class="meta-grid">
            <div class="meta-item"><span>Nama Pengadu</span><strong><?php echo htmlspecialchars($data['namaPengguna']); ?></strong></div>
            <div class="meta-item"><span>Bahagian</span><strong><?php echo htmlspecialchars($data['bahagian']); ?></strong></div>
            <div class="meta-item"><span>Tarikh Hantar</span><strong><?php echo date("d/m/Y", strtotime($data['tarikh_hantar'])); ?></strong></div>
        </div>

        <div class="section">
            <div class="section-title"><i class="bi bi-shield-check"></i> 1. Keselamatan Fizikal</div>
            <table class="data-table">
                <colgroup>
                    <col class="col-label">
                    <col class="col-status">
                    <col class="col-catatan">
                </colgroup>
                <tr>
                    <td>Pintu Utama</td>
                    <td><span class="badge <?php echo ($data['pintu_status'] == 'Normal') ? 'badge-success' : 'badge-danger'; ?>"><?php echo $data['pintu_status']; ?></span></td>
                    <td class="catatan"><?php echo htmlspecialchars($data['pintu_catatan'] ?: '-'); ?></td>
                </tr>
                <tr>
                    <td>Tingkap & Cermin</td>
                    <td><span class="badge <?php echo ($data['tingkap_status'] == 'Normal') ? 'badge-success' : 'badge-danger'; ?>"><?php echo $data['tingkap_status']; ?></span></td>
                    <td class="catatan"><?php echo htmlspecialchars($data['tingkap_catatan'] ?: '-'); ?></td>
                </tr>
                <tr>
                    <td>Kelengkapan</td>
                    <td><span class="badge <?php echo ($data['kelengkapan_status'] == 'Normal') ? 'badge-success' : 'badge-danger'; ?>"><?php echo $data['kelengkapan_status']; ?></span></td>
                    <td class="catatan"><?php echo htmlspecialchars($data['kelengkapan_catatan'] ?: '-'); ?></td>
                </tr>
            </table>
        </div>

        <div class="section">
            <div class="section-title" style="color: #f59e0b;"><i class="bi bi-stars"></i> 2. Kebersihan</div>
            <table class="data-table">
                <colgroup>
                    <col class="col-label">
                    <col class="col-status">
                    <col class="col-catatan">
                </colgroup>
                <tr>
                    <td>Lantai & Meja</td>
                    <td><span class="badge <?php echo ($data['kebersihan_lantai_status'] == 'Bersih') ? 'badge-success' : 'badge-danger'; ?>"><?php echo $data['kebersihan_lantai_status']; ?></span></td>
                    <td class="catatan"><?php echo htmlspecialchars($data['kebersihan_lantai_catatan'] ?: '-'); ?></td>
                </tr>
                <tr>
                    <td>Tong Sampah</td>
                    <td><span class="badge <?php echo ($data['tong_sampah_status'] == 'Teratur') ? 'badge-success' : 'badge-danger'; ?>"><?php echo $data['tong_sampah_status']; ?></span></td>
                    <td class="catatan"><?php echo htmlspecialchars($data['tong_sampah_catatan'] ?: '-'); ?></td>
                </tr>
            </table>
        </div>

        <div class="section">
            <div class="section-title" style="color: #a855f7;"><i class="bi bi-file-earmark-lock"></i> 3. Dokumen</div>
            <table class="data-table">
                <colgroup>
                    <col class="col-label">
                    <col class="col-status">
                    <col class="col-catatan">
                </colgroup>
                <tr>
                    <td>Fail Terperingkat</td>
                    <td><span class="badge <?php echo ($data['fail_status'] == 'Ya') ? 'badge-success' : 'badge-danger'; ?>"><?php echo ($data['fail_status'] == 'Ya') ? 'OK' : 'TIDAK'; ?></span></td>
                    <td class="catatan"><?php echo htmlspecialchars($data['fail_catatan'] ?: '-'); ?></td>
                </tr>
                <tr>
                    <td>Kabinet</td>
                    <td><span class="badge <?php echo ($data['kabinet_status'] == 'Ya') ? 'badge-success' : 'badge-danger'; ?>"><?php echo ($data['kabinet_status'] == 'Ya') ? 'BAIK' : 'ROSAK'; ?></span></td>
                    <td class="catatan"><?php echo htmlspecialchars($data['kabinet_catatan'] ?: '-'); ?></td>
                </tr>
            </table>
        </div>

        <div class="section">
            <div class="section-title" style="color: #ec4899;"><i class="bi bi-people"></i> 4. Pelawat</div>
            <table class="data-table">
                <colgroup>
                    <col class="col-label">
                    <col class="col-status">
                    <col class="col-catatan">
                </colgroup>
                <tr>
                    <td>Aktiviti Pelawat</td>
                    <td><span class="badge badge-success"><?php echo $data['pelawat_status']; ?></span></td>
                    <td class="catatan"><?php echo htmlspecialchars($data['pelawat_catatan'] ?: 'Tiada catatan.'); ?></td>
                </tr>
            </table>
        </div>
    </div>
</div>

</body>
</html>