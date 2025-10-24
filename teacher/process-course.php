<?php
session_start();
require_once '../db_conn.php';

// CSRF token va login tekshirish
if (!isset($_SESSION['csrf_token']) || !isset($_POST['csrf_token']) || 
    $_SESSION['csrf_token'] !== $_POST['csrf_token']) {
    $_SESSION['error'] = 'CSRF token xatosi!';
    header('Location: course.php');
    exit();
}

require_teacher();

// Ma'lumotlarni qabul qilish
$course_name = clean_input($_POST['course_name'] ?? '');
$teacher_id = intval($_POST['teacher_id'] ?? 0);
$course_description = clean_input($_POST['course_description'] ?? '');
$topics = $_POST['topics'] ?? [];

// Validatsiya
if (empty($course_name)) {
    $_SESSION['error'] = "Kurs nomi bo'sh bo'lishi mumkin emas!";
    header('Location: course.php');
    exit();
}

if (empty($teacher_id)) {
    $_SESSION['error'] = "O'qituvchi tanlanishi shart!";
    header('Location: course.php');
    exit();
}

// Debug mode (faqat development uchun)
$debug_mode = true; // Production da false qiling

if ($debug_mode) {
    error_log("=== COURSE CREATION DEBUG ===");
    error_log("Course Name: " . $course_name);
    error_log("Teacher ID: " . $teacher_id);
    error_log("Topics Count: " . count($topics));
    error_log("POST Data: " . print_r($_POST, true));
    error_log("FILES Data: " . print_r($_FILES, true));
}

try {
    $pdo->beginTransaction();
    
    // 1. Kursni saqlash
    $course_stmt = $pdo->prepare("INSERT INTO courses (name, teacher_id, description, status, created_at) VALUES (?, ?, ?, 'active', NOW())");
    $course_stmt->execute([$course_name, $teacher_id, $course_description]);
    $course_id = $pdo->lastInsertId();
    
    if ($debug_mode) {
        error_log("Course created with ID: " . $course_id);
    }
    
    $video_success_count = 0;
    $video_error_count = 0;
    $assignment_count = 0;
    
    // 2. Mavzularni saqlash
    if (!empty($topics) && is_array($topics)) {
        foreach ($topics as $topic_order => $topic_data) {
            // Mavzu nomini tekshirish
            if (empty($topic_data['name'])) {
                if ($debug_mode) {
                    error_log("Skipping topic $topic_order - no name");
                }
                continue;
            }
            
            $topic_name = clean_input($topic_data['name']);
            $topic_description = clean_input($topic_data['description'] ?? '');
            
            // Mavzuni saqlash
            $topic_stmt = $pdo->prepare("INSERT INTO course_topics (course_id, name, description, order_num, created_at) VALUES (?, ?, ?, ?, NOW())");
            $topic_stmt->execute([$course_id, $topic_name, $topic_description, $topic_order]);
            $topic_id = $pdo->lastInsertId();
            
            if ($debug_mode) {
                error_log("Topic created - ID: $topic_id, Name: $topic_name, Order: $topic_order");
            }
            
            // 3. Videolarni saqlash
            if (isset($topic_data['videos']) && is_array($topic_data['videos'])) {
                if ($debug_mode) {
                    error_log("Processing videos for topic $topic_order");
                    error_log("Videos data: " . print_r($topic_data['videos'], true));
                }
                
                foreach ($topic_data['videos'] as $video_order => $video_data) {
                    // Video sarlavhasini tekshirish
                    if (empty($video_data['title'])) {
                        if ($debug_mode) {
                            error_log("Skipping video $video_order - no title");
                        }
                        continue;
                    }
                    
                    $video_title = clean_input($video_data['title']);
                    
                    // Video fayl input nomini yaratish
                    $file_input_name = "topics_{$topic_order}_videos_{$video_order}_file";
                    
                    if ($debug_mode) {
                        error_log("Looking for video file: $file_input_name");
                        error_log("Video title: $video_title");
                    }
                    
                    // Video faylni tekshirish
                    if (!isset($_FILES[$file_input_name])) {
                        if ($debug_mode) {
                            error_log("Video file not found in FILES array: $file_input_name");
                            error_log("Available FILES keys: " . implode(', ', array_keys($_FILES)));
                        }
                        $video_error_count++;
                        continue;
                    }
                    
                    $file_info = $_FILES[$file_input_name];
                    
                    if ($debug_mode) {
                        error_log("File info: " . print_r($file_info, true));
                    }
                    
                    // Upload xatosini tekshirish
                    if ($file_info['error'] !== UPLOAD_ERR_OK) {
                        $error_messages = [
                            UPLOAD_ERR_INI_SIZE => 'Fayl hajmi php.ini dagi upload_max_filesize dan katta',
                            UPLOAD_ERR_FORM_SIZE => 'Fayl hajmi HTML forma MAX_FILE_SIZE dan katta',
                            UPLOAD_ERR_PARTIAL => 'Fayl qisman yuklandi',
                            UPLOAD_ERR_NO_FILE => 'Fayl yuklanmadi',
                            UPLOAD_ERR_NO_TMP_DIR => 'Vaqtinchalik papka topilmadi',
                            UPLOAD_ERR_CANT_WRITE => 'Diskga yozib bo\'lmadi',
                            UPLOAD_ERR_EXTENSION => 'PHP extension fayl yuklashni to\'xtatdi'
                        ];
                        
                        $error_msg = $error_messages[$file_info['error']] ?? 'Noma\'lum xatolik';
                        
                        if ($debug_mode) {
                            error_log("Upload error for $file_input_name: $error_msg (Code: {$file_info['error']})");
                        }
                        
                        $video_error_count++;
                        continue;
                    }
                    
                    // Fayl mavjudligini tekshirish
                    if (empty($file_info['name']) || $file_info['size'] == 0) {
                        if ($debug_mode) {
                            error_log("Empty or zero-size file: $file_input_name");
                        }
                        $video_error_count++;
                        continue;
                    }
                    
                    // Ruxsat etilgan video formatlari
                    $allowed_extensions = ['mp4', 'avi', 'mov', 'wmv', 'flv', 'webm', 'mkv', 'm4v'];
                    
                    // Video yuklash
                    $upload_result = upload_file($file_info, UPLOAD_VIDEO_PATH, $allowed_extensions, MAX_VIDEO_SIZE);
                    
                    if ($upload_result['success']) {
                        $video_path = UPLOAD_VIDEO_PATH . $upload_result['filename'];
                        
                        // Video ma'lumotlarini bazaga saqlash
                        $video_stmt = $pdo->prepare("INSERT INTO topic_videos (topic_id, title, video_path, order_num, created_at) VALUES (?, ?, ?, ?, NOW())");
                        $video_stmt->execute([$topic_id, $video_title, $video_path, $video_order]);
                        
                        $video_success_count++;
                        
                        if ($debug_mode) {
                            error_log("Video saved successfully - ID: " . $pdo->lastInsertId() . ", Path: $video_path");
                        }
                    } else {
                        $video_error_count++;
                        
                        if ($debug_mode) {
                            error_log("Video upload failed: " . $upload_result['error']);
                        }
                        
                        // Xatolikni sessiyaga saqlash
                        if (!isset($_SESSION['video_errors'])) {
                            $_SESSION['video_errors'] = [];
                        }
                        $_SESSION['video_errors'][] = "'{$video_title}': " . $upload_result['error'];
                    }
                }
            } else {
                if ($debug_mode) {
                    error_log("No videos data for topic $topic_order");
                }
            }
            
            // 4. Topshiriqlarni saqlash
            if (isset($topic_data['assignments']) && is_array($topic_data['assignments'])) {
                if ($debug_mode) {
                    error_log("Processing assignments for topic $topic_order");
                }
                
                foreach ($topic_data['assignments'] as $assignment_order => $assignment_data) {
                    // Topshiriq nomini tekshirish
                    if (empty($assignment_data['name'])) {
                        if ($debug_mode) {
                            error_log("Skipping assignment $assignment_order - no name");
                        }
                        continue;
                    }
                    
                    $assignment_name = clean_input($assignment_data['name']);
                    $assignment_type = $assignment_data['type'] ?? 'test';
                    $assignment_description = clean_input($assignment_data['description'] ?? '');
                    $assignment_time = intval($assignment_data['time'] ?? 60);
                    $assignment_score = intval($assignment_data['score'] ?? 100);
                    $assignment_pass_score = intval($assignment_data['pass_score'] ?? 70);
                    
                    // Validatsiya
                    if (!in_array($assignment_type, ['test', 'masala', 'yozma'])) {
                        if ($debug_mode) {
                            error_log("Invalid assignment type: $assignment_type");
                        }
                        continue;
                    }
                    
                    // Topshiriqni saqlash
                    $assignment_stmt = $pdo->prepare("
                        INSERT INTO topic_assignments 
                        (topic_id, name, type, description, time_limit, max_score, pass_score, order_num, created_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
                    ");
                    $assignment_stmt->execute([
                        $topic_id, 
                        $assignment_name, 
                        $assignment_type, 
                        $assignment_description, 
                        $assignment_time, 
                        $assignment_score, 
                        $assignment_pass_score, 
                        $assignment_order
                    ]);
                    
                    $assignment_count++;
                    
                    if ($debug_mode) {
                        error_log("Assignment saved - ID: " . $pdo->lastInsertId() . ", Name: $assignment_name, Type: $assignment_type");
                    }
                }
            } else {
                if ($debug_mode) {
                    error_log("No assignments data for topic $topic_order");
                }
            }
        }
    }
    
    // Transaction ni yakunlash
    $pdo->commit();
    
    if ($debug_mode) {
        error_log("=== COURSE CREATION COMPLETED ===");
        error_log("Course ID: $course_id");
        error_log("Videos uploaded: $video_success_count");
        error_log("Video errors: $video_error_count");
        error_log("Assignments created: $assignment_count");
    }
    
    // Muvaffaqiyatli xabar
    $success_message = "Kurs muvaffaqiyatli qo'shildi!";
    
    if ($video_success_count > 0) {
        $success_message .= " ($video_success_count ta video yuklandi)";
    }
    
    $_SESSION['success'] = $success_message;
    
    // Video xatoliklari haqida ogohlantirish
    if ($video_error_count > 0) {
        $_SESSION['warning'] = "$video_error_count ta video yuklashda xatolik yuz berdi.";
        
        // Batafsil xatoliklar
        if (isset($_SESSION['video_errors']) && !empty($_SESSION['video_errors'])) {
            $_SESSION['warning'] .= " Xatoliklar: " . implode("; ", $_SESSION['video_errors']);
            unset($_SESSION['video_errors']);
        }
    }
    
    header('Location: course.php');
    exit();
    
} catch (PDOException $e) {
    $pdo->rollBack();
    
    if ($debug_mode) {
        error_log("=== DATABASE ERROR ===");
        error_log("Error: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
    }
    
    $_SESSION['error'] = "Ma'lumotlar bazasi xatosi: " . $e->getMessage();
    header('Location: course.php');
    exit();
    
} catch (Exception $e) {
    $pdo->rollBack();
    
    if ($debug_mode) {
        error_log("=== GENERAL ERROR ===");
        error_log("Error: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
    }
    
    $_SESSION['error'] = "Xatolik yuz berdi: " . $e->getMessage();
    header('Location: course.php');
    exit();
}
?>