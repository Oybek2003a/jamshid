<?php

/**
 * EMAIL TASDIQLASH SAHIFASI
 * Fayl joylashuvi: verify_email.php (root papkada, index.php yonida)
 * 
 * Bu sahifa email tasdiqlash havolasi bosilganda ochiladi
 */

require_once 'db_conn.php';

// O'zgaruvchilarni boshlash
$message = '';
$type = '';
$text = '';

// =====================================
// TOKEN TEKSHIRISH VA TASDIQLASH
// =====================================
if (isset($_GET['token']) && !empty($_GET['token'])) {
    $token = $_GET['token'];

    // Token va amal qilish muddatini tekshirish
    $stmt = $pdo->prepare("
        SELECT * FROM users 
        WHERE verification_token = ? 
        AND token_expires > NOW() 
        AND email_verified = 0
    ");
    $stmt->execute([$token]);
    $user = $stmt->fetch();

    if ($user) {
        // =====================================
        // TOKEN TO'G'RI - EMAIL NI TASDIQLASH
        // =====================================
        $update = $pdo->prepare("
            UPDATE users 
            SET email_verified = 1, 
                verification_token = NULL, 
                token_expires = NULL,
                status = 'pending'
            WHERE id = ?
        ");

        if ($update->execute([$user['id']])) {
            $message = 'success';
            $text = 'Email manzilingiz muvaffaqiyatli tasdiqlandi! 🎉<br><br>'
                . 'Tabriklaymiz! Endi siz barcha kurs va imkoniyatlardan foydalanishingiz mumkin.<br><br>'
                . '<strong>Hisobingiz faollashtirildi.</strong>';
        } else {
            $message = 'error';
            $text = 'Email tasdiqlanishda texnik xatolik yuz berdi.<br><br>'
                . 'Iltimos, qaytadan urinib ko\'ring yoki administrator bilan bog\'laning.';
        }
    } else {
        // =====================================
        // TOKEN NOTO'G'RI YOKI MUDDATI O'TGAN
        // =====================================

        // Email allaqachon tasdiqlanganmi?
        $stmt2 = $pdo->prepare("
            SELECT * FROM users 
            WHERE verification_token = ? 
            AND email_verified = 1
        ");
        $stmt2->execute([$token]);

        if ($stmt2->fetch()) {
            $message = 'info';
            $text = 'Bu email manzil allaqachon tasdiqlangan! ℹ️<br><br>'
                . 'Siz tizimga kirishingiz mumkin.';
        } else {
            $message = 'error';
            $text = 'Noto\'g\'ri yoki muddati o\'tgan tasdiqlash havolasi! ⏰<br><br>'
                . 'Sabablari:<br>'
                . '• Tasdiqlash muddati (24 soat) tugagan<br>'
                . '• Havola noto\'g\'ri nusxalangan<br>'
                . '• Email allaqachon boshqa token bilan tasdiqlangan<br><br>'
                . 'Iltimos, qaytadan ro\'yxatdan o\'ting yoki yangi tasdiqlash havolasi so\'rang.';
        }
    }
} else {
    // =====================================
    // TOKEN TOPILMADI
    // =====================================
    $message = 'error';
    $text = 'Tasdiqlash tokeni topilmadi! ⚠️<br><br>'
        . 'Iltimos, emailingizdagi to\'liq havolani ishlating.';
}
?>

<!DOCTYPE html>
<html lang="uz">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Tasdiqlash - LMS Tizimi</title>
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
            max-width: 550px;
            width: 100%;
            padding: 50px 40px;
            text-align: center;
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
            font-size: 90px;
            margin-bottom: 25px;
            animation: iconPulse 2s ease-in-out infinite;
        }

        @keyframes iconPulse {

            0%,
            100% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.05);
            }
        }

        .icon.success {
            color: #28a745;
        }

        .icon.error {
            color: #dc3545;
        }

        .icon.info {
            color: #17a2b8;
        }

        h1 {
            color: #333;
            font-size: 32px;
            margin-bottom: 20px;
            font-weight: 700;
        }

        p {
            color: #666;
            font-size: 16px;
            line-height: 1.8;
            margin-bottom: 30px;
        }

        .btn {
            display: inline-block;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 16px 45px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            font-size: 16px;
            transition: all 0.3s ease;
            margin: 8px;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }

        .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.6);
        }

        .btn i {
            margin-right: 8px;
        }

        .btn-secondary {
            background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
            box-shadow: 0 4px 15px rgba(108, 117, 125, 0.4);
        }

        .btn-secondary:hover {
            box-shadow: 0 8px 25px rgba(108, 117, 125, 0.6);
        }

        .btn-outline {
            background: transparent;
            border: 2px solid #667eea;
            color: #667eea;
            box-shadow: none;
        }

        .btn-outline:hover {
            background: #667eea;
            color: white;
        }

        .info-box {
            background: #f8f9fa;
            border-left: 4px solid #667eea;
            padding: 15px 20px;
            margin: 25px 0;
            text-align: left;
            border-radius: 5px;
        }

        .info-box p {
            margin: 5px 0;
            font-size: 14px;
            line-height: 1.6;
        }

        .footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #eee;
            font-size: 13px;
            color: #999;
        }

        @media (max-width: 768px) {
            .container {
                padding: 40px 25px;
            }

            h1 {
                font-size: 26px;
            }

            p {
                font-size: 15px;
            }

            .btn {
                display: block;
                margin: 10px 0;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <!-- ICON -->
        <?php if ($message === 'success'): ?>
            <div class="icon success">
                <i class="fas fa-check-circle"></i>
            </div>
            <h1>Muvaffaqiyatli!</h1>
        <?php elseif ($message === 'info'): ?>
            <div class="icon info">
                <i class="fas fa-info-circle"></i>
            </div>
            <h1>Ma'lumot</h1>
        <?php else: ?>
            <div class="icon error">
                <i class="fas fa-times-circle"></i>
            </div>
            <h1>Xatolik!</h1>
        <?php endif; ?>

        <!-- XABAR -->
        <p><?php echo $text; ?></p>

        <!-- SUCCESS UCHUN QO'SHIMCHA MA'LUMOT -->
        <?php if ($message === 'success'): ?>
            <div class="info-box">
                <p><strong>✅ Nimalar faol bo'ldi:</strong></p>
                <p>• Barcha kurslarga kirish</p>
                <p>• Video darslarni ko'rish</p>
                <p>• Test va topshiriqlar</p>
                <p>• Sertifikat olish imkoniyati</p>
            </div>
        <?php endif; ?>

        <!-- TUGMALAR -->
        <div style="margin-top: 30px;">
            <a href="index.php" class="btn">
                <i class="fas fa-sign-in-alt"></i> Tizimga kirish
            </a>

            <?php if ($message === 'error'): ?>
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-user-plus"></i> Qaytadan ro'yxatdan o'tish
                </a>
            <?php endif; ?>

            <?php if ($message === 'success' || $message === 'info'): ?>
                <a href="student/dashboard.php" class="btn btn-outline">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
            <?php endif; ?>
        </div>

        <!-- FOOTER -->
        <div class="footer">
            <p>© 2025 LMS Tizimi | Barcha huquqlar himoyalangan</p>
            <p>Yordam kerakmi? <a href="mailto:support@lms-system.uz" style="color: #667eea;">support@lms-system.uz</a></p>
        </div>
    </div>
</body>

</html>