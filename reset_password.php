<?php

/**
 * YANGI PAROL O'RNATISH SAHIFASI
 * Fayl joylashuvi: reset_password.php (root papkada)
 * 
 * Bu sahifa email orqali kelgan havola bosilganda ochiladi
 * va foydalanuvchi yangi parol o'rnatadi
 */

require_once 'db_conn.php';

$message = '';
$type = '';
$token_valid = false;
$user = null;

// =====================================
// TOKEN NI TEKSHIRISH
// =====================================
if (isset($_GET['token']) && !empty($_GET['token'])) {
    $token = $_GET['token'];

    // Token va amal qilish muddatini tekshirish
    $stmt = $pdo->prepare("
        SELECT * FROM users 
        WHERE reset_token = ? 
        AND reset_token_expires > NOW()
        AND status = 'active'
    ");
    $stmt->execute([$token]);
    $user = $stmt->fetch();

    if ($user) {
        $token_valid = true;
    } else {
        $type = 'error';
        $message = '⚠️ Noto\'g\'ri yoki muddati o\'tgan havola!<br><br>'
            . 'Parolni tiklash havolasi 1 soat davomida amal qiladi.<br><br>'
            . 'Iltimos, yangi havola so\'rang.';
    }
} else {
    $type = 'error';
    $message = '⚠️ Token topilmadi!';
}

// =====================================
// YANGI PAROL O'RNATISH
// =====================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $token = $_POST['token'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Validatsiya
    if (empty($new_password) || empty($confirm_password)) {
        $type = 'error';
        $message = '⚠️ Barcha maydonlarni to\'ldiring!';
    } elseif (strlen($new_password) < 6) {
        $type = 'error';
        $message = '⚠️ Parol kamida 6 ta belgidan iborat bo\'lishi kerak!';
    } elseif ($new_password !== $confirm_password) {
        $type = 'error';
        $message = '⚠️ Parollar bir xil emas!';
    } else {
        // Token tekshirish
        $stmt = $pdo->prepare("
            SELECT * FROM users 
            WHERE reset_token = ? 
            AND reset_token_expires > NOW()
        ");
        $stmt->execute([$token]);
        $user = $stmt->fetch();

        if ($user) {
            // Parolni hash qilish
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

            // Parolni yangilash va tokenni o'chirish
            $update = $pdo->prepare("
                UPDATE users 
                SET password = ?, 
                    reset_token = NULL, 
                    reset_token_expires = NULL,
                    updated_at = NOW()
                WHERE id = ?
            ");

            if ($update->execute([$hashed_password, $user['id']])) {
                $type = 'success';
                $message = '✅ Parol muvaffaqiyatli o\'zgartirildi!<br><br>'
                    . 'Endi yangi parol bilan tizimga kirishingiz mumkin.';
                $token_valid = false; // Formani yashirish
            } else {
                $type = 'error';
                $message = '⚠️ Parolni o\'zgartirishda xatolik yuz berdi.';
            }
        } else {
            $type = 'error';
            $message = '⚠️ Noto\'g\'ri yoki muddati o\'tgan havola!';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="uz">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yangi Parol O'rnatish - LMS</title>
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
            font-size: 80px;
            margin-bottom: 25px;
        }

        .icon.success {
            color: #28a745;
        }

        .icon.error {
            color: #dc3545;
        }

        .icon.default {
            color: #667eea;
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
            margin-bottom: 20px;
        }

        .input-group i {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: #999;
            font-size: 16px;
            z-index: 1;
        }

        .input-group .toggle-password {
            position: absolute;
            right: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: #999;
            cursor: pointer;
            transition: color 0.3s;
            z-index: 2;
        }

        .input-group .toggle-password:hover {
            color: #667eea;
        }

        input[type="password"],
        input[type="text"] {
            width: 100%;
            padding: 16px 50px 16px 50px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            font-size: 15px;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s;
        }

        input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
        }

        .password-strength {
            margin-top: 8px;
            height: 4px;
            background: #e0e0e0;
            border-radius: 2px;
            overflow: hidden;
        }

        .password-strength-bar {
            height: 100%;
            width: 0%;
            transition: all 0.3s;
        }

        .strength-weak {
            background: #dc3545;
            width: 33%;
        }

        .strength-medium {
            background: #ffc107;
            width: 66%;
        }

        .strength-strong {
            background: #28a745;
            width: 100%;
        }

        .password-hint {
            font-size: 12px;
            color: #999;
            margin-top: 5px;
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
            margin-top: 10px;
        }

        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.6);
        }

        button i {
            margin-right: 10px;
        }

        .btn {
            display: inline-block;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 14px 35px;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.6);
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
        <?php if ($type === 'success'): ?>
            <div class="icon success">
                <i class="fas fa-check-circle"></i>
            </div>
            <h1>Muvaffaqiyatli!</h1>
        <?php elseif ($type === 'error'): ?>
            <div class="icon error">
                <i class="fas fa-times-circle"></i>
            </div>
            <h1>Xatolik!</h1>
        <?php else: ?>
            <div class="icon default">
                <i class="fas fa-key"></i>
            </div>
            <h1>Yangi Parol O'rnatish</h1>
            <p>Iltimos, yangi va xavfsiz parol o'rnating. Parol kamida 6 ta belgidan iborat bo'lishi kerak.</p>
        <?php endif; ?>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <?php if ($token_valid && !$message): ?>
            <form method="POST" action="" id="resetForm">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">

                <div class="input-group">
                    <i class="fas fa-lock"></i>
                    <input
                        type="password"
                        id="new_password"
                        name="new_password"
                        placeholder="Yangi parol"
                        required
                        autofocus
                        minlength="6">
                    <i style="left: auto;" class="fas fa-eye toggle-password" onclick="togglePassword('new_password')"></i>
                </div>
                <div class="password-strength">
                    <div class="password-strength-bar" id="strengthBar"></div>
                </div>
                <div class="password-hint" id="strengthText">Parol kuchini tekshiring</div>

                <div class="input-group">
                    <i class="fas fa-lock"></i>
                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        placeholder="Parolni tasdiqlang"
                        required
                        minlength="6">
                    <i style="left: auto;" class="fas fa-eye toggle-password" onclick="togglePassword('confirm_password')"></i>
                </div>

                <button type="submit" name="reset_password">
                    <i class="fas fa-check"></i> Parolni O'zgartirish
                </button>
            </form>
        <?php endif; ?>

        <?php if ($type === 'success' || ($type === 'error' && !$token_valid)): ?>
            <div style="text-align: center; margin-top: 25px;">
                <?php if ($type === 'success'): ?>
                    <a href="index.php" class="btn">
                        <i class="fas fa-sign-in-alt"></i> Tizimga kirish
                    </a>
                <?php else: ?>
                    <a href="forgot_password.php" class="btn">
                        <i class="fas fa-redo"></i> Qaytadan urinish
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <a href="index.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Login sahifasiga qaytish
        </a>
    </div>

    <script>
        // Parolni ko'rsatish/yashirish
        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const icon = input.nextElementSibling;

            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        // Parol kuchini tekshirish
        const passwordInput = document.getElementById('new_password');
        const strengthBar = document.getElementById('strengthBar');
        const strengthText = document.getElementById('strengthText');

        if (passwordInput) {
            passwordInput.addEventListener('input', function() {
                const password = this.value;
                let strength = 0;

                if (password.length >= 6) strength++;
                if (password.length >= 10) strength++;
                if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength++;
                if (/\d/.test(password)) strength++;
                if (/[^a-zA-Z\d]/.test(password)) strength++;

                strengthBar.className = 'password-strength-bar';

                if (strength === 0 || strength === 1) {
                    strengthBar.classList.add('strength-weak');
                    strengthText.textContent = 'Zaif parol';
                    strengthText.style.color = '#dc3545';
                } else if (strength === 2 || strength === 3) {
                    strengthBar.classList.add('strength-medium');
                    strengthText.textContent = 'O\'rtacha parol';
                    strengthText.style.color = '#ffc107';
                } else {
                    strengthBar.classList.add('strength-strong');
                    strengthText.textContent = 'Kuchli parol';
                    strengthText.style.color = '#28a745';
                }
            });
        }

        // Form validatsiyasi
        const form = document.getElementById('resetForm');
        if (form) {
            form.addEventListener('submit', function(e) {
                const newPass = document.getElementById('new_password').value;
                const confirmPass = document.getElementById('confirm_password').value;

                if (newPass !== confirmPass) {
                    e.preventDefault();
                    alert('Parollar bir xil emas!');
                    return false;
                }

                if (newPass.length < 6) {
                    e.preventDefault();
                    alert('Parol kamida 6 ta belgidan iborat bo\'lishi kerak!');
                    return false;
                }
            });
        }
    </script>
</body>

</html>