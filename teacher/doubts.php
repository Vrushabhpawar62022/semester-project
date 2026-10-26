<?php
// teacher/doubts.php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole(['teacher', 'faculty']);

$currentUserId = $_SESSION['user_id'];
$teacherId = getTeacherId($currentUserId, $pdo);

// Fetch teacher details
$stmtT = $pdo->prepare("SELECT t.*, u.username, u.email FROM teachers t JOIN users u ON t.user_id = u.id WHERE t.id = ?");
$stmtT->execute([$teacherId]);
$teacher = $stmtT->fetch();
$teacherDisplayName = $teacher ? 'Prof. ' . trim($teacher['first_name'] . ' ' . $teacher['last_name']) : $_SESSION['username'];

$success = '';
$error = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'reply_doubt') {
        $doubt_id = (int)($_POST['doubt_id'] ?? 0);
        $reply_text = trim($_POST['reply_text'] ?? '');
        $new_status = $_POST['status'] ?? 'Answered';
        if (!in_array($new_status, ['Pending', 'In Progress', 'Answered', 'Closed'])) {
            $new_status = 'Answered';
        }

        if ($doubt_id > 0 && !empty($reply_text)) {
            $stmtD = $pdo->prepare("
                SELECT sd.*, s.user_id as student_user_id, s.first_name, s.last_name, s.enrollment_no 
                FROM student_doubts sd 
                JOIN students s ON sd.student_id = s.id 
                WHERE sd.id = ?
            ");
            $stmtD->execute([$doubt_id]);
            $doubt = $stmtD->fetch();

            if ($doubt) {
                // 1. Insert reply
                $stmtR = $pdo->prepare("INSERT INTO doubt_replies (doubt_id, user_id, reply_text) VALUES (?, ?, ?)");
                $stmtR->execute([$doubt_id, $currentUserId, $reply_text]);

                // 2. Update doubt status and assign to this teacher if unassigned
                $stmtU = $pdo->prepare("
                    UPDATE student_doubts 
                    SET status = ?, 
                        teacher_id = COALESCE(teacher_id, ?), 
                        updated_at = NOW() 
                    WHERE id = ?
                ");
                $stmtU->execute([$new_status, $teacherId, $doubt_id]);

                // 3. Notify student
                $notifTitle = "Teacher Reply: " . htmlspecialchars($doubt['subject']);
                $preview = mb_substr($reply_text, 0, 120) . (mb_strlen($reply_text) > 120 ? '...' : '');
                $notifMsg = "{$teacherDisplayName} answered your doubt: \"{$preview}\". Status is now {$new_status}.";
                sendNotification($pdo, $doubt['student_user_id'], $notifTitle, $notifMsg, 'Doubt');

                $_SESSION['flash_success'] = "Answer sent to {$doubt['first_name']} {$doubt['last_name']} successfully!";
                header("Location: doubts.php?view=" . $doubt_id);
                exit;
            } else {
                $error = "Doubt not found.";
            }
        } else {
            $error = "Reply message cannot be empty.";
        }
    } elseif ($_POST['action'] === 'update_status') {
        $doubt_id = (int)($_POST['doubt_id'] ?? 0);
        $new_status = $_POST['status'] ?? 'Pending';
        if (in_array($new_status, ['Pending', 'In Progress', 'Answered', 'Closed'])) {
            $stmt = $pdo->prepare("UPDATE student_doubts SET status = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$new_status, $doubt_id]);
            $_SESSION['flash_success'] = "Doubt status updated to $new_status.";
            header("Location: doubts.php?view=" . $doubt_id);
            exit;
        }
    } elseif ($_POST['action'] === 'claim_doubt') {
        $doubt_id = (int)($_POST['doubt_id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE student_doubts SET teacher_id = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$teacherId, $doubt_id]);
        $_SESSION['flash_success'] = "Doubt assigned to you.";
        header("Location: doubts.php?view=" . $doubt_id);
        exit;
    }
}

if (isset($_SESSION['flash_success'])) {
    $success = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}

// Stats
$stats = [
    'total' => (int)$pdo->query("SELECT COUNT(*) FROM student_doubts")->fetchColumn(),
    'pending' => (int)$pdo->query("SELECT COUNT(*) FROM student_doubts WHERE status = 'Pending'")->fetchColumn(),
    'assigned_to_me' => 0,
    'answered' => (int)$pdo->query("SELECT COUNT(*) FROM student_doubts WHERE status IN ('Answered', 'In Progress')")->fetchColumn(),
    'closed' => (int)$pdo->query("SELECT COUNT(*) FROM student_doubts WHERE status = 'Closed'")->fetchColumn()
];
$stmtAssigned = $pdo->prepare("SELECT COUNT(*) FROM student_doubts WHERE teacher_id = ? AND status != 'Closed'");
$stmtAssigned->execute([$teacherId]);
$stats['assigned_to_me'] = (int)$stmtAssigned->fetchColumn();

// Filter parameters
$statusFilter = $_GET['status'] ?? 'all';
$scopeFilter = $_GET['scope'] ?? 'me'; // default to 'me' for teachers
$categoryFilter = $_GET['category'] ?? 'all';
$searchQuery = trim($_GET['search'] ?? '');

$query = "
    SELECT sd.*, 
           s.first_name, s.last_name, s.enrollment_no, s.current_semester, s.phone as student_phone,
           su.email as student_email,
           c.name as course_name,
           d.name as department_name,
           t.first_name as teacher_first_name, t.last_name as teacher_last_name,
           t.designation as teacher_designation,
           au.username as admin_username,
           (SELECT COUNT(*) FROM doubt_replies WHERE doubt_id = sd.id) as reply_count,
           (SELECT reply_text FROM doubt_replies WHERE doubt_id = sd.id ORDER BY created_at DESC LIMIT 1) as latest_reply,
           (SELECT created_at FROM doubt_replies WHERE doubt_id = sd.id ORDER BY created_at DESC LIMIT 1) as latest_reply_time
    FROM student_doubts sd
    JOIN students s ON sd.student_id = s.id
    JOIN users su ON s.user_id = su.id
    LEFT JOIN courses c ON s.course_id = c.id
    LEFT JOIN departments d ON c.department_id = d.id
    LEFT JOIN teachers t ON sd.teacher_id = t.id
    LEFT JOIN users au ON sd.admin_id = au.id
    WHERE 1=1
";
$params = [];

if ($statusFilter === 'pending') {
    $query .= " AND sd.status = 'Pending'";
} elseif ($statusFilter === 'answered') {
    $query .= " AND sd.status IN ('Answered', 'In Progress')";
} elseif ($statusFilter === 'closed') {
    $query .= " AND sd.status = 'Closed'";
}

if ($scopeFilter === 'me') {
    $query .= " AND (sd.teacher_id = ? OR (sd.teacher_id IS NULL AND sd.admin_id IS NULL))";
    $params[] = $teacherId;
} elseif ($scopeFilter === 'only_me') {
    $query .= " AND sd.teacher_id = ?";
    $params[] = $teacherId;
} elseif ($scopeFilter === 'unassigned') {
    $query .= " AND sd.teacher_id IS NULL AND sd.admin_id IS NULL";
}

if ($categoryFilter !== 'all' && !empty($categoryFilter)) {
    $query .= " AND sd.category = ?";
    $params[] = $categoryFilter;
}

if (!empty($searchQuery)) {
    $query .= " AND (
        s.first_name LIKE ? OR 
        s.last_name LIKE ? OR 
        s.enrollment_no LIKE ? OR 
        sd.subject LIKE ? OR 
        sd.doubt_text LIKE ?
    )";
    $like = "%$searchQuery%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$query .= " ORDER BY CASE WHEN sd.status = 'Pending' THEN 1 WHEN sd.status = 'In Progress' THEN 2 ELSE 3 END, sd.created_at DESC";

$stmtDoubts = $pdo->prepare($query);
$stmtDoubts->execute($params);
$doubts = $stmtDoubts->fetchAll();

$viewId = isset($_GET['view']) ? (int)$_GET['view'] : null;

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4 align-items-center">
    <div class="col-md-7">
        <h2 class="fw-bold mb-1"><i class="bi bi-patch-question-fill text-warning me-2"></i>Student Doubts Management</h2>
        <p class="text-muted mb-0">Review academic questions, reply to students, and provide guidance.</p>
    </div>
    <div class="col-md-5 text-md-end mt-3 mt-md-0">
        <span class="badge bg-success py-2 px-3 fs-6">
            <i class="bi bi-person-check me-1"></i>Logged in as: <?= htmlspecialchars($teacherDisplayName) ?>
        </span>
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
        <a href="doubts.php?scope=me" class="text-decoration-none">
            <div class="modern-card p-3 h-100 <?= ($scopeFilter === 'me' && $statusFilter === 'all') ? 'border-primary' : '' ?>">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small fw-bold text-uppercase">Assigned to Me</div>
                        <div class="fs-3 fw-bold text-primary"><?= $stats['assigned_to_me'] ?></div>
                    </div>
                    <div class="p-3 bg-primary bg-opacity-10 rounded-circle text-primary">
                        <i class="bi bi-person-lines-fill fs-4"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="doubts.php?status=pending&scope=all" class="text-decoration-none">
            <div class="modern-card p-3 h-100 <?= $statusFilter === 'pending' ? 'border-warning' : '' ?>">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small fw-bold text-uppercase">Pending Doubts</div>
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
        <a href="doubts.php?status=answered&scope=all" class="text-decoration-none">
            <div class="modern-card p-3 h-100 <?= $statusFilter === 'answered' ? 'border-success' : '' ?>">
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
        <a href="doubts.php?scope=all" class="text-decoration-none">
            <div class="modern-card p-3 h-100 <?= ($scopeFilter === 'all' && $statusFilter === 'all') ? 'border-secondary' : '' ?>">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small fw-bold text-uppercase">All College Doubts</div>
                        <div class="fs-3 fw-bold text-white"><?= $stats['total'] ?></div>
                    </div>
                    <div class="p-3 bg-secondary bg-opacity-10 rounded-circle text-secondary">
                        <i class="bi bi-collection fs-4"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>
</div>

<!-- Search & Filter Controls -->
<div class="modern-card p-3 mb-4">
    <form method="get" class="row g-2 align-items-center">
        <div class="col-md-3">
            <div class="input-group">
                <span class="input-group-text bg-dark border-secondary text-muted"><i class="bi bi-search"></i></span>
                <input type="text" name="search" class="form-control bg-dark border-secondary text-white" placeholder="Search doubts or students..." value="<?= htmlspecialchars($searchQuery) ?>">
            </div>
        </div>
        <div class="col-md-3">
            <select name="scope" class="form-select bg-dark border-secondary text-white" onchange="this.form.submit()">
                <option value="me" <?= $scopeFilter === 'me' ? 'selected' : '' ?>>👤 Doubts For Me & General</option>
                <option value="only_me" <?= $scopeFilter === 'only_me' ? 'selected' : '' ?>>🎯 Directed Specifically To Me</option>
                <option value="unassigned" <?= $scopeFilter === 'unassigned' ? 'selected' : '' ?>>🌐 Unassigned Helpdesk</option>
                <option value="all" <?= $scopeFilter === 'all' ? 'selected' : '' ?>>📚 All Campus Doubts</option>
            </select>
        </div>
        <div class="col-md-2">
            <select name="status" class="form-select bg-dark border-secondary text-white" onchange="this.form.submit()">
                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All Statuses</option>
                <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>⏳ Pending</option>
                <option value="answered" <?= $statusFilter === 'answered' ? 'selected' : '' ?>>💬 Answered</option>
                <option value="closed" <?= $statusFilter === 'closed' ? 'selected' : '' ?>>🔒 Closed</option>
            </select>
        </div>
        <div class="col-md-2">
            <select name="category" class="form-select bg-dark border-secondary text-white" onchange="this.form.submit()">
                <option value="all">All Categories</option>
                <option value="Academics" <?= $categoryFilter === 'Academics' ? 'selected' : '' ?>>Academics</option>
                <option value="Examinations" <?= $categoryFilter === 'Examinations' ? 'selected' : '' ?>>Examinations</option>
                <option value="Timetable" <?= $categoryFilter === 'Timetable' ? 'selected' : '' ?>>Timetable</option>
                <option value="General" <?= $categoryFilter === 'General' ? 'selected' : '' ?>>General</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1"><i class="bi bi-filter me-1"></i>Filter</button>
            <a href="doubts.php" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
        </div>
    </form>
</div>

<!-- Doubts List -->
<div class="row">
    <div class="col-12">
        <?php if (empty($doubts)): ?>
            <div class="modern-card p-5 text-center my-4">
                <i class="bi bi-chat-dots display-1 text-muted opacity-50 mb-3 d-block"></i>
                <h4>No student doubts found</h4>
                <p class="text-muted mb-0">Try adjusting your filters or search terms.</p>
            </div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($doubts as $d): ?>
                    <?php
                    $isViewingThis = ($viewId === (int)$d['id']);
                    $priorityClass = 'bg-secondary';
                    if ($d['priority'] === 'Urgent') $priorityClass = 'bg-danger text-white';
                    elseif ($d['priority'] === 'High') $priorityClass = 'bg-warning text-dark';
                    elseif ($d['priority'] === 'Medium') $priorityClass = 'bg-info text-dark';

                    $statusBadge = 'bg-warning text-dark';
                    if ($d['status'] === 'Answered') $statusBadge = 'bg-success text-white';
                    elseif ($d['status'] === 'In Progress') $statusBadge = 'bg-info text-dark';
                    elseif ($d['status'] === 'Closed') $statusBadge = 'bg-secondary text-white';
                    ?>
                    <div class="col-12" id="doubt-card-<?= $d['id'] ?>">
                        <div class="modern-card p-4 <?= $isViewingThis ? 'border-warning shadow-lg' : '' ?>">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="badge bg-primary bg-opacity-25 text-primary border border-primary border-opacity-25">
                                        <i class="bi bi-tag me-1"></i><?= htmlspecialchars($d['category']) ?>
                                    </span>
                                    <span class="badge <?= $priorityClass ?>">
                                        <?= htmlspecialchars($d['priority']) ?>
                                    </span>
                                    <span class="badge <?= $statusBadge ?>">
                                        <?= htmlspecialchars($d['status']) ?>
                                    </span>
                                    <?php if ($d['teacher_id'] == $teacherId): ?>
                                        <span class="badge bg-success text-white">
                                            <i class="bi bi-person-check me-1"></i>Assigned to You
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-muted small">
                                    <i class="bi bi-clock me-1"></i><?= timeAgo($d['created_at']) ?>
                                </div>
                            </div>

                            <h5 class="fw-bold text-white mb-2"><?= htmlspecialchars($d['subject']) ?></h5>

                            <!-- Student Info Banner -->
                            <div class="p-2 px-3 rounded-3 bg-dark bg-opacity-75 border border-secondary border-opacity-25 mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <div>
                                    <i class="bi bi-person-circle text-primary me-1"></i>
                                    <strong class="text-white"><?= htmlspecialchars($d['first_name'] . ' ' . $d['last_name']) ?></strong>
                                    <span class="text-muted small ms-2">(<?= htmlspecialchars($d['enrollment_no']) ?> &bull; <?= htmlspecialchars($d['course_name'] ?? 'General') ?> Sem <?= htmlspecialchars($d['current_semester']) ?>)</span>
                                </div>
                                <div class="small text-muted">
                                    <?php if ($d['student_phone']): ?>
                                        <span class="me-3"><i class="bi bi-telephone me-1"></i><?= htmlspecialchars($d['student_phone']) ?></span>
                                    <?php endif; ?>
                                    <span><i class="bi bi-envelope me-1"></i><?= htmlspecialchars($d['student_email']) ?></span>
                                </div>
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
                                    <?php if (empty($d['teacher_id']) && empty($d['admin_id'])): ?>
                                        <form method="post" class="d-inline">
                                            <input type="hidden" name="action" value="claim_doubt">
                                            <input type="hidden" name="doubt_id" value="<?= $d['id'] ?>">
                                            <button type="submit" class="btn btn-outline-success btn-sm rounded-pill">
                                                <i class="bi bi-hand-index-thumb me-1"></i>Claim This Doubt
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <button class="btn btn-primary btn-sm rounded-pill px-3" type="button" data-bs-toggle="collapse" data-bs-target="#thread-<?= $d['id'] ?>" aria-expanded="<?= $isViewingThis ? 'true' : 'false' ?>">
                                        <i class="bi bi-reply-fill me-1"></i>
                                        <?= $d['reply_count'] > 0 ? 'View Conversation & Reply' : 'Answer This Doubt' ?>
                                    </button>
                                </div>
                            </div>

                            <!-- Collapsible Conversation Thread -->
                            <div class="collapse mt-3 <?= $isViewingThis ? 'show' : '' ?>" id="thread-<?= $d['id'] ?>">
                                <div class="card card-body bg-dark border-secondary border-opacity-50 p-3 rounded-3">
                                    <h6 class="fw-bold mb-3 text-white border-bottom border-secondary pb-2">
                                        <i class="bi bi-chat-square-quote me-2 text-warning"></i>Discussion Thread
                                    </h6>

                                    <?php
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
                                            <i class="bi bi-hourglass-split fs-4 d-block mb-1 text-warning"></i>
                                            <span class="small">No replies yet. Type an answer below to help the student!</span>
                                        </div>
                                    <?php else: ?>
                                        <div class="d-flex flex-column gap-3 mb-3">
                                            <?php foreach ($repliesList as $rep): ?>
                                                <?php 
                                                $isMe = ($rep['user_id'] == $currentUserId);
                                                $isTeacher = in_array($rep['role'], ['teacher', 'faculty']);
                                                $isAdmin = ($rep['role'] === 'admin');
                                                ?>
                                                <div class="p-3 rounded-3 <?= $isMe ? 'bg-success bg-opacity-10 border border-success border-opacity-50' : ($isAdmin ? 'bg-primary bg-opacity-10 border border-primary border-opacity-50' : 'bg-dark bg-opacity-75 border border-secondary border-opacity-25') ?>">
                                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                                        <div class="d-flex align-items-center gap-2">
                                                            <?php if ($isMe): ?>
                                                                <span class="badge bg-success text-white">
                                                                    <i class="bi bi-person-check me-1"></i>You (Teacher)
                                                                </span>
                                                            <?php elseif ($isTeacher): ?>
                                                                <span class="badge bg-info text-dark">
                                                                    <i class="bi bi-person-workspace me-1"></i>Prof. <?= htmlspecialchars(($rep['teacher_first_name'] ?? '') . ' ' . ($rep['teacher_last_name'] ?? '')) ?: htmlspecialchars($rep['username']) ?>
                                                                </span>
                                                            <?php elseif ($isAdmin): ?>
                                                                <span class="badge bg-primary text-white">
                                                                    <i class="bi bi-shield-check me-1"></i>Admin: <?= htmlspecialchars($rep['username']) ?>
                                                                </span>
                                                            <?php else: ?>
                                                                <span class="badge bg-secondary text-white">
                                                                    <i class="bi bi-person me-1"></i>Student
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

                                    <!-- Teacher Reply Form -->
                                    <form method="post" action="doubts.php" class="mt-2">
                                        <input type="hidden" name="action" value="reply_doubt">
                                        <input type="hidden" name="doubt_id" value="<?= $d['id'] ?>">
                                        <div class="mb-3">
                                            <label class="form-label text-muted small fw-bold">Write Your Answer / Explanation:</label>
                                            <textarea name="reply_text" rows="4" class="form-control bg-dark border-secondary text-white" placeholder="Provide a detailed explanation, formula, reference book chapter, or guidance..." required></textarea>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                            <div class="d-flex align-items-center gap-2">
                                                <label class="text-muted small fw-bold mb-0">Set Status:</label>
                                                <select name="status" class="form-select form-select-sm bg-dark border-secondary text-white" style="width: auto;">
                                                    <option value="Answered" selected>✅ Answered</option>
                                                    <option value="In Progress">🔄 In Progress (Need more info)</option>
                                                    <option value="Closed">🔒 Closed / Resolved</option>
                                                </select>
                                            </div>
                                            <button type="submit" class="btn btn-warning px-4 fw-semibold">
                                                <i class="bi bi-send-fill me-1"></i>Submit Answer
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
