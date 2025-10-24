<?php
session_start();
require_once '../db_conn.php';

require_teacher();

$course_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Kurs ma'lumotlarini olish
$course_stmt = $pdo->prepare("
    SELECT 
        c.*,
        u.full_name as teacher_name,
        COUNT(DISTINCT ce.id) as students_count
    FROM courses c
    LEFT JOIN users u ON c.teacher_id = u.id
    LEFT JOIN course_enrollments ce ON c.id = ce.course_id AND ce.status = 'active'
    WHERE c.id = ? AND c.teacher_id = ?
    GROUP BY c.id
");
$course_stmt->execute([$course_id, $_SESSION['user_id']]);
$course = $course_stmt->fetch();

if (!$course) {
    header('Location: course.php');
    exit();
}

// Mavzular va ularning kontentini olish
$topics_stmt = $pdo->prepare("
    SELECT 
        ct.*,
        COUNT(DISTINCT tv.id) as videos_count,
        COUNT(DISTINCT ta.id) as assignments_count
    FROM course_topics ct
    LEFT JOIN topic_videos tv ON ct.id = tv.topic_id
    LEFT JOIN topic_assignments ta ON ct.id = ta.topic_id
    WHERE ct.course_id = ?
    GROUP BY ct.id
    ORDER BY ct.order_num ASC
");
$topics_stmt->execute([$course_id]);
$topics = $topics_stmt->fetchAll();

include '../navbar.php';
?>
<!-- Main Content -->
<div class="main-content">
    <!-- Kurs Header -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-2">
                            <li class="breadcrumb-item"><a href="course.php">Kurslar</a></li>
                            <li class="breadcrumb-item active"><?php echo htmlspecialchars($course['name']); ?></li>
                        </ol>
                    </nav>
                    <h3 class="text-color-2 mb-2"><?php echo htmlspecialchars($course['name']); ?></h3>
                    <p class="text-muted mb-3"><?php echo htmlspecialchars($course['description']); ?></p>
                    <div class="d-flex gap-3">
                        <span class="badge bg-primary">
                            <i class="fa-solid fa-chalkboard-user me-1"></i>
                            <?php echo htmlspecialchars($course['teacher_name']); ?>
                        </span>
                        <span class="badge bg-success">
                            <i class="fa-solid fa-users me-1"></i>
                            <?php echo $course['students_count']; ?> talaba
                        </span>
                        <span class="badge <?php echo $course['status'] === 'active' ? 'bg-success' : 'bg-secondary'; ?>">
                            <?php echo $course['status'] === 'active' ? 'Faol' : 'Nofaol'; ?>
                        </span>
                    </div>
                </div>
                <div>
                    <a href="course-edit.php?id=<?php echo $course_id; ?>" class="btn btn-primary">
                        <i class="fa-solid fa-pen-to-square me-2"></i>Tahrirlash
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Mavzular ro'yxati -->
    <div class="row">
        <div class="col-12">
            <h5 class="text-color-2 mb-3">
                <i class="fa-solid fa-list-ul me-2"></i>Kurs Mavzulari
            </h5>
        </div>
    </div>

    <?php if (!empty($topics)): ?>
        <div class="accordion" id="topicsAccordion">
            <?php $topic_counter = 0; ?>
            <?php foreach($topics as $topic): ?>
                <?php 
                $topic_counter++;
                $topic_id = $topic['id'];
                
                // Mavzu videolarini olish
                $videos_stmt = $pdo->prepare("SELECT * FROM topic_videos WHERE topic_id = ? ORDER BY order_num ASC");
                $videos_stmt->execute([$topic_id]);
                $videos = $videos_stmt->fetchAll();
                
                // Mavzu topshiriqlarini olish
                $assignments_stmt = $pdo->prepare("SELECT * FROM topic_assignments WHERE topic_id = ? ORDER BY order_num ASC");
                $assignments_stmt->execute([$topic_id]);
                $assignments = $assignments_stmt->fetchAll();
                ?>
                
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-header bg-white" id="heading<?php echo $topic_counter; ?>">
                        <h2 class="mb-0">
                            <button class="btn btn-link btn-block text-left d-flex justify-content-between align-items-center text-decoration-none" 
                                    type="button" 
                                    data-bs-toggle="collapse" 
                                    data-bs-target="#collapse<?php echo $topic_counter; ?>" 
                                    aria-expanded="<?php echo $topic_counter === 1 ? 'true' : 'false'; ?>">
                                <div>
                                    <span class="badge bg-primary me-2"><?php echo $topic_counter; ?></span>
                                    <strong class="text-color-2"><?php echo htmlspecialchars($topic['name']); ?></strong>
                                    <?php if($topic['description']): ?>
                                        <p class="text-muted small mb-0 mt-1"><?php echo htmlspecialchars($topic['description']); ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-info">
                                        <i class="fa-solid fa-video me-1"></i><?php echo $topic['videos_count']; ?>
                                    </span>
                                    <span class="badge bg-warning text-dark">
                                        <i class="fa-solid fa-tasks me-1"></i><?php echo $topic['assignments_count']; ?>
                                    </span>
                                    <i class="fa-solid fa-chevron-down"></i>
                                </div>
                            </button>
                        </h2>
                    </div>

                    <div id="collapse<?php echo $topic_counter; ?>" 
                         class="collapse <?php echo $topic_counter === 1 ? 'show' : ''; ?>" 
                         data-bs-parent="#topicsAccordion">
                        <div class="card-body">
                            <!-- Videolar -->
                            <?php if (!empty($videos)): ?>
                                <h6 class="text-color-2 mb-3">
                                    <i class="fa-solid fa-play-circle me-2"></i>Videolar
                                </h6>
                                <div class="list-group mb-4">
                                    <?php foreach($videos as $video): ?>
                                        <div class="list-group-item d-flex align-items-center">
                                            <div class="me-3">
                                                <div class="content-icon video-icon">
                                                    <i class="fa-solid fa-play"></i>
                                                </div>
                                            </div>
                                            <div class="flex-grow-1">
                                                <h6 class="mb-1"><?php echo htmlspecialchars($video['title']); ?></h6>
                                                <small class="text-muted">
                                                    <i class="fa-regular fa-clock me-1"></i>
                                                    <?php echo $video['duration'] ? gmdate("i:s", $video['duration']) : '00:00'; ?>
                                                </small>
                                            </div>
                                            <a href="../<?php echo htmlspecialchars($video['video_path']); ?>" 
                                               class="btn btn-sm btn-outline-primary" 
                                               target="_blank">
                                                <i class="fa-solid fa-eye"></i>
                                            </a>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <!-- Topshiriqlar -->
                            <?php if (!empty($assignments)): ?>
                                <h6 class="text-color-2 mb-3">
                                    <i class="fa-solid fa-clipboard-list me-2"></i>Topshiriqlar
                                </h6>
                                <div class="list-group">
                                    <?php 
                                    $type_icons = [
                                        'test' => 'fa-list-check',
                                        'masala' => 'fa-code',
                                        'yozma' => 'fa-pen-to-square'
                                    ];
                                    $type_names = [
                                        'test' => 'Test',
                                        'masala' => 'Masala',
                                        'yozma' => 'Yozma'
                                    ];
                                    ?>
                                    <?php foreach($assignments as $assignment): ?>
                                        <div class="list-group-item d-flex align-items-center">
                                            <div class="me-3">
                                                <div class="content-icon assignment-icon">
                                                    <i class="fa-solid <?php echo $type_icons[$assignment['type']]; ?>"></i>
                                                </div>
                                            </div>
                                            <div class="flex-grow-1">
                                                <h6 class="mb-1"><?php echo htmlspecialchars($assignment['name']); ?></h6>
                                                <small class="text-muted">
                                                    <span class="badge bg-warning text-dark me-2">
                                                        <?php echo $type_names[$assignment['type']]; ?>
                                                    </span>
                                                    <i class="fa-regular fa-clock me-1"></i>
                                                    <?php echo $assignment['time_limit']; ?> daqiqa
                                                    <i class="fa-solid fa-star ms-2 me-1"></i>
                                                    <?php echo $assignment['max_score']; ?> ball
                                                </small>
                                            </div>
                                            <a href="assignment-view.php?id=<?php echo $assignment['id']; ?>" 
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="fa-solid fa-eye"></i>
                                            </a>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <?php if (empty($videos) && empty($assignments)): ?>
                                <div class="text-center py-4 text-muted">
                                    <i class="fa-regular fa-folder-open fa-3x mb-3"></i>
                                    <p>Bu mavzuda hali kontent yo'q</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5">
                <i class="fa-solid fa-inbox fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">Hozircha mavzular qo'shilmagan</h5>
                <p class="text-muted">Kursni tahrirlash orqali mavzular qo'shing</p>
                <a href="course-edit.php?id=<?php echo $course_id; ?>" class="btn btn-primary mt-2">
                    <i class="fa-solid fa-plus me-2"></i>Mavzu Qo'shish
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
.accordion-button:not(.collapsed) {
    color: #6c5ce7;
    background-color: #f8f9fa;
}

.accordion-button::after {
    display: none;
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

.list-group-item {
    border: 1px solid #e9ecef;
    border-radius: 8px !important;
    margin-bottom: 10px;
    transition: all 0.3s;
}

.list-group-item:hover {
    border-color: #6c5ce7;
    transform: translateX(5px);
}
</style>

<?php include '../footer.php'; ?>