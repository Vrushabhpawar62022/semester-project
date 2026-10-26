<?php
// teacher/timetable.php
require_once __DIR__ . '/../includes/auth.php';
requireRole(['teacher', 'faculty']);

// Fetch courses
$courses = $pdo->query("SELECT id, name FROM courses ORDER BY name ASC")->fetchAll();
$selectedCourseId = !empty($_GET['course_id']) ? (int)$_GET['course_id'] : ($courses[0]['id'] ?? 1);
$selectedSemester = !empty($_GET['semester']) ? (int)$_GET['semester'] : 1;

$stmtT = $pdo->prepare("
    SELECT t.*, c.name as course_name 
    FROM timetable t 
    JOIN courses c ON t.course_id = c.id 
    WHERE t.course_id = ? AND t.semester = ?
    ORDER BY FIELD(t.day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'), t.start_time ASC
");
$stmtT->execute([$selectedCourseId, $selectedSemester]);
$results = $stmtT->fetchAll();

$timetableByDay = [];
foreach ($results as $row) {
    $timetableByDay[$row['day_of_week']][] = $row;
}
$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4 align-items-center">
    <div class="col-md-7">
        <h2 class="fw-bold mb-1"><i class="bi bi-calendar3 text-info me-2"></i>Class Timetable Schedule</h2>
        <p class="text-muted mb-0">View class lectures, practicals, and hall assignments by course and semester.</p>
    </div>
</div>

<!-- Selector Card -->
<div class="modern-card p-3 mb-4">
    <form method="get" class="row g-2 align-items-center">
        <div class="col-md-6">
            <label class="form-label text-muted small fw-bold">Course / Department</label>
            <select name="course_id" class="form-select bg-dark border-secondary text-white" onchange="this.form.submit()">
                <?php foreach ($courses as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $selectedCourseId === (int)$c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label text-muted small fw-bold">Semester</label>
            <select name="semester" class="form-select bg-dark border-secondary text-white" onchange="this.form.submit()">
                <?php for ($s = 1; $s <= 8; $s++): ?>
                    <option value="<?= $s ?>" <?= $selectedSemester === $s ? 'selected' : '' ?>>Semester <?= $s ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="col-md-2 mt-4">
            <button type="submit" class="btn btn-info w-100 text-dark fw-semibold"><i class="bi bi-eye me-1"></i>View</button>
        </div>
    </form>
</div>

<!-- Timetable Display -->
<?php if (empty($results)): ?>
    <div class="modern-card p-5 text-center my-4">
        <i class="bi bi-calendar-x display-1 text-muted opacity-50 mb-3 d-block"></i>
        <h5>No Timetable Scheduled</h5>
        <p class="text-muted mb-0">There are no classes scheduled for Semester <?= $selectedSemester ?> of this course yet.</p>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($days as $day): ?>
            <?php if (!empty($timetableByDay[$day])): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="modern-card shadow-sm h-100 p-4">
                        <h5 class="fw-bold text-white mb-3 border-bottom border-secondary pb-2">
                            <i class="bi bi-calendar-day text-primary me-2"></i><?= $day ?>
                        </h5>
                        <div class="d-flex flex-column gap-3">
                            <?php foreach ($timetableByDay[$day] as $slot): ?>
                                <div class="p-3 rounded-3 bg-dark bg-opacity-50 border border-secondary border-opacity-25">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="badge bg-primary bg-opacity-25 text-primary border border-primary border-opacity-25">
                                            <?= date('g:i A', strtotime($slot['start_time'])) ?> - <?= date('g:i A', strtotime($slot['end_time'])) ?>
                                        </span>
                                        <?php if (!empty($slot['room_number'])): ?>
                                            <span class="badge bg-secondary bg-opacity-50 text-light small"><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($slot['room_number']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <h6 class="fw-bold text-white mb-1"><?= htmlspecialchars($slot['subject_name'] ?? $slot['subject']) ?></h6>
                                    <?php if (!empty($slot['faculty_name'])): ?>
                                        <div class="small text-muted"><i class="bi bi-person me-1"></i><?= htmlspecialchars($slot['faculty_name']) ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
