<?php
session_start();
include 'database/conn.php';

// 1. SET TIMEZONE
date_default_timezone_set('Asia/Kuala_Lumpur');
mysqli_query($conn, "SET time_zone = '+08:00'");

if (!isset($_SESSION['reset_email'])) {
    header("Location: forgotPassword.php");
    exit;
}

$message = '';
$messageType = '';

if (isset($_POST['verify'])) {
    // 2. NORMALIZE INPUT
    $code  = strtoupper(trim($_POST['code']));
    $email = $_SESSION['reset_email'];

    // 3. PREPARE QUERY
    $stmt = mysqli_prepare(
        $conn,
        "SELECT idPengguna 
         FROM pengguna 
         WHERE emelPengguna = ? 
         AND reset_code = ? 
         AND reset_expires > NOW()"
    );
    
    mysqli_stmt_bind_param($stmt, "ss", $email, $code);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) === 1) {
        $_SESSION['code_verified'] = true;
        header("Location: resetPassword.php");
        exit;
    } else {
        // 4. IMPROVED ERROR FEEDBACK
        $check_stmt = mysqli_prepare($conn, "SELECT reset_expires FROM pengguna WHERE emelPengguna = ? AND reset_code = ?");
        mysqli_stmt_bind_param($check_stmt, "ss", $email, $code);
        mysqli_stmt_execute($check_stmt);
        $check_res = mysqli_stmt_get_result($check_stmt);
        
        if (mysqli_num_rows($check_res) === 1) {
            $message = "Kod telah tamat tempoh. Sila minta kod baru.";
        } else {
            $message = "Kod tidak sah. Sila semak semula emel anda.";
        }
        $messageType = "error";
    }
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <title>Pengesahan Kod - SPB MBPJ</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #0ea5e9;
            --primary-hover: #38bdf8;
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
            letter-spacing: -0.5px;
        }

        .instruction {
            color: var(--text-muted);
            font-size: 0.85rem;
            line-height: 1.6;
            margin-bottom: 30px;
        }

        .email-highlight {
            color: var(--primary);
            font-weight: 500;
            display: block;
            margin-top: 5px;
        }

        .alert {
            padding: 12px;
            border-radius: 10px;
            font-size: 0.85rem;
            margin-bottom: 20px;
            background: rgba(248, 113, 113, 0.1);
            color: var(--error);
            border: 1px solid rgba(248, 113, 113, 0.2);
            animation: shake 0.4s ease-in-out;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        .input-group {
            margin-bottom: 25px;
        }

        input {
            width: 100%;
            padding: 16px;
            background: rgba(2, 6, 23, 0.5);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 14px;
            color: #fff;
            font-size: 1.5rem;
            text-align: center;
            letter-spacing: 12px;
            transition: all 0.3s ease;
            outline: none;
        }

        input:focus {
            border-color: var(--primary);
            background: rgba(2, 6, 23, 0.8);
            box-shadow: 0 0 0 4px rgba(14, 165, 233, 0.15);
        }

        input::placeholder {
            letter-spacing: normal;
            font-size: 1rem;
            color: #475569;
        }

        button {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, var(--primary), #0284c7);
            border: none;
            border-radius: 14px;
            color: #fff;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 10px 15px -3px rgba(14, 165, 233, 0.3);
        }

        button:hover {
            transform: translateY(-2px);
            filter: brightness(1.1);
            box-shadow: 0 20px 25px -5px rgba(14, 165, 233, 0.4);
        }

        .footer-links {
            margin-top: 25px;
            color: var(--text-muted);
            font-size: 0.85rem;
        }

        .footer-links a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
        }

        .footer-links a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

    <div class="main-area">
        <div class="login-box">
            <img src="assets/img/mbpj-logo.png" alt="Logo" class="logo">
            
            <h2>Pengesahan Kod</h2>
            <p class="instruction">
                Sila masukkan kod 6-digit yang dihantar ke:
                <span class="email-highlight"><?php echo htmlspecialchars($_SESSION['reset_email']); ?></span>
            </p>

            <?php if (!empty($message)): ?>
                <div class="alert">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <form method="POST" autocomplete="off">
                <div class="input-group">
                    <input 
                        type="text" 
                        name="code" 
                        maxlength="6" 
                        placeholder="000000" 
                        required 
                        inputmode="numeric" 
                        autofocus
                    >
                </div>

                <button type="submit" name="verify">Sahkan Kod </button>
            </form>

            <div class="footer-links">
                Tidak terima kod? <a href="forgotPassword.php">Hantar semula</a>
            </div>
        </div>
    </div>

</body>
</html>