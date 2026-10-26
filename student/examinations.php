<?php
// student/examinations.php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireRole('student');

$studentId = getStudentId($_SESSION['user_id'], $pdo);

$stmtS = $pdo->prepare("SELECT course_id, current_semester FROM students WHERE id = ?");
$stmtS->execute([$studentId]);
$student = $stmtS->fetch();

$upcomingExams = [];
$pastExams = [];

if ($student) {
    $stmtE = $pdo->prepare("SELECT * FROM examinations WHERE course_id = ? AND semester = ? ORDER BY exam_date ASC, start_time ASC");
    $stmtE->execute([$student['course_id'], $student['current_semester']]);
    $exams = $stmtE->fetchAll();
    
    $today = date('Y-m-d');
    foreach ($exams as $exam) {
        if ($exam['exam_date'] >= $today) {
            $upcomingExams[] = $exam;
        } else {
            $pastExams[] = $exam;
        }
    }
}

require_once '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2>Examinations</h2>
        <p class="text-muted">Your exam schedule and venues.</p>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <ul class="nav nav-tabs mb-3" id="examTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="upcoming-tab" data-bs-toggle="tab" data-bs-target="#upcoming" type="button" role="tab" aria-controls="upcoming" aria-selected="true">Upcoming Exams</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="past-tab" data-bs-toggle="tab" data-bs-target="#past" type="button" role="tab" aria-controls="past" aria-selected="false">Past Exams</button>
            </li>
        </ul>
        <div class="tab-content" id="examTabsContent">
            <div class="tab-pane fade show active" id="upcoming" role="tabpanel" aria-labelledby="upcoming-tab">
                <?php if (empty($upcomingExams)): ?>
                    <div class="alert alert-info">No upcoming examinations found.</div>
                <?php else: ?>
                    <div class="row g-4">
                        <?php foreach ($upcomingExams as $exam): ?>
                            <div class="col-md-6">
                                <div class="card shadow-sm border-primary h-100">
                                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                                        <h5 class="mb-0"><?= htmlspecialchars($exam['subject']) ?></h5>
                                        <span class="badge bg-light text-primary"><?= htmlspecialchars($exam['exam_type']) ?></span>
                                    </div>
                                    <div class="card-body">
                                        <p><strong><i class="bi bi-calendar-event"></i> Date:</strong> <?= date('F j, Y', strtotime($exam['exam_date'])) ?></p>
                                        <p><strong><i class="bi bi-clock"></i> Time:</strong> <?= date('g:i A', strtotime($exam['start_time'])) ?> - <?= date('g:i A', strtotime($exam['end_time'])) ?></p>
                                        <p><strong><i class="bi bi-geo-alt"></i> Venue:</strong> <?= htmlspecialchars($exam['venue'] ?? 'TBA') ?></p>
                                        <?php if ($exam['instructions']): ?>
                                            <p class="mb-0"><strong><i class="bi bi-info-circle"></i> Instructions:</strong><br>
                                            <small class="text-muted"><?= nl2br(htmlspecialchars($exam['instructions'])) ?></small></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <div class="tab-pane fade" id="past" role="tabpanel" aria-labelledby="past-tab">
                <?php if (empty($pastExams)): ?>
                    <div class="alert alert-secondary">No past examinations found for this semester.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover bg-white shadow-sm rounded">
                            <thead class="table-light">
                                <tr>
                                    <th>Subject</th>
                                    <th>Type</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pastExams as $exam): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($exam['subject']) ?></td>
                                        <td><?= htmlspecialchars($exam['exam_type']) ?></td>
                                        <td><?= date('M j, Y', strtotime($exam['exam_date'])) ?></td>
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

<?php require_once '../includes/footer.php'; ?>
