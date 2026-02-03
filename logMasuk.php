<?php
include 'database/conn.php';
session_start();

// Initialize message variable
$message = '';

// Check if login form was submitted
if (isset($_POST['login_submit'])) {
    $email_or_id = trim($_POST['email']);
    $password = $_POST['password'];

    // Validate input
    if (empty($email_or_id) || empty($password)) {
        $message = "Sila masukkan emel/ID dan kata laluan.";
    } else {
        // Prepare SQL to find user by email or ID
        $sql = "SELECT * FROM pengguna WHERE emelPengguna = ? OR IDPengguna = ?";
        $stmt = mysqli_prepare($conn, $sql);

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "ss", $email_or_id, $email_or_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if (mysqli_num_rows($result) > 0) {
                $user = mysqli_fetch_assoc($result);

                // Verify password - handle both hashed and plain text passwords
                $passwordValid = false;
                if (password_verify($password, $user['katalaluanPengguna'])) {
                    // Password is hashed
                    $passwordValid = true;
                } elseif ($password === $user['katalaluanPengguna']) {
                    // Password is plain text (backward compatibility)
                    $passwordValid = true;
                }

                if ($passwordValid) {
                    // Set session variables
                    $_SESSION['IDPengguna'] = $user['IDPengguna'];
                    $_SESSION['namaPengguna'] = $user['namaPengguna'];
                    $_SESSION['emelPengguna'] = $user['emelPengguna'];
                    $_SESSION['jawatan'] = $user['jawatan'];
                    $_SESSION['gredJawatan'] = $user['gredJawatan'];
                    $_SESSION['bahagian'] = $user['bahagian'];
                    $_SESSION['noTelefonPengguna'] = $user['noTelefonPengguna'];
                    $_SESSION['jenisAkaun'] = $user['jenisAkaun'];

                    // Penentuan hala tuju Dashboard mengikut jenisAkaun
                    $role = strtolower($user['jenisAkaun']);
                    
                    if ($role === 'pentadbir') {
                        header("Location: pentadbir.php");
                    } 
                    elseif ($role === 'sistem') {
                        header("Location: sistem.php"); // Ditambah untuk hala tuju sistem
                    }
                    else {
                        header("Location: pengguna.php");
                    }
                    exit(); // Amalan terbaik selepas header redirect

                } else {
                    $message = "Kata laluan salah. Sila cuba lagi.";
                }
            } else {
                $message = "Tiada akaun dijumpai dengan emel atau ID pengguna tersebut.";
            }

            mysqli_stmt_close($stmt);
        } else {
            $message = "Ralat sistem. Sila cuba lagi.";
        }
    }
}

// Close database connection
mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Log Masuk - SPB MBPJ</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="main-area">
    <div class="login-box">
      <img src="assets/img/mbpj-logo.png" alt="System Logo" class="logo">

      <?php if (!empty($message)): ?>
        <div class="alert alert-error" style="color: red; margin-bottom: 15px; text-align: center;">
          <?php echo htmlspecialchars($message); ?>
        </div>
      <?php endif; ?>

      <form action="" method="POST">
        <div class="input-group">
          <input type="text" id="email" name="email" placeholder="Emel atau No. Pekerja" required autocomplete="username" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
        </div>

        <div class="input-group">
          <input type="password" id="password" name="password" placeholder="Kata Laluan" required autocomplete="current-password">
        </div>

        <p class="back-link-resetPassword">
          <a href="forgotPassword.php">Lupa Kata Laluan?</a>
        </p>

        <button type="submit" name="login_submit">Log Masuk</button>
      </form>

      <p class="back-link">
        <a href="index.php">Kembali</a>
      </p>
    </div>
  </div>
</body>
</html>