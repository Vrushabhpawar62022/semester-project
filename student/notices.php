<?php
// student/notices.php
require_once '../includes/auth.php';
requireRole('student');

// Fetch student specific data
$stmtStudent = $pdo->prepare("
    SELECT s.current_semester, c.department_id 
    FROM students s 
    LEFT JOIN courses c ON s.course_id = c.id 
    WHERE s.user_id = ?
");
$stmtStudent->execute([$_SESSION['user_id']]);
$student = $stmtStudent->fetch();

$departmentId = $student ? $student['department_id'] : null;
$semester = $student ? $student['current_semester'] : null;
$year = $semester ? ceil($semester / 2) : null;

// Query notices targeted at all or specifically this student
$sql = "SELECT * FROM documents WHERE category = 'notice' 
        AND publish_date <= NOW() 
        AND (expiry_date IS NULL OR expiry_date > NOW())
        AND (target_department_id IS NULL OR target_department_id = :dept_id)
        AND (target_year IS NULL OR target_year = :year)
        AND (target_semester IS NULL OR target_semester = :sem)
        ORDER BY publish_date DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':dept_id' => $departmentId,
    ':year' => $year,
    ':sem' => $semester
]);
$notices = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2>Notices & Announcements</h2>
        <p class="text-muted">Stay updated with the latest college notices.</p>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card shadow-sm">
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php if ($notices): ?>
                        <?php foreach ($notices as $notice): ?>
                            <div class="list-group-item p-4">
                                <div class="d-flex w-100 justify-content-between align-items-center">
                                    <h5 class="mb-1 text-primary"><?= htmlspecialchars($notice['title']) ?></h5>
                                    <small class="text-muted"><?= date('M j, Y - g:i A', strtotime($notice['created_at'])) ?></small>
                                </div>
                                <p class="mb-1 text-muted">A new notice has been published. Click below to view the attached document.</p>
                                <a href="<?= htmlspecialchars($notice['file_path']) ?>" target="_blank" class="btn btn-sm btn-outline-primary mt-2">
                                    <i class="bi bi-download"></i> View Document
                                </a>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="p-4 text-center text-muted">No notices found.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
