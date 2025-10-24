<?php
session_start();
require_once '../db_conn.php';

header('Content-Type: application/json');

// CSRF token va login tekshirish
if (!isset($_SESSION['csrf_token']) || !isset($_POST['csrf_token']) || 
    $_SESSION['csrf_token'] !== $_POST['csrf_token']) {
    echo json_encode(['success' => false, 'message' => 'CSRF token xatosi!']);
    exit();
}

if (!is_teacher()) {
    echo json_encode(['success' => false, 'message' => 'Ruxsat yo\'q!']);
    exit();
}

$course_id = intval($_POST['course_id']);

if (empty($course_id)) {
    echo json_encode(['success' => false, 'message' => 'Kurs ID ko\'rsatilmagan!']);
    exit();
}

try {
    // Kurs o'qituvchiga tegishli ekanligini tekshirish
    $check_stmt = $pdo->prepare("SELECT id FROM courses WHERE id = ? AND teacher_id = ?");
    $check_stmt->execute([$course_id, $_SESSION['user_id']]);
    
    if ($check_stmt->rowCount() === 0) {
        echo json_encode(['success' => false, 'message' => 'Kurs topilmadi yoki sizga tegishli emas!']);
        exit();
    }
    
    // Video fayllarni o'chirish
    $videos_stmt = $pdo->prepare("
        SELECT tv.video_path 
        FROM topic_videos tv
        INNER JOIN course_topics ct ON tv.topic_id = ct.id
        WHERE ct.course_id = ?
    ");
    $videos_stmt->execute([$course_id]);
    $videos = $videos_stmt->fetchAll();
    
    foreach ($videos as $video) {
        $video_path = '../' . $video['video_path'];
        if (file_exists($video_path)) {
            unlink($video_path);
        }
    }
    
    // Kursni o'chirish (CASCADE bilan barcha bog'langan ma'lumotlar o'chiriladi)
    $delete_stmt = $pdo->prepare("DELETE FROM courses WHERE id = ?");
    $delete_stmt->execute([$course_id]);
    
    echo json_encode(['success' => true, 'message' => 'Kurs muvaffaqiyatli o\'chirildi!']);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Xatolik: ' . $e->getMessage()]);
}
?>