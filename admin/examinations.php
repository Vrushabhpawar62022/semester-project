<?php
// admin/examinations.php
require_once '../includes/auth.php';
require_once '../includes/admin_functions.php';
requireRole('admin');

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_exam') {
        $course_id = (int)$_POST['course_id'];
        $semester = (int)$_POST['semester'];
        $subject = trim($_POST['subject']);
        $exam_date = $_POST['exam_date'];
        $start_time = $_POST['start_time'];
        $end_time = $_POST['end_time'];
        $exam_type = trim($_POST['exam_type']);
        $venue = trim($_POST['venue']);
        $instructions = trim($_POST['instructions']);
        
        if ($end_time <= $start_time) {
            $error = "End time must be after start time.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO examinations (course_id, semester, subject, exam_date, start_time, end_time, exam_type, venue, instructions) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            if ($stmt->execute([$course_id, $semester, $subject, $exam_date, $start_time, $end_time, $exam_type, $venue, $instructions])) {
                logAdminActivity($pdo, 'Added Examination', 'examinations', $pdo->lastInsertId(), "Course: $course_id, Sub: $subject");
                $success = "Examination scheduled successfully.";
            } else {
                $error = "Failed to schedule examination.";
            }
        }
    }
}

// Fetch available courses
$courses = $pdo->query("SELECT id, name FROM courses")->fetchAll();

$stmt = $pdo->query("
    SELECT e.*, c.name as course_name 
    FROM examinations e 
    JOIN courses c ON e.course_id = c.id 
    ORDER BY e.exam_date DESC, e.start_time ASC
");
$exams = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2>Examination Management</h2>
        <p class="text-muted">Schedule and manage examinations.</p>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-md-4 mb-4">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Schedule Examination</h5>
            </div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="action" value="add_exam">
                    <div class="mb-3">
                        <label class="form-label">Course</label>
                        <select name="course_id" class="form-select" required>
                            <option value="">Select Course...</option>
                            <?php foreach ($courses as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Semester</label>
                        <input type="number" name="semester" class="form-control" min="1" max="8" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Subject</label>
                        <input type="text" name="subject" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Date</label>
                        <input type="date" name="exam_date" class="form-control" required>
                    </div>
                    <div class="row mb-3">
                        <div class="col-6">
                            <label class="form-label">Start Time</label>
                            <input type="time" name="start_time" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">End Time</label>
                            <input type="time" name="end_time" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Exam Type</label>
                        <select name="exam_type" class="form-select" required>
                            <option value="Mid-Term">Mid-Term</option>
                            <option value="Final">Final</option>
                            <option value="Practical">Practical</option>
                            <option value="Supplementary">Supplementary</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Venue</label>
                        <input type="text" name="venue" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Instructions (Optional)</label>
                        <textarea name="instructions" class="form-control" rows="2"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Publish Schedule</button>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-8 mb-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white">
                <h5 class="mb-0">Examination Schedules</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Date/Time</th>
                                <th>Course/Sem</th>
                                <th>Subject</th>
                                <th>Type</th>
                                <th>Venue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($exams): ?>
                                <?php foreach ($exams as $e): ?>
                                    <tr>
                                        <td>
                                            <strong><?= date('M j, Y', strtotime($e['exam_date'])) ?></strong><br>
                                            <small class="text-muted"><?= date('g:i A', strtotime($e['start_time'])) ?> - <?= date('g:i A', strtotime($e['end_time'])) ?></small>
                                        </td>
                                        <td><?= htmlspecialchars($e['course_name']) ?><br>Sem <?= $e['semester'] ?></td>
                                        <td class="fw-bold"><?= htmlspecialchars($e['subject']) ?></td>
                                        <td><span class="badge bg-secondary"><?= htmlspecialchars($e['exam_type']) ?></span></td>
                                        <td><?= htmlspecialchars($e['venue']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="5" class="text-center py-4 text-muted">No examinations scheduled.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
