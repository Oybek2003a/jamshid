<?php

/**
 * GOOGLE LOGIN HANDLER
 * Fayl joylashuvi: auth/google/login.php
 * 
 * Bu fayl Google OAuth orqali login qilish uchun
 */

require_once '../../db_conn.php';
if (session_status() == PHP_SESSION_NONE){
    session_start();
}
$env = parse_ini_file(__DIR__ . '/../../.env');
// ============================================
// GOOGLE OAUTH KONFIGURATSIYA
// ============================================
$google_client_id = $env['GOOGLE_CLIENT_ID'] ?? 'test';
$google_client_secret = $env['GOOGLE_CLIENT_SECRET'] ?? 'test';
$redirect_uri = 'http://jamshidacademy.uz/auth/google/login.php';

// ============================================
// 1-BOSQICH: Google ga yo'naltirish
// ============================================
if (!isset($_GET['code'])) {
    // Authorization URL yaratish
    $auth_url = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
        'client_id' => $google_client_id,
        'redirect_uri' => $redirect_uri,
        'response_type' => 'code',
        'scope' => 'email profile',
        'access_type' => 'online',
        'state' => bin2hex(random_bytes(16))
    ]);

    // Google login sahifasiga yo'naltirish
    header('Location: ' . $auth_url);
    exit;
}

// ============================================
// 2-BOSQICH: Google dan qaytganda (Callback)
// ============================================
if (isset($_GET['code'])) {
    $token_url = 'https://oauth2.googleapis.com/token';

    // Access token olish uchun parametrlar
    $post_data = [
        'code' => $_GET['code'],
        'client_id' => $google_client_id,
        'client_secret' => $google_client_secret,
        'redirect_uri' => $redirect_uri,
        'grant_type' => 'authorization_code'
    ];

    // cURL orqali token so'rovi
    $ch = curl_init($token_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post_data));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE); 
    curl_close($ch);

    // Token javobini tekshirish
    $token_data = json_decode($response, true);

    if (isset($token_data['access_token'])) {
        $access_token = $token_data['access_token'];

        // ============================================
        // 3-BOSQICH: Foydalanuvchi ma'lumotlarini olish
        // ============================================
        $user_info_url = 'https://www.googleapis.com/oauth2/v2/userinfo?access_token=' . $access_token;

        $ch = curl_init($user_info_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $user_info = curl_exec($ch);
        curl_close($ch);

        $google_user = json_decode($user_info, true);

        // ============================================
        // 4-BOSQICH: Database bilan ishlash
        // ============================================
        if (isset($google_user['email'])) {
            $email = $google_user['email'];
            $name = $google_user['name'];
            $google_id = $google_user['id'];
            $avatar = $google_user['picture'] ?? null;

            // Database da foydalanuvchini qidirish
            $stmt = $pdo->prepare("
                SELECT * FROM users 
                WHERE email = ? 
                OR (oauth_provider = 'google' AND oauth_uid = ?)
            ");
            $stmt->execute([$email, $google_id]);
            $user = $stmt->fetch();

            if ($user) {
                // ============================================
                // MAVJUD FOYDALANUVCHI - LOGIN QILISH
                // ============================================
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];

                // Oxirgi kirish vaqtini va avatarni yangilash
                $update = $pdo->prepare("
                    UPDATE users 
                    SET last_login = NOW(), avatar = ? 
                    WHERE id = ?
                ");
                $update->execute([$avatar, $user['id']]);

                // Rol bo'yicha dashboard ga yo'naltirish
                if ($user['role'] === 'teacher') {
                    header('Location: ../../teacher/dashboard.php');
                } elseif ($user['role'] === 'admin') {
                    header('Location: ../../admin/dashboard.php');
                } else {
                    header('Location: ../../student/dashboard.php');
                }
                exit();
            } else {
                // ============================================
                // YANGI FOYDALANUVCHI - RO'YXATDAN O'TKAZISH
                // ============================================
                try {
                    $insert = $pdo->prepare("
                        INSERT INTO users 
                        (full_name, email, oauth_provider, oauth_uid, avatar, role, status, created_at) 
                        VALUES (?, ?, 'google', ?, ?, 'student', 'active', NOW())
                    ");
                    $insert->execute([$name, $email, $google_id, $avatar]);

                    $new_user_id = $pdo->lastInsertId();

                    // Session o'rnatish
                    $_SESSION['user_id'] = $new_user_id;
                    $_SESSION['full_name'] = $name;
                    $_SESSION['email'] = $email;
                    $_SESSION['role'] = 'student';

                    // Student dashboard ga yo'naltirish
                    header('Location: ../../student/dashboard.php');
                    exit();
                } catch (PDOException $e) {
                    die('Database xatosi: ' . $e->getMessage());
                }
            }
        } else {
            die('Google dan foydalanuvchi ma\'lumotlari olinmadi. Qaytadan urinib ko\'ring.');
        }
    } else {
        // Token xatosi
        die('Google token olinmadi. Xato: ' . ($token_data['error'] ?? 'Noma\'lum xato') . '<br><br>' .
            'Response: ' . $response . '<br><br>' .
            '<a href="../../index.php">Login sahifasiga qaytish</a>');
    }
}

// ============================================
// DEBUG REJIMI (Muammolarni topish uchun)
// ============================================
// Agar ishlamasa, quyidagi qatorlarni uncommenting qiling:

/*
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo '<pre>';
echo "Google Client ID: " . $google_client_id . "\n";
echo "Redirect URI: " . $redirect_uri . "\n";
echo "Code parameter: " . ($_GET['code'] ?? 'YO\'Q') . "\n";
echo '</pre>';
*/
