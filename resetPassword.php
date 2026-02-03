<?php
session_start();
include 'database/conn.php';

// 1. SYNCHRONIZE TIMEZONE
date_default_timezone_set('Asia/Kuala_Lumpur');
mysqli_query($conn, "SET time_zone = '+08:00'");

/*
|--------------------------------------------------------------------------
| Security checks
|--------------------------------------------------------------------------
*/
if (!isset($_SESSION['reset_email']) || !isset($_SESSION['code_verified'])) {
    header("Location: forgotPassword.php");
    exit;
}

$message = '';
$messageType = '';

if (isset($_POST['reset'])) {

    $password = $_POST['password'];
    $confirm  = $_POST['confirm_password'];

    // Basic validation
    if (strlen($password) < 8) {
        $message = "Kata laluan mestilah sekurang-kurangnya 8 aksara.";
        $messageType = "error";
    } elseif ($password !== $confirm) {
        $message = "Kata laluan tidak sepadan.";
        $messageType = "error";
    } else {

        $email = $_SESSION['reset_email'];
        // Hash password securely
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // Update password & clear reset data (Security best practice)
        // Note: Column name used is 'kataLaluanPengguna' to match your logMasuk.php logic
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE pengguna 
             SET kataLaluanPengguna = ?, 
                 reset_code = NULL, 
                 reset_expires = NULL 
             WHERE emelPengguna = ?"
        );
        mysqli_stmt_bind_param($stmt, "ss", $hashedPassword, $email);
        
        if (mysqli_stmt_execute($stmt)) {
            // Destroy reset session variables
            unset($_SESSION['reset_email']);
            unset($_SESSION['code_verified']);

            // Redirect to login page
            header("Location: logMasuk.php?status=reset_success");
            exit;
        } else {
            $message = "Gagal mengemaskini kata laluan. Sila cuba lagi.";
            $messageType = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <title>Tetapan Semula Kata Laluan - SPB MBPJ</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #0ea5e9;
            --success: #22c55e;
            --bg-dark: #020617;
            --card-bg: rgba(15, 23, 42, 0.8);
            --text-main: #ffffff;
            --text-muted: #94a3b8;
            --error: #f87171;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Poppins', sans-serif;
             -webkit-user-select: none;
  -moz-user-select: none;
  -ms-user-select: none;
  user-select: none;
  -webkit-user-drag: none;
        }

        body {
            min-height: 100vh;
            background: radial-gradient(circle at top right, #1e293b, #020617);
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .main-area {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 100%;
        }

        .login-box {
            width: 100%;
            max-width: 420px;
            background: var(--card-bg);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 24px;
            padding: 50px 40px;
            text-align: center;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }

        .logo {
            width: 90px;
            margin-bottom: 25px;
            filter: drop-shadow(0 0 8px rgba(14, 165, 233, 0.3));
        }

        h2 {
            color: var(--text-main);
            font-size: 1.8rem;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .instruction {
            color: var(--text-muted);
            font-size: 0.85rem;
            margin-bottom: 30px;
        }

        .alert {
            padding: 12px;
            border-radius: 10px;
            font-size: 0.85rem;
            margin-bottom: 20px;
            background: rgba(248, 113, 113, 0.1);
            color: var(--error);
            border: 1px solid rgba(248, 113, 113, 0.2);
        }

        .input-group {
            margin-bottom: 20px;
            text-align: left;
        }

        label {
            display: block;
            font-size: 0.8rem;
            color: var(--text-muted);
            margin-bottom: 8px;
            margin-left: 5px;
        }

        input {
            width: 100%;
            padding: 15px 20px;
            background: rgba(2, 6, 23, 0.5);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            color: #fff;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            outline: none;
        }

        input:focus {
            border-color: var(--primary);
            background: rgba(2, 6, 23, 0.8);
            box-shadow: 0 0 0 4px rgba(14, 165, 233, 0.15);
        }

        button {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, var(--success), #16a34a);
            border: none;
            border-radius: 14px;
            color: #fff;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 10px 15px -3px rgba(34, 197, 94, 0.3);
            margin-top: 10px;
        }

        button:hover {
            transform: translateY(-2px);
            filter: brightness(1.1);
            box-shadow: 0 20px 25px -5px rgba(34, 197, 94, 0.4);
        }

        .back-link {
            margin-top: 25px;
        }

        .back-link a {
            color: var(--primary);
            text-decoration: none;
            font-size: 0.9rem;
        }

        .back-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

    <div class="main-area">
        <div class="login-box">
            <img src="assets/img/mbpj-logo.png" alt="Logo" class="logo">
            
            <h2>Kata Laluan Baharu</h2>
            <p class="instruction">Sila tetapkan kata laluan baharu anda yang kukuh.</p>

            <?php if (!empty($message)): ?>
                <div class="alert">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="input-group">
                    <label>Kata Laluan Baharu</label>
                    <input type="password" name="password" placeholder="Minimum 8 aksara" required autofocus>
                </div>

                <div class="input-group">
                    <label>Sahkan Kata Laluan</label>
                    <input type="password" name="confirm_password" placeholder="Ulang kata laluan" required>
                </div>

                <button type="submit" name="reset">Tetapkan Semula & Log Masuk</button>
            </form>

            <div class="back-link">
                <a href="logMasuk.php">Batal dan kembali</a>
            </div>
        </div>
    </div>

</body>
</html>