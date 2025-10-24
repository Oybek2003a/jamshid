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
$course_id = intval($_POST['course_id'] ?? 0);
$course_name = clean_input($_POST['course_name'] ?? '');
$teacher_id = intval($_POST['teacher_id'] ?? 0);
$course_description = clean_input($_POST['course_description'] ?? '');
$status = clean_input($_POST['status'] ?? 'active');
$start_date = clean_input($_POST['start_date'] ?? null);
$end_date = clean_input($_POST['end_date'] ?? null);
$topics = $_POST['topics'] ?? [];
$delete_topics = $_POST['delete_topics'] ?? [];
$delete_videos = $_POST['delete_videos'] ?? [];
$delete_assignments = $_POST['delete_assignments'] ?? [];

// Validatsiya
if (empty($course_id)) {
    $_SESSION['error'] = "Kurs ID ko'rsatilmagan!";
    header('Location: course.php');
    exit();
}

if (empty($course_name)) {
    $_SESSION['error'] = "Kurs nomi bo'sh bo'lishi mumkin emas!";
    header('Location: course-edit.php?id=' . $course_id);
    exit();
}

if (empty($teacher_id)) {
    $_SESSION['error'] = "O'qituvchi tanlanishi shart!";
    header('Location: course-edit.php?id=' . $course_id);
    exit();
}

// Debug mode (faqat development uchun)
$debug_mode = true; // Production da false qiling

if ($debug_mode) {
    error_log("=== COURSE UPDATE DEBUG ===");
    error_log("Course ID: " . $course_id);
    error_log("Course Name: " . $course_name);
    error_log("Teacher ID: " . $teacher_id);
    error_log("Topics Count: " . count($topics));
    error_log("POST Data: " . print_r($_POST, true));
}

try {
    // Kurs mavjudligini va ruxsatni tekshirish
    $check_stmt = $pdo->prepare("SELECT id FROM courses WHERE id = ? AND teacher_id = ?");
    $check_stmt->execute([$course_id, $_SESSION['user_id']]);

    if ($check_stmt->rowCount() === 0) {
        $_SESSION['error'] = 'Kurs topilmadi yoki sizga ruxsat yo\'q!';
        header('Location: course.php');
        exit();
    }

    $pdo->beginTransaction();

    // 1. Kurs rasmini yangilash
    $image_path = null;
    $remove_image = isset($_POST['remove_image']);

    if ($remove_image) {
        // Eski rasmni o'chirish
        $old_image_stmt = $pdo->prepare("SELECT image_path FROM courses WHERE id = ?");
        $old_image_stmt->execute([$course_id]);
        $old_image = $old_image_stmt->fetchColumn();

        if ($old_image && file_exists('../' . $old_image)) {
            unlink('../' . $old_image);
        }

        $image_path = null;
    } elseif (isset($_FILES['course_image']) && $_FILES['course_image']['error'] === UPLOAD_ERR_OK) {
        // Yangi rasmni yuklash
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $upload_result = upload_file($_FILES['course_image'], 'uploads/courses/', $allowed_extensions, 5 * 1024 * 1024);

        if ($upload_result['success']) {
            // Eski rasmni o'chirish
            $old_image_stmt = $pdo->prepare("SELECT image_path FROM courses WHERE id = ?");
            $old_image_stmt->execute([$course_id]);
            $old_image = $old_image_stmt->fetchColumn();

            if ($old_image && file_exists('../' . $old_image)) {
                unlink('../' . $old_image);
            }

            $image_path = 'uploads/courses/' . $upload_result['filename'];
        }
    }

    // 2. Kursni yangilash
    if ($image_path !== null || $remove_image) {
        $course_stmt = $pdo->prepare("
            UPDATE courses
            SET name = ?, teacher_id = ?, description = ?, status = ?, start_date = ?, end_date = ?, image_path = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $course_stmt->execute([$course_name, $teacher_id, $course_description, $status, $start_date, $end_date, $image_path, $course_id]);
    } else {
        $course_stmt = $pdo->prepare("
            UPDATE courses
            SET name = ?, teacher_id = ?, description = ?, status = ?, start_date = ?, end_date = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $course_stmt->execute([$course_name, $teacher_id, $course_description, $status, $start_date, $end_date, $course_id]);
    }

    if ($debug_mode) {
        error_log("Course updated with ID: " . $course_id);
    }

    // 3. O'chiriladigan mavzularni o'chirish
    if (!empty($delete_topics)) {
        foreach ($delete_topics as $topic_id) {
            $topic_id = intval($topic_id);

            // Mavzu videolarini o'chirish
            $videos_stmt = $pdo->prepare("SELECT video_path FROM topic_videos WHERE topic_id = ?");
            $videos_stmt->execute([$topic_id]);
            $videos = $videos_stmt->fetchAll();

            foreach ($videos as $video) {
                if (file_exists('../' . $video['video_path'])) {
                    unlink('../' . $video['video_path']);
                }
            }

            // Mavzuni o'chirish (CASCADE bilan barcha bog'langan ma'lumotlar o'chiriladi)
            $delete_topic_stmt = $pdo->prepare("DELETE FROM course_topics WHERE id = ?");
            $delete_topic_stmt->execute([$topic_id]);

            if ($debug_mode) {
                error_log("Topic deleted: $topic_id");
            }
        }
    }

    // 4. O'chiriladigan videolarni o'chirish
    if (!empty($delete_videos)) {
        foreach ($delete_videos as $video_id) {
            $video_id = intval($video_id);

            // Video faylni o'chirish
            $video_path_stmt = $pdo->prepare("SELECT video_path FROM topic_videos WHERE id = ?");
            $video_path_stmt->execute([$video_id]);
            $video_path = $video_path_stmt->fetchColumn();

            if ($video_path && file_exists('../' . $video_path)) {
                unlink('../' . $video_path);
            }

            // Videoni o'chirish
            $delete_video_stmt = $pdo->prepare("DELETE FROM topic_videos WHERE id = ?");
            $delete_video_stmt->execute([$video_id]);

            if ($debug_mode) {
                error_log("Video deleted: $video_id");
            }
        }
    }

    // 5. O'chiriladigan topshiriqlarni o'chirish
    if (!empty($delete_assignments)) {
        foreach ($delete_assignments as $assignment_id) {
            $assignment_id = intval($assignment_id);

            // Topshiriqni o'chirish
            $delete_assignment_stmt = $pdo->prepare("DELETE FROM topic_assignments WHERE id = ?");
            $delete_assignment_stmt->execute([$assignment_id]);

            if ($debug_mode) {
                error_log("Assignment deleted: $assignment_id");
            }
        }
    }

    $video_success_count = 0;
    $video_error_count = 0;
    $assignment_count = 0;

    // 6. Mavzularni yangilash va qo'shish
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
            $topic_id = isset($topic_data['id']) ? intval($topic_data['id']) : 0;

            // Mavzu mavjudligini tekshirish
            if ($topic_id > 0) {
                // Mavzuni yangilash
                $topic_stmt = $pdo->prepare("UPDATE course_topics SET name = ?, order_num = ? WHERE id = ?");
                $topic_stmt->execute([$topic_name, $topic_order, $topic_id]);

                if ($debug_mode) {
                    error_log("Topic updated - ID: $topic_id, Name: $topic_name");
                }
            } else {
                // Yangi mavzu qo'shish
                $topic_stmt = $pdo->prepare("INSERT INTO course_topics (course_id, name, order_num, created_at) VALUES (?, ?, ?, NOW())");
                $topic_stmt->execute([$course_id, $topic_name, $topic_order]);
                $topic_id = $pdo->lastInsertId();

                if ($debug_mode) {
                    error_log("Topic created - ID: $topic_id, Name: $topic_name");
                }
            }

            // 7. Videolarni saqlash
            if (isset($topic_data['videos']) && is_array($topic_data['videos'])) {
                foreach ($topic_data['videos'] as $video_order => $video_data) {
                    // Video sarlavhasini tekshirish
                    if (empty($video_data['title'])) {
                        if ($debug_mode) {
                            error_log("Skipping video $video_order - no title");
                        }
                        continue;
                    }

                    $video_title = clean_input($video_data['title']);
                    $video_id = isset($video_data['id']) ? intval($video_data['id']) : 0;

                    // Video fayl input nomini yaratish
                    $file_input_name = "topics_{$topic_order}_videos_{$video_order}_file";

                    // Mavjud videoni yangilash
                    if ($video_id > 0) {
                        // Video sarlavhasini yangilash
                        $update_video_stmt = $pdo->prepare("UPDATE topic_videos SET title = ?, order_num = ? WHERE id = ?");
                        $update_video_stmt->execute([$video_title, $video_order, $video_id]);

                        // Yangi video fayl yuklangan bo'lsa
                        if (isset($_FILES[$file_input_name]) && $_FILES[$file_input_name]['error'] === UPLOAD_ERR_OK) {
                            $file_info = $_FILES[$file_input_name];
                            $allowed_extensions = ['mp4', 'avi', 'mov', 'wmv', 'flv', 'webm', 'mkv', 'm4v'];

                            $upload_result = upload_file($file_info, UPLOAD_VIDEO_PATH, $allowed_extensions, MAX_VIDEO_SIZE);

                            if ($upload_result['success']) {
                                // Eski video faylni o'chirish
                                $old_video_stmt = $pdo->prepare("SELECT video_path FROM topic_videos WHERE id = ?");
                                $old_video_stmt->execute([$video_id]);
                                $old_video_path = $old_video_stmt->fetchColumn();

                                if ($old_video_path && file_exists('../' . $old_video_path)) {
                                    unlink('../' . $old_video_path);
                                }

                                // Yangi video yo'lni yangilash
                                $video_path = UPLOAD_VIDEO_PATH . $upload_result['filename'];
                                $update_path_stmt = $pdo->prepare("UPDATE topic_videos SET video_path = ? WHERE id = ?");
                                $update_path_stmt->execute([$video_path, $video_id]);

                                $video_success_count++;

                                if ($debug_mode) {
                                    error_log("Video updated successfully - ID: $video_id, Path: $video_path");
                                }
                            } else {
                                $video_error_count++;
                                if ($debug_mode) {
                                    error_log("Video upload failed: " . $upload_result['error']);
                                }
                            }
                        }
                    } else {
                        // Yangi video qo'shish
                        if (isset($_FILES[$file_input_name]) && $_FILES[$file_input_name]['error'] === UPLOAD_ERR_OK) {
                            $file_info = $_FILES[$file_input_name];
                            $allowed_extensions = ['mp4', 'avi', 'mov', 'wmv', 'flv', 'webm', 'mkv', 'm4v'];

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
                            }
                        }
                    }
                }
            }

            // 8. Topshiriqlarni saqlash
            if (isset($topic_data['assignments']) && is_array($topic_data['assignments'])) {
                foreach ($topic_data['assignments'] as $assignment_order => $assignment_data) {
                    // Topshiriq nomini tekshirish
                    if (empty($assignment_data['name'])) {
                        if ($debug_mode) {
                            error_log("Skipping assignment $assignment_order - no name");
                        }
                        continue;
                    }

                    $assignment_id = isset($assignment_data['id']) ? intval($assignment_data['id']) : 0;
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

                    if ($assignment_id > 0) {
                        // Topshiriqni yangilash
                        $assignment_stmt = $pdo->prepare("
                            UPDATE topic_assignments
                            SET name = ?, type = ?, description = ?, time_limit = ?, max_score = ?, pass_score = ?, order_num = ?
                            WHERE id = ?
                        ");
                        $assignment_stmt->execute([
                            $assignment_name,
                            $assignment_type,
                            $assignment_description,
                            $assignment_time,
                            $assignment_score,
                            $assignment_pass_score,
                            $assignment_order,
                            $assignment_id
                        ]);

                        if ($debug_mode) {
                            error_log("Assignment updated - ID: $assignment_id, Name: $assignment_name");
                        }
                    } else {
                        // Yangi topshiriq qo'shish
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
                }
            }
        }
    }

    // Transaction ni yakunlash
    $pdo->commit();

    if ($debug_mode) {
        error_log("=== COURSE UPDATE COMPLETED ===");
        error_log("Course ID: $course_id");
        error_log("Videos uploaded: $video_success_count");
        error_log("Video errors: $video_error_count");
        error_log("New assignments created: $assignment_count");
    }

    // Muvaffaqiyatli xabar
    $success_message = "Kurs muvaffaqiyatli yangilandi!";

    if ($video_success_count > 0) {
        $success_message .= " ($video_success_count ta yangi video yuklandi)";
    }

    $_SESSION['success'] = $success_message;

    // Video xatoliklari haqida ogohlantirish
    if ($video_error_count > 0) {
        $_SESSION['warning'] = "$video_error_count ta video yuklashda xatolik yuz berdi.";
    }

    header('Location: course-edit.php?id=' . $course_id);
    exit();

} catch (PDOException $e) {
    $pdo->rollBack();

    if ($debug_mode) {
        error_log("=== DATABASE ERROR ===");
        error_log("Error: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
    }

    $_SESSION['error'] = "Ma'lumotlar bazasi xatosi: " . $e->getMessage();
    header('Location: course-edit.php?id=' . $course_id);
    exit();

} catch (Exception $e) {
    $pdo->rollBack();

    if ($debug_mode) {
        error_log("=== GENERAL ERROR ===");
        error_log("Error: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
    }

    $_SESSION['error'] = "Xatolik yuz berdi: " . $e->getMessage();
    header('Location: course-edit.php?id=' . $course_id);
    exit();
}
?>
