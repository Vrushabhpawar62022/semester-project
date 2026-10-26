<?php
// teacher/students.php
require_once __DIR__ . '/../includes/auth.php';
requireRole(['teacher', 'faculty']);

$search = trim($_GET['search'] ?? '');
$courseFilter = !empty($_GET['course_id']) ? (int)$_GET['course_id'] : 0;
$semesterFilter = !empty($_GET['semester']) ? (int)$_GET['semester'] : 0;

$query = "
    SELECT s.*, u.email, u.username, c.name as course_name, d.name as department_name 
    FROM students s 
    JOIN users u ON s.user_id = u.id 
    LEFT JOIN courses c ON s.course_id = c.id 
    LEFT JOIN departments d ON c.department_id = d.id 
    WHERE 1=1
";
$params = [];

if ($courseFilter > 0) {
    $query .= " AND s.course_id = ?";
    $params[] = $courseFilter;
}

if ($semesterFilter > 0) {
    $query .= " AND s.current_semester = ?";
    $params[] = $semesterFilter;
}

if (!empty($search)) {
    $query .= " AND (s.first_name LIKE ? OR s.last_name LIKE ? OR s.enrollment_no LIKE ? OR u.email LIKE ?)";
    $like = "%$search%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$query .= " ORDER BY s.id DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$students = $stmt->fetchAll();

$courses = $pdo->query("SELECT id, name FROM courses ORDER BY name ASC")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4 align-items-center">
    <div class="col-md-7">
        <h2 class="fw-bold mb-1"><i class="bi bi-people text-primary me-2"></i>Students Directory</h2>
        <p class="text-muted mb-0">Browse student profiles, enrollment records, and course assignments.</p>
    </div>
    <div class="col-md-5 text-md-end mt-3 mt-md-0">
        <span class="badge bg-primary fs-6 px-3 py-2">
            Total Students Found: <?= count($students) ?>
        </span>
    </div>
</div>

<!-- Search & Filter Card -->
<div class="modern-card p-3 mb-4">
    <form method="get" class="row g-2 align-items-center">
        <div class="col-md-5">
            <div class="input-group">
                <span class="input-group-text bg-dark border-secondary text-muted"><i class="bi bi-search"></i></span>
                <input type="text" name="search" class="form-control bg-dark border-secondary text-white" placeholder="Search by name, enrollment no, or email..." value="<?= htmlspecialchars($search) ?>">
            </div>
        </div>
        <div class="col-md-3">
            <select name="course_id" class="form-select bg-dark border-secondary text-white" onchange="this.form.submit()">
                <option value="0">All Courses</option>
                <?php foreach ($courses as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $courseFilter === (int)$c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <select name="semester" class="form-select bg-dark border-secondary text-white" onchange="this.form.submit()">
                <option value="0">All Semesters</option>
                <?php for ($i = 1; $i <= 8; $i++): ?>
                    <option value="<?= $i ?>" <?= $semesterFilter === $i ? 'selected' : '' ?>>Sem <?= $i ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1"><i class="bi bi-filter me-1"></i>Filter</button>
            <a href="students.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
        </div>
    </form>
</div>

<!-- Students Table -->
<div class="modern-card shadow-sm p-4">
    <?php if (empty($students)): ?>
        <div class="text-center py-5 text-muted">
            <i class="bi bi-person-x display-1 opacity-50 mb-3 d-block"></i>
            <h5>No students found</h5>
            <p class="small mb-0">Try clearing your filters or search query.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr class="text-muted small">
                        <th>Enrollment No</th>
                        <th>Student Name</th>
                        <th>Course & Department</th>
                        <th>Semester</th>
                        <th>Contact Email</th>
                        <th>Doubts Asked</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $s): ?>
                        <?php
                        $doubtCnt = (int)$pdo->query("SELECT COUNT(*) FROM student_doubts WHERE student_id = " . (int)$s['id'])->fetchColumn();
                        ?>
                        <tr>
                            <td>
                                <span class="badge bg-dark border border-secondary text-light font-monospace">
                                    <?= htmlspecialchars($s['enrollment_no']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="fw-bold text-white"><?= htmlspecialchars($s['first_name'] . ' ' . $s['last_name']) ?></div>
                                <small class="text-muted">@<?= htmlspecialchars($s['username']) ?></small>
                            </td>
                            <td>
                                <div class="text-light"><?= htmlspecialchars($s['course_name'] ?? 'N/A') ?></div>
                                <small class="text-muted"><?= htmlspecialchars($s['department_name'] ?? '') ?></small>
                            </td>
                            <td>
                                <span class="badge bg-secondary bg-opacity-50">Semester <?= htmlspecialchars($s['current_semester']) ?></span>
                            </td>
                            <td>
                                <a href="mailto:<?= htmlspecialchars($s['email']) ?>" class="text-decoration-none small text-info">
                                    <i class="bi bi-envelope me-1"></i><?= htmlspecialchars($s['email']) ?>
                                </a>
                            </td>
                            <td>
                                <?php if ($doubtCnt > 0): ?>
                                    <a href="doubts.php?search=<?= urlencode($s['enrollment_no']) ?>" class="badge bg-warning text-dark text-decoration-none">
                                        <i class="bi bi-patch-question me-1"></i><?= $doubtCnt ?> doubt(s)
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted small">0</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
