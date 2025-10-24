<?php
require_once '../db_conn.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}
$current_page = basename($_SERVER['PHP_SELF']);

// Active class berish funksiyasi
function isActive($page)
{
    global $current_page;
    return ($current_page === $page) ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Jamshid Academy</title>
    <!-- Stylesheets -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="shortcut icon" href="../assets/images/favicon.ico" type="image/x-icon">
    <link href="../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/icons/fontawesome/css/fontawesome.min.css" rel="stylesheet">
    <link href="../assets/icons/fontawesome/css/brands.min.css" rel="stylesheet">
    <link href="../assets/icons/fontawesome/css/solid.min.css" rel="stylesheet">
    <link href="../assets/plugin/quill/quill.snow.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">

</head>

<body>
    <!-- Preloader -->
    <div id="preloader">
        <div class="spinner"></div>
    </div>
    <!-- Main Wrapper -->
    <div id="main-wrapper" class="d-flex">
        <div class="sidebar">
            <!-- Sidebar -->
            <div class="sidebar-header">
                <div class="lg-logo"><a href="dashboard.php"><img src="../assets/images/logo.png" alt="logo large"></a></div>
                <div class="sm-logo"><a href="dashboard.php"><img src="../assets/images/small-logo.png" alt="logo small"></a></div>
            </div>
            <div class="sidebar-body  custom-scrollbar">
                <ul class="sidebar-menu">
                    <li><a href="dashboard.php" class=" sidebar-link <?php echo isActive('dashboard.php'); ?>"><i class="fa-solid fa-house"></i>
                            <p>Bosh sahifa</p>
                        </a></li>
                    <?php if (isset($_SESSION['role']) && ($_SESSION['role'] === 'teacher' || $_SESSION['role'] === 'admin')): ?>
                        <li>
                            <a href="course.php" class="sidebar-link <?php echo isActive('course.php'); ?>">
                                <i class="fa-brands fa-discourse"></i>
                                <p>Kurslar</p>
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php if (isset($_SESSION['role']) && ($_SESSION['role'] === 'teacher' || $_SESSION['role'] === 'admin')): ?>
                        <li>
                            <a href="students.php" class="sidebar-link <?php echo isActive('students.php'); ?>">
                                <i class="fa-solid fa-user"></i>
                                <p>Talabalar</p>
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php if (isset($_SESSION['role']) && ($_SESSION['role'] === 'teacher' || $_SESSION['role'] === 'admin')): ?>
                        <li>
                            <a href="#" class="sidebar-link submenu-parent <?php echo (in_array($current_page, ['test-upload.php', 'test-statistics.php'])) ? 'active' : ''; ?>">
                                <i class="fa-solid fa-list"></i>
                                <p>Nazorat test <i class="fa-solid fa-chevron-right right-icon"></i></p>
                            </a>
                            <ul class="sidebar-submenu">
                                <li>
                                    <a href="test-upload.php" class="submenu-link <?php echo isActive('test-upload.php'); ?>">
                                        <i class="fa-solid fa-circle me-4 font-size-12"></i>
                                        <p class="m-0">Testni yuklash</p>
                                    </a>
                                </li>
                                <li>
                                    <a href="test-statistics.php" class="submenu-link <?php echo isActive('test-statistics.php'); ?>">
                                        <i class="fa-solid fa-circle me-4 font-size-12"></i>
                                        <p class="m-0">Statistika</p>
                                    </a>
                                </li>
                            </ul>
                        </li>
                    <?php endif; ?>

                    <!-- O'qituvchilar (Faqat Admin uchun) -->
                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                        <li>
                            <a href="teacher.php" class="sidebar-link <?php echo isActive('teacher.php'); ?>">
                                <i class="fa-solid fa-chalkboard-user"></i>
                                <p>O'qituvchilar</p>
                            </a>
                        </li>
                    <?php endif; ?>

                </ul>
            </div>
        </div>
        <!-- Content Wrapper -->
        <div class="content-wrapper">
            <!-- Header -->
            <div class="header d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center">
                    <div class="collapse-sidebar me-3 d-none d-lg-block text-color-1"><span><i class="fa-solid fa-bars font-size-24"></i></span></div>
                    <div class="menu-toggle me-3 d-block d-lg-none text-color-1"><span><i class="fa-solid fa-bars font-size-24"></i></span></div>
                    <div class="d-none d-md-block d-lg-block">
                        <div class="input-group flex-nowrap">
                            <span class="input-group-text bg-white " id="addon-wrapping"><i class="fa-solid search-icon fa-magnifying-glass text-color-1"></i></span>
                            <input type="text" class="form-control search-input border-l-none ps-0" placeholder="Search anything" aria-label="Username" aria-describedby="addon-wrapping">
                        </div>
                    </div>
                </div>
                <div class="d-flex align-items-center">
                    <ul class="nav d-flex align-items-center">
                        <!-- Messages Dropdown -->
                        <li class="nav-item me-2-5">
                            <a href="#" class="text-color-1 position-relative" role="button"
                                data-bs-toggle="dropdown"
                                data-bs-offset="0,0"
                                aria-expanded="false">
                                <i class="fa-regular fa-message font-size-24"></i>
                            </a>
                            <div class="dropdown-menu dropdown-menu-end mt-4">
                                <div id="chatmessage" class="h-380 scroll-y p-3 custom-scrollbar">
                                    <!-- Chat Timeline -->
                                    <ul class="timeline">
                                        <!-- Item 1 -->
                                        <li>
                                            <div class="timeline-panel">
                                                <div class="media me-2">
                                                    <img alt="image" width="50" src="../assets/images/avatar-1.jpg">
                                                </div>
                                                <div class="media-body">
                                                    <h6 class="mb-1">We talked about a project...</h6>
                                                    <small class="d-block"><i class="fa-solid fa-clock"></i> 30 min ago</small>
                                                </div>
                                            </div>
                                        </li>
                                        <!-- Item 2 -->
                                        <li>
                                            <div class="timeline-panel">
                                                <div class="media me-2">
                                                    <img alt="image" width="50" src="../assets/images/avatar-2.jpg">
                                                </div>
                                                <div class="media-body">
                                                    <h6 class="mb-1">You sent an email to the client...</h6>
                                                    <small class="d-block"><i class="fa-solid fa-clock"></i> 1 hour ago</small>
                                                </div>
                                            </div>
                                        </li>
                                        <!-- Item 3 -->
                                        <li>
                                            <div class="timeline-panel">
                                                <div class="media me-2">
                                                    <img alt="image" width="50" src="../assets/images/avatar-3.jpg">
                                                </div>
                                                <div class="media-body">
                                                    <h6 class="mb-1">Meeting with the design team...</h6>
                                                    <small class="d-block"><i class="fa-solid fa-clock"></i> 2 hours ago</small>
                                                </div>
                                            </div>
                                        </li>
                                        <!-- Item 4 -->
                                        <li>
                                            <div class="timeline-panel">
                                                <div class="media me-2">
                                                    <img alt="image" width="50" src="../assets/images/avatar-4.jpg">
                                                </div>
                                                <div class="media-body">
                                                    <h6 class="mb-1">Reviewed the project documents...</h6>
                                                    <small class="d-block"><i class="fa-solid fa-clock"></i> Yesterday</small>
                                                </div>
                                            </div>
                                        </li>
                                        <!-- Item 5 -->
                                        <li>
                                            <div class="timeline-panel">
                                                <div class="media me-2">
                                                    <img alt="image" width="50" src="../assets/images/avatar-5.jpg">
                                                </div>
                                                <div class="media-body">
                                                    <h6 class="mb-1">Finalized the project timeline...</h6>
                                                    <small class="d-block"><i class="fa-solid fa-clock"></i> 2 days ago</small>
                                                </div>
                                            </div>
                                        </li>
                                    </ul>
                                </div>
                                <a class="all-notification" href="#">See all message <i class="fas fa-arrow-right"></i></a>
                            </div>
                        </li>
                        <!-- Notifications Dropdown -->
                        <li class="nav-item me-2-5">
                            <a href="#" class="text-color-1 notification"
                                role="button"
                                data-bs-toggle="dropdown"
                                data-bs-offset="0,0"
                                aria-expanded="false">
                                <i class="fa-regular fa-bell font-size-24"></i>
                                <div class="marker"></div>
                            </a>
                            <div class="dropdown-menu dropdown-menu-end mt-4">
                                <div id="Notification" class="h-380 scroll-y p-3 custom-scrollbar">
                                    <!-- Notifications Timeline -->
                                    <ul class="timeline">
                                        <li>
                                            <div class="timeline-panel">
                                                <div class="media me-2">
                                                    <img alt="image" width="50" src="../assets/images/profile.png">
                                                </div>
                                                <div class="media-body">
                                                    <h6 class="mb-1">Dr Smith uploaded a new report</h6>
                                                    <small class="d-block">10 December 2023 - 08:15 AM</small>
                                                </div>
                                            </div>
                                        </li>
                                        <li>
                                            <div class="timeline-panel">
                                                <div class="media me-2 media-info">
                                                    AP
                                                </div>
                                                <div class="media-body">
                                                    <h6 class="mb-1">New Appointment Scheduled</h6>
                                                    <small class="d-block">10 December 2023 - 09:45 AM</small>
                                                </div>
                                            </div>
                                        </li>
                                        <li>
                                            <div class="timeline-panel">
                                                <div class="media me-2 media-success">
                                                    <i class="fa fa-check-circle"></i>
                                                </div>
                                                <div class="media-body">
                                                    <h6 class="mb-1">Patient checked in at reception</h6>
                                                    <small class="d-block">10 December 2023 - 10:20 AM</small>
                                                </div>
                                            </div>
                                        </li>
                                        <li>
                                            <div class="timeline-panel">
                                                <div class="media me-2">
                                                    <img alt="image" width="50" src="../assets/images/profile.png">
                                                </div>
                                                <div class="media-body">
                                                    <h6 class="mb-1">Dr Alice shared a prescription</h6>
                                                    <small class="d-block">10 December 2023 - 11:00 AM</small>
                                                </div>
                                            </div>
                                        </li>
                                        <li>
                                            <div class="timeline-panel">
                                                <div class="media me-2 media-danger">
                                                    EM
                                                </div>
                                                <div class="media-body">
                                                    <h6 class="mb-1">Emergency Alert: Critical Patient</h6>
                                                    <small class="d-block">10 December 2023 - 11:30 AM</small>
                                                </div>
                                            </div>
                                        </li>
                                        <li>
                                            <div class="timeline-panel">
                                                <div class="media me-2 media-primary">
                                                    <i class="fa fa-calendar-alt"></i>
                                                </div>
                                                <div class="media-body">
                                                    <h6 class="mb-1">Next Appointment Reminder</h6>
                                                    <small class="d-block">10 December 2023 - 12:00 PM</small>
                                                </div>
                                            </div>
                                        </li>
                                    </ul>

                                </div>
                                <a class="all-notification" href="#">See all notifications <i class="fas fa-arrow-right"></i></a>
                            </div>
                        </li>
                        <!-- User Profile -->
                        <li class="nav-item dropdown user-profile">
                            <a href="#" class="d-flex align-items-center dropdown-toggle text-decoration-none"
                                id="userDropdown"
                                role="button"
                                data-bs-toggle="dropdown"
                                aria-expanded="false">
                                <span class="user-avatar me-0 me-lg-3">
                                    <?php
                                    // Ismning birinchi harfi
                                    if (isset($_SESSION['full_name'])) {
                                        echo strtoupper(substr($_SESSION['full_name'], 0, 1));
                                    } else {
                                        echo 'A';
                                    }
                                    ?>
                                </span>
                                <div class="d-none d-lg-block">
                                    <span class="d-block auth-role">
                                        <?php
                                        if (isset($_SESSION['role'])) {
                                            if ($_SESSION['role'] === 'teacher') {
                                                echo "Ustoz";
                                            } elseif ($_SESSION['role'] === 'student') {
                                                echo "O'quvchi";
                                            } else {
                                                echo "Admin";
                                            }
                                        } else {
                                            echo "Foydalanuvchi";
                                        }
                                        ?>
                                    </span>
                                    <span class="auth-name">
                                        <?php
                                        echo isset($_SESSION['full_name']) ? htmlspecialchars($_SESSION['full_name']) : "Foydalanuvchi";
                                        ?>
                                    </span>
                                    <span class="ms-2 text-color-1 text-size-sm">
                                        <i class="fa-solid fa-angle-down"></i>
                                    </span>
                                </div>
                            </a>

                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                                <li>
                                    <a class="dropdown-item" href="profile.php">
                                        <i class="fa-solid fa-user me-2"></i> Profil
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="settings.php">
                                        <i class="fa-solid fa-gear me-2"></i> Sozlamalar
                                    </a>
                                </li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li>
                                    <?php
                                    // Logout yo'lini aniqlash
                                    $current_dir = basename(dirname($_SERVER['PHP_SELF']));
                                    $logout_path = 'logout.php';
                                    ?>
                                    <a class="dropdown-item text-danger" href="<?php echo $logout_path; ?>">
                                        <i class="fa-solid fa-right-from-bracket me-2"></i> Chiqish
                                    </a>
                                </li>
                            </ul>
                        </li>
                    </ul>
                </div>
            </div>