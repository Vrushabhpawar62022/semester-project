<?php
// teacher/examinations.php
require_once __DIR__ . '/../includes/auth.php';
requireRole(['teacher', 'faculty']);

$stmt = $pdo->query("
    SELECT e.*, c.name as course_name 
    FROM examinations e 
    JOIN courses c ON e.course_id = c.id 
    ORDER BY e.exam_date DESC, e.start_time ASC
");
$exams = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4 align-items-center">
    <div class="col-md-7">
        <h2 class="fw-bold mb-1"><i class="bi bi-pencil-square text-info me-2"></i>Examinations Schedule</h2>
        <p class="text-muted mb-0">Upcoming and conducted college examinations, subjects, dates, and venues.</p>
    </div>
    <div class="col-md-5 text-md-end mt-3 mt-md-0">
        <span class="badge bg-info text-dark fs-6 px-3 py-2">
            Total Exams: <?= count($exams) ?>
        </span>
    </div>
</div>

<div class="modern-card shadow-sm p-4">
    <?php if (empty($exams)): ?>
        <div class="text-center py-5 text-muted">
            <i class="bi bi-calendar-x display-1 opacity-50 mb-3 d-block"></i>
            <h5>No examinations scheduled</h5>
            <p class="small mb-0">No exam timetables have been published yet.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr class="text-muted small">
                        <th>Date & Time</th>
                        <th>Course & Semester</th>
                        <th>Subject</th>
                        <th>Exam Type</th>
                        <th>Venue / Hall</th>
                        <th>Instructions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($exams as $exam): ?>
                        <?php
                        $isUpcoming = strtotime($exam['exam_date']) >= strtotime('today');
                        ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-white"><?= date('D, M j, Y', strtotime($exam['exam_date'])) ?></div>
                                <small class="text-muted"><?= date('g:i A', strtotime($exam['start_time'])) ?> - <?= date('g:i A', strtotime($exam['end_time'])) ?></small>
                                <?php if ($isUpcoming): ?>
                                    <span class="badge bg-success ms-1 small">Upcoming</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary ms-1 small">Completed</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="text-light"><?= htmlspecialchars($exam['course_name']) ?></div>
                                <small class="text-muted">Semester <?= htmlspecialchars($exam['semester']) ?></small>
                            </td>
                            <td>
                                <div class="fw-semibold text-white"><?= htmlspecialchars($exam['subject']) ?></div>
                            </td>
                            <td>
                                <span class="badge bg-primary bg-opacity-25 text-primary border border-primary border-opacity-25">
                                    <?= htmlspecialchars($exam['exam_type'] ?? 'Regular') ?>
                                </span>
                            </td>
                            <td>
                                <span class="text-light"><i class="bi bi-geo-alt me-1 text-warning"></i><?= htmlspecialchars($exam['venue'] ?? 'Main Block') ?></span>
                            </td>
                            <td>
                                <small class="text-muted"><?= htmlspecialchars($exam['instructions'] ?? 'N/A') ?></small>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
