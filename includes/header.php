<?php
// includes/header.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CampusAI - Smart College Assistant</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="dark-theme">
    <nav class="navbar navbar-expand-lg sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="/">
                <i class="bi bi-mortarboard-fill me-2 text-primary"></i>CampusAI
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <?php if ($_SESSION['user_role'] === 'admin'): ?>
                            <?php
                            $adminPendingCount = 0;
                            if (isset($pdo)) {
                                try {
                                    $bStmt = $pdo->prepare("SELECT COUNT(*) FROM student_doubts WHERE status = 'Pending' AND (admin_id = ? OR admin_id IS NULL)");
                                    $bStmt->execute([$_SESSION['user_id']]);
                                    $adminPendingCount = (int)$bStmt->fetchColumn();
                                } catch (Exception $e) {}
                            }
                            ?>
                            <li class="nav-item"><a class="nav-link" href="/admin/index.php">Admin Dashboard</a></li>
                            <li class="nav-item">
                                <a class="nav-link position-relative" href="/admin/doubts.php">
                                    <i class="bi bi-question-circle me-1"></i>Student Doubts
                                    <?php if ($adminPendingCount > 0): ?>
                                        <span class="badge rounded-pill bg-danger ms-1"><?= $adminPendingCount ?></span>
                                    <?php endif; ?>
                                </a>
                            </li>
                            <li class="nav-item"><a class="nav-link" href="/admin/teachers.php"><i class="bi bi-person-workspace me-1"></i>Teachers</a></li>
                        <?php elseif ($_SESSION['user_role'] === 'teacher' || $_SESSION['user_role'] === 'faculty'): ?>
                            <?php
                            $teacherPendingCount = 0;
                            if (isset($pdo)) {
                                try {
                                    $tId = getTeacherId($_SESSION['user_id'], $pdo);
                                    $bStmt = $pdo->prepare("SELECT COUNT(*) FROM student_doubts WHERE status = 'Pending' AND (teacher_id = ? OR admin_id = ? OR (teacher_id IS NULL AND admin_id IS NULL))");
                                    $bStmt->execute([$tId, $_SESSION['user_id']]);
                                    $teacherPendingCount = (int)$bStmt->fetchColumn();
                                } catch (Exception $e) {}
                            }
                            ?>
                            <li class="nav-item"><a class="nav-link" href="/teacher/index.php"><i class="bi bi-speedometer2 me-1"></i>Teacher Dashboard</a></li>
                            <li class="nav-item">
                                <a class="nav-link position-relative" href="/teacher/doubts.php">
                                    <i class="bi bi-patch-question-fill me-1 text-warning"></i>Student Doubts
                                    <?php if ($teacherPendingCount > 0): ?>
                                        <span class="badge rounded-pill bg-danger ms-1"><?= $teacherPendingCount ?></span>
                                    <?php endif; ?>
                                </a>
                            </li>
                            <li class="nav-item"><a class="nav-link" href="/teacher/students.php"><i class="bi bi-people me-1"></i>Students</a></li>
                            <li class="nav-item"><a class="nav-link" href="/teacher/study_manage.php"><i class="bi bi-journal-bookmark me-1"></i>Study Materials</a></li>
                        <?php else: ?>
                            <li class="nav-item"><a class="nav-link" href="/student/index.php">Student Dashboard</a></li>
                            <li class="nav-item"><a class="nav-link" href="/student/chatbot.php">AI Assistant</a></li>
                            <li class="nav-item"><a class="nav-link" href="/student/doubts.php"><i class="bi bi-patch-question me-1"></i>Ask a Doubt</a></li>
                        <?php endif; ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-person-circle"></i> <?= htmlspecialchars($_SESSION['username']); ?>
                                <?php if ($_SESSION['user_role'] === 'teacher' || $_SESSION['user_role'] === 'faculty'): ?>
                                    <span class="badge bg-success ms-1 small">Teacher</span>
                                <?php elseif ($_SESSION['user_role'] === 'admin'): ?>
                                    <span class="badge bg-primary ms-1 small">Admin</span>
                                <?php else: ?>
                                    <span class="badge bg-info ms-1 small">Student</span>
                                <?php endif; ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                                <?php if ($_SESSION['user_role'] === 'student'): ?>
                                    <li><a class="dropdown-item" href="/student/profile.php">My Profile</a></li>
                                    <li><a class="dropdown-item" href="/student/doubts.php"><i class="bi bi-patch-question me-2 text-primary"></i>Ask Doubt to Teacher/Admin</a></li>
                                    <li><a class="dropdown-item" href="/student/fees.php">Fees & Payments</a></li>
                                    <li><a class="dropdown-item" href="/student/timetable.php">Timetable</a></li>
                                    <li><a class="dropdown-item" href="/student/examinations.php">Examinations</a></li>
                                    <li><a class="dropdown-item" href="/student/notices.php">Notices</a></li>
                                    <li><a class="dropdown-item" href="/student/events.php">Events</a></li>
                                    <li><a class="dropdown-item" href="/student/documents.php">Documents</a></li>
                                    <li><a class="dropdown-item" href="/student/certificates.php">Certificates</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                <?php elseif ($_SESSION['user_role'] === 'teacher' || $_SESSION['user_role'] === 'faculty'): ?>
                                    <li><a class="dropdown-item" href="/teacher/index.php"><i class="bi bi-speedometer2 me-2 text-primary"></i>Teacher Dashboard</a></li>
                                    <li><a class="dropdown-item" href="/teacher/doubts.php"><i class="bi bi-patch-question-fill me-2 text-warning"></i>Student Doubts</a></li>
                                    <li><a class="dropdown-item" href="/teacher/students.php"><i class="bi bi-people me-2 text-info"></i>Students List</a></li>
                                    <li><a class="dropdown-item" href="/teacher/study_manage.php"><i class="bi bi-journal-bookmark me-2 text-success"></i>Syllabus & Materials</a></li>
                                    <li><a class="dropdown-item" href="/teacher/documents.php"><i class="bi bi-file-earmark-text me-2"></i>Documents</a></li>
                                    <li><a class="dropdown-item" href="/teacher/timetable.php"><i class="bi bi-calendar3 me-2"></i>Timetable</a></li>
                                    <li><a class="dropdown-item" href="/teacher/examinations.php"><i class="bi bi-pencil-square me-2"></i>Examinations</a></li>
                                    <li><a class="dropdown-item" href="/teacher/notices.php"><i class="bi bi-megaphone me-2"></i>Notices & Events</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                <?php elseif ($_SESSION['user_role'] === 'admin'): ?>
                                    <li><a class="dropdown-item" href="/admin/doubts.php"><i class="bi bi-question-circle me-2 text-warning"></i>Student Doubts</a></li>
                                    <li><a class="dropdown-item" href="/admin/teachers.php"><i class="bi bi-person-workspace me-2 text-info"></i>Manage Teachers</a></li>
                                    <li><a class="dropdown-item" href="/admin/students.php"><i class="bi bi-people me-2"></i>Manage Students</a></li>
                                    <li><a class="dropdown-item" href="/admin/departments.php"><i class="bi bi-building me-2"></i>Departments & Courses</a></li>
                                    <li><a class="dropdown-item" href="/admin/manage_fees_dashboard.php"><i class="bi bi-wallet2 me-2"></i>Manage Fees</a></li>
                                    <li><a class="dropdown-item" href="/admin/examinations.php"><i class="bi bi-pencil-square me-2"></i>Examinations</a></li>
                                    <li><a class="dropdown-item" href="/admin/timetable.php"><i class="bi bi-calendar3 me-2"></i>Timetable</a></li>
                                    <li><a class="dropdown-item" href="/admin/notices.php"><i class="bi bi-megaphone me-2"></i>Notices & Circulars</a></li>
                                    <li><a class="dropdown-item" href="/admin/events.php"><i class="bi bi-calendar-event me-2 text-info"></i>Upcoming Events</a></li>
                                    <li><a class="dropdown-item" href="/admin/documents.php"><i class="bi bi-file-earmark-text me-2"></i>Documents & Syllabus</a></li>
                                    <li><a class="dropdown-item" href="/admin/faqs.php"><i class="bi bi-chat-quote me-2"></i>FAQs</a></li>
                                    <li><a class="dropdown-item" href="/admin/certificates.php"><i class="bi bi-award me-2"></i>Certificate Apps</a></li>
                                    <li><a class="dropdown-item" href="/admin/audit_logs.php"><i class="bi bi-clock-history me-2"></i>Audit Logs</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                <?php endif; ?>
                                <li><a class="dropdown-item" href="/logout.php"><i class="bi bi-box-arrow-right me-2 text-danger"></i>Logout</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="/login.php">Login</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    <div class="container mt-4">
        <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin' && basename($_SERVER['PHP_SELF']) !== 'index.php'): ?>
            <div class="mb-3">
                <a href="/admin/index.php" class="btn btn-secondary btn-sm"><i class="bi bi-arrow-left"></i> Back to Dashboard</a>
            </div>
        <?php elseif (isset($_SESSION['user_role']) && ($_SESSION['user_role'] === 'teacher' || $_SESSION['user_role'] === 'faculty') && basename($_SERVER['PHP_SELF']) !== 'index.php'): ?>
            <div class="mb-3">
                <a href="/teacher/index.php" class="btn btn-secondary btn-sm"><i class="bi bi-arrow-left"></i> Back to Teacher Dashboard</a>
            </div>
        <?php endif; ?>
