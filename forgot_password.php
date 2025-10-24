<?php

/**
 * PAROLNI TIKLASH SAHIFASI
 * Fayl joylashuvi: forgot_password.php (root papkada)
 * 
 * Bu sahifada foydalanuvchi emailini kiritadi va 
 * parolni tiklash havolasi yuboriladi
 */

require_once 'db_conn.php';

$message = '';
$type = '';

// =====================================
// PAROL TIKLASH SO'ROVI
// =====================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_request'])) {
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $type = 'error';
        $message = '⚠️ Noto\'g\'ri email format!';
    } else {
        // Foydalanuvchini topish
        $stmt = $pdo->prepare("
            SELECT * FROM users 
            WHERE email = ? 
            AND status = 'active'
        ");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            // Reset token yaratish
            $reset_token = bin2hex(random_bytes(32));
            $token_expires = date('Y-m-d H:i:s', strtotime('+1 hour')); // 1 soat

            // Token ni saqlash
            $update = $pdo->prepare("
                UPDATE users 
                SET reset_token = ?, 
                    reset_token_expires = ? 
                WHERE id = ?
            ");

            if ($update->execute([$reset_token, $token_expires, $user['id']])) {
                // Email yuborish
                require_once 'includes/password_functions.php';

                if (sendPasswordResetEmail($email, $user['full_name'], $reset_token)) {
                    $type = 'success';
                    $message = '✅ Parolni tiklash havolasi yuborildi!<br><br>'
                        . 'Iltimos, <strong>' . htmlspecialchars($email) . '</strong> ni tekshiring.<br><br>'
                        . 'Havola <strong>1 soat</strong> davomida amal qiladi.<br><br>'
                        . '<small style="color: #999;">Spam papkani ham tekshiring!</small>';
                } else {
                    $type = 'error';
                    $message = '⚠️ Email yuborishda xatolik yuz berdi. Keyinroq qaytadan urinib ko\'ring.';
                }
            }
        } else {
            // Xavfsizlik uchun: Foydalanuvchi topilmasa ham muvaffaqiyat xabari
            // (Bu email mavjudligini aniqlashning oldini oladi)
            $type = 'success';
            $message = '✅ Agar bu email ro\'yxatdan o\'tgan bo\'lsa, parolni tiklash havolasi yuborildi.<br><br>'
                . 'Iltimos, emailingizni tekshiring.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="uz">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parolni Tiklash - LMS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #fff 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-width: 500px;
            width: 100%;
            padding: 50px 40px;
            animation: slideUp 0.5s ease;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .icon {
            text-align: center;
            font-size: 70px;
            color: #667eea;
            margin-bottom: 25px;
        }

        h1 {
            color: #333;
            font-size: 28px;
            margin-bottom: 15px;
            text-align: center;
            font-weight: 700;
        }

        p {
            color: #666;
            font-size: 15px;
            line-height: 1.7;
            margin-bottom: 30px;
            text-align: center;
        }

        .alert {
            padding: 15px 20px;
            margin: 20px 0;
            border-radius: 10px;
            font-size: 14px;
            line-height: 1.7;
            text-align: left;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }

        form {
            margin-top: 30px;
        }

        .input-group {
            position: relative;
            margin-bottom: 25px;
        }

        .input-group i {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: #999;
            font-size: 16px;
        }

        input[type="email"] {
            width: 100%;
            padding: 16px 16px 16px 50px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            font-size: 15px;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s;
        }

        input[type="email"]:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
        }

        button {
            width: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 16px;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }

        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.6);
        }

        button i {
            margin-right: 10px;
        }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 25px;
            color: #667eea;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s;
        }

        .back-link:hover {
            color: #764ba2;
            text-decoration: underline;
        }

        .back-link i {
            margin-right: 5px;
        }

        .info-box {
            background: #e7f3ff;
            border-left: 4px solid #0066cc;
            border-radius: 10px;
            padding: 20px;
            margin-top: 25px;
        }

        .info-box h3 {
            color: #004085;
            font-size: 16px;
            margin-bottom: 12px;
            font-weight: 600;
        }

        .info-box ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .info-box li {
            color: #004085;
            font-size: 13px;
            margin: 8px 0;
            padding-left: 25px;
            position: relative;
            line-height: 1.6;
        }

        .info-box li:before {
            content: "•";
            position: absolute;
            left: 8px;
            color: #0066cc;
            font-size: 18px;
            font-weight: bold;
        }

        @media (max-width: 768px) {
            .container {
                padding: 40px 30px;
            }

            h1 {
                font-size: 24px;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="icon">
            <i class="fas fa-lock"></i>
        </div>

        <h1>Parolni Tiklash</h1>
        <p>Parolingizni unutdingizmi? Tashvishlanmang! Email manzilingizni kiriting va sizga parolni tiklash havolasini yuboramiz.</p>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <?php if (!$message || $type === 'error'): ?>
            <form method="POST" action="">
                <div class="input-group">
                    <i class="fas fa-envelope"></i>
                    <input
                        type="email"
                        name="email"
                        placeholder="Email manzilingiz"
                        required
                        autofocus>
                </div>

                <button type="submit" name="reset_request">
                    <i class="fas fa-paper-plane"></i> Tiklash Havolasini Yuborish
                </button>
            </form>

            <div class="info-box">
                <h3>💡 Eslatma:</h3>
                <ul>
                    <li>Parolni tiklash havolasi 1 soat davomida amal qiladi</li>
                    <li>Email spam papkaga tushib qolishi mumkin</li>
                    <li>Xavfsizlik uchun havola faqat bir marta ishlatiladi</li>
                    <li>Agar email kelmasa, qaytadan so'rash mumkin</li>
                </ul>
            </div>
        <?php endif; ?>

        <a href="index.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Login sahifasiga qaytish
        </a>
    </div>
</body>

</html>