<?php

/**
 * TASDIQLASH EMAILINI QAYTA YUBORISH
 * Fayl joylashuvi: resend_verification.php (root papkada)
 * 
 * Bu sahifa foydalanuvchi tasdiqlash emailini qayta yuborishni so'raganda ochiladi
 */

require_once 'db_conn.php';

$message = '';
$type = '';

// =====================================
// EMAIL QAYTA YUBORISH
// =====================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resend'])) {
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);

    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        // Foydalanuvchini topish
        $stmt = $pdo->prepare("
            SELECT * FROM users 
            WHERE email = ? 
            AND email_verified = 0 
            AND oauth_provider IS NULL
        ");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            // Yangi token yaratish
            $verification_token = bin2hex(random_bytes(32));
            $token_expires = date('Y-m-d H:i:s', strtotime('+24 hours'));

            // Token ni yangilash
            $update = $pdo->prepare("
                UPDATE users 
                SET verification_token = ?, 
                    token_expires = ? 
                WHERE id = ?
            ");
            $update->execute([$verification_token, $token_expires, $user['id']]);

            // Email yuborish
            require_once 'includes/functions.php';

            if (sendVerificationEmail($email, $user['full_name'], $verification_token)) {
                $type = 'success';
                $message = '✅ Tasdiqlash emaili qayta yuborildi!<br><br>'
                    . 'Iltimos, <strong>' . htmlspecialchars($email) . '</strong> ni tekshiring.<br><br>'
                    . '<small>Spam papkani ham tekshiring!</small>';
            } else {
                $type = 'error';
                $message = '⚠️ Email yuborishda xatolik yuz berdi. Keyinroq qaytadan urinib ko\'ring.';
            }
        } else {
            $type = 'info';
            $message = 'ℹ️ Bu email manzil topilmadi yoki allaqachon tasdiqlangan.<br><br>'
                . 'Agar ro\'yxatdan o\'tgan bo\'lsangiz, tizimga kirishni urinib ko\'ring.';
        }
    } else {
        $type = 'error';
        $message = '⚠️ Noto\'g\'ri email format!';
    }
}

// GET parametridan email olish (ixtiyoriy)
$default_email = isset($_GET['email']) ? htmlspecialchars($_GET['email']) : '';
?>

<!DOCTYPE html>
<html lang="uz">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Qayta Yuborish - LMS</title>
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
            margin-bottom: 20px;
        }

        h1 {
            color: #333;
            font-size: 28px;
            margin-bottom: 15px;
            text-align: center;
        }

        p {
            color: #666;
            font-size: 15px;
            line-height: 1.6;
            margin-bottom: 25px;
            text-align: center;
        }

        .alert {
            padding: 15px 20px;
            margin: 20px 0;
            border-radius: 10px;
            font-size: 14px;
            line-height: 1.6;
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

        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border-left: 4px solid #17a2b8;
        }

        form {
            margin-top: 30px;
        }

        .input-group {
            position: relative;
            margin-bottom: 20px;
        }

        .input-group i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #999;
            font-size: 16px;
        }

        input[type="email"] {
            width: 100%;
            padding: 15px 15px 15px 45px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 15px;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s;
        }

        input[type="email"]:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        button {
            width: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px;
            border: none;
            border-radius: 10px;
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
            margin-right: 8px;
        }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #667eea;
            text-decoration: none;
            font-size: 14px;
            transition: color 0.3s;
        }

        .back-link:hover {
            color: #764ba2;
            text-decoration: underline;
        }

        .info-box {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-top: 25px;
        }

        .info-box h3 {
            color: #333;
            font-size: 16px;
            margin-bottom: 10px;
        }

        .info-box ul {
            list-style: none;
            padding: 0;
        }

        .info-box li {
            color: #666;
            font-size: 13px;
            margin: 8px 0;
            padding-left: 20px;
            position: relative;
        }

        .info-box li:before {
            content: "✓";
            position: absolute;
            left: 0;
            color: #28a745;
            font-weight: bold;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="icon">
            <i class="fas fa-envelope-open-text"></i>
        </div>

        <h1>Email Qayta Yuborish</h1>
        <p>Tasdiqlash emailini olmaganmisiz? Yangi email yuboramiz!</p>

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
                        value="<?php echo $default_email; ?>"
                        required
                        autofocus>
                </div>

                <button type="submit" name="resend">
                    <i class="fas fa-paper-plane"></i> Qayta Yuborish
                </button>
            </form>

            <div class="info-box">
                <h3>💡 Maslahatlar:</h3>
                <ul>
                    <li>Spam papkani tekshiring</li>
                    <li>Email manzilni to'g'ri yozganingizni tekshiring</li>
                    <li>Bir necha daqiqa kutib ko'ring</li>
                    <li>Internet ulanishingizni tekshiring</li>
                </ul>
            </div>
        <?php endif; ?>

        <a href="index.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Login sahifasiga qaytish
        </a>
    </div>
</body>

</html>