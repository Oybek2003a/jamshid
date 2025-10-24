<?php

/**
 * ============================================
 * GITHUB LOGIN HANDLER
 * Fayl: auth/github/login.php
 * ============================================
 */

require_once '../../db_conn.php';
if (session_status() == PHP_SESSION_NONE){
    session_start();
}
$env = parse_ini_file(__DIR__ . '/../../.env');
// GitHub konfiguratsiya
$github_client_id = $env['GITHUB_CLIENT_ID'] ?? 'test';
$github_client_secret = $env['GITHUB_CLIENT_SECRET'] ?? 'test';
$redirect_uri = 'http://jamshidacademy.uz/auth/github/login.php';

// 1-BOSQICH: GitHub ga yo'naltirish
if (!isset($_GET['code'])) {
    $auth_url = 'https://github.com/login/oauth/authorize?' . http_build_query([
        'client_id' => $github_client_id,
        'redirect_uri' => $redirect_uri,
        'scope' => 'user:email',
        'state' => bin2hex(random_bytes(16))
    ]);

    header('Location: ' . $auth_url);
    exit;
}

// 2-BOSQICH: GitHub dan qaytganda
if (isset($_GET['code'])) {
    // Access token olish
    $token_url = 'https://github.com/login/oauth/access_token';

    $post_data = [
        'client_id' => $github_client_id,
        'client_secret' => $github_client_secret,
        'code' => $_GET['code'],
        'redirect_uri' => $redirect_uri
    ];

    $ch = curl_init($token_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post_data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json']);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($ch);
    curl_close($ch);

    $token_data = json_decode($response, true);

    if (isset($token_data['access_token'])) {
        $access_token = $token_data['access_token'];

        // 3-BOSQICH: User ma'lumotlarini olish
        $user_url = 'https://api.github.com/user';

        $ch = curl_init($user_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $access_token,
            'User-Agent: LMS-System'
        ]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $user_info = curl_exec($ch);
        curl_close($ch);

        $github_user = json_decode($user_info, true);

        // Email olish (alohida so'rov)
        $email_url = 'https://api.github.com/user/emails';

        $ch = curl_init($email_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $access_token,
            'User-Agent: LMS-System'
        ]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $email_info = curl_exec($ch);
        curl_close($ch);

        $emails = json_decode($email_info, true);

        // Primary emailni topish
        $email = null;
        if (is_array($emails)) {
            foreach ($emails as $email_data) {
                if (isset($email_data['primary']) && $email_data['primary'] && $email_data['verified']) {
                    $email = $email_data['email'];
                    break;
                }
            }
        }

        // Agar email topilmasa
        if (!$email && is_array($emails) && !empty($emails)) {
            $email = $emails[0]['email'];
        }

        if (!$email) {
            $email = $github_user['id'] . '@github.com';
        }

        // 4-BOSQICH: Database
        if (isset($github_user['id'])) {
            $github_id = $github_user['id'];
            $name = $github_user['name'] ?: $github_user['login'];
            $avatar = $github_user['avatar_url'];

            $stmt = $pdo->prepare("
SELECT * FROM users
WHERE email = ?
OR (oauth_provider = 'github' AND oauth_uid = ?)
");
            $stmt->execute([$email, $github_id]);
            $user = $stmt->fetch();

            if ($user) {
                // Login
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];

                $update = $pdo->prepare("UPDATE users SET last_login = NOW(), avatar = ? WHERE id = ?");
                $update->execute([$avatar, $user['id']]);

                if ($user['role'] === 'teacher') {
                    header('Location: ../../teacher/dashboard.php');
                } else {
                    header('Location: ../../student/dashboard.php');
                }
                exit();
            } else {
                // Ro'yxatdan o'tkazish
                $insert = $pdo->prepare("
INSERT INTO users (full_name, email, oauth_provider, oauth_uid, avatar, role, status, created_at)
VALUES (?, ?, 'github', ?, ?, 'student', 'active', NOW())
");
                $insert->execute([$name, $email, $github_id, $avatar]);

                $new_user_id = $pdo->lastInsertId();

                $_SESSION['user_id'] = $new_user_id;
                $_SESSION['full_name'] = $name;
                $_SESSION['email'] = $email;
                $_SESSION['role'] = 'student';

                header('Location: ../../student/dashboard.php');
                exit();
            }
        }
    } else {
        die('GitHub token olinmadi. <a href="../../index.php">Qaytadan urinish</a>');
    }
}
