<?php
// student/index.php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('student');

$studentId = getStudentId($_SESSION['user_id'], $pdo);

// Fetch student specific data
$stmt = $pdo->prepare("
    SELECT s.*, c.name as course_name, d.name as department_name, c.department_id 
    FROM students s 
    LEFT JOIN courses c ON s.course_id = c.id 
    LEFT JOIN departments d ON c.department_id = d.id 
    WHERE s.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$student = $stmt->fetch();

if ($student) {
    // Fee status
    $stmtFee = $pdo->prepare("SELECT SUM(total_amount - paid_amount) as outstanding FROM fees WHERE student_id = ?");
    $stmtFee->execute([$student['id']]);
    $fee = $stmtFee->fetch();
    $outstandingFee = $fee['outstanding'] ?? 0;

    // Upcoming exams
    $stmtExams = $pdo->prepare("SELECT COUNT(*) FROM examinations WHERE course_id = ? AND semester = ? AND exam_date >= CURDATE()");
    $stmtExams->execute([$student['course_id'], $student['current_semester']]);
    $upcomingExamsCount = $stmtExams->fetchColumn();

    // Today's timetable
    $dayOfWeek = date('l');
    $stmtTimetable = $pdo->prepare("SELECT COUNT(*) FROM timetable WHERE course_id = ? AND semester = ? AND day_of_week = ? AND status = 'published'");
    $stmtTimetable->execute([$student['course_id'], $student['current_semester'], $dayOfWeek]);
    $todaysClassesCount = $stmtTimetable->fetchColumn();

    // Recent events
    $eventsCount = $pdo->query("SELECT COUNT(*) FROM events WHERE event_date >= NOW()")->fetchColumn();

    // Unread notices (just a simple count for now since we don't track read status yet)
    $year = ceil($student['current_semester'] / 2);
    $stmtNotices = $pdo->prepare("SELECT COUNT(*) FROM documents WHERE category = 'notice' 
                                  AND publish_date <= NOW() 
                                  AND (expiry_date IS NULL OR expiry_date > NOW())
                                  AND (target_department_id IS NULL OR target_department_id = ?)
                                  AND (target_year IS NULL OR target_year = ?)
                                  AND (target_semester IS NULL OR target_semester = ?)");
    $stmtNotices->execute([$student['department_id'] ?? null, $year, $student['current_semester']]);
    $noticesCount = $stmtNotices->fetchColumn();

    // Pending certificates
    $stmtCerts = $pdo->prepare("SELECT COUNT(*) FROM certificate_applications WHERE student_id = ? AND status = 'Pending'");
    $stmtCerts->execute([$student['id']]);
    $pendingCertsCount = $stmtCerts->fetchColumn();

    // Student doubts
    $stmtDoubts = $pdo->prepare("SELECT COUNT(*) as total, SUM(CASE WHEN status='Pending' THEN 1 ELSE 0 END) as pending, SUM(CASE WHEN status IN ('Answered', 'In Progress') THEN 1 ELSE 0 END) as answered FROM student_doubts WHERE student_id = ?");
    $stmtDoubts->execute([$student['id']]);
    $doubtsStats = $stmtDoubts->fetch();
    $studentDoubtsTotal = (int)($doubtsStats['total'] ?? 0);
    $studentDoubtsPending = (int)($doubtsStats['pending'] ?? 0);
    $studentDoubtsAnswered = (int)($doubtsStats['answered'] ?? 0);
} else {
    $outstandingFee = $upcomingExamsCount = $todaysClassesCount = $eventsCount = $noticesCount = $pendingCertsCount = $studentDoubtsTotal = $studentDoubtsPending = $studentDoubtsAnswered = 0;
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2>Student Dashboard</h2>
        <p class="text-muted">
            Welcome back, <strong><?= htmlspecialchars($student['first_name'] ?? $_SESSION['username']) ?></strong>! 
            <br>
            <small><?= date('l, F j, Y') ?></small>
        </p>
    </div>
</div>

<?php if ($student): ?>
<div class="row mb-4">
    <div class="col-md-12">
        <div class="modern-card hero-card shadow-sm border-0 text-white">
            <div class="card-body p-4 p-md-5">
                <div class="row align-items-center position-relative" style="z-index: 1;">
                    <div class="col-md-8">
                        <h3 class="mb-2 fw-bold"><?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?></h3>
                        <p class="mb-0 opacity-75">
                            <strong>ID:</strong> <?= htmlspecialchars($student['enrollment_no']) ?> | 
                            <strong>Course:</strong> <?= htmlspecialchars($student['course_name'] ?? 'N/A') ?> | 
                            <strong>Dept:</strong> <?= htmlspecialchars($student['department_name'] ?? 'N/A') ?> | 
                            <strong>Semester:</strong> <?= htmlspecialchars($student['current_semester']) ?>
                        </p>
                    </div>
                    <div class="col-md-5 text-md-end mt-3 mt-md-0 d-flex flex-wrap gap-2 justify-content-md-end">
                        <a href="/student/chatbot.php" class="btn btn-light px-3 py-2 text-primary fw-bold rounded-pill">
                            <i class="bi bi-robot me-1"></i>Ask CampusAI
                        </a>
                        <a href="/student/doubts.php" class="btn btn-outline-light px-3 py-2 fw-bold rounded-pill">
                            <i class="bi bi-patch-question me-1"></i>Ask an Admin
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="modern-card shadow-sm h-100">
            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="card-title text-muted text-uppercase fw-bold mb-1">Fee Status</h6>
                    <h2 class="display-6 fw-bold mb-0 <?= $outstandingFee > 0 ? 'text-danger' : 'text-success' ?>">
                        <?= $outstandingFee > 0 ? '₹' . number_format($outstandingFee, 2) : 'All Clear' ?>
                    </h2>
                </div>
                <div class="stat-icon text-muted">
                    <i class="bi bi-wallet2 text-danger"></i>
                </div>
            </div>
            <div class="card-footer border-0">
                <a href="/student/fees.php" class="text-decoration-none small fw-bold">View Details &rarr;</a>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="modern-card shadow-sm h-100">
            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="card-title text-muted text-uppercase fw-bold mb-1">Upcoming Exams</h6>
                    <h2 class="display-6 fw-bold mb-0 text-white"><?= $upcomingExamsCount ?></h2>
                </div>
                <div class="stat-icon text-muted">
                    <i class="bi bi-journal-text text-primary"></i>
                </div>
            </div>
            <div class="card-footer border-0">
                <a href="/student/examinations.php" class="text-decoration-none small fw-bold">View Schedule &rarr;</a>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="modern-card shadow-sm h-100">
            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="card-title text-muted text-uppercase fw-bold mb-1">Today's Classes</h6>
                    <h2 class="display-6 fw-bold mb-0 text-white"><?= $todaysClassesCount ?></h2>
                </div>
                <div class="stat-icon text-muted">
                    <i class="bi bi-calendar-event text-success"></i>
                </div>
            </div>
            <div class="card-footer border-0">
                <a href="/student/timetable.php" class="text-decoration-none small fw-bold">View Timetable &rarr;</a>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="modern-card shadow-sm h-100">
            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="card-title text-muted text-uppercase fw-bold mb-1">Notices</h6>
                    <h2 class="display-6 fw-bold mb-0 text-white"><?= $noticesCount ?></h2>
                </div>
                <div class="stat-icon text-muted">
                    <i class="bi bi-megaphone text-warning"></i>
                </div>
            </div>
            <div class="card-footer border-0">
                <a href="/student/notices.php" class="text-decoration-none small fw-bold">View Notices &rarr;</a>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="modern-card shadow-sm h-100">
            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="card-title text-muted text-uppercase fw-bold mb-1">Pending Certificates</h6>
                    <h2 class="display-6 fw-bold mb-0 text-warning"><?= $pendingCertsCount ?></h2>
                </div>
                <div class="stat-icon text-muted">
                    <i class="bi bi-award text-info"></i>
                </div>
            </div>
            <div class="card-footer border-0">
                <a href="/student/certificates.php" class="text-decoration-none small fw-bold">Manage Applications &rarr;</a>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="modern-card shadow-sm h-100">
            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="card-title text-muted text-uppercase fw-bold mb-1">Upcoming Events</h6>
                    <h2 class="display-6 fw-bold mb-0 text-info"><?= $eventsCount ?></h2>
                </div>
                <div class="stat-icon text-muted">
                    <i class="bi bi-calendar-star text-danger"></i>
                </div>
            </div>
            <div class="card-footer border-0">
                <a href="/student/events.php" class="text-decoration-none small fw-bold">Explore Events &rarr;</a>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="modern-card shadow-sm h-100">
            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="card-title text-muted text-uppercase fw-bold mb-1">My Doubts</h6>
                    <h2 class="display-6 fw-bold mb-0 text-white">
                        <?= $studentDoubtsTotal ?>
                        <?php if ($studentDoubtsPending > 0): ?>
                            <span class="fs-6 badge bg-warning text-dark align-middle ms-1"><?= $studentDoubtsPending ?> pending</span>
                        <?php elseif ($studentDoubtsAnswered > 0): ?>
                            <span class="fs-6 badge bg-success text-white align-middle ms-1"><?= $studentDoubtsAnswered ?> answered</span>
                        <?php endif; ?>
                    </h2>
                </div>
                <div class="stat-icon text-muted">
                    <i class="bi bi-patch-question text-warning"></i>
                </div>
            </div>
            <div class="card-footer border-0">
                <a href="/student/doubts.php" class="text-decoration-none small fw-bold">Ask & Manage Doubts &rarr;</a>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6 mb-4">
        <div class="modern-card shadow-sm h-100">
            <div class="card-header border-0 bg-transparent text-dark">
                <h5 class="mb-0">Recent Activity</h5>
            </div>
            <ul class="list-group list-group-flush">
                <?php
                $stmtAct = $pdo->prepare("SELECT * FROM student_activity_logs WHERE student_id = ? ORDER BY created_at DESC LIMIT 5");
                $stmtAct->execute([$student['id']]);
                $activities = $stmtAct->fetchAll();
                if ($activities):
                    foreach ($activities as $act):
                ?>
                    <li class="list-group-item">
                        <strong><?= htmlspecialchars($act['activity_type']) ?></strong>
                        <p class="mb-0 small text-muted"><?= htmlspecialchars($act['description']) ?></p>
                        <small class="text-muted"><?= date('M j, g:i a', strtotime($act['created_at'])) ?></small>
                    </li>
                <?php
                    endforeach;
                else:
                ?>
                    <li class="list-group-item text-muted">No recent activity.</li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
    
    <div class="col-md-6 mb-4">
        <div class="modern-card shadow-sm h-100">
            <div class="card-header border-0 bg-transparent text-dark">
                <h5 class="mb-0">Recent Documents</h5>
            </div>
            <ul class="list-group list-group-flush">
                <?php
                $docs = $pdo->query("SELECT * FROM documents ORDER BY created_at DESC LIMIT 5")->fetchAll();
                if ($docs):
                    foreach ($docs as $doc):
                ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <i class="bi bi-file-earmark-text text-primary me-2"></i>
                            <?= htmlspecialchars($doc['title']) ?>
                        </div>
                        <a href="/student/documents.php" class="badge bg-secondary rounded-pill text-decoration-none">View</a>
                    </li>
                <?php
                    endforeach;
                else:
                ?>
                    <li class="list-group-item text-muted">No documents available.</li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</div>
<?php else: ?>
    <div class="alert alert-warning">
        Your student profile has not been fully configured by the administration yet.
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
