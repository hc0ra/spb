<?php
session_start();
include 'database/conn.php';

// 1. SYNCHRONIZE TIMEZONES
date_default_timezone_set('Asia/Kuala_Lumpur');
mysqli_query($conn, "SET time_zone = '+08:00'");

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/Exception.php';
require 'PHPMailer/PHPMailer.php';
require 'PHPMailer/SMTP.php';

$message = '';
$messageType = '';

if (isset($_POST['send_code'])) {
    $email = trim($_POST['email']);

    // Prepare SQL to find user by email
    $stmt = mysqli_prepare($conn, "SELECT idPengguna FROM pengguna WHERE emelPengguna = ?");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) === 1) {
        // Generate 6-digit code
        $code = mt_rand(100000, 999999);
        $expiry = date("Y-m-d H:i:s", strtotime("+05 minutes"));

        // Save code to DB
        $update = mysqli_prepare($conn, "UPDATE pengguna SET reset_code=?, reset_expires=? WHERE emelPengguna=?");
        mysqli_stmt_bind_param($update, "sss", $code, $expiry, $email);
        mysqli_stmt_execute($update);

        // Send email via PHPMailer
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'muhammadtermiziy@gmail.com';
            $mail->Password   = 'fvno hndp jkiz fqar'; 
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;

            $mail->SMTPOptions = [
                'ssl' => [
                    'verify_peer' => false, 
                    'verify_peer_name' => false, 
                    'allow_self_signed' => true
                ]
            ];

            $mail->CharSet = 'UTF-8';
            $mail->setFrom('muhammad@gmail.com', 'SPB MBPJ System');
            $mail->addAddress($email);

            $mail->isHTML(true);
            $mail->Subject = 'Kod Tetapan Semula Kata Laluan';
            $mail->Body = "
                <div style='font-family: sans-serif; padding: 20px; border: 1px solid #eee; text-align: center; border-radius: 10px;'>
                    <h2 style='color: #0ea5e9;'>Pengesahan Kod</h2>
                    <p>Sila gunakan kod di bawah untuk menetapkan semula kata laluan anda:</p>
                    <div style='font-size: 32px; font-weight: bold; color: #0ea5e9; letter-spacing: 10px; padding: 20px; background: #f8fafc; display: inline-block; border-radius: 8px;'>$code</div>
                    <p style='color: #64748b;'>Kod ini akan tamat tempoh dalam masa 5 minit.</p>
                </div>";

            $mail->send();
            
            $_SESSION['reset_email'] = $email;
            header("Location: verifyCode.php");
            exit;

        } catch (Exception $e) {
            $message = "Gagal menghantar emel pengesahan.";
            $messageType = "error";
        }
    } else {
        $message = "Tiada akaun dijumpai dengan emel tersebut.";
        $messageType = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Kata Laluan - SPB MBPJ</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* BASE DESIGN MATCHING logMasuk.php */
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

        /* Matches .main-area and .login-box from logMasuk.php */
        .main-area {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 100%;
        }

        .login-box {
            width: 100%;
            max-width: 420px;
            background: rgba(15, 23, 42, 0.8);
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
            color: #ffffff;
            font-size: 1.8rem;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .instruction-text {
            color: #94a3b8;
            font-size: 0.85rem;
            line-height: 1.6;
            margin-bottom: 30px;
        }

        /* Alert styling matching your error message layout */
        .alert {
            padding: 12px;
            border-radius: 10px;
            font-size: 0.85rem;
            margin-bottom: 20px;
            background: rgba(248, 113, 113, 0.1);
            color: #f87171;
            border: 1px solid rgba(248, 113, 113, 0.2);
            text-align: center;
        }

        .input-group {
            margin-bottom: 20px;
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
            border-color: #0ea5e9;
            background: rgba(2, 6, 23, 0.8);
            box-shadow: 0 0 0 4px rgba(14, 165, 233, 0.15);
        }

        button {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #0ea5e9, #0284c7);
            border: none;
            border-radius: 12px;
            color: #fff;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 10px 15px -3px rgba(14, 165, 233, 0.3);
            margin-top: 10px;
        }

        button:hover {
            transform: translateY(-2px);
            filter: brightness(1.1);
            box-shadow: 0 15px 20px -5px rgba(14, 165, 233, 0.4);
        }

        .back-link {
            margin-top: 25px;
        }

        .back-link a {
            color: #38bdf8;
            text-decoration: none;
            font-size: 0.9rem;
            transition: 0.2s;
        }

        .back-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

    <div class="main-area">
        <div class="login-box">
            <img src="assets/img/mbpj-logo.png" alt="MBPJ Logo" class="logo">
            
            <h2>Lupa Kata Laluan</h2>
            <p class="instruction-text">Sila masukkan emel anda untuk menerima kod pengesahan bagi menetapkan semula kata laluan.</p>

            <?php if (!empty($message)): ?>
                <div class="alert">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="input-group">
                    <input type="email" name="email" placeholder="Emel Berdaftar" required autocomplete="email">
                </div>

                <button type="submit" name="send_code">Hantar Kod</button>
            </form>

            <p class="back-link">
                <a href="logMasuk.php">Kembali </a>
            </p>
        </div>
    </div>

</body>
</html>