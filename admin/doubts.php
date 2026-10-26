<?php
// admin/doubts.php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/admin_functions.php';
requireRole('admin');

$currentAdminId = $_SESSION['user_id'];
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
            // Fetch doubt details along with student's user_id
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
                $stmtR->execute([$doubt_id, $currentAdminId, $reply_text]);

                // 2. Update doubt status and assign to this admin if unassigned
                $stmtU = $pdo->prepare("
                    UPDATE student_doubts 
                    SET status = ?, 
                        admin_id = COALESCE(admin_id, ?), 
                        updated_at = NOW() 
                    WHERE id = ?
                ");
                $stmtU->execute([$new_status, $currentAdminId, $doubt_id]);

                // 3. Notify student
                $notifTitle = "Doubt Response: " . htmlspecialchars($doubt['subject']);
                $adminName = $_SESSION['username'];
                $preview = mb_substr($reply_text, 0, 120) . (mb_strlen($reply_text) > 120 ? '...' : '');
                $notifMsg = "Admin {$adminName} replied: \"{$preview}\". Status is now {$new_status}.";
                sendNotification($pdo, $doubt['student_user_id'], $notifTitle, $notifMsg, 'Doubt');

                // 4. Log admin audit activity
                logAdminActivity($pdo, 'Answered Student Doubt', 'student_doubts', $doubt_id, "Replied by {$adminName}. Status set to {$new_status}");

                $_SESSION['flash_success'] = "Reply sent to {$doubt['first_name']} {$doubt['last_name']} successfully!";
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
            logAdminActivity($pdo, 'Updated Doubt Status', 'student_doubts', $doubt_id, "Status changed to $new_status");
            $_SESSION['flash_success'] = "Doubt status updated to $new_status.";
            header("Location: doubts.php");
            exit;
        }
    } elseif ($_POST['action'] === 'assign_admin') {
        $doubt_id = (int)($_POST['doubt_id'] ?? 0);
        $assign_admin_id = !empty($_POST['admin_id']) ? (int)$_POST['admin_id'] : null;
        $stmt = $pdo->prepare("UPDATE student_doubts SET admin_id = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$assign_admin_id, $doubt_id]);
        $_SESSION['flash_success'] = "Doubt assigned successfully.";
        header("Location: doubts.php?view=" . $doubt_id);
        exit;
    }
}

if (isset($_SESSION['flash_success'])) {
    $success = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}

// Fetch all admins for filter and reassign options
$adminsList = $pdo->query("SELECT id, username, email FROM users WHERE role = 'admin' ORDER BY username ASC")->fetchAll();

// Statistics
$stats = [
    'total' => $pdo->query("SELECT COUNT(*) FROM student_doubts")->fetchColumn(),
    'pending' => $pdo->query("SELECT COUNT(*) FROM student_doubts WHERE status = 'Pending'")->fetchColumn(),
    'assigned_to_me' => 0,
    'answered' => $pdo->query("SELECT COUNT(*) FROM student_doubts WHERE status IN ('Answered', 'In Progress')")->fetchColumn(),
    'closed' => $pdo->query("SELECT COUNT(*) FROM student_doubts WHERE status = 'Closed'")->fetchColumn()
];
$stmtAssigned = $pdo->prepare("SELECT COUNT(*) FROM student_doubts WHERE admin_id = ? AND status != 'Closed'");
$stmtAssigned->execute([$currentAdminId]);
$stats['assigned_to_me'] = $stmtAssigned->fetchColumn();

// Filter parameters
$statusFilter = $_GET['status'] ?? 'all';
$scopeFilter = $_GET['scope'] ?? 'all'; // all, me, unassigned
$categoryFilter = $_GET['category'] ?? 'all';
$searchQuery = trim($_GET['search'] ?? '');

$query = "
    SELECT sd.*, 
           s.first_name, s.last_name, s.enrollment_no, s.current_semester, s.phone as student_phone,
           su.email as student_email,
           c.name as course_name,
           d.name as department_name,
           au.username as admin_username,
           au.email as admin_email,
           t.first_name as teacher_first_name,
           t.last_name as teacher_last_name,
           t.designation as teacher_designation,
           (SELECT COUNT(*) FROM doubt_replies WHERE doubt_id = sd.id) as reply_count,
           (SELECT reply_text FROM doubt_replies WHERE doubt_id = sd.id ORDER BY created_at DESC LIMIT 1) as latest_reply,
           (SELECT created_at FROM doubt_replies WHERE doubt_id = sd.id ORDER BY created_at DESC LIMIT 1) as latest_reply_time
    FROM student_doubts sd
    JOIN students s ON sd.student_id = s.id
    JOIN users su ON s.user_id = su.id
    LEFT JOIN courses c ON s.course_id = c.id
    LEFT JOIN departments d ON c.department_id = d.id
    LEFT JOIN users au ON sd.admin_id = au.id
    LEFT JOIN teachers t ON sd.teacher_id = t.id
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
    $query .= " AND sd.admin_id = ?";
    $params[] = $currentAdminId;
} elseif ($scopeFilter === 'unassigned') {
    $query .= " AND sd.admin_id IS NULL";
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
    <div class="col-md-8">
        <h2 class="fw-bold mb-1"><i class="bi bi-question-circle-fill text-warning me-2"></i>Student Doubts & Queries</h2>
        <p class="text-muted mb-0">Review questions asked by students, see full student details, and respond directly.</p>
    </div>
    <div class="col-md-4 text-md-end mt-3 mt-md-0">
        <a href="doubts.php" class="btn btn-outline-secondary btn-sm rounded-pill me-2">
            <i class="bi bi-arrow-clockwise me-1"></i>Refresh
        </a>
        <a href="#doubtsTable" class="btn btn-primary btn-sm rounded-pill">
            <i class="bi bi-list-check me-1"></i>View All (<?= count($doubts) ?>)
        </a>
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

<!-- Metric Counters -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <a href="doubts.php?scope=me" class="text-decoration-none">
            <div class="modern-card p-3 h-100 <?= $scopeFilter === 'me' ? 'border-primary' : '' ?>">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small fw-bold text-uppercase">Assigned to You</div>
                        <div class="fs-3 fw-bold text-primary"><?= $stats['assigned_to_me'] ?></div>
                    </div>
                    <div class="p-3 bg-primary bg-opacity-10 rounded-circle text-primary">
                        <i class="bi bi-person-check fs-4"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="doubts.php?status=pending" class="text-decoration-none">
            <div class="modern-card p-3 h-100 <?= $statusFilter === 'pending' ? 'border-warning' : '' ?>">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small fw-bold text-uppercase">Pending Reply</div>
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
            <div class="modern-card p-3 h-100 <?= $statusFilter === 'answered' ? 'border-success' : '' ?>">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small fw-bold text-uppercase">Answered / Active</div>
                        <div class="fs-3 fw-bold text-success"><?= $stats['answered'] ?></div>
                    </div>
                    <div class="p-3 bg-success bg-opacity-10 rounded-circle text-success">
                        <i class="bi bi-check2-circle fs-4"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="doubts.php" class="text-decoration-none">
            <div class="modern-card p-3 h-100 <?= ($statusFilter === 'all' && $scopeFilter === 'all') ? 'border-info' : '' ?>">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small fw-bold text-uppercase">Total Received</div>
                        <div class="fs-3 fw-bold text-white"><?= $stats['total'] ?></div>
                    </div>
                    <div class="p-3 bg-info bg-opacity-10 rounded-circle text-info">
                        <i class="bi bi-inbox fs-4"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>
</div>

<!-- Search & Filter Controls -->
<div class="modern-card p-3 mb-4">
    <form method="get" action="doubts.php" class="row g-2 align-items-center">
        <!-- Search -->
        <div class="col-md-4">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-dark border-secondary text-muted"><i class="bi bi-search"></i></span>
                <input type="text" name="search" class="form-control bg-dark border-secondary text-white" placeholder="Search student name, roll no, doubt..." value="<?= htmlspecialchars($searchQuery) ?>">
            </div>
        </div>

        <!-- Scope -->
        <div class="col-6 col-md-2">
            <select name="scope" class="form-select form-select-sm bg-dark border-secondary text-white">
                <option value="all" <?= $scopeFilter === 'all' ? 'selected' : '' ?>>All Doubts</option>
                <option value="me" <?= $scopeFilter === 'me' ? 'selected' : '' ?>>Assigned to Me</option>
                <option value="unassigned" <?= $scopeFilter === 'unassigned' ? 'selected' : '' ?>>Unassigned (Any Admin)</option>
            </select>
        </div>

        <!-- Status -->
        <div class="col-6 col-md-2">
            <select name="status" class="form-select form-select-sm bg-dark border-secondary text-white">
                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All Statuses</option>
                <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending Only</option>
                <option value="answered" <?= $statusFilter === 'answered' ? 'selected' : '' ?>>Answered / Active</option>
                <option value="closed" <?= $statusFilter === 'closed' ? 'selected' : '' ?>>Closed / Resolved</option>
            </select>
        </div>

        <!-- Category -->
        <div class="col-6 col-md-2">
            <select name="category" class="form-select form-select-sm bg-dark border-secondary text-white">
                <option value="all" <?= $categoryFilter === 'all' ? 'selected' : '' ?>>All Categories</option>
                <option value="Academics" <?= $categoryFilter === 'Academics' ? 'selected' : '' ?>>Academics</option>
                <option value="Examinations" <?= $categoryFilter === 'Examinations' ? 'selected' : '' ?>>Examinations</option>
                <option value="Fees & Accounts" <?= $categoryFilter === 'Fees & Accounts' ? 'selected' : '' ?>>Fees & Accounts</option>
                <option value="Timetable" <?= $categoryFilter === 'Timetable' ? 'selected' : '' ?>>Timetable</option>
                <option value="Certificates & Documents" <?= $categoryFilter === 'Certificates & Documents' ? 'selected' : '' ?>>Certificates</option>
                <option value="Hostel & Campus" <?= $categoryFilter === 'Hostel & Campus' ? 'selected' : '' ?>>Hostel & Campus</option>
                <option value="General" <?= $categoryFilter === 'General' ? 'selected' : '' ?>>General</option>
            </select>
        </div>

        <!-- Submit & Reset -->
        <div class="col-6 col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
            <a href="doubts.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-x-circle"></i></a>
        </div>
    </form>
</div>

<!-- Doubts Display -->
<div id="doubtsTable">
    <?php if (empty($doubts)): ?>
        <div class="modern-card p-5 text-center my-4">
            <div class="mb-3 text-muted">
                <i class="bi bi-clipboard-check display-2 opacity-50"></i>
            </div>
            <h4>No doubts match your criteria</h4>
            <p class="text-muted mb-3">All student questions have been resolved or no inquiries meet the current filter.</p>
            <a href="doubts.php" class="btn btn-outline-primary rounded-pill">Reset Filters</a>
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($doubts as $d): ?>
                <?php
                $isViewing = ($viewId === (int)$d['id']);
                $priorityBadge = 'bg-secondary';
                if ($d['priority'] === 'Urgent') $priorityBadge = 'bg-danger text-white';
                elseif ($d['priority'] === 'High') $priorityBadge = 'bg-warning text-dark';
                elseif ($d['priority'] === 'Medium') $priorityBadge = 'bg-info text-dark';

                $statusBadge = 'bg-warning text-dark';
                if ($d['status'] === 'Answered') $statusBadge = 'bg-success text-white';
                elseif ($d['status'] === 'In Progress') $statusBadge = 'bg-info text-dark';
                elseif ($d['status'] === 'Closed') $statusBadge = 'bg-secondary text-white';

                $isDirectedToMe = ($d['admin_id'] && (int)$d['admin_id'] === $currentAdminId);
                ?>
                <div class="col-12" id="doubt-item-<?= $d['id'] ?>">
                    <div class="modern-card p-4 <?= $isViewing ? 'border-primary shadow-lg' : '' ?>">
                        <div class="row align-items-start g-3">
                            <!-- WHICH STUDENT SECTION -->
                            <div class="col-lg-4 border-end border-secondary border-opacity-25 pe-lg-3">
                                <div class="d-flex align-items-center gap-3 mb-2">
                                    <div class="avatar-circle bg-primary bg-opacity-25 text-primary fw-bold p-3 rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                                        <?= strtoupper(substr($d['first_name'], 0, 1) . substr($d['last_name'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold text-white mb-0">
                                            <?= htmlspecialchars($d['first_name'] . ' ' . $d['last_name']) ?>
                                        </h6>
                                        <span class="badge bg-dark border border-secondary text-info small">
                                            ID: <?= htmlspecialchars($d['enrollment_no']) ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="small text-muted mb-1">
                                    <i class="bi bi-mortarboard me-1 text-primary"></i>
                                    <strong>Course:</strong> <?= htmlspecialchars($d['course_name'] ?? 'N/A') ?> (Sem <?= htmlspecialchars($d['current_semester']) ?>)
                                </div>
                                <div class="small text-muted mb-1">
                                    <i class="bi bi-building me-1 text-success"></i>
                                    <strong>Dept:</strong> <?= htmlspecialchars($d['department_name'] ?? 'N/A') ?>
                                </div>
                                <div class="small text-muted">
                                    <i class="bi bi-envelope me-1 text-warning"></i>
                                    <a href="mailto:<?= htmlspecialchars($d['student_email']) ?>" class="text-decoration-none text-muted"><?= htmlspecialchars($d['student_email']) ?></a>
                                    <?php if (!empty($d['student_phone'])): ?>
                                        &bull; <i class="bi bi-telephone ms-1"></i> <?= htmlspecialchars($d['student_phone']) ?>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- WHAT DOUBT SECTION -->
                            <div class="col-lg-8 ps-lg-3">
                                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                    <div class="d-flex flex-wrap gap-1 align-items-center">
                                        <span class="badge bg-primary bg-opacity-25 text-primary border border-primary border-opacity-25">
                                            <?= htmlspecialchars($d['category']) ?>
                                        </span>
                                        <span class="badge <?= $priorityBadge ?>">
                                            <?= htmlspecialchars($d['priority']) ?>
                                        </span>
                                        <span class="badge <?= $statusBadge ?>">
                                            <?= htmlspecialchars($d['status']) ?>
                                        </span>

                                        <!-- Target Recipient Info -->
                                        <?php if (!empty($d['teacher_first_name'])): ?>
                                            <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-50">
                                                <i class="bi bi-person-workspace me-1"></i>Directed to Teacher: Prof. <?= htmlspecialchars($d['teacher_first_name'] . ' ' . $d['teacher_last_name']) ?>
                                            </span>
                                        <?php elseif ($isDirectedToMe): ?>
                                            <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-50">
                                                <i class="bi bi-check-circle me-1"></i>Directly Assigned to You
                                            </span>
                                        <?php elseif ($d['admin_id']): ?>
                                            <span class="badge bg-secondary bg-opacity-50 text-light">
                                                <i class="bi bi-person-badge me-1"></i>Assigned to: <?= htmlspecialchars($d['admin_username']) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-warning bg-opacity-25 text-warning border border-warning border-opacity-25">
                                                <i class="bi bi-globe me-1"></i>Open to Any Admin / Teacher
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <span class="text-muted small">
                                        <i class="bi bi-clock me-1"></i><?= timeAgo($d['created_at']) ?>
                                    </span>
                                </div>

                                <h5 class="fw-bold text-white mb-2"><?= htmlspecialchars($d['subject']) ?></h5>

                                <!-- Full Doubt Description -->
                                <div class="p-3 rounded-3 bg-dark bg-opacity-50 border border-secondary border-opacity-25 mb-3 text-light">
                                    <p class="mb-0" style="white-space: pre-wrap;"><?= htmlspecialchars($d['doubt_text']) ?></p>
                                </div>

                                <!-- Action Buttons -->
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <div class="text-muted small">
                                        <i class="bi bi-chat-left-text me-1"></i>
                                        <strong><?= $d['reply_count'] ?></strong> <?= $d['reply_count'] == 1 ? 'reply' : 'replies' ?>
                                        <?php if ($d['latest_reply_time']): ?>
                                            &bull; Last activity <?= timeAgo($d['latest_reply_time']) ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <button class="btn btn-primary btn-sm rounded-pill" type="button" data-bs-toggle="collapse" data-bs-target="#adminThread-<?= $d['id'] ?>" aria-expanded="<?= $isViewing ? 'true' : 'false' ?>">
                                            <i class="bi bi-reply-fill me-1"></i>Reply & Manage
                                        </button>

                                        <!-- Quick Status Dropdown -->
                                        <div class="dropdown">
                                            <button class="btn btn-outline-secondary btn-sm rounded-pill dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                Status
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end bg-dark border-secondary">
                                                <li>
                                                    <form method="post">
                                                        <input type="hidden" name="action" value="update_status">
                                                        <input type="hidden" name="doubt_id" value="<?= $d['id'] ?>">
                                                        <input type="hidden" name="status" value="Pending">
                                                        <button type="submit" class="dropdown-item text-warning">Mark as Pending</button>
                                                    </form>
                                                </li>
                                                <li>
                                                    <form method="post">
                                                        <input type="hidden" name="action" value="update_status">
                                                        <input type="hidden" name="doubt_id" value="<?= $d['id'] ?>">
                                                        <input type="hidden" name="status" value="In Progress">
                                                        <button type="submit" class="dropdown-item text-info">Mark as In Progress</button>
                                                    </form>
                                                </li>
                                                <li>
                                                    <form method="post">
                                                        <input type="hidden" name="action" value="update_status">
                                                        <input type="hidden" name="doubt_id" value="<?= $d['id'] ?>">
                                                        <input type="hidden" name="status" value="Answered">
                                                        <button type="submit" class="dropdown-item text-success">Mark as Answered</button>
                                                    </form>
                                                </li>
                                                <li>
                                                    <form method="post">
                                                        <input type="hidden" name="action" value="update_status">
                                                        <input type="hidden" name="doubt_id" value="<?= $d['id'] ?>">
                                                        <input type="hidden" name="status" value="Closed">
                                                        <button type="submit" class="dropdown-item text-secondary">Mark as Closed</button>
                                                    </form>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>

                                <!-- Collapsible Reply & Thread Area -->
                                <div class="collapse mt-3 <?= $isViewing ? 'show' : '' ?>" id="adminThread-<?= $d['id'] ?>">
                                    <div class="card card-body bg-dark border-secondary border-opacity-50 p-4 rounded-3">
                                        <h6 class="fw-bold mb-3 text-white border-bottom border-secondary pb-2">
                                            <i class="bi bi-chat-quote-fill me-2 text-primary"></i>Conversation History
                                        </h6>

                                        <?php
                                        // Fetch thread with teacher join
                                        $stmtR = $pdo->prepare("
                                            SELECT dr.*, u.username, u.role, u.email,
                                                   t.first_name as teacher_first_name, t.last_name as teacher_last_name, t.designation as teacher_designation
                                            FROM doubt_replies dr 
                                            JOIN users u ON dr.user_id = u.id 
                                            LEFT JOIN teachers t ON t.user_id = u.id
                                            WHERE dr.doubt_id = ? 
                                            ORDER BY dr.created_at ASC
                                        ");
                                        $stmtR->execute([$d['id']]);
                                        $repliesList = $stmtR->fetchAll();
                                        ?>

                                        <?php if (empty($repliesList)): ?>
                                            <div class="text-center py-3 text-muted">
                                                <i class="bi bi-chat-left-dots fs-3 d-block mb-1 opacity-50"></i>
                                                <span class="small">No replies yet. Type an answer below to respond to <?= htmlspecialchars($d['first_name']) ?>.</span>
                                            </div>
                                        <?php else: ?>
                                            <div class="d-flex flex-column gap-3 mb-4">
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
                                                                <?php elseif ($isAdmin): ?>
                                                                    <span class="badge bg-primary text-white">
                                                                        <i class="bi bi-shield-check me-1"></i>Admin: <?= htmlspecialchars($rep['username']) ?>
                                                                    </span>
                                                                <?php else: ?>
                                                                    <span class="badge bg-secondary text-white">
                                                                        <i class="bi bi-person me-1"></i>Student: <?= htmlspecialchars($d['first_name'] . ' ' . $d['last_name']) ?>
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

                                        <!-- Admin Response Form -->
                                        <div class="p-3 bg-secondary bg-opacity-10 rounded-3 border border-secondary border-opacity-25">
                                            <h6 class="fw-bold text-white mb-3">
                                                <i class="bi bi-send-fill text-primary me-2"></i>Send Answer / Reply to Student
                                            </h6>
                                            <form method="post" action="doubts.php">
                                                <input type="hidden" name="action" value="reply_doubt">
                                                <input type="hidden" name="doubt_id" value="<?= $d['id'] ?>">

                                                <div class="mb-3">
                                                    <textarea name="reply_text" class="form-control bg-dark border-secondary text-white" rows="4" placeholder="Write your solution, explanation, or instructions for <?= htmlspecialchars($d['first_name']) ?>..." required></textarea>
                                                </div>

                                                <div class="row align-items-center g-2">
                                                    <div class="col-md-5">
                                                        <div class="input-group input-group-sm">
                                                            <span class="input-group-text bg-dark border-secondary text-muted">Update Status:</span>
                                                            <select name="status" class="form-select bg-dark border-secondary text-white">
                                                                <option value="Answered" selected>Answered (Resolved)</option>
                                                                <option value="In Progress">In Progress (Needs follow-up)</option>
                                                                <option value="Closed">Closed</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-7 text-md-end">
                                                        <button type="submit" class="btn btn-primary px-4 btn-sm rounded-pill">
                                                            <i class="bi bi-check2-circle me-1"></i>Submit Answer & Notify Student
                                                        </button>
                                                    </div>
                                                </div>
                                            </form>
                                        </div>

                                        <!-- Reassign Section -->
                                        <div class="mt-3 pt-3 border-top border-secondary border-opacity-25 d-flex align-items-center justify-content-between flex-wrap gap-2">
                                            <span class="small text-muted">Need another department to handle this?</span>
                                            <form method="post" class="d-flex align-items-center gap-2">
                                                <input type="hidden" name="action" value="assign_admin">
                                                <input type="hidden" name="doubt_id" value="<?= $d['id'] ?>">
                                                <select name="admin_id" class="form-select form-select-sm bg-dark border-secondary text-white" style="width: auto;">
                                                    <option value="">-- Unassigned (Open to Any) --</option>
                                                    <?php foreach ($adminsList as $adm): ?>
                                                        <option value="<?= $adm['id'] ?>" <?= ((int)$d['admin_id'] === (int)$adm['id']) ? 'selected' : '' ?>>
                                                            <?= htmlspecialchars($adm['username']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button type="submit" class="btn btn-outline-secondary btn-sm">Reassign</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
