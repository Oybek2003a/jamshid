<?php
session_start();
require_once '../db_conn.php';

require_teacher();

// Assignment ID ni olish
$assignment_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Topshiriq ma'lumotlarini olish
$assignment_stmt = $pdo->prepare("
    SELECT 
        ta.*,
        ct.name as topic_name,
        c.name as course_name,
        c.id as course_id,
        COUNT(DISTINCT ts.id) as submissions_count,
        AVG(ts.score) as average_score
    FROM topic_assignments ta
    LEFT JOIN course_topics ct ON ta.topic_id = ct.id
    LEFT JOIN courses c ON ct.course_id = c.id
    LEFT JOIN assignment_submissions ts ON ta.id = ts.assignment_id
    WHERE ta.id = ? AND c.teacher_id = ?
    GROUP BY ta.id
");
$assignment_stmt->execute([$assignment_id, $_SESSION['user_id']]);
$assignment = $assignment_stmt->fetch();

if (!$assignment) {
    header('Location: course.php');
    exit();
}

// Topshiriqqa topshirilgan ishlarni olish
$submissions_stmt = $pdo->prepare("
    SELECT 
        ts.*,
        u.full_name as student_name
    FROM assignment_submissions ts
    LEFT JOIN users u ON ts.student_id = u.id
    WHERE ts.assignment_id = ?
    ORDER BY ts.submitted_at DESC
");
$submissions_stmt->execute([$assignment_id]);
$submissions = $submissions_stmt->fetchAll();

include '../navbar.php';
?>

<!-- Main Content -->
<div class="main-content">
    <!-- Topshiriq haqida ma'lumot -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-2">
                            <li class="breadcrumb-item"><a href="course.php">Kurslar</a></li>
                            <li class="breadcrumb-item"><a href="course-view.php?id=<?php echo $assignment['course_id']; ?>"><?php echo htmlspecialchars($assignment['course_name']); ?></a></li>
                            <li class="breadcrumb-item active"><?php echo htmlspecialchars($assignment['name']); ?></li>
                        </ol>
                    </nav>
                    <h3 class="text-color-2 mb-2"><?php echo htmlspecialchars($assignment['name']); ?></h3>
                    <p class="text-muted mb-3"><?php echo htmlspecialchars($assignment['description']); ?></p>
                    <div class="d-flex gap-3 flex-wrap">
                        <span class="badge bg-warning text-dark">
                            <i class="fa-solid <?php 
                                echo match($assignment['type']) {
                                    'test' => 'fa-list-check',
                                    'masala' => 'fa-code',
                                    'yozma' => 'fa-pen-to-square',
                                    default => 'fa-clipboard-list'
                                }; 
                            ?> me-1"></i>
                            <?php 
                                echo match($assignment['type']) {
                                    'test' => 'Test',
                                    'masala' => 'Masala',
                                    'yozma' => 'Yozma Topshiriq',
                                    default => 'Topshiriq'
                                }; 
                            ?>
                        </span>
                        <span class="badge bg-info">
                            <i class="fa-regular fa-clock me-1"></i>
                            <?php echo $assignment['time_limit']; ?> daqiqa
                        </span>
                        <span class="badge bg-success">
                            <i class="fa-solid fa-star me-1"></i>
                            <?php echo $assignment['max_score']; ?> ball
                        </span>
                        <span class="badge bg-secondary">
                            <i class="fa-solid fa-percent me-1"></i>
                            O'tish bali: <?php echo $assignment['pass_score']; ?>%
                        </span>
                    </div>
                </div>
                <div>
                    <button class="btn btn-primary" onclick="editAssignment()">
                        <i class="fa-solid fa-pen-to-square me-2"></i>Tahrirlash
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistika -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="text-color-2 mb-3">
                        <i class="fa-solid fa-users me-2"></i>Topshirilgan Ishlar
                    </h6>
                    <h3 class="text-color-2"><?php echo $assignment['submissions_count']; ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="text-color-2 mb-3">
                        <i class="fa-solid fa-chart-line me-2"></i>O'rtacha Ball
                    </h6>
                    <h3 class="text-color-2">
                        <?php echo $assignment['average_score'] ? round($assignment['average_score'], 1) : 0; ?>
                    </h3>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="text-color-2 mb-3">
                        <i class="fa-solid fa-trophy me-2"></i>O'tish Foizi
                    </h6>
                    <h3 class="text-color-2">
                        <?php 
                        if ($assignment['submissions_count'] > 0) {
                            $passed_count = array_filter($submissions, function($s) use ($assignment) {
                                return ($s['score'] / $assignment['max_score'] * 100) >= $assignment['pass_score'];
                            });
                            echo round(count($passed_count) / count($submissions) * 100);
                        } else {
                            echo 0;
                        }
                        ?>%
                    </h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Topshirilgan ishlar jadvali -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white">
            <h5 class="card-title mb-0 text-color-2">
                <i class="fa-solid fa-list-check me-2"></i>Topshirilgan Ishlar
            </h5>
        </div>
        <div class="card-body p-0">
            <?php if (!empty($submissions)): ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Talaba</th>
                                <th>Ball</th>
                                <th>Status</th>
                                <th>Topshirilgan Vaqt</th>
                                <th class="text-center">Amallar</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($submissions as $submission): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($submission['student_name']); ?></td>
                                    <td>
                                        <strong><?php echo $submission['score']; ?></strong>
                                        <small class="text-muted">/ <?php echo $assignment['max_score']; ?></small>
                                    </td>
                                    <td>
                                        <?php 
                                        $percentage = ($submission['score'] / $assignment['max_score']) * 100;
                                        if ($percentage >= $assignment['pass_score']):
                                        ?>
                                            <span class="badge bg-success">O'tdi</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">O'tmadi</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo format_date($submission['submitted_at']); ?></td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-info me-1" onclick="viewSubmission(<?php echo $submission['id']; ?>)">
                                            <i class="fa-solid fa-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-primary" onclick="gradeSubmission(<?php echo $submission['id']; ?>)">
                                            <i class="fa-solid fa-check"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fa-regular fa-folder-open fa-3x text-muted mb-3"></i>
                    <p class="text-muted mb-0">Hali topshirilgan ishlar yo'q</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Topshiriqni tahrirlash
function editAssignment() {
    // TODO: Implement assignment editing
    alert('Topshiriqni tahrirlash funksiyasi ishlab chiqilmoqda...');
}

// Topshirilgan ishni ko'rish
function viewSubmission(submissionId) {
    // TODO: Implement submission viewing
    alert('Topshirilgan ishni ko\'rish funksiyasi ishlab chiqilmoqda...');
}

// Bahoni o'zgartirish
function gradeSubmission(submissionId) {
    // TODO: Implement submission grading
    alert('Baholash funksiyasi ishlab chiqilmoqda...');
}
</script>

<?php include '../footer.php'; ?>