<?php
include 'database/conn.php';
session_start();

// Inisialisasi pembolehubah mesej
$error = '';
$success = '';

// Proses pendaftaran
if (isset($_POST['register_submit'])) {
    try {
        // Validasi dan sanitasi input
        $IDPengguna = trim($_POST['id']);
        $namaPengguna = trim($_POST['name']);
        $emelPengguna = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
        $noTelefonPengguna = trim($_POST['phone']);
        $katalaluanPengguna = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        $jawatan = trim($_POST['jawatan']);
        $gredJawatan = trim($_POST['gredJawatan']);
        $bahagian = isset($_POST['bahagian']) ? $_POST['bahagian'] : '';

        // Semakan validasi
        if (empty($IDPengguna) || empty($namaPengguna) || empty($emelPengguna) || 
            empty($noTelefonPengguna) || empty($katalaluanPengguna) || 
            empty($jawatan) || empty($gredJawatan) || empty($bahagian)) {
            throw new Exception('Semua medan adalah wajib diisi.');
        }

        if (!filter_var($emelPengguna, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Format email tidak sah.');
        }

        if (!preg_match('/^[0-9]{10,11}$/', $noTelefonPengguna)) {
            throw new Exception('Nombor telefon mesti 10-11 digit.');
        }

        if (strlen($katalaluanPengguna) < 8) {
            throw new Exception('Kata laluan mesti sekurang-kurangnya 8 aksara.');
        }

        if (!preg_match('/[A-Z]/', $katalaluanPengguna) || 
            !preg_match('/[a-z]/', $katalaluanPengguna) || 
            !preg_match('/[0-9]/', $katalaluanPengguna)) {
            throw new Exception('Kata laluan mesti mengandungi huruf besar, huruf kecil, dan nombor.');
        }

        if ($katalaluanPengguna !== $confirm_password) {
            throw new Exception('Kata laluan tidak sepadan.');
        }

        // Semak jika ID atau email sudah wujud
        $check_sql = "SELECT IDPengguna FROM pengguna WHERE IDPengguna = ? OR emelPengguna = ?";
        $check_stmt = mysqli_prepare($conn, $check_sql);
        
        if (!$check_stmt) {
            throw new Exception('Ralat sistem (check): ' . mysqli_error($conn));
        }

        mysqli_stmt_bind_param($check_stmt, "ss", $IDPengguna, $emelPengguna);
        mysqli_stmt_execute($check_stmt);
        $check_result = mysqli_stmt_get_result($check_stmt);

        if (mysqli_num_rows($check_result) > 0) {
            mysqli_stmt_close($check_stmt);
            throw new Exception('ID atau email sudah wujud dalam sistem.');
        }
        mysqli_stmt_close($check_stmt);

        // Hash kata laluan
        $hashed_password = password_hash($katalaluanPengguna, PASSWORD_BCRYPT);

        // Masukkan pengguna - default jenisAkaun ke 'pengguna'
        $insert_sql = "INSERT INTO pengguna (IDPengguna, namaPengguna, emelPengguna, noTelefonPengguna, 
                       katalaluanPengguna, jawatan, gredJawatan, bahagian, jenisAkaun) 
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pengguna')";
        
        $insert_stmt = mysqli_prepare($conn, $insert_sql);
        
        if (!$insert_stmt) {
            throw new Exception('Ralat sistem (insert): ' . mysqli_error($conn));
        }

        // PEMBETULAN: Menggunakan $jawatan (bukan $gred yang tidak wujud)
        mysqli_stmt_bind_param($insert_stmt, "ssssssss", 
            $IDPengguna, $namaPengguna, $emelPengguna, $noTelefonPengguna,
            $hashed_password, $jawatan, $gredJawatan, $bahagian
        );

        if (mysqli_stmt_execute($insert_stmt)) {
            $success = 'Pendaftaran berjaya! Sila log masuk.';
        } else {
            throw new Exception('Ralat semasa mendaftar: ' . mysqli_stmt_error($insert_stmt));
        }

        mysqli_stmt_close($insert_stmt);

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

mysqli_close($conn);
?>
<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daftar - SPB MBPJ</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">

<style>
  .alert {
    padding: 12px 20px;
    margin-bottom: 20px;
    border-radius: 8px;
    font-size: 14px;
    animation: slideDown 0.3s ease;
    text-align: center;
  }
  
  @keyframes slideDown {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
  }
  
  .alert-error {
    background-color: rgba(255, 100, 100, 0.2);
    color: #ff6464;
    border: 1px solid rgba(255, 100, 100, 0.3);
  }
  
  .alert-success {
    background-color: rgba(100, 255, 100, 0.2);
    color: #64ff64;
    border: 1px solid rgba(100, 255, 100, 0.3);
  }

  /* Styling Select supaya sama dengan Input */
  select {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid rgba(255, 255, 255, 0.3);
    border-radius: 4px;
    font-size: 14px;
    background: rgba(255, 255, 255, 0.1);
    color: #fff;
    font-family: 'Poppins', sans-serif;
    transition: border-color 0.3s ease;
    box-sizing: border-box;
    cursor: pointer;
    appearance: none;
    -webkit-appearance: none;
    -moz-appearance: none;
    background-image: url('data:image/svg+xml;charset=US-ASCII,<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20"><path fill="white" d="M5 7l5 5 5-5z"/></svg>');
    background-repeat: no-repeat;
    background-position: right 12px center;
    background-size: 14px;
  }

  select:focus {
    border-color: #2575fc;
    outline: none;
  }

  /* Pastikan placeholder dropdown kelabu cerah jika belum pilih */
  select:invalid {
    color: rgba(255, 255, 255, 0.7);
  }

  select option {
    background-color: #1a1a2e;
    color: #ffffff;
    padding: 10px;
  }

  .input-group {
    position: relative;
    margin-bottom: 15px;
  }

  button[type="submit"] {
    width: 100%;
    padding: 10px;
    background: #2575fc;
    color: #fff;
    border: none;
    border-radius: 4px;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.3s ease;
  }

  button[type="submit"]:hover {
    background: #1a5fdb;
  }

  button[type="submit"]:disabled {
    opacity: 0.6;
    cursor: not-allowed;
  }
</style>

</head>
<body>
  <div class="main-area">
    <div class="login-box">
      <img src="assets/img/mbpj-logo.png" alt="System Logo" class="logo">

      <?php if (!empty($error)): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>

      <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
      <?php endif; ?>
  
      <form action="daftar.php" method="POST" id="registerForm">
        <div class="input-group">
          <input type="text" id="id" name="id" placeholder="No. Pekerja" required 
                 value="<?php echo isset($_POST['id']) ? htmlspecialchars($_POST['id']) : ''; ?>">
        </div>

        <div class="input-group">
          <input type="text" id="name" name="name" placeholder="Nama" required
                 value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
        </div>

        <div class="input-group">
          <input type="email" id="email" name="email" placeholder="Email" required
                 value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
        </div>

        <div class="input-group">
          <input type="tel" id="phone" name="phone" placeholder="Nombor Telefon (10-11 digit)" 
                 pattern="[0-9]{10,11}" required
                 value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
        </div>

        <div class="input-group">
          <input type="password" id="password" name="password" placeholder="Kata Laluan (min 8 aksara)" required>
        </div>

        <div class="input-group">
          <input type="password" id="confirm_password" name="confirm_password" placeholder="Sahkan Kata Laluan" required>
        </div>

        <div class="input-group">
          <input type="text" id="jawatan" name="jawatan" placeholder="Jawatan" required
                 value="<?php echo isset($_POST['jawatan']) ? htmlspecialchars($_POST['jawatan']) : ''; ?>">
        </div>

        <div class="input-group">
          <input type="text" id="gredJawatan" name="gredJawatan" placeholder="Gred Jawatan" required
                 value="<?php echo isset($_POST['gredJawatan']) ? htmlspecialchars($_POST['gredJawatan']) : ''; ?>">
        </div>

        <div class="input-group">
          <select id="bahagian" name="bahagian" required>
            <option value="" disabled <?php echo (!isset($_POST['bahagian']) || empty($_POST['bahagian'])) ? 'selected' : ''; ?> hidden>Pilih Bahagian</option>
            <?php
            $options = [
                "Jabatan Khidmat Pengurusan", "Jabatan Perbendaharaan", "Jabatan Perancangan Pembangunan",
                "Jabatan Kejuruteraan", "Jabatan Perkhidmatan Kesihatan dan Persekitaran", 
                "Jabatan Penilaian dan Pengurusan Harta", "Jabatan Kawalan Bangunan", 
                "Jabatan Pembangunan Masyarakat", "Jabatan Penguatkuasaan", "Jabatan Landskap",
                "Jabatan Pelesenan Pembangunan Perniagaan dan Usahawan", 
                "Jabatan Pengurusan Sisa Pepejal dan Pembersihan Awam", "Unit Teknologi Maklumat",
                "Unit Komunikasi Korporat", "Unit Perundangan", "Unit Audit Dalam",
                "Unit Pusat Setempat (OSC)", "Unit Pesuruhjaya Bangunan (COB)", 
                "Unit Integriti", "Unit Keselamatan, Kesihatan Pekerjaan dan Alam Sekitar (OSHE)"
            ];
            foreach ($options as $opt) {
                $selected = (isset($_POST['bahagian']) && $_POST['bahagian'] == $opt) ? 'selected' : '';
                echo "<option value=\"$opt\" $selected>$opt</option>";
            }
            ?>
          </select>
        </div>

        <button type="submit" name="register_submit" id="submitBtn">Daftar</button>
      </form>

      <p class="back-link">
       <a href="logMasuk.php">Log Masuk</a>
      </p>

      <p class="back-link">
        <a href="index.php">Kembali</a>
      </p>
    </div>
  </div>
</body>
</html>