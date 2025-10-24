<?php
if (session_status() == PHP_SESSION_NONE){
    session_start();
}
// Ma'lumotlar bazasi sozlamalari

$env = parse_ini_file(__DIR__ . '/.env');
define('DB_HOST', $env['MYSQL_HOST'] ?? 'localhost');
define('DB_USER', $env['MYSQL_USER'] ?? 'root');
define('DB_PASS', $env['MYSQL_PASSWORD'] ?? '');
define('DB_NAME', $env['MYSQL_DB'] ?? '');

// Fayl yuklash yo'llari
define('UPLOAD_VIDEO_PATH', 'uploads/videos/');
define('UPLOAD_FILE_PATH', 'uploads/files/');
define('UPLOAD_SUBMISSION_PATH', 'uploads/submissions/');
define('MAX_VIDEO_SIZE', 500 * 1024 * 1024); // 500MB
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB

// Vaqt zonasi
date_default_timezone_set('Asia/Tashkent');

// Ma'lumotlar bazasiga ulanish
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    die("Ma'lumotlar bazasiga ulanishda xatolik: " . $e->getMessage());
}

// Xavfsizlik funksiyalari
function clean_input($data)
{
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function is_logged_in()
{
    return isset($_SESSION['user_id']);
}

function is_teacher()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'teacher';
}

function is_student()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'student';
}

function require_login()
{
    if (!is_logged_in()) {
        header('Location: ../index.php');
        exit();
    }
}

function require_teacher()
{
    require_login();
    if (!is_teacher()) {
        header('Location: ../index.php');
        exit();
    }
}

function require_student()
{
    require_login();
    if (!is_student()) {
        header('Location: ../index.php');
        exit();
    }
}

// Fayl yuklash funksiyasi
function upload_file($file, $upload_path, $allowed_types = [], $max_size = MAX_FILE_SIZE)
{
    // Check if path is absolute or relative
    $full_path = strpos($upload_path, '/') === 0 ? $upload_path : __DIR__ . '/' . $upload_path;
    
    try {
        // Create directory recursively if it doesn't exist
        if (!file_exists($full_path)) {
            if (!mkdir($full_path, 0775, true)) {
                return [
                    'success' => false, 
                    'error' => 'Papka yaratishda xatolik: ' . $full_path
                ];
            }
        }

        // Check if directory is writable
        if (!is_writable($full_path)) {
            return [
                'success' => false,
                'error' => 'Papkaga yozish huquqi yo\'q: ' . $full_path
            ];
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $error_messages = [
                UPLOAD_ERR_INI_SIZE => 'Fayl hajmi php.ini dagi limitdan oshib ketdi',
                UPLOAD_ERR_FORM_SIZE => 'Fayl hajmi forma limitidan oshib ketdi',
                UPLOAD_ERR_PARTIAL => 'Fayl to\'liq yuklanmadi',
                UPLOAD_ERR_NO_FILE => 'Fayl yuklanmadi',
                UPLOAD_ERR_NO_TMP_DIR => 'Vaqtinchalik papka topilmadi',
                UPLOAD_ERR_CANT_WRITE => 'Diskka yozib bo\'lmadi',
                UPLOAD_ERR_EXTENSION => 'PHP kengaytma tomonidan to\'xtatildi'
            ];
            return [
                'success' => false,
                'error' => $error_messages[$file['error']] ?? 'Noma\'lum xatolik'
            ];
        }

        if ($file['size'] > $max_size) {
            $max_mb = $max_size / (1024 * 1024);
            return [
                'success' => false,
                'error' => "Fayl hajmi {$max_mb}MB dan oshmasligi kerak"
            ];
        }

        $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (!empty($allowed_types) && !in_array($file_extension, $allowed_types)) {
            return [
                'success' => false,
                'error' => 'Fayl turi ruxsat etilmagan'
            ];
        }

        // Generate unique filename
        $new_filename = uniqid() . '_' . time() . '.' . $file_extension;
        $destination = rtrim($full_path, '/') . '/' . $new_filename;

        if (move_uploaded_file($file['tmp_name'], $destination)) {
            return [
                'success' => true,
                'filename' => $new_filename,
                'path' => str_replace(__DIR__ . '/', '', $destination)
            ];
        }

        return [
            'success' => false,
            'error' => 'Faylni saqlashda xatolik yuz berdi'
        ];

    } catch (Exception $e) {
        return [
            'success' => false,
            'error' => 'Xatolik: ' . $e->getMessage()
        ];
    }
}

// Vaqtni formatlash
function format_date($date)
{
    return date('d.m.Y H:i', strtotime($date));
}

// Deadline tekshirish
function is_deadline_passed($deadline)
{
    return strtotime($deadline) < time();
}

// Foiz hisoblash
function calculate_percentage($score, $max_score)
{
    if ($max_score == 0) return 0;
    return round(($score / $max_score) * 100, 2);
}

// Logout funksiyasi
function logout()
{
    session_destroy();
    header('Location: ../index.php');
    exit();
}
