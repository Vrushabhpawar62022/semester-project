<?php
// student/timetable.php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireRole('student');

$studentId = getStudentId($_SESSION['user_id'], $pdo);

// Get student course & semester
$stmtS = $pdo->prepare("SELECT course_id, current_semester FROM students WHERE id = ?");
$stmtS->execute([$studentId]);
$student = $stmtS->fetch();

$timetable = [];
if ($student) {
    $stmtT = $pdo->prepare("SELECT * FROM timetable WHERE course_id = ? AND semester = ? AND status = 'published' ORDER BY FIELD(day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'), start_time ASC");
    $stmtT->execute([$student['course_id'], $student['current_semester']]);
    $results = $stmtT->fetchAll();
    
    foreach ($results as $row) {
        $timetable[$row['day_of_week']][] = $row;
    }
}

$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
$today = date('l');

require_once '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2>Timetable</h2>
        <p class="text-muted">Your weekly class schedule.</p>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <?php if (!$student || empty($results)): ?>
            <div class="alert alert-info">No timetable has been published for your course/semester yet.</div>
        <?php else: ?>
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Graphical Timetable</h5>
                </div>
                <div class="card-body p-0">
                    <?php 
                    $timetable_records = $results;
                    $is_admin = false;
                    include '../admin/timetable_graphical.php'; 
                    ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
