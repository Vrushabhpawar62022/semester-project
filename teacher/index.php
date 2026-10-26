<?php
// teacher/index.php
require_once __DIR__ . '/../includes/auth.php';
requireRole(['teacher', 'faculty']);

// Fetch teacher profile
$stmtT = $pdo->prepare("
    SELECT t.*, u.username, u.email, d.name as department_name 
    FROM teachers t 
    JOIN users u ON t.user_id = u.id 
    LEFT JOIN departments d ON t.department_id = d.id 
    WHERE t.user_id = ?
");
$stmtT->execute([$_SESSION['user_id']]);
$teacher = $stmtT->fetch();
$teacherId = $teacher ? (int)$teacher['id'] : 0;

// Fetch teacher specific & college statistics
$stats = [];
$stats['students'] = (int)$pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$stats['teachers'] = (int)$pdo->query("SELECT COUNT(*) FROM teachers")->fetchColumn();
$stats['departments'] = (int)$pdo->query("SELECT COUNT(*) FROM departments")->fetchColumn();
$stats['courses'] = (int)$pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
$stats['documents'] = (int)$pdo->query("SELECT COUNT(*) FROM documents")->fetchColumn();
$stats['notices'] = (int)$pdo->query("SELECT COUNT(*) FROM documents WHERE category = 'notice'")->fetchColumn();
$stats['exams'] = (int)$pdo->query("SELECT COUNT(*) FROM examinations WHERE exam_date >= CURDATE()")->fetchColumn();

// Doubts stats
$stmtPending = $pdo->prepare("SELECT COUNT(*) FROM student_doubts WHERE status = 'Pending' AND (teacher_id = ? OR (teacher_id IS NULL AND admin_id IS NULL))");
$stmtPending->execute([$teacherId]);
$stats['pending_doubts'] = (int)$stmtPending->fetchColumn();

$stmtMyDoubts = $pdo->prepare("SELECT COUNT(*) FROM student_doubts WHERE teacher_id = ?");
$stmtMyDoubts->execute([$teacherId]);
$stats['my_doubts'] = (int)$stmtMyDoubts->fetchColumn();

$stmtAnsweredDoubts = $pdo->prepare("SELECT COUNT(*) FROM student_doubts WHERE teacher_id = ? AND status IN ('Answered', 'Closed')");
$stmtAnsweredDoubts->execute([$teacherId]);
$stats['answered_doubts'] = (int)$stmtAnsweredDoubts->fetchColumn();

// Study materials count
$stats['study_materials'] = (int)$pdo->query("SELECT COUNT(*) FROM study_materials")->fetchColumn();
$stats['study_subjects'] = (int)$pdo->query("SELECT COUNT(*) FROM study_subjects")->fetchColumn();

// Fetch recent doubts relevant to this teacher
$stmtRecent = $pdo->prepare("
    SELECT sd.*, s.first_name, s.last_name, s.enrollment_no, s.current_semester, c.name as course_name 
    FROM student_doubts sd 
    JOIN students s ON sd.student_id = s.id 
    LEFT JOIN courses c ON s.course_id = c.id 
    WHERE sd.teacher_id = ? OR (sd.teacher_id IS NULL AND sd.admin_id IS NULL)
    ORDER BY CASE WHEN sd.status = 'Pending' THEN 1 WHEN sd.status = 'In Progress' THEN 2 ELSE 3 END, sd.created_at DESC 
    LIMIT 6
");
$stmtRecent->execute([$teacherId]);
$recentDoubts = $stmtRecent->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4 align-items-center">
    <div class="col-md-8">
        <h2 class="fw-bold mb-1"><i class="bi bi-person-workspace text-info me-2"></i>Teacher & Faculty Portal</h2>
        <p class="text-muted mb-0">
            Welcome back, <strong>Prof. <?= htmlspecialchars(($teacher['first_name'] ?? '') . ' ' . ($teacher['last_name'] ?? '')) ?: htmlspecialchars($_SESSION['username']); ?></strong>
            &bull; <?= htmlspecialchars($teacher['designation'] ?? 'Faculty') ?>
            <?= !empty($teacher['department_name']) ? ' &bull; ' . htmlspecialchars($teacher['department_name']) : '' ?>
        </p>
    </div>
    <div class="col-md-4 text-md-end mt-3 mt-md-0">
        <a href="doubts.php" class="btn btn-warning px-3 py-2 fw-semibold rounded-pill shadow-sm">
            <i class="bi bi-patch-question-fill me-1"></i>Answer Doubts
            <?php if ($stats['pending_doubts'] > 0): ?>
                <span class="badge bg-danger ms-1"><?= $stats['pending_doubts'] ?></span>
            <?php endif; ?>
        </a>
    </div>
</div>

<!-- Highlighted Doubts & Overview Row -->
<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="modern-card shadow-sm h-100 <?= $stats['pending_doubts'] > 0 ? 'border-warning' : '' ?>">
            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="card-title text-muted text-uppercase fw-bold mb-1">Student Doubts</h6>
                    <h2 class="display-6 fw-bold mb-0 text-warning"><?= $stats['pending_doubts'] ?></h2>
                    <small class="text-muted">Awaiting your response</small>
                </div>
                <div class="stat-icon text-muted">
                    <i class="bi bi-patch-question-fill text-warning fs-1"></i>
                </div>
            </div>
            <div class="card-footer border-0">
                <a href="doubts.php" class="text-decoration-none small fw-bold text-warning">Manage Doubts &rarr;</a>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="modern-card shadow-sm h-100">
            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="card-title text-muted text-uppercase fw-bold mb-1">Total Students</h6>
                    <h2 class="display-6 fw-bold mb-0 text-white"><?= $stats['students'] ?></h2>
                    <small class="text-muted">Enrolled in college</small>
                </div>
                <div class="stat-icon text-muted">
                    <i class="bi bi-people text-primary fs-1"></i>
                </div>
            </div>
            <div class="card-footer border-0">
                <a href="students.php" class="text-decoration-none small fw-bold">View Students &rarr;</a>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="modern-card shadow-sm h-100">
            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="card-title text-muted text-uppercase fw-bold mb-1">Study Materials</h6>
                    <h2 class="display-6 fw-bold mb-0 text-white"><?= $stats['study_materials'] ?></h2>
                    <small class="text-muted"><?= $stats['study_subjects'] ?> syllabus subjects</small>
                </div>
                <div class="stat-icon text-muted">
                    <i class="bi bi-journal-bookmark text-success fs-1"></i>
                </div>
            </div>
            <div class="card-footer border-0">
                <a href="study_manage.php" class="text-decoration-none small fw-bold text-success">Manage Syllabus &rarr;</a>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="modern-card shadow-sm h-100">
            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="card-title text-muted text-uppercase fw-bold mb-1">Upcoming Exams</h6>
                    <h2 class="display-6 fw-bold mb-0 text-white"><?= $stats['exams'] ?></h2>
                    <small class="text-muted">Scheduled exams</small>
                </div>
                <div class="stat-icon text-muted">
                    <i class="bi bi-pencil-square text-info fs-1"></i>
                </div>
            </div>
            <div class="card-footer border-0">
                <a href="examinations.php" class="text-decoration-none small fw-bold text-info">View Schedule &rarr;</a>
            </div>
        </div>
    </div>
</div>

<!-- Secondary Metrics Row -->
<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="modern-card shadow-sm h-100">
            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="card-title text-muted text-uppercase fw-bold mb-1">Total Doubts Handled</h6>
                    <h2 class="display-6 fw-bold mb-0 text-white"><?= $stats['my_doubts'] ?></h2>
                </div>
                <div class="stat-icon text-muted">
                    <i class="bi bi-chat-left-dots text-primary"></i>
                </div>
            </div>
            <div class="card-footer border-0">
                <span class="text-muted small"><?= $stats['answered_doubts'] ?> resolved / closed</span>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="modern-card shadow-sm h-100">
            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="card-title text-muted text-uppercase fw-bold mb-1">Active Notices</h6>
                    <h2 class="display-6 fw-bold mb-0 text-white"><?= $stats['notices'] ?></h2>
                </div>
                <div class="stat-icon text-muted">
                    <i class="bi bi-megaphone text-danger"></i>
                </div>
            </div>
            <div class="card-footer border-0">
                <a href="notices.php" class="text-decoration-none small fw-bold">View Notices &rarr;</a>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="modern-card shadow-sm h-100">
            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="card-title text-muted text-uppercase fw-bold mb-1">Timetable</h6>
                    <h2 class="display-6 fw-bold mb-0 text-white"><?= $stats['courses'] ?></h2>
                </div>
                <div class="stat-icon text-muted">
                    <i class="bi bi-calendar3 text-info"></i>
                </div>
            </div>
            <div class="card-footer border-0">
                <a href="timetable.php" class="text-decoration-none small fw-bold">Check Timetable &rarr;</a>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="modern-card shadow-sm h-100">
            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="card-title text-muted text-uppercase fw-bold mb-1">Documents</h6>
                    <h2 class="display-6 fw-bold mb-0 text-white"><?= $stats['documents'] ?></h2>
                </div>
                <div class="stat-icon text-muted">
                    <i class="bi bi-file-earmark-text text-success"></i>
                </div>
            </div>
            <div class="card-footer border-0">
                <a href="documents.php" class="text-decoration-none small fw-bold">Academic Library &rarr;</a>
            </div>
        </div>
    </div>
</div>

<!-- Recent Doubts & Quick Actions Section -->
<div class="row g-4 mb-4">
    <!-- Recent Student Doubts -->
    <div class="col-lg-8">
        <div class="modern-card shadow-sm h-100">
            <div class="card-header border-0 bg-transparent d-flex justify-content-between align-items-center p-4 pb-2">
                <div>
                    <h5 class="fw-bold mb-1 text-white">
                        <i class="bi bi-patch-question-fill text-warning me-2"></i>Student Doubts Awaiting Attention
                    </h5>
                    <p class="text-muted small mb-0">Questions asked by students to your subject or department.</p>
                </div>
                <a href="doubts.php" class="btn btn-sm btn-outline-warning rounded-pill">View All Doubts</a>
            </div>
            <div class="card-body p-4 pt-2">
                <?php if (empty($recentDoubts)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-emoji-smile fs-1 d-block mb-2 text-success opacity-75"></i>
                        <h6>No pending student doubts right now!</h6>
                        <p class="small mb-0">All student questions have been answered.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr class="text-muted small">
                                    <th>Student</th>
                                    <th>Course</th>
                                    <th>Subject & Doubt</th>
                                    <th>Status</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentDoubts as $rd): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-white"><?= htmlspecialchars($rd['first_name'] . ' ' . $rd['last_name']) ?></div>
                                            <small class="text-muted"><?= htmlspecialchars($rd['enrollment_no']) ?> &bull; Sem <?= htmlspecialchars($rd['current_semester']) ?></small>
                                        </td>
                                        <td>
                                            <span class="small"><?= htmlspecialchars($rd['course_name'] ?? 'General') ?></span>
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-light text-truncate" style="max-width: 240px;">
                                                <?= htmlspecialchars($rd['subject']) ?>
                                            </div>
                                            <small class="text-muted text-truncate d-block" style="max-width: 240px;">
                                                <?= htmlspecialchars($rd['doubt_text']) ?>
                                            </small>
                                        </td>
                                        <td>
                                            <?php if ($rd['status'] === 'Pending'): ?>
                                                <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>Pending</span>
                                            <?php elseif ($rd['status'] === 'In Progress'): ?>
                                                <span class="badge bg-info text-dark"><i class="bi bi-arrow-repeat me-1"></i>In Progress</span>
                                            <?php elseif ($rd['status'] === 'Answered'): ?>
                                                <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Answered</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary"><i class="bi bi-lock me-1"></i>Closed</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <a href="doubts.php?view=<?= $rd['id'] ?>" class="btn btn-sm btn-primary rounded-pill px-3">
                                                <i class="bi bi-reply-fill me-1"></i>Reply
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Quick Management & Teacher Profile Card -->
    <div class="col-lg-4">
        <div class="row g-4">
            <!-- Faculty Profile Card -->
            <div class="col-12">
                <div class="modern-card shadow-sm p-4">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="p-3 bg-info bg-opacity-10 rounded-circle text-info">
                            <i class="bi bi-person-workspace fs-2"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-0 text-white">Prof. <?= htmlspecialchars(($teacher['first_name'] ?? '') . ' ' . ($teacher['last_name'] ?? '')) ?: htmlspecialchars($_SESSION['username']); ?></h5>
                            <span class="badge bg-info text-dark small"><?= htmlspecialchars($teacher['designation'] ?? 'Teacher') ?></span>
                        </div>
                    </div>
                    <ul class="list-unstyled small text-muted mb-0">
                        <li class="mb-2"><strong class="text-white">Emp Code:</strong> <?= htmlspecialchars($teacher['employee_code'] ?? 'EMP-001') ?></li>
                        <li class="mb-2"><strong class="text-white">Department:</strong> <?= htmlspecialchars($teacher['department_name'] ?? 'Computer Engineering') ?></li>
                        <li class="mb-2"><strong class="text-white">Specialization:</strong> <?= htmlspecialchars($teacher['subject_specialization'] ?? 'Computer Science & AI') ?></li>
                        <li class="mb-2"><strong class="text-white">Email:</strong> <?= htmlspecialchars($teacher['email'] ?? 'teacher@example.com') ?></li>
                        <li><strong class="text-white">Phone:</strong> <?= htmlspecialchars($teacher['phone'] ?? 'N/A') ?></li>
                    </ul>
                </div>
            </div>

            <!-- Quick Management Links -->
            <div class="col-12">
                <div class="modern-card shadow-sm p-4">
                    <h6 class="fw-bold text-white mb-3"><i class="bi bi-lightning-charge text-warning me-2"></i>Quick Faculty Links</h6>
                    <div class="d-grid gap-2">
                        <a href="doubts.php" class="btn btn-outline-warning text-start">
                            <i class="bi bi-patch-question-fill me-2"></i>Student Doubts (<?= $stats['pending_doubts'] ?> pending)
                        </a>
                        <a href="students.php" class="btn btn-outline-primary text-start">
                            <i class="bi bi-people me-2"></i>Search Students Directory
                        </a>
                        <a href="study_manage.php" class="btn btn-outline-success text-start">
                            <i class="bi bi-journal-bookmark me-2"></i>Manage Syllabus & Notes
                        </a>
                        <a href="timetable.php" class="btn btn-outline-info text-start">
                            <i class="bi bi-calendar3 me-2"></i>Class Timetable Schedule
                        </a>
                        <a href="examinations.php" class="btn btn-outline-secondary text-start">
                            <i class="bi bi-pencil-square me-2"></i>Upcoming Exams
                        </a>
                        <a href="notices.php" class="btn btn-outline-secondary text-start">
                            <i class="bi bi-megaphone me-2"></i>Notices & Announcements
                        </a>
                        <a href="documents.php" class="btn btn-outline-secondary text-start">
                            <i class="bi bi-file-earmark-text me-2"></i>Academic Documents
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
