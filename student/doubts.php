<?php
// student/doubts.php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('student');

$studentId = getStudentId($_SESSION['user_id'], $pdo);

// Fetch student profile info
$stmtStud = $pdo->prepare("
    SELECT s.*, u.email, c.name as course_name, d.name as department_name 
    FROM students s 
    JOIN users u ON s.user_id = u.id 
    LEFT JOIN courses c ON s.course_id = c.id 
    LEFT JOIN departments d ON c.department_id = d.id 
    WHERE s.id = ?
");
$stmtStud->execute([$studentId]);
$student = $stmtStud->fetch();

$success = '';
$error = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'ask_doubt') {
        $subject = trim($_POST['subject'] ?? '');
        $category = trim($_POST['category'] ?? 'General');
        $priority = trim($_POST['priority'] ?? 'Medium');
        $doubt_text = trim($_POST['doubt_text'] ?? '');
        $target = trim($_POST['target_recipient'] ?? '');

        $admin_id = null;
        $teacher_id = null;

        if (strpos($target, 'teacher_') === 0) {
            $tId = (int)str_replace('teacher_', '', $target);
            $checkTeacher = $pdo->prepare("SELECT id, user_id, first_name, last_name FROM teachers WHERE id = ? AND status = 'active'");
            $checkTeacher->execute([$tId]);
            $selTeacher = $checkTeacher->fetch();
            if ($selTeacher) {
                $teacher_id = $selTeacher['id'];
            }
        } elseif (strpos($target, 'admin_') === 0) {
            $aId = (int)str_replace('admin_', '', $target);
            $checkAdmin = $pdo->prepare("SELECT id, username FROM users WHERE id = ? AND role = 'admin'");
            $checkAdmin->execute([$aId]);
            $selAdmin = $checkAdmin->fetch();
            if ($selAdmin) {
                $admin_id = $selAdmin['id'];
            }
        } elseif (!empty($_POST['teacher_id'])) {
            $teacher_id = (int)$_POST['teacher_id'];
        } elseif (!empty($_POST['admin_id'])) {
            $admin_id = (int)$_POST['admin_id'];
        }

        if (empty($subject) || empty($doubt_text)) {
            $error = "Please fill in both the subject and the details of your doubt.";
        } else {
            try {
                $stmtInsert = $pdo->prepare("
                    INSERT INTO student_doubts (student_id, admin_id, teacher_id, subject, category, priority, doubt_text, status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending')
                ");
                $stmtInsert->execute([$studentId, $admin_id, $teacher_id, $subject, $category, $priority, $doubt_text]);
                $doubtId = $pdo->lastInsertId();

                logStudentActivity($studentId, 'Asked Doubt', "Subject: $subject (#$doubtId)", $pdo);

                // Build notification
                $studentName = $student['first_name'] . ' ' . $student['last_name'];
                $rollNo = $student['enrollment_no'];
                $notifMsg = "Student {$studentName} ({$rollNo}) asked a new doubt: '{$subject}'";

                if ($teacher_id) {
                    $tUserStmt = $pdo->prepare("SELECT user_id, first_name, last_name FROM teachers WHERE id = ?");
                    $tUserStmt->execute([$teacher_id]);
                    $tUser = $tUserStmt->fetch();
                    if ($tUser) {
                        sendNotification($pdo, $tUser['user_id'], "New Student Doubt Assigned", $notifMsg, 'Doubt');
                        $_SESSION['flash_success'] = "Your doubt has been submitted to Prof. {$tUser['first_name']} {$tUser['last_name']} successfully!";
                    }
                } elseif ($admin_id) {
                    sendNotification($pdo, $admin_id, "New Student Doubt Assigned", $notifMsg, 'Doubt');
                    $_SESSION['flash_success'] = "Your doubt has been submitted to College Administration successfully!";
                } else {
                    // Notify all admins if general helpdesk
                    $allAdmins = $pdo->query("SELECT id FROM users WHERE role = 'admin'")->fetchAll(PDO::FETCH_COLUMN);
                    foreach ($allAdmins as $admId) {
                        sendNotification($pdo, $admId, "New Student Doubt (General)", $notifMsg, 'Doubt');
                    }
                    $_SESSION['flash_success'] = "Your doubt has been submitted to the College Helpdesk successfully!";
                }

                header("Location: doubts.php?view=" . $doubtId);
                exit;
            } catch (PDOException $e) {
                $error = "Failed to submit doubt: " . $e->getMessage();
            }
        }
    } elseif ($_POST['action'] === 'reply_doubt') {
        $doubt_id = (int)($_POST['doubt_id'] ?? 0);
        $reply_text = trim($_POST['reply_text'] ?? '');

        if ($doubt_id > 0 && !empty($reply_text)) {
            // Verify ownership
            $checkDoubt = $pdo->prepare("SELECT id, admin_id, teacher_id, subject FROM student_doubts WHERE id = ? AND student_id = ?");
            $checkDoubt->execute([$doubt_id, $studentId]);
            $doubt = $checkDoubt->fetch();

            if ($doubt) {
                $stmtReply = $pdo->prepare("INSERT INTO doubt_replies (doubt_id, user_id, reply_text) VALUES (?, ?, ?)");
                $stmtReply->execute([$doubt_id, $_SESSION['user_id'], $reply_text]);

                // Update doubt updated_at and change status to In Progress if it was Answered
                $pdo->prepare("UPDATE student_doubts SET status = IF(status='Answered', 'In Progress', status), updated_at = NOW() WHERE id = ?")->execute([$doubt_id]);

                // Notify recipient
                $studentName = $student['first_name'] . ' ' . $student['last_name'];
                if ($doubt['teacher_id']) {
                    $tUserStmt = $pdo->prepare("SELECT user_id FROM teachers WHERE id = ?");
                    $tUserStmt->execute([$doubt['teacher_id']]);
                    $tUid = $tUserStmt->fetchColumn();
                    if ($tUid) {
                        sendNotification($pdo, $tUid, "Student Follow-up on Doubt #$doubt_id", "{$studentName} replied on: {$doubt['subject']}", 'Doubt');
                    }
                } elseif ($doubt['admin_id']) {
                    sendNotification($pdo, $doubt['admin_id'], "Student Follow-up on Doubt #$doubt_id", "{$studentName} replied on: {$doubt['subject']}", 'Doubt');
                } else {
                    $allAdmins = $pdo->query("SELECT id FROM users WHERE role = 'admin'")->fetchAll(PDO::FETCH_COLUMN);
                    foreach ($allAdmins as $admId) {
                        sendNotification($pdo, $admId, "Student Follow-up on Doubt #$doubt_id", "{$studentName} replied on: {$doubt['subject']}", 'Doubt');
                    }
                }

                $_SESSION['flash_success'] = "Follow-up message sent successfully!";
                header("Location: doubts.php?view=" . $doubt_id);
                exit;
            }
        }
    } elseif ($_POST['action'] === 'close_doubt') {
        $doubt_id = (int)($_POST['doubt_id'] ?? 0);
        if ($doubt_id > 0) {
            $stmtClose = $pdo->prepare("UPDATE student_doubts SET status = 'Closed', updated_at = NOW() WHERE id = ? AND student_id = ?");
            $stmtClose->execute([$doubt_id, $studentId]);
            $_SESSION['flash_success'] = "Doubt has been marked as Resolved & Closed.";
            header("Location: doubts.php");
            exit;
        }
    }
}

if (isset($_SESSION['flash_success'])) {
    $success = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}

// Fetch active teachers for the dropdown
$teachers = $pdo->query("
    SELECT t.id, t.user_id, t.first_name, t.last_name, t.designation, t.subject_specialization, t.employee_code,
           d.name as department_name, u.email 
    FROM teachers t 
    JOIN users u ON t.user_id = u.id 
    LEFT JOIN departments d ON t.department_id = d.id 
    WHERE t.status = 'active' 
    ORDER BY t.first_name ASC
")->fetchAll();

// Fetch all admins for the dropdown
$admins = $pdo->query("SELECT id, username, email FROM users WHERE role = 'admin' ORDER BY username ASC")->fetchAll();

// Friendly titles for known admins
function getAdminDisplayRole($username) {
    switch (strtolower($username)) {
        case 'admin':
            return 'Campus Main Administration';
        case 'academic_admin':
            return 'Dean of Academics & Coursework';
        case 'exam_admin':
            return 'Controller of Examinations';
        case 'accounts_admin':
            return 'Finance & Fees Office';
        default:
            return 'College Administrator';
    }
}

// Fetch stats for this student
$stats = [
    'total' => 0,
    'pending' => 0,
    'answered' => 0,
    'closed' => 0
];
$stmtStats = $pdo->prepare("
    SELECT status, COUNT(*) as cnt 
    FROM student_doubts 
    WHERE student_id = ? 
    GROUP BY status
");
$stmtStats->execute([$studentId]);
while ($row = $stmtStats->fetch()) {
    $stats['total'] += $row['cnt'];
    if ($row['status'] === 'Pending') $stats['pending'] = $row['cnt'];
    elseif ($row['status'] === 'Answered' || $row['status'] === 'In Progress') $stats['answered'] += $row['cnt'];
    elseif ($row['status'] === 'Closed') $stats['closed'] = $row['cnt'];
}

// Filter handling
$filterStatus = $_GET['status'] ?? 'all';
$query = "
    SELECT sd.*, 
           u.username as admin_username, u.email as admin_email,
           t.first_name as teacher_first_name, t.last_name as teacher_last_name,
           t.designation as teacher_designation, t.subject_specialization as teacher_subject,
           td.name as teacher_dept_name,
           (SELECT COUNT(*) FROM doubt_replies WHERE doubt_id = sd.id) as reply_count,
           (SELECT reply_text FROM doubt_replies WHERE doubt_id = sd.id ORDER BY created_at DESC LIMIT 1) as latest_reply,
           (SELECT created_at FROM doubt_replies WHERE doubt_id = sd.id ORDER BY created_at DESC LIMIT 1) as latest_reply_time
    FROM student_doubts sd
    LEFT JOIN users u ON sd.admin_id = u.id
    LEFT JOIN teachers t ON sd.teacher_id = t.id
    LEFT JOIN departments td ON t.department_id = td.id
    WHERE sd.student_id = ?
";
$params = [$studentId];

if ($filterStatus === 'pending') {
    $query .= " AND sd.status = 'Pending'";
} elseif ($filterStatus === 'answered') {
    $query .= " AND sd.status IN ('Answered', 'In Progress')";
} elseif ($filterStatus === 'closed') {
    $query .= " AND sd.status = 'Closed'";
}
$query .= " ORDER BY sd.created_at DESC";

$stmtDoubts = $pdo->prepare($query);
$stmtDoubts->execute($params);
$doubts = $stmtDoubts->fetchAll();

// If viewing a specific doubt detail/thread
$activeDoubtId = isset($_GET['view']) ? (int)$_GET['view'] : null;

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4 align-items-center">
    <div class="col-md-7">
        <h2 class="fw-bold mb-1"><i class="bi bi-patch-question-fill text-primary me-2"></i>Ask a Doubt</h2>
        <p class="text-muted mb-0">Have a subject doubt, syllabus question, or administrative query? Directly ask any teacher or college administrator.</p>
    </div>
    <div class="col-md-5 text-md-end mt-3 mt-md-0">
        <button type="button" class="btn btn-primary px-4 py-2 fw-semibold rounded-pill shadow-sm" data-bs-toggle="modal" data-bs-target="#askDoubtModal">
            <i class="bi bi-plus-circle me-2"></i>Ask New Doubt
        </button>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show modern-card border-success" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($success) ?>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show modern-card border-danger" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<!-- Metrics Row -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <a href="doubts.php" class="text-decoration-none">
            <div class="modern-card p-3 h-100 <?= $filterStatus === 'all' ? 'border-primary' : '' ?>">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small fw-bold text-uppercase">Total Doubts</div>
                        <div class="fs-3 fw-bold text-white"><?= $stats['total'] ?></div>
                    </div>
                    <div class="p-3 bg-primary bg-opacity-10 rounded-circle text-primary">
                        <i class="bi bi-chat-square-text fs-4"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="doubts.php?status=pending" class="text-decoration-none">
            <div class="modern-card p-3 h-100 <?= $filterStatus === 'pending' ? 'border-warning' : '' ?>">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small fw-bold text-uppercase">Awaiting Answer</div>
                        <div class="fs-3 fw-bold text-warning"><?= $stats['pending'] ?></div>
                    </div>
                    <div class="p-3 bg-warning bg-opacity-10 rounded-circle text-warning">
                        <i class="bi bi-hourglass-split fs-4"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="doubts.php?status=answered" class="text-decoration-none">
            <div class="modern-card p-3 h-100 <?= $filterStatus === 'answered' ? 'border-success' : '' ?>">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small fw-bold text-uppercase">Answered / Active</div>
                        <div class="fs-3 fw-bold text-success"><?= $stats['answered'] ?></div>
                    </div>
                    <div class="p-3 bg-success bg-opacity-10 rounded-circle text-success">
                        <i class="bi bi-chat-left-check fs-4"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="doubts.php?status=closed" class="text-decoration-none">
            <div class="modern-card p-3 h-100 <?= $filterStatus === 'closed' ? 'border-secondary' : '' ?>">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small fw-bold text-uppercase">Resolved / Closed</div>
                        <div class="fs-3 fw-bold text-secondary"><?= $stats['closed'] ?></div>
                    </div>
                    <div class="p-3 bg-secondary bg-opacity-10 rounded-circle text-secondary">
                        <i class="bi bi-check2-circle fs-4"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>
</div>

<!-- Tabs & Filter Bar -->
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div class="btn-group" role="group">
        <a href="doubts.php?status=all" class="btn btn-sm <?= $filterStatus === 'all' ? 'btn-primary' : 'btn-outline-secondary' ?>">All (<?= $stats['total'] ?>)</a>
        <a href="doubts.php?status=pending" class="btn btn-sm <?= $filterStatus === 'pending' ? 'btn-warning' : 'btn-outline-secondary' ?>">Pending (<?= $stats['pending'] ?>)</a>
        <a href="doubts.php?status=answered" class="btn btn-sm <?= $filterStatus === 'answered' ? 'btn-success' : 'btn-outline-secondary' ?>">Answered (<?= $stats['answered'] ?>)</a>
        <a href="doubts.php?status=closed" class="btn btn-sm <?= $filterStatus === 'closed' ? 'btn-secondary' : 'btn-outline-secondary' ?>">Closed (<?= $stats['closed'] ?>)</a>
    </div>
    <span class="text-muted small">Showing <?= count($doubts) ?> doubt(s)</span>
</div>

<!-- Doubts List -->
<div class="row">
    <div class="col-12">
        <?php if (empty($doubts)): ?>
            <div class="modern-card p-5 text-center my-4">
                <div class="mb-3 text-muted">
                    <i class="bi bi-chat-dots display-1 opacity-50"></i>
                </div>
                <h4>No doubts found in this category</h4>
                <p class="text-muted mb-4">Have a subject doubt, syllabus question, or exam inquiry? You can ask a teacher or admin anytime!</p>
                <button type="button" class="btn btn-primary px-4 py-2 rounded-pill" data-bs-toggle="modal" data-bs-target="#askDoubtModal">
                    <i class="bi bi-patch-question me-2"></i>Ask Your First Doubt
                </button>
            </div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($doubts as $d): ?>
                    <?php
                    $isViewingThis = ($activeDoubtId === (int)$d['id']);
                    $priorityClass = 'bg-secondary';
                    if ($d['priority'] === 'Urgent') $priorityClass = 'bg-danger text-white';
                    elseif ($d['priority'] === 'High') $priorityClass = 'bg-warning text-dark';
                    elseif ($d['priority'] === 'Medium') $priorityClass = 'bg-info text-dark';

                    $statusBadge = 'bg-warning text-dark';
                    $statusIcon = 'bi-hourglass-split';
                    if ($d['status'] === 'Answered') {
                        $statusBadge = 'bg-success text-white';
                        $statusIcon = 'bi-check-circle';
                    } elseif ($d['status'] === 'In Progress') {
                        $statusBadge = 'bg-info text-dark';
                        $statusIcon = 'bi-arrow-repeat';
                    } elseif ($d['status'] === 'Closed') {
                        $statusBadge = 'bg-secondary text-white';
                        $statusIcon = 'bi-lock';
                    }
                    ?>
                    <div class="col-12" id="doubt-card-<?= $d['id'] ?>">
                        <div class="modern-card p-4 <?= $isViewingThis ? 'border-primary shadow-lg' : '' ?>">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <span class="badge bg-primary bg-opacity-25 text-primary border border-primary border-opacity-25 me-1">
                                        <i class="bi bi-tag me-1"></i><?= htmlspecialchars($d['category']) ?>
                                    </span>
                                    <span class="badge <?= $priorityClass ?> me-1">
                                        <?= htmlspecialchars($d['priority']) ?> Priority
                                    </span>
                                    <span class="badge <?= $statusBadge ?>">
                                        <i class="bi <?= $statusIcon ?> me-1"></i><?= htmlspecialchars($d['status']) ?>
                                    </span>
                                </div>
                                <div class="text-muted small">
                                    <i class="bi bi-clock me-1"></i><?= timeAgo($d['created_at']) ?>
                                </div>
                            </div>

                            <h5 class="fw-bold text-white mb-2"><?= htmlspecialchars($d['subject']) ?></h5>

                            <!-- Target Recipient Callout -->
                            <div class="p-2 px-3 rounded-3 bg-dark bg-opacity-50 border border-secondary border-opacity-25 mb-3 d-inline-flex align-items-center gap-2 flex-wrap">
                                <span class="small text-muted">Directed to:</span>
                                <?php if (!empty($d['teacher_first_name'])): ?>
                                    <span class="badge bg-success text-white">
                                        <i class="bi bi-person-workspace me-1"></i>Teacher: Prof. <?= htmlspecialchars($d['teacher_first_name'] . ' ' . $d['teacher_last_name']) ?>
                                    </span>
                                    <span class="small text-muted">(<?= htmlspecialchars($d['teacher_designation']) ?><?= !empty($d['teacher_dept_name']) ? ' &bull; ' . htmlspecialchars($d['teacher_dept_name']) : '' ?>)</span>
                                <?php elseif (!empty($d['admin_username'])): ?>
                                    <span class="badge bg-primary text-white">
                                        <i class="bi bi-shield-check me-1"></i>Admin: <?= htmlspecialchars($d['admin_username']) ?>
                                    </span>
                                    <span class="badge bg-secondary bg-opacity-25 text-light small"><?= getAdminDisplayRole($d['admin_username']) ?></span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">
                                        <i class="bi bi-globe me-1"></i>Any Available Teacher or Admin (Helpdesk)
                                    </span>
                                <?php endif; ?>
                            </div>

                            <!-- Doubt Text Content -->
                            <div class="p-3 rounded-3 bg-dark bg-opacity-25 border border-secondary border-opacity-10 mb-3 text-light">
                                <p class="mb-0" style="white-space: pre-wrap;"><?= htmlspecialchars($d['doubt_text']) ?></p>
                            </div>

                            <!-- Action Bar -->
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pt-2 border-top border-secondary border-opacity-25">
                                <div class="text-muted small">
                                    <i class="bi bi-chat-left-dots me-1"></i>
                                    <strong><?= $d['reply_count'] ?></strong> <?= $d['reply_count'] == 1 ? 'reply' : 'replies' ?>
                                    <?php if ($d['latest_reply_time']): ?>
                                        &bull; Last activity <?= timeAgo($d['latest_reply_time']) ?>
                                    <?php endif; ?>
                                </div>
                                <div class="d-flex gap-2">
                                    <?php if ($d['status'] !== 'Closed'): ?>
                                        <form method="post" onsubmit="return confirm('Mark this doubt as resolved and closed?');" class="d-inline">
                                            <input type="hidden" name="action" value="close_doubt">
                                            <input type="hidden" name="doubt_id" value="<?= $d['id'] ?>">
                                            <button type="submit" class="btn btn-outline-secondary btn-sm rounded-pill">
                                                <i class="bi bi-check-lg me-1"></i>Mark Resolved
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <button class="btn btn-outline-primary btn-sm rounded-pill" type="button" data-bs-toggle="collapse" data-bs-target="#thread-<?= $d['id'] ?>" aria-expanded="<?= $isViewingThis ? 'true' : 'false' ?>">
                                        <i class="bi bi-chat-dots me-1"></i>
                                        <?= $d['reply_count'] > 0 ? 'View Responses & Thread' : 'Add Follow-up Message' ?>
                                    </button>
                                </div>
                            </div>

                            <!-- Collapsible Conversation Thread -->
                            <div class="collapse mt-3 <?= $isViewingThis ? 'show' : '' ?>" id="thread-<?= $d['id'] ?>">
                                <div class="card card-body bg-dark border-secondary border-opacity-50 p-3 rounded-3">
                                    <h6 class="fw-bold mb-3 text-white border-bottom border-secondary pb-2">
                                        <i class="bi bi-chat-square-quote me-2 text-primary"></i>Discussion & Answers
                                    </h6>

                                    <?php
                                    // Fetch thread for this specific doubt including teacher / admin details
                                    $stmtReplies = $pdo->prepare("
                                        SELECT dr.*, u.username, u.role, u.email,
                                               t.first_name as teacher_first_name, t.last_name as teacher_last_name, t.designation as teacher_designation
                                        FROM doubt_replies dr 
                                        JOIN users u ON dr.user_id = u.id 
                                        LEFT JOIN teachers t ON t.user_id = u.id
                                        WHERE dr.doubt_id = ? 
                                        ORDER BY dr.created_at ASC
                                    ");
                                    $stmtReplies->execute([$d['id']]);
                                    $repliesList = $stmtReplies->fetchAll();
                                    ?>

                                    <?php if (empty($repliesList)): ?>
                                        <div class="text-center py-3 text-muted">
                                            <i class="bi bi-hourglass-split fs-3 d-block mb-1 text-warning"></i>
                                            <span class="small">Waiting for review and answer. You will be notified as soon as a teacher or admin replies!</span>
                                        </div>
                                    <?php else: ?>
                                        <div class="d-flex flex-column gap-3 mb-3">
                                            <?php foreach ($repliesList as $rep): ?>
                                                <?php 
                                                $isTeacher = in_array($rep['role'], ['teacher', 'faculty']);
                                                $isAdmin = ($rep['role'] === 'admin');
                                                ?>
                                                <div class="p-3 rounded-3 <?= $isTeacher ? 'bg-success bg-opacity-10 border border-success border-opacity-50' : ($isAdmin ? 'bg-primary bg-opacity-10 border border-primary border-opacity-50' : 'bg-dark bg-opacity-75 border border-secondary border-opacity-25') ?>">
                                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                                        <div class="d-flex align-items-center gap-2">
                                                            <?php if ($isTeacher): ?>
                                                                <span class="badge bg-success text-white">
                                                                    <i class="bi bi-person-workspace me-1"></i>Teacher: Prof. <?= htmlspecialchars(($rep['teacher_first_name'] ?? '') . ' ' . ($rep['teacher_last_name'] ?? '')) ?: htmlspecialchars($rep['username']) ?>
                                                                </span>
                                                                <span class="badge bg-secondary bg-opacity-50 small"><?= htmlspecialchars($rep['teacher_designation'] ?? 'Faculty') ?></span>
                                                            <?php elseif ($isAdmin): ?>
                                                                <span class="badge bg-primary text-white">
                                                                    <i class="bi bi-shield-check me-1"></i>Admin: <?= htmlspecialchars($rep['username']) ?>
                                                                </span>
                                                                <span class="badge bg-secondary bg-opacity-50 small"><?= getAdminDisplayRole($rep['username']) ?></span>
                                                            <?php else: ?>
                                                                <span class="badge bg-secondary text-white">
                                                                    <i class="bi bi-person me-1"></i>You (Student)
                                                                </span>
                                                            <?php endif; ?>
                                                        </div>
                                                        <small class="text-muted"><?= timeAgo($rep['created_at']) ?></small>
                                                    </div>
                                                    <div class="text-light" style="white-space: pre-wrap;"><?= htmlspecialchars($rep['reply_text']) ?></div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Reply Form -->
                                    <?php if ($d['status'] !== 'Closed'): ?>
                                        <form method="post" action="doubts.php" class="mt-2">
                                            <input type="hidden" name="action" value="reply_doubt">
                                            <input type="hidden" name="doubt_id" value="<?= $d['id'] ?>">
                                            <div class="input-group">
                                                <input type="text" name="reply_text" class="form-control bg-dark border-secondary text-white" placeholder="Type a follow-up response or question..." required>
                                                <button class="btn btn-primary" type="submit">
                                                    <i class="bi bi-send me-1"></i>Send
                                                </button>
                                            </div>
                                        </form>
                                    <?php else: ?>
                                        <div class="alert alert-secondary py-2 mb-0 small text-center">
                                            <i class="bi bi-lock-fill me-1"></i>This doubt is marked as closed. If you have a new question, please submit a new doubt.
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal: Ask New Doubt -->
<div class="modal fade" id="askDoubtModal" tabindex="-1" aria-labelledby="askDoubtModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content bg-dark text-white border-secondary">
            <form method="post" action="doubts.php">
                <input type="hidden" name="action" value="ask_doubt">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title fw-bold" id="askDoubtModalLabel">
                        <i class="bi bi-patch-question-fill text-primary me-2"></i>Ask a Doubt to Teacher or Administration
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-info py-2 small mb-4 bg-primary bg-opacity-10 border border-primary border-opacity-25 text-info">
                        <i class="bi bi-info-circle me-1"></i>
                        You can direct your doubt to a <strong>Teacher</strong> for academic/subject questions, or to an <strong>Admin</strong> (Exam Cell, Accounts, Dean) for campus queries.
                    </div>

                    <!-- Target Selection: Teacher or Admin -->
                    <div class="mb-3">
                        <label for="target_recipient" class="form-label fw-bold">
                            <i class="bi bi-person-check-fill text-success me-1"></i>Select Teacher or Admin to Ask:
                        </label>
                        <select class="form-select bg-dark border-secondary text-white" id="target_recipient" name="target_recipient" required>
                            <option value="general" selected>🌐 Any Available Teacher or Admin (General Helpdesk)</option>
                            
                            <?php if (!empty($teachers)): ?>
                                <optgroup label="👨‍🏫 Teachers & Professors (Subject & Academic Doubts)">
                                    <?php foreach ($teachers as $tch): ?>
                                        <option value="teacher_<?= $tch['id'] ?>">
                                            👨‍🏫 Prof. <?= htmlspecialchars($tch['first_name'] . ' ' . $tch['last_name']) ?> &mdash; <?= htmlspecialchars($tch['designation']) ?><?= !empty($tch['subject_specialization']) ? ' (' . htmlspecialchars($tch['subject_specialization']) . ')' : '' ?><?= !empty($tch['department_name']) ? ' [' . htmlspecialchars($tch['department_name']) . ']' : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endif; ?>

                            <?php if (!empty($admins)): ?>
                                <optgroup label="🛡️ College Administration (Exam Cell, Fees, Office)">
                                    <?php foreach ($admins as $adm): ?>
                                        <option value="admin_<?= $adm['id'] ?>">
                                            🛡️ <?= htmlspecialchars($adm['username']) ?> &mdash; <?= getAdminDisplayRole($adm['username']) ?> (<?= htmlspecialchars($adm['email']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endif; ?>
                        </select>
                        <div class="form-text text-muted">Choose your subject teacher for syllabus/study questions, or admin for administrative inquiries.</div>
                    </div>

                    <div class="row">
                        <!-- Category -->
                        <div class="col-md-6 mb-3">
                            <label for="category" class="form-label fw-bold">Category</label>
                            <select class="form-select bg-dark border-secondary text-white" id="category" name="category" required>
                                <option value="Academics" selected>📚 Academics & Coursework</option>
                                <option value="Examinations">📝 Examinations & Results</option>
                                <option value="Fees & Accounts">💳 Fees & Accounts</option>
                                <option value="Timetable">📅 Timetable & Attendance</option>
                                <option value="Certificates & Documents">📜 Certificates & Documents</option>
                                <option value="Hostel & Campus">🏢 Hostel & Campus Facilities</option>
                                <option value="General">💡 General Inquiry</option>
                            </select>
                        </div>
                        <!-- Priority -->
                        <div class="col-md-6 mb-3">
                            <label for="priority" class="form-label fw-bold">Priority / Urgency</label>
                            <select class="form-select bg-dark border-secondary text-white" id="priority" name="priority">
                                <option value="Low">🟢 Low (Routine enquiry)</option>
                                <option value="Medium" selected>🔵 Medium (Normal attention)</option>
                                <option value="High">🟠 High (Needs attention soon)</option>
                                <option value="Urgent">🔴 Urgent (Immediate / Critical)</option>
                            </select>
                        </div>
                    </div>

                    <!-- Subject -->
                    <div class="mb-3">
                        <label for="subject" class="form-label fw-bold">Subject / Question Summary</label>
                        <input type="text" class="form-control bg-dark border-secondary text-white" id="subject" name="subject" placeholder="e.g. Question on Data Structures Recursion & Trees" required>
                    </div>

                    <!-- Doubt Details -->
                    <div class="mb-3">
                        <label for="doubt_text" class="form-label fw-bold">Doubt Details & Description</label>
                        <textarea class="form-control bg-dark border-secondary text-white" id="doubt_text" name="doubt_text" rows="5" placeholder="Explain your doubt in detail. Mention specific chapter, problem, formula, or dates if applicable..." required></textarea>
                    </div>

                    <!-- Student Info Snapshot Preview -->
                    <div class="p-3 bg-secondary bg-opacity-10 border border-secondary border-opacity-25 rounded-3 text-muted small">
                        <strong>Submitting as:</strong> <?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?> (<?= htmlspecialchars($student['enrollment_no']) ?>) &bull; <?= htmlspecialchars($student['course_name'] ?? 'N/A') ?> (Sem <?= htmlspecialchars($student['current_semester']) ?>)
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-send-fill me-1"></i>Submit Doubt
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
