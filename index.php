<?php
require_once 'db_conn.php';

// Agar foydalanuvchi allaqachon login qilgan bo'lsa, dashboardga yo'naltirish
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: admin/dashboard.php');
    } elseif ($_SESSION['role'] === 'teacher') {
        header('Location: teacher/dashboard.php');
    } else {
        header('Location: student/dashboard.php');
    }
    exit();
}

$error = '';
$success = '';

function validate($data)
{
    return htmlspecialchars(stripslashes(trim($data)));
}

// Login jarayoni
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = validate($_POST['login_email']);
    $password = $_POST['login_password'];

    if (empty($email) || empty($password)) {
        $error = 'Email va parol kiritilishi shart!';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            $password_correct = false;

            // Hash qilingan parolni tekshirish
            if (strlen($user['password']) >= 60 && password_verify($password, $user['password'])) {
                $password_correct = true;
            }
            // Oddiy matn parolni tekshirish (eski ma'lumotlar uchun)
            elseif ($password === $user['password']) {
                $password_correct = true;
                // Parolni avtomatik hash qilish
                $new_hash = password_hash($password, PASSWORD_DEFAULT);
                $hash_update = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $hash_update->execute([$new_hash, $user['id']]);
            }

            if ($password_correct) {
                // =======================================
                // YANGI QISM: EMAIL TASDIQLANGANLIGINI TEKSHIRISH
                // =======================================
                if ($user['email_verified'] == 0 && $user['oauth_provider'] === null) {
                    $error = '⚠️ <strong>Email manzilingiz tasdiqlanmagan!</strong><br><br>'
                        . 'Iltimos, <strong>' . htmlspecialchars($email) . '</strong> ni tekshiring '
                        . 'va tasdiqlash havolasini bosing.<br><br>'
                        . '<small>Email kelmadimi? '
                        . '<a href="resend_verification.php?email=' . urlencode($email) . '" style="color: #667eea;">Qayta yuborish</a>'
                        . '</small>';
                }
                // Status tekshirish
                elseif ($user['status'] !== 'active') {
                    $error = '🚫 Hisobingiz faol emas. Administrator bilan bog\'laning.';
                } else {
                    // =======================================
                    // MUVAFFAQIYATLI LOGIN
                    // =======================================
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['role'] = $user['role'];

                    // Oxirgi kirishni yangilash
                    $update_stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                    $update_stmt->execute([$user['id']]);

                    // Rol bo'yicha yo'naltirish
                    if ($user['role'] === 'teacher') {
                        header('Location: teacher/dashboard.php');
                    } elseif ($user['role'] === 'admin') {
                        header('Location: admin/dashboard.php');
                    } else {
                        header('Location: student/dashboard.php');
                    }
                    exit();
                }
            } else {
                $error = 'Email yoki parol noto\'g\'ri!';
            }
        } else {
            $error = 'Email yoki parol noto\'g\'ri!';
        }
    }
}


// Registratsiya jarayoni
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $full_name = validate($_POST['register_name']);
    $email = validate($_POST['register_email']);
    $password = $_POST['register_password'];
    $role = validate($_POST['role']);

    if (empty($full_name) || empty($email) || empty($password) || empty($role)) {
        $error = 'Barcha maydonlarni to\'ldiring!';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email formati noto\'g\'ri!';
    } elseif (strlen($password) < 6) {
        $error = 'Parol kamida 6 ta belgidan iborat bo\'lishi kerak!';
    } else {
        // Email mavjudligini tekshirish
        $check_stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $check_stmt->execute([$email]);

        if ($check_stmt->fetch()) {
            $error = 'Bu email allaqachon ro\'yxatdan o\'tgan!';
        } else {
            // =======================================
            // YANGI QISM: Verification token yaratish
            // =======================================
            $verification_token = bin2hex(random_bytes(32)); // 64 belgili unique token
            $token_expires = date('Y-m-d H:i:s', strtotime('+24 hours')); // 24 soatdan keyin tugaydi

            // Parolni hash qilish
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // =======================================
            // YANGILANGAN INSERT SO'ROV
            // =======================================
            $insert_stmt = $pdo->prepare("
                INSERT INTO users 
                (full_name, email, password, role, email_verified, verification_token, token_expires, status, created_at) 
                VALUES (?, ?, ?, ?, 0, ?, ?, 'pending', NOW())
            ");

            if ($insert_stmt->execute([$full_name, $email, $hashed_password, $role, $verification_token, $token_expires])) {

                // =======================================
                // EMAIL YUBORISH
                // =======================================
                require_once 'includes/functions.php';

                if (sendVerificationEmail($email, $full_name, $verification_token)) {
                    $success = '🎉 Muvaffaqiyatli ro\'yxatdan o\'tdingiz!<br><br>'
                        . '📧 Email manzilingizga tasdiqlash havolasi yuborildi.<br><br>'
                        . 'Iltimos, <strong>' . htmlspecialchars($email) . '</strong> ni tekshiring.<br><br>'
                        . '<small style="color: #999;">Spam papkani ham tekshiring!</small>';
                } else {
                    $error = '⚠️ Ro\'yxatdan o\'tdingiz, lekin email yuborishda xatolik yuz berdi.<br><br>'
                        . 'Iltimos, administratorga murojaat qiling yoki qaytadan ro\'yxatdan o\'ting.';
                }
            } else {
                $error = 'Ro\'yxatdan o\'tishda xatolik yuz berdi!';
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="uz">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kirish - LMS Tizimi</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #fff 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            flex-direction: column;
            font-family: 'Poppins', sans-serif;
            min-height: 100vh;
            padding: 20px;
        }

        .logo-container {
            text-align: center;
            animation: fadeInDown 0.8s ease;
        }

        .logo-container h1 {
            color: white;
            font-size: 2.5rem;
            font-weight: 700;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.2);
            margin-bottom: 10px;
        }

        .logo-container p {
            color: rgba(255, 255, 255, 0.9);
            font-size: 1rem;
            font-weight: 300;
        }

        h2 {
            font-weight: 700;
            margin-bottom: 10px;
            color: #333;
            font-size: 1.8rem;
        }

        p {
            font-size: 14px;
            font-weight: 400;
            line-height: 20px;
            letter-spacing: 0.3px;
            margin: 15px 0 25px;
            color: #666;
        }

        a {
            color: #667eea;
            font-size: 13px;
            text-decoration: none;
            margin: 12px 0;
            transition: color 0.3s;
        }

        a:hover {
            color: #764ba2;
            text-decoration: underline;
        }

        button {
            border-radius: 25px;
            border: none;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #FFFFFF;
            font-size: 13px;
            font-weight: 600;
            padding: 14px 50px;
            letter-spacing: 1px;
            text-transform: uppercase;
            transition: all 0.3s ease;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }

        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.6);
        }

        button:active {
            transform: translateY(0);
        }

        button.ghost {
            background: transparent;
            border: 2px solid #FFFFFF;
            box-shadow: none;
        }

        button.ghost:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        form {
            background-color: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            padding: 0 50px;
            height: 100%;
            text-align: center;
        }

        .input-group {
            position: relative;
            width: 100%;
            margin: 10px 0;
        }

        .input-group i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #999;
            font-size: 14px;
        }

        input,
        select {
            background-color: #f6f6f6;
            border: 2px solid transparent;
            padding: 14px 15px 14px 45px;
            margin: 0;
            width: 100%;
            border-radius: 12px;
            font-size: 14px;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s;
        }

        input:focus,
        select:focus {
            outline: none;
            border-color: #667eea;
            background-color: #fff;
        }

        select {
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23999' d='M6 9L1 4h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 15px center;
        }

        .container {
            background-color: #fff;
            border-radius: 25px;
            box-shadow: 0 14px 80px rgba(34, 35, 58, 0.2);
            position: relative;
            overflow: hidden;
            width: 900px;
            max-width: 100%;
            min-height: 700px;
            animation: fadeInUp 0.8s ease;
        }

        .form-container {
            position: absolute;
            top: 0;
            height: 100%;
            transition: all 0.6s ease-in-out;
        }

        .sign-in-container {
            left: 0;
            width: 50%;
            z-index: 2;
        }

        .container.right-panel-active .sign-in-container {
            transform: translateX(100%);
        }

        .sign-up-container {
            left: 0;
            width: 50%;
            opacity: 0;
            z-index: 1;
        }

        .container.right-panel-active .sign-up-container {
            transform: translateX(100%);
            opacity: 1;
            z-index: 5;
            animation: show 0.6s;
        }

        @keyframes show {

            0%,
            49.99% {
                opacity: 0;
                z-index: 1;
            }

            50%,
            100% {
                opacity: 1;
                z-index: 5;
            }
        }

        .overlay-container {
            position: absolute;
            top: 0;
            left: 50%;
            width: 50%;
            height: 100%;
            overflow: hidden;
            transition: transform 0.6s ease-in-out;
            z-index: 100;
        }

        .container.right-panel-active .overlay-container {
            transform: translateX(-100%);
        }

        .overlay {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            background-repeat: no-repeat;
            background-size: cover;
            background-position: 0 0;
            color: #FFFFFF;
            position: relative;
            left: -100%;
            height: 100%;
            width: 200%;
            transform: translateX(0);
            transition: transform 0.6s ease-in-out;
        }

        .container.right-panel-active .overlay {
            transform: translateX(50%);
        }

        .overlay-panel {
            position: absolute;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            padding: 0 40px;
            text-align: center;
            top: 0;
            height: 100%;
            width: 50%;
            transform: translateX(0);
            transition: transform 0.6s ease-in-out;
        }

        .overlay-panel h1 {
            color: white;
            font-size: 2rem;
            margin-bottom: 15px;
        }

        .overlay-panel p {
            color: rgba(255, 255, 255, 0.9);
            font-size: 15px;
            margin-bottom: 25px;
        }

        .overlay-left {
            transform: translateX(-20%);
        }

        .container.right-panel-active .overlay-left {
            transform: translateX(0);
        }

        .overlay-right {
            right: 0;
            transform: translateX(0);
        }

        .container.right-panel-active .overlay-right {
            transform: translateX(20%);
        }

        .alert {
            padding: 12px 20px;
            margin: 15px 0;
            border-radius: 12px;
            font-size: 13px;
            width: 100%;
            animation: slideIn 0.3s ease;
        }

        .alert-error {
            background-color: #fee;
            color: #c33;
            border-left: 4px solid #c33;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }

        .social-container {
            margin: 20px 0;
        }

        .social-container a {
            border: 2px solid #ddd;
            border-radius: 50%;
            display: inline-flex;
            justify-content: center;
            align-items: center;
            margin: 0 8px;
            height: 45px;
            width: 45px;
            transition: all 0.3s ease;
            color: #666;
        }

        .social-container a:hover {
            border-color: #667eea;
            color: #667eea;
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }

        .social-container a i {
            font-size: 18px;
        }

        .divider {
            display: flex;
            align-items: center;
            text-align: center;
            margin: 20px 0;
            width: 100%;
            color: #999;
            font-size: 13px;
        }

        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid #ddd;
        }

        .divider span {
            padding: 0 15px;
        }

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }

            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @media (max-width: 768px) {
            body {
                padding: 10px;
            }

            .container {
                width: 100%;
                min-height: auto;
                border-radius: 20px;
            }

            .form-container {
                width: 100% !important;
                position: relative !important;
                transform: none !important;
            }

            .overlay-container {
                display: none;
            }

            .sign-in-container,
            .sign-up-container {
                width: 100% !important;
                position: relative !important;
                opacity: 1 !important;
            }

            .sign-up-container {
                display: none;
            }

            .sign-up-container.active {
                display: block;
            }

            .sign-in-container.hide {
                display: none;
            }

            .sign-in-container form,
            .sign-up-container form {
                padding: 30px 25px;
                max-height: calc(100vh - 200px);
                overflow-y: auto;
            }

            .logo-container h1 {
                font-size: 1.8rem;
            }

            .logo-container p {
                font-size: 0.9rem;
            }

            h2 {
                font-size: 1.5rem;
            }

            p {
                font-size: 13px;
            }

            input,
            select {
                padding: 12px 12px 12px 40px;
                font-size: 13px;
            }

            button {
                padding: 12px 40px;
                font-size: 12px;
            }

            .social-container a {
                height: 40px;
                width: 40px;
                margin: 0 5px;
            }

            .role-options {
                flex-direction: row;
                gap: 10px;
            }

            .role-option {
                padding: 12px 8px;
            }

            .role-content i {
                font-size: 20px;
                margin-bottom: 5px;
            }

            .role-content span {
                font-size: 12px;
            }

            .mobile-toggle {
                display: block;
                margin-top: 20px;
                text-align: center;
                color: #667eea;
                font-size: 13px;
            }

            .mobile-toggle a {
                color: #667eea;
                font-weight: 600;
                text-decoration: underline;
            }
        }

        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #999;
            font-size: 14px;
            transition: color 0.3s;
            z-index: 10;
        }

        .password-toggle:hover {
            color: #667eea;
        }

        .mobile-toggle {
            display: none;
            margin-top: 15px;
            text-align: center;
            color: #666;
            font-size: 13px;
        }

        .mobile-toggle a {
            color: #667eea;
            font-weight: 600;
            margin-left: 5px;
        }

        .role-options {
            display: flex;
            gap: 15px;
            width: 100%;
            margin: 10px 0 20px 0;
        }

        .role-option {
            flex: 1;
            padding: 15px 10px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
        }

        .role-option:hover {
            border-color: #667eea;
            background: #f8f9ff;
        }

        .role-option input[type="radio"] {
            display: none;
        }

        .role-option input[type="radio"]:checked+.role-content {
            color: #667eea;
        }

        .role-option input[type="radio"]:checked~.role-option {
            border-color: #667eea;
            background: #f8f9ff;
        }

        .role-content i {
            font-size: 24px;
            display: block;
            margin-bottom: 8px;
        }

        .role-content span {
            font-size: 13px;
            font-weight: 500;
        }

        /* Formani scroll qilish uchun */
        .sign-up-container form {
            max-height: 100%;
            padding: 30px 50px;
        }

        .sign-in-container form {
            padding: 40px 50px;
        }
    </style>
</head>

<body>
    <div class="logo-container">
        <h1><i class="fas fa-graduation-cap"></i> JamshidAcademy</h1>
        <p>Online Ta'lim Tizimi</p>
        <?php if ($error && isset($_POST['register'])): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>
        <?php if ($error && isset($_POST['login'])): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="container" id="container">

        <!-- Ro'yxatdan o'tish formasi -->
        <div class="form-container sign-up-container">
            <form method="POST" action="">
                <h2>Ro'yxatdan o'tish</h2>
                <p>O'qishni boshlash uchun ro'yxatdan o'ting</p>



                <div class="social-container">
                    <a href="#" title="Facebook orqali kirish"><i class="fab fa-facebook-f"></i></a>
                    <a href="auth/google/login.php" title="Google orqali kirish"><i class="fab fa-google"></i></a>
                    <a href="auth/github/login.php" title="GitHub orqali kirish"><i class="fab fa-github"></i></a>
                </div>

                <div class="divider"><span>yoki email bilan</span></div>

                <div class="input-group">
                    <i class="fas fa-user"></i>
                    <input type="text" name="register_name" placeholder="To'liq ismingiz" required />
                </div>

                <div class="input-group">
                    <i class="fas fa-envelope"></i>
                    <input type="email" name="register_email" placeholder="Email manzilingiz" required />
                </div>

                <div class="input-group">
                    <i class="fas fa-lock"></i>
                    <input type="password" id="register_password" name="register_password" placeholder="Parol (kamida 6 belgi)" required />
                    <i style="left: auto;" class="fas fa-eye password-toggle" onclick="togglePassword('register_password', this)"></i>
                </div>

                <div class="role-options">
                    <label class="role-option">
                        <input type="radio" name="role" value="student" required>
                        <div class="role-content">
                            <i class="fas fa-user-graduate"></i>
                            <span>Talaba</span>
                        </div>
                    </label>
                    <label class="role-option">
                        <input type="radio" name="role" value="teacher" required>
                        <div class="role-content">
                            <i class="fas fa-chalkboard-teacher"></i>
                            <span>O'qituvchi</span>
                        </div>
                    </label>
                </div>

                <button type="submit" name="register">Ro'yxatdan o'tish</button>

                <div class="mobile-toggle">
                    Hisobingiz bormi? <a href="#" onclick="showSignIn(event)">Kirish</a>
                </div>
            </form>
        </div>

        <!-- Kirish formasi -->
        <div class="form-container sign-in-container">
            <form method="POST" action="">
                <h2>Xush kelibsiz!</h2>
                <p>Hisobingizga kirish uchun ma'lumotlaringizni kiriting</p>



                <div class="social-container">
                    <a href="#" title="Facebook orqali kirish"><i class="fab fa-facebook-f"></i></a>
                    <a href="auth/google/login.php" title="Google orqali kirish"><i class="fab fa-google"></i></a>
                    <a href="auth/github/login.php" title="GitHub orqali kirish"><i class="fab fa-github"></i></a>
                </div>

                <div class="divider"><span>yoki email bilan</span></div>

                <div class="input-group">
                    <i class="fas fa-envelope"></i>
                    <input type="email" name="login_email" placeholder="Email manzilingiz" required />
                </div>

                <div class="input-group">
                    <i class="fas fa-lock"></i>
                    <input type="password" id="login_password" name="login_password" placeholder="Parolingiz" required />
                    <i style="left: auto;" class="fas fa-eye password-toggle" onclick="togglePassword('login_password', this)"></i>
                </div>

                <a href="forgot_password.php"><i class="fas fa-question-circle"></i> Parolni unutdingizmi?</a>
                <button type="submit" name="login">Kirish</button>

                <div class="mobile-toggle">
                    Hisobingiz yo'qmi? <a href="#" onclick="showSignUp(event)">Ro'yxatdan o'tish</a>
                </div>
            </form>
        </div>

        <!-- Overlay paneli -->
        <div class="overlay-container">
            <div class="overlay">
                <div class="overlay-panel overlay-left">
                    <h1>Qaytib kelganingizdan xursandmiz!</h1>
                    <p>Hisobingiz mavjudmi? Tizimga kiring va o'qishni davom ettiring</p>
                    <button class="ghost" id="signIn">Kirish</button>
                </div>
                <div class="overlay-panel overlay-right">
                    <h1>Assalomu alaykum!</h1>
                    <p>Bizning platformamizga qo'shiling va bilim olishni boshlang</p>
                    <button class="ghost" id="signUp">Ro'yxatdan o'tish</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        const signUpButton = document.getElementById('signUp');
        const signInButton = document.getElementById('signIn');
        const container = document.getElementById('container');

        signUpButton.addEventListener('click', () => {
            container.classList.add("right-panel-active");
        });

        signInButton.addEventListener('click', () => {
            container.classList.remove("right-panel-active");
        });

        // Mobile uchun form almashtirish
        function showSignUp(e) {
            e.preventDefault();
            if (window.innerWidth <= 768) {
                document.querySelector('.sign-in-container').classList.add('hide');
                document.querySelector('.sign-up-container').classList.add('active');
            } else {
                container.classList.add("right-panel-active");
            }
        }

        function showSignIn(e) {
            e.preventDefault();
            if (window.innerWidth <= 768) {
                document.querySelector('.sign-up-container').classList.remove('active');
                document.querySelector('.sign-in-container').classList.remove('hide');
            } else {
                container.classList.remove("right-panel-active");
            }
        }

        // Parolni ko'rsatish/yashirish
        function togglePassword(inputId, icon) {
            const input = document.getElementById(inputId);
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

        // Rol tanlashda border o'zgartirish
        document.querySelectorAll('.role-option').forEach(option => {
            option.addEventListener('click', function() {
                document.querySelectorAll('.role-option').forEach(opt => {
                    opt.style.borderColor = '#e0e0e0';
                    opt.style.background = 'transparent';
                });
                this.style.borderColor = '#667eea';
                this.style.background = '#f8f9ff';
                this.querySelector('input[type="radio"]').checked = true;
            });
        });

        // Muvaffaqiyatli ro'yxatdan o'tganda login formasi ko'rsatilsin
        <?php if ($success): ?>
            setTimeout(() => {
                if (window.innerWidth <= 768) {
                    showSignIn(new Event('click'));
                } else {
                    container.classList.remove("right-panel-active");
                }
            }, 2500);
        <?php endif; ?>

        // Mobile toggle hidden qilish desktop da
        function updateMobileToggle() {
            const toggles = document.querySelectorAll('.mobile-toggle');
            if (window.innerWidth > 768) {
                toggles.forEach(toggle => toggle.style.display = 'none');
            } else {
                toggles.forEach(toggle => toggle.style.display = 'block');
            }
        }

        updateMobileToggle();
        window.addEventListener('resize', updateMobileToggle);
    </script>
</body>

</html>