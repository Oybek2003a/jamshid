<?php
// Session boshlash
session_start();

// Barcha session o'zgaruvchilarini o'chirish
$_SESSION = array();

// Session cookie ni o'chirish
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Sessionni butunlay yo'q qilish
session_destroy();

// Login sahifasiga yo'naltirish (bir papka yuqoriga)
header("Location: ../index.php");
exit();
