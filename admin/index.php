<?php
// admin/index.php
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');

// Fetch statistics
$stats = [];
$stats['students'] = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$stats['teachers'] = $pdo->query("SELECT COUNT(*) FROM teachers")->fetchColumn();
$stats['departments'] = $pdo->query("SELECT COUNT(*) FROM departments")->fetchColumn();
$stats['courses'] = $pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
$stats['documents'] = $pdo->query("SELECT COUNT(*) FROM documents")->fetchColumn();
$stats['notices'] = $pdo->query("SELECT COUNT(*) FROM documents WHERE category = 'notice'")->fetchColumn();
$stats['events'] = $pdo->query("SELECT COUNT(*) FROM events WHERE event_date >= CURDATE()")->fetchColumn();
$stats['exams'] = $pdo->query("SELECT COUNT(*) FROM examinations WHERE exam_date >= CURDATE()")->fetchColumn();
$stats['pending_certs'] = $pdo->query("SELECT COUNT(*) FROM certificate_applications WHERE status = 'Pending'")->fetchColumn();
$stats['pending_doubts'] = $pdo->query("SELECT COUNT(*) FROM student_doubts WHERE status = 'Pending'")->fetchColumn();
$stmtMyD = $pdo->prepare("SELECT COUNT(*) FROM student_doubts WHERE admin_id = ? AND status != 'Closed'");
$stmtMyD->execute([$_SESSION['user_id']]);
$stats['my_doubts'] = $stmtMyD->fetchColumn();

// Fetch recent doubts for dashboard
$recentDoubts = $pdo->query("
    SELECT sd.*, s.first_name, s.last_name, s.enrollment_no, c.name as course_name, u.username as admin_username 
    FROM student_doubts sd 
    JOIN students s ON sd.student_id = s.id 
    LEFT JOIN courses c ON s.course_id = c.id 
    LEFT JOIN users u ON sd.admin_id = u.id 
    ORDER BY CASE WHEN sd.status = 'Pending' THEN 1 ELSE 2 END, sd.created_at DESC 
    LIMIT 5
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2>Admin Dashboard</h2>
        <p class="text-muted">Welcome back, <?= htmlspecialchars($_SESSION['username']); ?>! Here is your college overview.</p>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="modern-card shadow-sm h-100">
            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="card-title text-muted text-uppercase fw-bold mb-1">Students</h6>
                    <h2 class="display-6 fw-bold mb-0 text-white"><?= $stats['students'] ?></h2>
                </div>
                <div class="stat-icon text-muted">
                    <i class="bi bi-people text-primary"></i>
                </div>
            </div>
            <div class="card-footer border-0">
                <a href="students.php" class="text-decoration-none small fw-bold">Manage Students &rarr;</a>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="modern-card shadow-sm h-100">
            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="card-title text-muted text-uppercase fw-bold mb-1">Teachers</h6>
                    <h2 class="display-6 fw-bold mb-0 text-white"><?= $stats['teachers'] ?></h2>
                </div>
                <div class="stat-icon text-muted">
                    <i class="bi bi-person-workspace text-info"></i>
                </div>
            </div>
            <div class="card-footer border-0">
                <a href="teachers.php" class="text-decoration-none small fw-bold text-info">Manage Teachers &rarr;</a>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="modern-card shadow-sm h-100">
            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="card-title text-muted text-uppercase fw-bold mb-1">Departments</h6>
                    <h2 class="display-6 fw-bold mb-0 text-white"><?= $stats['departments'] ?></h2>
                </div>
                <div class="stat-icon text-muted">
                    <i class="bi bi-building text-success"></i>
                </div>
            </div>
            <div class="card-footer border-0">
                <a href="departments.php" class="text-decoration-none small fw-bold">Manage Depts &rarr;</a>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="modern-card shadow-sm h-100">
            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="card-title text-muted text-uppercase fw-bold mb-1">Courses</h6>
                    <h2 class="display-6 fw-bold mb-0 text-white"><?= $stats['courses'] ?></h2>
                </div>
                <div class="stat-icon text-muted">
                    <i class="bi bi-journal-bookmark text-info"></i>
                </div>
            </div>
            <div class="card-footer border-0">
                <a href="departments.php" class="text-decoration-none small fw-bold">Manage Courses &rarr;</a>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="modern-card shadow-sm h-100">
            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="card-title text-muted text-uppercase fw-bold mb-1">Pending Certs</h6>
                    <h2 class="display-6 fw-bold mb-0 text-warning"><?= $stats['pending_certs'] ?></h2>
                </div>
                <div class="stat-icon text-muted">
                    <i class="bi bi-award text-warning"></i>
                </div>
            </div>
            <div class="card-footer border-0">
                <a href="certificates.php" class="text-decoration-none small fw-bold">Review Apps &rarr;</a>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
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
                <a href="notices.php" class="text-decoration-none small fw-bold">Manage Notices &rarr;</a>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="modern-card shadow-sm h-100">
            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="card-title text-muted text-uppercase fw-bold mb-1">Upcoming Exams</h6>
                    <h2 class="display-6 fw-bold mb-0 text-white"><?= $stats['exams'] ?></h2>
                </div>
                <div class="stat-icon text-muted">
                    <i class="bi bi-journal-text text-primary"></i>
                </div>
            </div>
            <div class="card-footer border-0">
                <a href="examinations.php" class="text-decoration-none small fw-bold">Manage Schedule &rarr;</a>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="modern-card shadow-sm h-100">
            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="card-title text-muted text-uppercase fw-bold mb-1">Upcoming Events</h6>
                    <h2 class="display-6 fw-bold mb-0 text-white"><?= $stats['events'] ?></h2>
                </div>
                <div class="stat-icon text-muted">
                    <i class="bi bi-calendar-star text-info"></i>
                </div>
            </div>
            <div class="card-footer border-0">
                <a href="events.php" class="text-decoration-none small fw-bold">Manage Events &rarr;</a>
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
                <a href="documents.php" class="text-decoration-none small fw-bold">Manage Library &rarr;</a>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="modern-card shadow-sm h-100 <?= $stats['pending_doubts'] > 0 ? 'border-warning' : '' ?>">
            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="card-title text-muted text-uppercase fw-bold mb-1">Student Doubts (Awaiting Reply)</h6>
                    <h2 class="display-6 fw-bold mb-0 text-white">
                        <?= $stats['pending_doubts'] ?>
                        <span class="fs-6 text-warning fw-normal">pending</span>
                    </h2>
                    <small class="text-muted">Questions asked by students waiting for an admin response.</small>
                </div>
                <div class="stat-icon text-muted">
                    <i class="bi bi-patch-question-fill text-warning fs-1"></i>
                </div>
            </div>
            <div class="card-footer border-0">
                <a href="doubts.php?status=pending" class="text-decoration-none small fw-bold text-warning">Answer Pending Doubts &rarr;</a>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="modern-card shadow-sm h-100">
            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="card-title text-muted text-uppercase fw-bold mb-1">Doubts Assigned To You</h6>
                    <h2 class="display-6 fw-bold mb-0 text-primary">
                        <?= $stats['my_doubts'] ?>
                        <span class="fs-6 text-muted fw-normal">active</span>
                    </h2>
                    <small class="text-muted">Doubts students specifically chose you to answer.</small>
                </div>
                <div class="stat-icon text-muted">
                    <i class="bi bi-person-check-fill text-primary fs-1"></i>
                </div>
            </div>
            <div class="card-footer border-0">
                <a href="doubts.php?scope=me" class="text-decoration-none small fw-bold text-primary">View Your Assigned Doubts &rarr;</a>
            </div>
        </div>
    </div>
</div>

<!-- Recent Student Doubts Table -->
<div class="row mb-4">
    <div class="col-12">
        <div class="modern-card shadow-sm">
            <div class="card-header border-0 bg-transparent d-flex justify-content-between align-items-center p-4 pb-0">
                <div>
                    <h5 class="mb-0 fw-bold"><i class="bi bi-question-circle text-warning me-2"></i>Recent Student Doubts</h5>
                    <small class="text-muted">Latest inquiries from students across courses</small>
                </div>
                <a href="doubts.php" class="btn btn-outline-primary btn-sm rounded-pill">View All Doubts (<?= $pdo->query("SELECT COUNT(*) FROM student_doubts")->fetchColumn() ?>) &rarr;</a>
            </div>
            <div class="card-body p-4">
                <?php if (empty($recentDoubts)): ?>
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-check-circle fs-2 text-success d-block mb-1"></i>
                        No student doubts logged yet.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-dark table-hover align-middle mb-0">
                            <thead>
                                <tr class="text-muted small">
                                    <th>Student</th>
                                    <th>Course</th>
                                    <th>Subject & Doubt</th>
                                    <th>Category</th>
                                    <th>Directed To</th>
                                    <th>Status</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentDoubts as $rd): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-white"><?= htmlspecialchars($rd['first_name'] . ' ' . $rd['last_name']) ?></div>
                                            <small class="text-muted"><?= htmlspecialchars($rd['enrollment_no']) ?></small>
                                        </td>
                                        <td>
                                            <span class="small"><?= htmlspecialchars($rd['course_name'] ?? 'N/A') ?></span>
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-light text-truncate" style="max-width: 250px;">
                                                <?= htmlspecialchars($rd['subject']) ?>
                                            </div>
                                            <small class="text-muted text-truncate d-block" style="max-width: 250px;">
                                                <?= htmlspecialchars($rd['doubt_text']) ?>
                                            </small>
                                        </td>
                                        <td>
                                            <span class="badge bg-secondary bg-opacity-50"><?= htmlspecialchars($rd['category']) ?></span>
                                        </td>
                                        <td>
                                            <?php if ($rd['admin_username']): ?>
                                                <span class="badge bg-info bg-opacity-25 text-info"><?= htmlspecialchars($rd['admin_username']) ?></span>
                                            <?php else: ?>
                                                <span class="badge bg-warning bg-opacity-25 text-warning">Any Admin</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($rd['status'] === 'Pending'): ?>
                                                <span class="badge bg-warning text-dark">Pending</span>
                                            <?php elseif ($rd['status'] === 'Answered'): ?>
                                                <span class="badge bg-success">Answered</span>
                                            <?php elseif ($rd['status'] === 'In Progress'): ?>
                                                <span class="badge bg-info text-dark">In Progress</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Closed</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <a href="doubts.php?view=<?= $rd['id'] ?>" class="btn btn-primary btn-sm rounded-pill">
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
</div>

<div class="row">
    <div class="col-md-6 mb-4">
        <div class="modern-card shadow-sm h-100">
            <div class="card-header border-0 bg-transparent text-dark">
                <h5 class="mb-0">Quick Management Links</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="doubts.php" class="btn btn-outline-warning text-start"><i class="bi bi-question-circle me-2"></i> Manage Student Doubts (<?= $stats['pending_doubts'] ?> pending)</a>
                    <a href="teachers.php" class="btn btn-outline-info text-start"><i class="bi bi-person-workspace me-2"></i> Manage Teachers & Teacher Logins</a>
                    <a href="fees.php" class="btn btn-outline-secondary text-start"><i class="bi bi-cash-coin me-2"></i> Manage Fees</a>
                    <a href="timetable.php" class="btn btn-outline-secondary text-start"><i class="bi bi-calendar3 me-2"></i> Manage Timetable</a>
                    <a href="faqs.php" class="btn btn-outline-secondary text-start"><i class="bi bi-question-circle me-2"></i> Manage FAQs (AI Knowledgebase)</a>
                    <a href="faculty.php" class="btn btn-outline-secondary text-start"><i class="bi bi-person-badge me-2"></i> Manage Faculty</a>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 mb-4">
        <div class="modern-card shadow-sm h-100">
            <div class="card-header border-0 bg-transparent text-dark">
                <h5 class="mb-0">Recent System Activity</h5>
            </div>
            <ul class="list-group list-group-flush">
                <?php
                $stmtAct = $pdo->query("SELECT a.*, u.username FROM audit_logs a JOIN users u ON a.user_id = u.id ORDER BY a.created_at DESC LIMIT 5");
                $activities = $stmtAct->fetchAll();
                if ($activities):
                    foreach ($activities as $act):
                ?>
                    <li class="list-group-item">
                        <strong><?= htmlspecialchars($act['action']) ?></strong> by <?= htmlspecialchars($act['username']) ?>
                        <br><small class="text-muted"><?= htmlspecialchars($act['details'] ?? '') ?></small>
                        <br><small class="text-muted"><?= date('M j, g:i a', strtotime($act['created_at'])) ?></small>
                    </li>
                <?php
                    endforeach;
                else:
                ?>
                    <li class="list-group-item text-muted">No recent administrative activity.</li>
                <?php endif; ?>
            </ul>
            <div class="card-footer bg-white border-0 text-center">
                <a href="audit_logs.php" class="btn btn-sm btn-link text-decoration-none">View Full Audit Log</a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
