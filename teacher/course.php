<?php
session_start();

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
require_once '../db_conn.php';

// Login tekshirish
require_teacher();

// O'qituvchilar ro'yxatini olish
$teachers_query = "SELECT id, full_name FROM users WHERE role IN ('teacher', 'admin') ORDER BY full_name";
$teachers_stmt = $pdo->query($teachers_query);
$teachers = $teachers_stmt->fetchAll();

// Kurslarni olish
$courses_query = "
    SELECT 
        c.id,
        c.name,
        c.status,
        c.created_at,
        u.full_name as teacher_name,
        COUNT(DISTINCT ct.id) as topics_count,
        COUNT(DISTINCT ce.id) as students_count
    FROM courses c
    LEFT JOIN users u ON c.teacher_id = u.id
    LEFT JOIN course_topics ct ON c.id = ct.course_id
    LEFT JOIN course_enrollments ce ON c.id = ce.course_id AND ce.status = 'active'
    WHERE c.teacher_id = :user_id
    GROUP BY c.id
    ORDER BY c.created_at DESC
";
$courses_stmt = $pdo->prepare($courses_query);
$courses_stmt->execute(['user_id' => $_SESSION['user_id']]);
$courses = $courses_stmt->fetchAll();

include '../navbar.php';
?>

<!-- Main Content -->
<div class="main-content">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-lg-center flex-column flex-md-row flex-lg-row mt-3">
                <div class="flex-grow-1">
                    <h3 class="mb-2 text-color-2">Kurslar</h3>
                </div>
                <div class="mt-3 mt-lg-0">
                    <div class="d-flex align-items-center">
                        <div class="cursor-pointer bg-white d-flex align-items-center text-color-1 px-3 py-2 rounded-2 text-normal fw-bolder letter-spacing-26 dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fa-solid fa-filter me-3"></i>
                            Filter
                            <i class="fa-solid fa-chevron-right ms-3 text-size-sm"></i>
                        </div>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="#">Faol</a></li>
                            <li><a class="dropdown-item" href="#">Nofaol</a></li>
                        </ul>
                        <a href="#" data-bs-toggle="modal" data-bs-target="#courseCreateModal" class="cursor-pointer ms-4 bg-primary text-white d-flex align-items-center px-3 py-2 rounded-2 text-normal fw-bolder letter-spacing-26">
                            <i class="fa-solid fa-plus me-3"></i>
                            Kurs Qo'shish
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Kurslar jadvali -->
    <div class="mt-4">
        <div class="card shadow-sm border-0">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Kurs nomi</th>
                                <th>O'qituvchi</th>
                                <th>Mavzular</th>
                                <th>Talabalar</th>
                                <th>Status</th>
                                <th class="text-center">Amallar</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($courses)): ?>
                                <?php foreach($courses as $course): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($course['name']); ?></strong>
                                        </td>
                                        <td><?php echo htmlspecialchars($course['teacher_name']); ?></td>
                                        <td>
                                            <span class="badge bg-info">
                                                <i class="fa-solid fa-book me-1"></i>
                                                <?php echo $course['topics_count']; ?> mavzu
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-success">
                                                <i class="fa-solid fa-users me-1"></i>
                                                <?php echo $course['students_count']; ?> talaba
                                            </span>
                                        </td>
                                        <td>
                                            <?php if($course['status'] === 'active'): ?>
                                                <span class="badge bg-success">Faol</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Nofaol</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <a href="course-view.php?id=<?php echo $course['id']; ?>" class="btn btn-sm btn-info me-1" title="Ko'rish">
                                                <i class="fa-solid fa-eye"></i>
                                            </a>
                                            <a href="course-edit.php?id=<?php echo $course['id']; ?>" class="btn btn-sm btn-primary me-1" title="Tahrirlash">
                                                <i class="fa-regular fa-pen-to-square"></i>
                                            </a>
                                            <button onclick="deleteCourse(<?php echo $course['id']; ?>)" class="btn btn-sm btn-danger" title="O'chirish">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5">
                                        <i class="fa-solid fa-inbox fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">Hozircha kurslar yo'q</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Kurs Qo'shish Modal -->
<div class="modal fade" id="courseCreateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title text-color-2">Yangi Kurs Qo'shish</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <form id="courseForm" method="POST" action="process-course.php" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    
                    <!-- Kurs ma'lumotlari -->
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-body">
                            <h6 class="text-color-2 mb-3">
                                <i class="fa-solid fa-book me-2"></i>Kurs Ma'lumotlari
                            </h6>
                            <div class="row g-3">
                                <div class="col-md-8">
                                    <label class="form-label text-color-2">Kurs Nomi</label>
                                    <input type="text" name="course_name" class="form-control" placeholder="Masalan: Python Dasturlash" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label text-color-2">O'qituvchi</label>
                                    <select name="teacher_id" class="form-select" required>
                                        <option value="">Tanlang</option>
                                        <?php foreach($teachers as $teacher): ?>
                                            <option value="<?php echo $teacher['id']; ?>"><?php echo htmlspecialchars($teacher['full_name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label text-color-2">Kurs Tavsifi</label>
                                    <textarea name="course_description" class="form-control" rows="3" placeholder="Kurs haqida qisqacha ma'lumot"></textarea>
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
                                <button type="button" class="btn btn-sm btn-primary" onclick="addTopic()">
                                    <i class="fa-solid fa-plus me-2"></i>Mavzu Qo'shish
                                </button>
                            </div>
                            <div id="topicsContainer">
                                <!-- Mavzular bu yerda qo'shiladi -->
                            </div>
                        </div>
                    </div>

                    <div class="text-end">
                        <button type="button" class="btn btn-secondary me-2" data-bs-dismiss="modal">Bekor qilish</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-save me-2"></i>Kursni Saqlash
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Topshiriq Qo'shish Modal -->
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
                        <label class="form-label text-color-2">Topshiriq Turi</label>
                        <select id="assignmentType" class="form-select">
                            <option value="">Tanlang</option>
                            <option value="test">Test</option>
                            <option value="masala">Masala</option>
                            <option value="yozma">Yozma Topshiriq</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-color-2">Ajratilgan Vaqt (daqiqa)</label>
                        <input type="number" id="assignmentTime" class="form-control" placeholder="60" min="1">
                    </div>
                    <div class="col-12">
                        <label class="form-label text-color-2">Topshiriq Nomi</label>
                        <input type="text" id="assignmentName" class="form-control" placeholder="Masalan: Python Asoslari Testi">
                    </div>
                    <div class="col-12">
                        <label class="form-label text-color-2">Tavsif</label>
                        <textarea id="assignmentDescription" class="form-control" rows="3" placeholder="Topshiriq haqida qo'shimcha ma'lumot"></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-color-2">Maksimal Ball</label>
                        <input type="number" id="assignmentScore" class="form-control" placeholder="100" min="1">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-color-2">O'tish Bali (%)</label>
                        <input type="number" id="assignmentPassScore" class="form-control" placeholder="70" min="1" max="100">
                    </div>
                </div>
                <div class="text-end mt-4">
                    <button type="button" class="btn btn-secondary me-2" data-bs-dismiss="modal">Bekor qilish</button>
                    <button type="button" class="btn btn-primary" onclick="saveAssignment()">
                        <i class="fa-solid fa-check me-2"></i>Saqlash
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Toast Notifications -->
<div class="position-fixed bottom-0 end-0 p-3" style="z-index: 11">
    <div id="successToast" class="toast align-items-center text-white bg-success border-0" role="alert">
        <div class="d-flex">
            <div class="toast-body">
                <i class="fa-solid fa-check-circle me-2"></i>
                <span id="successMessage"></span>
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>
    <div id="errorToast" class="toast align-items-center text-white bg-danger border-0" role="alert">
        <div class="d-flex">
            <div class="toast-body">
                <i class="fa-solid fa-exclamation-circle me-2"></i>
                <span id="errorMessage"></span>
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>
    <div id="warningToast" class="toast align-items-center text-white bg-warning border-0" role="alert">
        <div class="d-flex">
            <div class="toast-body">
                <i class="fa-solid fa-exclamation-triangle me-2"></i>
                <span id="warningMessage"></span>
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>
</div>

<style>
.topic-card {
    border: 2px solid #e9ecef;
    border-radius: 10px;
    padding: 20px;
    margin-bottom: 20px;
    background: #f8f9fa;
    transition: all 0.3s;
}

.topic-card:hover {
    border-color: #6c5ce7;
    box-shadow: 0 5px 15px rgba(108, 92, 231, 0.1);
}

.topic-header {
    background: white;
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 15px;
}

.content-item {
    background: white;
    border: 1px solid #e9ecef;
    border-radius: 8px;
    padding: 15px;
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    transition: all 0.3s;
}

.content-item:hover {
    border-color: #6c5ce7;
    transform: translateX(5px);
}

.content-icon {
    width: 40px;
    height: 40px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
}

.video-icon {
    background: #e3f2fd;
    color: #2196f3;
}

.assignment-icon {
    background: #fff3e0;
    color: #ff9800;
}

.btn-icon {
    width: 35px;
    height: 35px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: none;
    transition: all 0.3s;
}

.btn-icon:hover {
    transform: scale(1.1);
}

.empty-state {
    text-align: center;
    padding: 40px;
    color: #6c757d;
}

.empty-state i {
    font-size: 48px;
    margin-bottom: 15px;
    opacity: 0.5;
}
</style>

<script>
let topicCounter = 0;
let currentTopicId = null;

function addTopic() {
    topicCounter++;
    const topicId = `topic_${topicCounter}`;
    
    const topicHtml = `
        <div class="topic-card" id="${topicId}">
            <div class="topic-header">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="flex-grow-1">
                        <input type="text" name="topics[${topicCounter}][name]" class="form-control form-control-lg border-0" placeholder="Mavzu nomi" required>
                    </div>
                    <button type="button" class="btn btn-danger btn-icon ms-3" onclick="removeTopic('${topicId}')">
                        <i class="fa-solid fa-trash"></i>
                    </button>
                </div>
                <textarea name="topics[${topicCounter}][description]" class="form-control border-0 mt-2" rows="2" placeholder="Mavzu tavsifi"></textarea>
            </div>

            <div class="content-section">
                <div class="d-flex gap-2 mb-3">
                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="addVideo('${topicId}', ${topicCounter})">
                        <i class="fa-solid fa-video me-2"></i>Video Qo'shish
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-warning" onclick="openAssignmentModal('${topicId}', ${topicCounter})">
                        <i class="fa-solid fa-clipboard-check me-2"></i>Topshiriq Qo'shish
                    </button>
                </div>
                
                <div id="${topicId}_content" class="content-list">
                    <div class="empty-state">
                        <i class="fa-regular fa-folder-open"></i>
                        <p class="mb-0">Hali video yoki topshiriq qo'shilmagan</p>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    document.getElementById('topicsContainer').insertAdjacentHTML('beforeend', topicHtml);
}

function removeTopic(topicId) {
    if (confirm('Bu mavzuni o\'chirishni xohlaysizmi?')) {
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

function openAssignmentModal(topicId, topicNumber) {
    currentTopicId = topicId;
    currentTopicNumber = topicNumber;
    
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
    
    const contentDiv = document.getElementById(`${currentTopicId}_content`);
    
    // Empty state ni olib tashlash
    const emptyState = contentDiv.querySelector('.empty-state');
    if (emptyState) emptyState.remove();
    
    const assignmentCount = contentDiv.querySelectorAll('.assignment-item').length;
    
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
    
    // Modalni yopish
    bootstrap.Modal.getInstance(document.getElementById('assignmentModal')).hide();
}

// Sahifa yuklanganda bitta mavzu qo'shish
document.addEventListener('DOMContentLoaded', function() {
    addTopic();
    
    // Success/Error xabarlarni ko'rsatish
    <?php if(isset($_SESSION['success'])): ?>
        alert('<?php echo $_SESSION['success']; ?>');
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>
    
    <?php if(isset($_SESSION['error'])): ?>
        alert('<?php echo $_SESSION['error']; ?>');
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>
});

// Kursni o'chirish funksiyasi
function deleteCourse(courseId) {
    if (confirm('Bu kursni o\'chirishni xohlaysizmi? Barcha ma\'lumotlar o\'chiriladi!')) {
        fetch('delete-course.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'course_id=' + courseId + '&csrf_token=<?php echo $_SESSION['csrf_token']; ?>'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Kurs muvaffaqiyatli o\'chirildi!');
                location.reload();
            } else {
                alert('Xatolik: ' + data.message);
            }
        })
        .catch(error => {
            alert('Xatolik yuz berdi!');
            console.error('Error:', error);
        });
    }
}
</script>

<?php include '../footer.php'; ?>