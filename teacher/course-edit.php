<?php
session_start();

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
require_once '../db_conn.php';

// Login tekshirish
require_teacher();

// Kurs ID sini olish
if (!isset($_GET['id'])) {
    $_SESSION['error'] = 'Kurs topilmadi!';
    header('Location: courses.php');
    exit();
}

$course_id = (int)$_GET['id'];

// Kurs ma'lumotlarini olish
$course_query = "
    SELECT c.*, u.full_name as teacher_name
    FROM courses c
    LEFT JOIN users u ON c.teacher_id = u.id
    WHERE c.id = :course_id AND c.teacher_id = :user_id
";
$course_stmt = $pdo->prepare($course_query);
$course_stmt->execute([
    'course_id' => $course_id,
    'user_id' => $_SESSION['user_id']
]);
$course = $course_stmt->fetch();

if (!$course) {
    $_SESSION['error'] = 'Kurs topilmadi yoki sizga ruxsat yo\'q!';
    header('Location: courses.php');
    exit();
}

// Kurs mavzularini olish
$topics_query = "SELECT * FROM course_topics WHERE course_id = :course_id ORDER BY order_num";
$topics_stmt = $pdo->prepare($topics_query);
$topics_stmt->execute(['course_id' => $course_id]);
$topics = $topics_stmt->fetchAll();

// Har bir mavzu uchun videolar va topshiriqlarni olish
$topics_data = [];
foreach ($topics as $topic) {
    // Videolarni olish
    $videos_query = "SELECT * FROM topic_videos WHERE topic_id = :topic_id ORDER BY order_num";
    $videos_stmt = $pdo->prepare($videos_query);
    $videos_stmt->execute(['topic_id' => $topic['id']]);
    $videos = $videos_stmt->fetchAll();
    
    // Topshiriqlarni olish
    $assignments_query = "SELECT * FROM topic_assignments WHERE topic_id = :topic_id ORDER BY id";
    $assignments_stmt = $pdo->prepare($assignments_query);
    $assignments_stmt->execute(['topic_id' => $topic['id']]);
    $assignments = $assignments_stmt->fetchAll();
    
    $topics_data[] = [
        'topic' => $topic,
        'videos' => $videos,
        'assignments' => $assignments
    ];
}

// O'qituvchilar ro'yxatini olish
$teachers_query = "SELECT id, full_name FROM users WHERE role IN ('teacher', 'admin') ORDER BY full_name";
$teachers_stmt = $pdo->query($teachers_query);
$teachers = $teachers_stmt->fetchAll();

include '../navbar.php';
?>

<!-- Main Content -->
<div class="main-content">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-lg-center flex-column flex-md-row flex-lg-row mt-3">
                <div class="flex-grow-1">
                    <h3 class="mb-2 text-color-2">Kursni Tahrirlash</h3>
                    <p class="text-muted mb-0"><?php echo htmlspecialchars($course['name']); ?></p>
                </div>
                <div class="mt-3 mt-lg-0">
                    <a href="course.php" class="btn btn-secondary">
                        <i class="fa-solid fa-arrow-left me-2"></i>Orqaga
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Tahrirlash formi -->
    <div class="mt-4">
        <form id="courseEditForm" method="POST" action="update-course.php" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <input type="hidden" name="course_id" value="<?php echo $course['id']; ?>">
            
            <!-- Kurs ma'lumotlari -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <h6 class="text-color-2 mb-3">
                        <i class="fa-solid fa-book me-2"></i>Kurs Ma'lumotlari
                    </h6>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label text-color-2">Kurs Nomi</label>
                            <input type="text" name="course_name" class="form-control" value="<?php echo htmlspecialchars($course['name']); ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-color-2">O'qituvchi</label>
                            <select name="teacher_id" class="form-select" required>
                                <?php foreach($teachers as $teacher): ?>
                                    <option value="<?php echo $teacher['id']; ?>" <?php echo $course['teacher_id'] == $teacher['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($teacher['full_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label text-color-2">Kurs Tavsifi</label>
                            <textarea name="course_description" class="form-control" rows="4" placeholder="Kurs haqida batafsil ma'lumot..." required><?php echo htmlspecialchars($course['description'] ?? ''); ?></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-color-2">Status</label>
                            <select name="status" class="form-select" required>
                                <option value="active" <?php echo $course['status'] == 'active' ? 'selected' : ''; ?>>Faol</option>
                                <option value="inactive" <?php echo $course['status'] == 'inactive' ? 'selected' : ''; ?>>Nofaol</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-color-2">Boshlanish sanasi</label>
                            <input type="date" name="start_date" class="form-control" value="<?php echo $course['start_date'] ?? ''; ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-color-2">Tugash sanasi</label>
                            <input type="date" name="end_date" class="form-control" value="<?php echo $course['end_date'] ?? ''; ?>">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label text-color-2">Kurs Rasmi</label>
                            <?php if (!empty($course['image_path'])): ?>
                                <div class="mb-2">
                                    <img src="../<?php echo htmlspecialchars($course['image_path']); ?>" alt="Course Image" class="img-thumbnail" style="max-width: 200px;">
                                    <div class="form-check mt-2">
                                        <input class="form-check-input" type="checkbox" name="remove_image" id="removeImage">
                                        <label class="form-check-label" for="removeImage">
                                            Rasmni o'chirish
                                        </label>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <input type="file" name="course_image" class="form-control" accept="image/*">
                            <small class="text-muted">Rasm hajmi: maksimal 5MB. Formatlar: JPG, JPEG, PNG, GIF, WEBP</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Mavzular bo'limi -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="text-color-2 mb-0">
                            <i class="fa-solid fa-list me-2"></i>Kurs Mavzulari
                        </h6>
                        <button type="button" class="btn btn-primary btn-sm" onclick="addTopic()">
                            <i class="fa-solid fa-plus me-2"></i>Yangi Mavzu
                        </button>
                    </div>
                    
                    <div id="topicsContainer">
                        <?php foreach($topics_data as $index => $topic_data): 
                            $topic = $topic_data['topic'];
                            $videos = $topic_data['videos'];
                            $assignments = $topic_data['assignments'];
                        ?>
                        <div class="topic-card mb-3" id="topic_<?php echo $index; ?>" data-topic-id="<?php echo $topic['id']; ?>">
                            <input type="hidden" name="topics[<?php echo $index; ?>][id]" value="<?php echo $topic['id']; ?>">
                            <div class="topic-header">
                                <div class="d-flex align-items-center flex-grow-1">
                                    <div class="topic-number me-3"><?php echo $index + 1; ?></div>
                                    <input type="text" name="topics[<?php echo $index; ?>][name]" class="form-control border-0 topic-input" placeholder="Mavzu nomi" value="<?php echo htmlspecialchars($topic['name']); ?>" required>
                                </div>
                                <button type="button" class="btn btn-danger btn-icon btn-sm" onclick="removeTopic('topic_<?php echo $index; ?>', <?php echo $topic['id']; ?>)">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </div>
                            
                            <div class="topic-body">
                                <div class="d-flex gap-2 mb-3">
                                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="addVideo('topic_<?php echo $index; ?>', <?php echo $index; ?>)">
                                        <i class="fa-solid fa-video me-2"></i>Video qo'shish
                                    </button>
                                    <button type="button" class="btn btn-outline-warning btn-sm" onclick="openAssignmentModal('topic_<?php echo $index; ?>', <?php echo $index; ?>)">
                                        <i class="fa-solid fa-tasks me-2"></i>Topshiriq qo'shish
                                    </button>
                                </div>
                                
                                <div class="content-list" id="topic_<?php echo $index; ?>_content">
                                    <?php if (empty($videos) && empty($assignments)): ?>
                                        <div class="empty-state">
                                            <i class="fa-regular fa-folder-open"></i>
                                            <p>Hozircha material yo'q</p>
                                        </div>
                                    <?php else: ?>
                                        <?php foreach($videos as $video_index => $video): ?>
                                        <div class="content-item video-item" data-video-id="<?php echo $video['id']; ?>">
                                            <input type="hidden" name="topics[<?php echo $index; ?>][videos][<?php echo $video_index; ?>][id]" value="<?php echo $video['id']; ?>">
                                            <div class="d-flex align-items-center flex-grow-1">
                                                <div class="content-icon video-icon me-3">
                                                    <i class="fa-solid fa-play"></i>
                                                </div>
                                                <div class="flex-grow-1">
                                                    <input type="text" name="topics[<?php echo $index; ?>][videos][<?php echo $video_index; ?>][title]" class="form-control border-0 mb-1" placeholder="Video sarlavhasi" value="<?php echo htmlspecialchars($video['title']); ?>" required>
                                                    <small class="text-muted d-block mb-2">
                                                        Joriy: <?php echo htmlspecialchars(basename($video['file_path'])); ?>
                                                    </small>
                                                    <input type="file" name="topics_<?php echo $index; ?>_videos_<?php echo $video_index; ?>_file" class="form-control form-control-sm" accept="video/*">
                                                    <small class="text-muted">Yangi video yuklash uchun (ixtiyoriy)</small>
                                                </div>
                                            </div>
                                            <div class="d-flex gap-2">
                                                <button type="button" class="btn btn-danger btn-icon btn-sm" onclick="removeVideo(<?php echo $video['id']; ?>, this)">
                                                    <i class="fa-solid fa-times"></i>
                                                </button>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                        
                                        <?php foreach($assignments as $assignment_index => $assignment): ?>
                                        <div class="content-item assignment-item" data-assignment-id="<?php echo $assignment['id']; ?>">
                                            <input type="hidden" name="topics[<?php echo $index; ?>][assignments][<?php echo $assignment_index; ?>][id]" value="<?php echo $assignment['id']; ?>">
                                            <input type="hidden" name="topics[<?php echo $index; ?>][assignments][<?php echo $assignment_index; ?>][type]" value="<?php echo $assignment['type']; ?>">
                                            <input type="hidden" name="topics[<?php echo $index; ?>][assignments][<?php echo $assignment_index; ?>][name]" value="<?php echo htmlspecialchars($assignment['name']); ?>">
                                            <input type="hidden" name="topics[<?php echo $index; ?>][assignments][<?php echo $assignment_index; ?>][description]" value="<?php echo htmlspecialchars($assignment['description'] ?? ''); ?>">
                                            <input type="hidden" name="topics[<?php echo $index; ?>][assignments][<?php echo $assignment_index; ?>][time]" value="<?php echo $assignment['time_limit']; ?>">
                                            <input type="hidden" name="topics[<?php echo $index; ?>][assignments][<?php echo $assignment_index; ?>][score]" value="<?php echo $assignment['max_score']; ?>">
                                            <input type="hidden" name="topics[<?php echo $index; ?>][assignments][<?php echo $assignment_index; ?>][pass_score]" value="<?php echo $assignment['pass_score']; ?>">
                                            
                                            <div class="d-flex align-items-center flex-grow-1">
                                                <div class="content-icon assignment-icon me-3">
                                                    <i class="fa-solid <?php 
                                                        echo $assignment['type'] == 'test' ? 'fa-list-check' : 
                                                            ($assignment['type'] == 'masala' ? 'fa-code' : 'fa-pen-to-square'); 
                                                    ?>"></i>
                                                </div>
                                                <div>
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($assignment['name']); ?></h6>
                                                    <small class="text-muted">
                                                        <span class="badge bg-warning text-dark me-2"><?php
                                                            echo $assignment['type'] == 'test' ? 'Test' :
                                                                ($assignment['type'] == 'masala' ? 'Masala' : 'Yozma');
                                                        ?></span>
                                                        <i class="fa-regular fa-clock me-1"></i><?php echo $assignment['time_limit']; ?> daqiqa
                                                        <i class="fa-solid fa-star ms-2 me-1"></i><?php echo $assignment['max_score']; ?> ball
                                                    </small>
                                                </div>
                                            </div>
                                            <div class="d-flex gap-2">
                                                <button type="button" class="btn btn-info btn-icon btn-sm" onclick="editAssignment(<?php echo $assignment['id']; ?>)" title="Tahrirlash">
                                                    <i class="fa-solid fa-edit"></i>
                                                </button>
                                                <button type="button" class="btn btn-danger btn-icon btn-sm" onclick="removeAssignment(<?php echo $assignment['id']; ?>, this)" title="O'chirish">
                                                    <i class="fa-solid fa-times"></i>
                                                </button>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Saqlash tugmasi -->
            <div class="text-end mb-4">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="fa-solid fa-save me-2"></i>O'zgarishlarni Saqlash
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Topshiriq qo'shish Modal -->
<div class="modal fade" id="assignmentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title text-color-2">Topshiriq Qo'shish</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Topshiriq turi</label>
                        <select id="assignmentType" class="form-select" required>
                            <option value="">Tanlang</option>
                            <option value="test">Test</option>
                            <option value="masala">Masala</option>
                            <option value="yozma">Yozma ish</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Topshiriq nomi</label>
                        <input type="text" id="assignmentName" class="form-control" placeholder="Masalan: Python asoslari" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Tavsif</label>
                        <textarea id="assignmentDescription" class="form-control" rows="3" placeholder="Topshiriq haqida batafsil..."></textarea>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Vaqt (daqiqa)</label>
                        <input type="number" id="assignmentTime" class="form-control" placeholder="60" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Jami ball</label>
                        <input type="number" id="assignmentScore" class="form-control" placeholder="100" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">O'tish bali</label>
                        <input type="number" id="assignmentPassScore" class="form-control" placeholder="60">
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Bekor qilish</button>
                <button type="button" class="btn btn-primary" onclick="saveAssignment()">Saqlash</button>
            </div>
        </div>
    </div>
</div>

<style>
.topic-card {
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}

.topic-header {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 20px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
}

.topic-number {
    width: 40px;
    height: 40px;
    background: rgba(255,255,255,0.2);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 1.1rem;
}

.topic-input {
    font-weight: 600;
    font-size: 1.1rem;
    color: white !important;
    background: transparent !important;
}

.topic-input::placeholder {
    color: rgba(255,255,255,0.7);
}

.topic-body {
    padding: 20px;
}

.content-list {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 15px;
    min-height: 100px;
}

.content-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px;
    background: white;
    border-radius: 8px;
    margin-bottom: 10px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.content-icon {
    width: 40px;
    height: 40px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
}

.video-icon {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
}

.assignment-icon {
    background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    color: white;
}

.btn-icon {
    width: 35px;
    height: 35px;
    padding: 0;
    display: flex;
    align-items: center;
    justify-content: center;
}

.empty-state {
    text-align: center;
    padding: 40px;
    color: #6c757d;
}

.empty-state i {
    font-size: 3rem;
    margin-bottom: 15px;
    opacity: 0.5;
}
</style>

<script>
let topicCounter = <?php echo count($topics_data); ?>;
let currentTopicId = null;
let currentTopicNumber = null;
let editingAssignmentElement = null;

function addTopic() {
    const topicHtml = `
        <div class="topic-card mb-3" id="topic_${topicCounter}">
            <div class="topic-header">
                <div class="d-flex align-items-center flex-grow-1">
                    <div class="topic-number me-3">${topicCounter + 1}</div>
                    <input type="text" name="topics[${topicCounter}][name]" class="form-control border-0 topic-input" placeholder="Mavzu nomi" required>
                </div>
                <button type="button" class="btn btn-danger btn-icon btn-sm" onclick="removeTopic('topic_${topicCounter}', null)">
                    <i class="fa-solid fa-trash"></i>
                </button>
            </div>
            
            <div class="topic-body">
                <div class="d-flex gap-2 mb-3">
                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="addVideo('topic_${topicCounter}', ${topicCounter})">
                        <i class="fa-solid fa-video me-2"></i>Video qo'shish
                    </button>
                    <button type="button" class="btn btn-outline-warning btn-sm" onclick="openAssignmentModal('topic_${topicCounter}', ${topicCounter})">
                        <i class="fa-solid fa-tasks me-2"></i>Topshiriq qo'shish
                    </button>
                </div>
                
                <div class="content-list" id="topic_${topicCounter}_content">
                    <div class="empty-state">
                        <i class="fa-regular fa-folder-open"></i>
                        <p>Hozircha material yo'q</p>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    document.getElementById('topicsContainer').insertAdjacentHTML('beforeend', topicHtml);
    topicCounter++;
}

function removeTopic(topicId, dbTopicId) {
    if (confirm('Bu mavzuni o\'chirishni xohlaysizmi? Barcha materiallar o\'chiriladi!')) {
        if (dbTopicId) {
            // Bazadan o'chirish uchun yashirin input qo'shamiz
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'delete_topics[]';
            input.value = dbTopicId;
            document.getElementById('courseEditForm').appendChild(input);
        }
        document.getElementById(topicId).remove();
    }
}

function addVideo(topicId, topicNumber) {
    const contentDiv = document.getElementById(`${topicId}_content`);
    
    // Empty state ni olib tashlash
    const emptyState = contentDiv.querySelector('.empty-state');
    if (emptyState) emptyState.remove();
    
    const videoCount = contentDiv.querySelectorAll('.video-item').length;
    const videoHtml = `
        <div class="content-item video-item">
            <div class="d-flex align-items-center flex-grow-1">
                <div class="content-icon video-icon me-3">
                    <i class="fa-solid fa-play"></i>
                </div>
                <div class="flex-grow-1">
                    <input type="text" name="topics[${topicNumber}][videos][${videoCount}][title]" class="form-control border-0 mb-1" placeholder="Video sarlavhasi" required>
                    <input type="file" name="topics_${topicNumber}_videos_${videoCount}_file" class="form-control form-control-sm" accept="video/*" required>
                    <small class="text-muted">Maksimal hajm: 500MB. Formatlar: MP4, AVI, MOV, WMV, FLV, WEBM</small>
                </div>
            </div>
            <button type="button" class="btn btn-danger btn-icon btn-sm" onclick="this.closest('.content-item').remove()">
                <i class="fa-solid fa-times"></i>
            </button>
        </div>
    `;
    
    contentDiv.insertAdjacentHTML('beforeend', videoHtml);
}

function removeVideo(videoId, element) {
    if (confirm('Bu videoni o\'chirishni xohlaysizmi?')) {
        // Bazadan o'chirish uchun yashirin input qo'shamiz
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'delete_videos[]';
        input.value = videoId;
        document.getElementById('courseEditForm').appendChild(input);
        
        element.closest('.content-item').remove();
    }
}

function removeAssignment(assignmentId, element) {
    if (confirm('Bu topshiriqni o\'chirishni xohlaysizmi?')) {
        // Bazadan o'chirish uchun yashirin input qo'shamiz
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'delete_assignments[]';
        input.value = assignmentId;
        document.getElementById('courseEditForm').appendChild(input);
        
        element.closest('.content-item').remove();
    }
}

function openAssignmentModal(topicId, topicNumber) {
    currentTopicId = topicId;
    currentTopicNumber = topicNumber;

    // Tahrirlash rejimini bekor qilish
    editingAssignmentElement = null;

    // Formani tozalash
    document.getElementById('assignmentType').value = '';
    document.getElementById('assignmentName').value = '';
    document.getElementById('assignmentDescription').value = '';
    document.getElementById('assignmentTime').value = '';
    document.getElementById('assignmentScore').value = '';
    document.getElementById('assignmentPassScore').value = '';

    const modal = new bootstrap.Modal(document.getElementById('assignmentModal'));
    modal.show();
}

function editAssignment(assignmentId) {
    // Topshiriq elementini topish
    const assignmentElement = document.querySelector(`.assignment-item[data-assignment-id="${assignmentId}"]`);
    if (!assignmentElement) {
        alert('Topshiriq topilmadi!');
        return;
    }

    // Tahrirlash rejimini belgilash
    editingAssignmentElement = assignmentElement;

    // Topshiriq ma'lumotlarini olish
    const typeInput = assignmentElement.querySelector('input[name*="[type]"]');
    const nameInput = assignmentElement.querySelector('input[name*="[name]"]');
    const descInput = assignmentElement.querySelector('input[name*="[description]"]');
    const timeInput = assignmentElement.querySelector('input[name*="[time]"]');
    const scoreInput = assignmentElement.querySelector('input[name*="[score]"]');
    const passScoreInput = assignmentElement.querySelector('input[name*="[pass_score]"]');

    // Modalni to'ldirish
    document.getElementById('assignmentType').value = typeInput ? typeInput.value : '';
    document.getElementById('assignmentName').value = nameInput ? nameInput.value : '';
    document.getElementById('assignmentDescription').value = descInput ? descInput.value : '';
    document.getElementById('assignmentTime').value = timeInput ? timeInput.value : '';
    document.getElementById('assignmentScore').value = scoreInput ? scoreInput.value : '';
    document.getElementById('assignmentPassScore').value = passScoreInput ? passScoreInput.value : '';

    // Modalni ochish
    const modal = new bootstrap.Modal(document.getElementById('assignmentModal'));
    modal.show();
}

function saveAssignment() {
    const type = document.getElementById('assignmentType').value;
    const name = document.getElementById('assignmentName').value;
    const description = document.getElementById('assignmentDescription').value;
    const time = document.getElementById('assignmentTime').value;
    const score = document.getElementById('assignmentScore').value;
    const passScore = document.getElementById('assignmentPassScore').value;

    if (!type || !name || !time) {
        alert('Iltimos, barcha majburiy maydonlarni to\'ldiring!');
        return;
    }

    const typeIcons = {
        'test': 'fa-list-check',
        'masala': 'fa-code',
        'yozma': 'fa-pen-to-square'
    };

    const typeNames = {
        'test': 'Test',
        'masala': 'Masala',
        'yozma': 'Yozma'
    };

    // Agar tahrirlash rejimida bo'lsa
    if (editingAssignmentElement) {
        // Hidden inputlarni yangilash
        const typeInput = editingAssignmentElement.querySelector('input[name*="[type]"]');
        const nameInput = editingAssignmentElement.querySelector('input[name*="[name]"]');
        const descInput = editingAssignmentElement.querySelector('input[name*="[description]"]');
        const timeInput = editingAssignmentElement.querySelector('input[name*="[time]"]');
        const scoreInput = editingAssignmentElement.querySelector('input[name*="[score]"]');
        const passScoreInput = editingAssignmentElement.querySelector('input[name*="[pass_score]"]');

        if (typeInput) typeInput.value = type;
        if (nameInput) nameInput.value = name;
        if (descInput) descInput.value = description;
        if (timeInput) timeInput.value = time;
        if (scoreInput) scoreInput.value = score;
        if (passScoreInput) passScoreInput.value = passScore;

        // Ko'rinishni yangilash
        const iconElement = editingAssignmentElement.querySelector('.assignment-icon i');
        const titleElement = editingAssignmentElement.querySelector('h6');
        const badgeElement = editingAssignmentElement.querySelector('.badge');
        const timeElement = editingAssignmentElement.querySelector('.fa-clock').parentElement;
        const scoreElement = editingAssignmentElement.querySelector('.fa-star').parentElement;

        if (iconElement) iconElement.className = `fa-solid ${typeIcons[type]}`;
        if (titleElement) titleElement.textContent = name;
        if (badgeElement) badgeElement.textContent = typeNames[type];

        // Vaqt va ballni yangilash
        const timeText = timeElement.textContent.split(' ').slice(-1)[0];
        timeElement.innerHTML = `<i class="fa-regular fa-clock me-1"></i>${time} daqiqa`;

        const scoreText = scoreElement.textContent.split(' ').slice(-1)[0];
        scoreElement.innerHTML = `<i class="fa-solid fa-star ms-2 me-1"></i>${score} ball`;

        // Tahrirlash rejimini tugatish
        editingAssignmentElement = null;
    } else {
        // Yangi topshiriq qo'shish
        const contentDiv = document.getElementById(`${currentTopicId}_content`);

        // Empty state ni olib tashlash
        const emptyState = contentDiv.querySelector('.empty-state');
        if (emptyState) emptyState.remove();

        const assignmentCount = contentDiv.querySelectorAll('.assignment-item').length;

        const assignmentHtml = `
            <div class="content-item assignment-item">
                <input type="hidden" name="topics[${currentTopicNumber}][assignments][${assignmentCount}][type]" value="${type}">
                <input type="hidden" name="topics[${currentTopicNumber}][assignments][${assignmentCount}][name]" value="${name}">
                <input type="hidden" name="topics[${currentTopicNumber}][assignments][${assignmentCount}][description]" value="${description}">
                <input type="hidden" name="topics[${currentTopicNumber}][assignments][${assignmentCount}][time]" value="${time}">
                <input type="hidden" name="topics[${currentTopicNumber}][assignments][${assignmentCount}][score]" value="${score}">
                <input type="hidden" name="topics[${currentTopicNumber}][assignments][${assignmentCount}][pass_score]" value="${passScore}">

                <div class="d-flex align-items-center flex-grow-1">
                    <div class="content-icon assignment-icon me-3">
                        <i class="fa-solid ${typeIcons[type]}"></i>
                    </div>
                    <div>
                        <h6 class="mb-1">${name}</h6>
                        <small class="text-muted">
                            <span class="badge bg-warning text-dark me-2">${typeNames[type]}</span>
                            <i class="fa-regular fa-clock me-1"></i>${time} daqiqa
                            <i class="fa-solid fa-star ms-2 me-1"></i>${score} ball
                        </small>
                    </div>
                </div>
                <button type="button" class="btn btn-danger btn-icon btn-sm" onclick="this.closest('.content-item').remove()">
                    <i class="fa-solid fa-times"></i>
                </button>
            </div>
        `;

        contentDiv.insertAdjacentHTML('beforeend', assignmentHtml);
    }

    // Modalni yopish
    bootstrap.Modal.getInstance(document.getElementById('assignmentModal')).hide();
}

// Success/Error xabarlarni ko'rsatish
document.addEventListener('DOMContentLoaded', function() {
    <?php if(isset($_SESSION['success'])): ?>
        alert('<?php echo $_SESSION['success']; ?>');
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <?php if(isset($_SESSION['error'])): ?>
        alert('<?php echo $_SESSION['error']; ?>');
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <?php if(isset($_SESSION['warning'])): ?>
        alert('<?php echo $_SESSION['warning']; ?>');
        <?php unset($_SESSION['warning']); ?>
    <?php endif; ?>

    // Modal yopilganda tahrirlash rejimini bekor qilish
    const assignmentModal = document.getElementById('assignmentModal');
    if (assignmentModal) {
        assignmentModal.addEventListener('hidden.bs.modal', function () {
            editingAssignmentElement = null;
        });
    }
});
</script>

<?php include '../footer.php'; ?>