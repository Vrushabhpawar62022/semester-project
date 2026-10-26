<?php
// admin/timetable.php
require_once '../includes/auth.php';
require_once '../includes/admin_functions.php';
requireRole('admin');

$success = '';
$error = '';

// Handle Actions (Add, Edit, Delete, Publish)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    if ($_POST['action'] === 'add_class' || $_POST['action'] === 'edit_class') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $academic_year = trim($_POST['academic_year']);
        $course_id = (int)$_POST['course_id'];
        $semester = (int)$_POST['semester'];
        $division = trim($_POST['division']);
        $day = $_POST['day_of_week'];
        $start_time = $_POST['start_time'];
        $end_time = $_POST['end_time'];
        
        // Subject, Faculty, Classroom are passed as IDs or Names? Let's use Names for compatibility
        $subject = trim($_POST['subject']); 
        $faculty = trim($_POST['faculty_name']);
        $classroom = trim($_POST['classroom']);
        $lecture_type = trim($_POST['lecture_type']);
        $remarks = trim($_POST['remarks'] ?? '');
        $status = trim($_POST['status'] ?? 'draft');

        // Validation D: Invalid time slots
        if (strtotime($end_time) <= strtotime($start_time)) {
            $error = "Validation Error: End time must be after start time.";
        } else {
            // Conflict Detection
            
            // A. Faculty conflict
            if (!empty($faculty)) {
                $stmtFac = $pdo->prepare("SELECT COUNT(*) FROM timetable WHERE faculty_name = ? AND day_of_week = ? AND academic_year = ? AND id != ? AND ((start_time < ? AND end_time > ?) OR (start_time < ? AND end_time > ?) OR (start_time >= ? AND end_time <= ?))");
                $stmtFac->execute([$faculty, $day, $academic_year, $id, $end_time, $start_time, $end_time, $start_time, $start_time, $end_time]);
                if ($stmtFac->fetchColumn() > 0) {
                    $error = "Faculty Conflict: $faculty is already assigned to another lecture during this time.";
                }
            }

            // B. Classroom conflict
            if (!$error && !empty($classroom)) {
                $stmtC = $pdo->prepare("SELECT COUNT(*) FROM timetable WHERE classroom = ? AND day_of_week = ? AND academic_year = ? AND id != ? AND ((start_time < ? AND end_time > ?) OR (start_time < ? AND end_time > ?) OR (start_time >= ? AND end_time <= ?))");
                $stmtC->execute([$classroom, $day, $academic_year, $id, $end_time, $start_time, $end_time, $start_time, $start_time, $end_time]);
                if ($stmtC->fetchColumn() > 0) {
                    $error = "Classroom Conflict: Classroom '$classroom' is already booked at that time.";
                }
            }

            // C. Class/division conflict
            if (!$error) {
                $stmtDiv = $pdo->prepare("SELECT COUNT(*) FROM timetable WHERE course_id = ? AND semester = ? AND division = ? AND academic_year = ? AND day_of_week = ? AND id != ? AND ((start_time < ? AND end_time > ?) OR (start_time < ? AND end_time > ?) OR (start_time >= ? AND end_time <= ?))");
                $stmtDiv->execute([$course_id, $semester, $division, $academic_year, $day, $id, $end_time, $start_time, $end_time, $start_time, $start_time, $end_time]);
                if ($stmtDiv->fetchColumn() > 0) {
                    $error = "Class/Division Conflict: Sem $semester Div $division already has a lecture scheduled at this time.";
                }
            }

            if (!$error) {
                if ($_POST['action'] === 'add_class') {
                    $stmt = $pdo->prepare("INSERT INTO timetable (academic_year, course_id, semester, division, day_of_week, start_time, end_time, subject, faculty_name, classroom, lecture_type, status, remarks, updated_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    if ($stmt->execute([$academic_year, $course_id, $semester, $division, $day, $start_time, $end_time, $subject, $faculty, $classroom, $lecture_type, $status, $remarks, $_SESSION['user_id']])) {
                        logAdminActivity($pdo, 'Added Timetable Entry', 'timetable', $pdo->lastInsertId(), "Course: $course_id, Sub: $subject");
                        $success = "Timetable entry added successfully.";
                    } else {
                        $error = "Failed to add timetable entry.";
                    }
                } else {
                    $stmt = $pdo->prepare("UPDATE timetable SET academic_year=?, course_id=?, semester=?, division=?, day_of_week=?, start_time=?, end_time=?, subject=?, faculty_name=?, classroom=?, lecture_type=?, status=?, remarks=?, updated_by=? WHERE id=?");
                    if ($stmt->execute([$academic_year, $course_id, $semester, $division, $day, $start_time, $end_time, $subject, $faculty, $classroom, $lecture_type, $status, $remarks, $_SESSION['user_id'], $id])) {
                        logAdminActivity($pdo, 'Updated Timetable Entry', 'timetable', $id, "Course: $course_id, Sub: $subject");
                        $success = "Timetable entry updated successfully.";
                    } else {
                        $error = "Failed to update timetable entry.";
                    }
                }
            }
        }
    } elseif ($_POST['action'] === 'delete_class') {
        $id = (int)$_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM timetable WHERE id = ?");
        if ($stmt->execute([$id])) {
            logAdminActivity($pdo, 'Deleted Timetable Entry', 'timetable', $id, "");
            $success = "Timetable entry deleted successfully.";
        } else {
            $error = "Failed to delete timetable entry.";
        }
    }
}

// Dashboard Metrics
$total_lectures = $pdo->query("SELECT COUNT(*) FROM timetable")->fetchColumn();
$today_day = date('l');
$today_lectures = $pdo->query("SELECT COUNT(*) FROM timetable WHERE day_of_week = '$today_day'")->fetchColumn();
$total_faculty = $pdo->query("SELECT COUNT(*) FROM faculty WHERE status='active'")->fetchColumn();
$total_classrooms = $pdo->query("SELECT COUNT(*) FROM classrooms WHERE status='active'")->fetchColumn();

// Fetch base lists
$departments = $pdo->query("SELECT id, name FROM departments ORDER BY name ASC")->fetchAll();
$courses = $pdo->query("SELECT id, name FROM courses ORDER BY name ASC")->fetchAll();
$classrooms_list = $pdo->query("SELECT room_number, room_type FROM classrooms WHERE status='active' ORDER BY room_number ASC")->fetchAll();

// Filters for grid
$filter_course = isset($_GET['course_id']) ? (int)$_GET['course_id'] : '';
$filter_sem = isset($_GET['semester']) ? (int)$_GET['semester'] : '';
$filter_div = isset($_GET['division']) ? trim($_GET['division']) : '';

$query = "SELECT t.*, c.name as course_name FROM timetable t JOIN courses c ON t.course_id = c.id WHERE 1=1";
$params = [];
if ($filter_course) { $query .= " AND t.course_id = ?"; $params[] = $filter_course; }
if ($filter_sem) { $query .= " AND t.semester = ?"; $params[] = $filter_sem; }
if ($filter_div) { $query .= " AND t.division = ?"; $params[] = $filter_div; }

$query .= " ORDER BY FIELD(t.day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'), t.start_time ASC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$timetable_records = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2>Timetable Management</h2>
        <p class="text-muted">Professional college ERP timetable scheduler with conflict detection.</p>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($success) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars($error) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<!-- Dashboard Metrics -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card text-white bg-primary shadow-sm h-100">
            <div class="card-body">
                <h6 class="card-title"><i class="bi bi-calendar-check"></i> Total Scheduled Lectures</h6>
                <h3 class="mb-0"><?= $total_lectures ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-info shadow-sm h-100">
            <div class="card-body">
                <h6 class="card-title"><i class="bi bi-calendar-day"></i> Today's Lectures</h6>
                <h3 class="mb-0"><?= $today_lectures ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-success shadow-sm h-100">
            <div class="card-body">
                <h6 class="card-title"><i class="bi bi-person-badge"></i> Active Faculty</h6>
                <h3 class="mb-0"><?= $total_faculty ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-warning shadow-sm h-100">
            <div class="card-body">
                <h6 class="card-title"><i class="bi bi-building"></i> Classrooms & Labs</h6>
                <h3 class="mb-0"><?= $total_classrooms ?></h3>
            </div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-12">
        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Filter Timetable</h5>
                <div>
                    <a href="timetable_generator.php" class="btn btn-warning btn-sm me-2"><i class="bi bi-magic"></i> Auto-Generator & Config</a>
                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addTimetableModal"><i class="bi bi-plus-lg"></i> Create Entry</button>
                </div>
            </div>
            <div class="card-body">
                <form method="get" class="row g-3">
                    <div class="col-md-3">
                        <select name="course_id" class="form-select">
                            <option value="">All Courses</option>
                            <?php foreach ($courses as $c): ?>
                                <option value="<?= $c['id'] ?>" <?= $filter_course == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select name="semester" class="form-select">
                            <option value="">All Semesters</option>
                            <?php for($i=1; $i<=8; $i++): ?>
                                <option value="<?= $i ?>" <?= $filter_sem == $i ? 'selected' : '' ?>>Semester <?= $i ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select name="division" class="form-select">
                            <option value="">All Divisions</option>
                            <option value="A" <?= $filter_div == 'A' ? 'selected' : '' ?>>Div A</option>
                            <option value="B" <?= $filter_div == 'B' ? 'selected' : '' ?>>Div B</option>
                            <option value="C" <?= $filter_div == 'C' ? 'selected' : '' ?>>Div C</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-secondary w-100">Apply Filter</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white">
        <h5 class="mb-0">Weekly Timetable View</h5>
    </div>
    <div class="card-body p-0">
        <?php $is_admin = true; include 'timetable_graphical.php'; ?>
        
        <!-- List View (More reliable for variable times) -->
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Day & Time</th>
                        <th>Class</th>
                        <th>Subject & Type</th>
                        <th>Faculty</th>
                        <th>Classroom</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($timetable_records): ?>
                        <?php foreach ($timetable_records as $r): ?>
                            <tr>
                                <td>
                                    <strong><?= $r['day_of_week'] ?></strong><br>
                                    <small class="text-muted"><?= date('h:i A', strtotime($r['start_time'])) ?> - <?= date('h:i A', strtotime($r['end_time'])) ?></small>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($r['course_name']) ?></strong><br>
                                    <small>Sem <?= $r['semester'] ?> | Div <?= htmlspecialchars($r['division']) ?></small>
                                </td>
                                <td>
                                    <?= htmlspecialchars($r['subject']) ?><br>
                                    <span class="badge bg-secondary"><?= $r['lecture_type'] ?></span>
                                </td>
                                <td><?= htmlspecialchars($r['faculty_name'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($r['classroom']) ?></td>
                                <td>
                                    <?php if ($r['status'] == 'published'): ?>
                                        <span class="badge bg-success">Published</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Draft</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editTimetableModal<?= $r['id'] ?>"><i class="bi bi-pencil"></i></button>
                                    <form method="post" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this lecture?');">
                                        <input type="hidden" name="action" value="delete_class">
                                        <input type="hidden" name="id" value="<?= $r['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                            
                            <!-- Edit Modal for this record -->
                            <div class="modal fade" id="editTimetableModal<?= $r['id'] ?>" tabindex="-1">
                                <div class="modal-dialog modal-lg">
                                    <form method="post" class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Edit Timetable Entry</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <input type="hidden" name="action" value="edit_class">
                                            <input type="hidden" name="id" value="<?= $r['id'] ?>">
                                            
                                            <div class="row g-3">
                                                <div class="col-md-4">
                                                    <label class="form-label">Academic Year</label>
                                                    <input type="text" name="academic_year" class="form-control" value="<?= htmlspecialchars($r['academic_year']) ?>" required>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Course</label>
                                                    <select name="course_id" class="form-select" required>
                                                        <?php foreach ($courses as $c): ?>
                                                            <option value="<?= $c['id'] ?>" <?= $c['id'] == $r['course_id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="col-md-2">
                                                    <label class="form-label">Semester</label>
                                                    <input type="number" name="semester" class="form-control" min="1" max="8" value="<?= $r['semester'] ?>" required>
                                                </div>
                                                <div class="col-md-2">
                                                    <label class="form-label">Division</label>
                                                    <input type="text" name="division" class="form-control" value="<?= htmlspecialchars($r['division']) ?>" required>
                                                </div>
                                                
                                                <div class="col-md-4">
                                                    <label class="form-label">Day of Week</label>
                                                    <select name="day_of_week" class="form-select" required>
                                                        <?php foreach(['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $d): ?>
                                                            <option value="<?= $d ?>" <?= $r['day_of_week'] == $d ? 'selected' : '' ?>><?= $d ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Start Time</label>
                                                    <input type="time" name="start_time" class="form-control" value="<?= $r['start_time'] ?>" required>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">End Time</label>
                                                    <input type="time" name="end_time" class="form-control" value="<?= $r['end_time'] ?>" required>
                                                </div>
                                                
                                                <div class="col-md-4">
                                                    <label class="form-label">Subject (Name)</label>
                                                    <input type="text" name="subject" class="form-control" value="<?= htmlspecialchars($r['subject']) ?>" required>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Faculty Name</label>
                                                    <input type="text" name="faculty_name" class="form-control" value="<?= htmlspecialchars($r['faculty_name']) ?>" required>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Classroom</label>
                                                    <select name="classroom" class="form-select" required>
                                                        <?php foreach ($classrooms_list as $cl): ?>
                                                            <option value="<?= $cl['room_number'] ?>" <?= $cl['room_number'] == $r['classroom'] ? 'selected' : '' ?>><?= htmlspecialchars($cl['room_number']) ?> (<?= $cl['room_type'] ?>)</option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                
                                                <div class="col-md-4">
                                                    <label class="form-label">Lecture Type</label>
                                                    <select name="lecture_type" class="form-select">
                                                        <option value="Theory" <?= $r['lecture_type'] == 'Theory' ? 'selected' : '' ?>>Theory</option>
                                                        <option value="Practical" <?= $r['lecture_type'] == 'Practical' ? 'selected' : '' ?>>Practical</option>
                                                        <option value="Tutorial" <?= $r['lecture_type'] == 'Tutorial' ? 'selected' : '' ?>>Tutorial</option>
                                                        <option value="Laboratory" <?= $r['lecture_type'] == 'Laboratory' ? 'selected' : '' ?>>Laboratory</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Status</label>
                                                    <select name="status" class="form-select">
                                                        <option value="draft" <?= $r['status'] == 'draft' ? 'selected' : '' ?>>Draft</option>
                                                        <option value="published" <?= $r['status'] == 'published' ? 'selected' : '' ?>>Published</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Remarks</label>
                                                    <input type="text" name="remarks" class="form-control" value="<?= htmlspecialchars($r['remarks']) ?>">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-primary">Save Changes</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-calendar-x fs-1 d-block mb-2"></i>
                            No lectures scheduled for this criteria.<br>
                            <button class="btn btn-sm btn-primary mt-3" data-bs-toggle="modal" data-bs-target="#addTimetableModal">Create the first entry</button>
                        </td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Modal -->
<div class="modal fade" id="addTimetableModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="post" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Create Timetable Entry</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="action" value="add_class">
                
                <div class="row g-3">
                    <div class="col-md-12 bg-light p-3 rounded mb-2">
                        <label class="form-label text-primary"><strong>1. Select Department to Load Data</strong></label>
                        <select id="dyn_dept" class="form-select border-primary">
                            <option value="">Select Department...</option>
                            <?php foreach ($departments as $d): ?>
                                <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">Selecting a department will load relevant courses and faculty.</small>
                    </div>
                
                    <div class="col-md-4">
                        <label class="form-label">Academic Year</label>
                        <input type="text" name="academic_year" class="form-control" value="2026-2027" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Course</label>
                        <select id="dyn_course" name="course_id" class="form-select" required>
                            <option value="">Select Department First...</option>
                            <!-- loaded via ajax -->
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Semester</label>
                        <input type="number" id="dyn_sem" name="semester" class="form-control" min="1" max="8" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Division</label>
                        <input type="text" name="division" class="form-control" value="A" required>
                    </div>
                    
                    <div class="col-md-4">
                        <label class="form-label">Day of Week</label>
                        <select name="day_of_week" class="form-select" required>
                            <?php foreach(['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'] as $d): ?>
                                <option value="<?= $d ?>"><?= $d ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Start Time</label>
                        <input type="time" name="start_time" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">End Time</label>
                        <input type="time" name="end_time" class="form-control" required>
                    </div>
                    
                    <div class="col-md-4">
                        <label class="form-label">Subject</label>
                        <!-- Using select for dynamically loaded subjects, but the DB stores string. -->
                        <select id="dyn_sub" name="subject" class="form-select" required>
                            <option value="">Select Course & Sem First...</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Faculty Name</label>
                        <select id="dyn_fac" name="faculty_name" class="form-select" required>
                            <option value="">Select Department First...</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Classroom</label>
                        <select name="classroom" class="form-select" required>
                            <?php foreach ($classrooms_list as $cl): ?>
                                <option value="<?= htmlspecialchars($cl['room_number']) ?>"><?= htmlspecialchars($cl['room_number']) ?> (<?= $cl['room_type'] ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-4">
                        <label class="form-label">Lecture Type</label>
                        <select name="lecture_type" class="form-select">
                            <option value="Theory">Theory</option>
                            <option value="Practical">Practical</option>
                            <option value="Tutorial">Tutorial</option>
                            <option value="Laboratory">Laboratory</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="draft">Draft (Not visible to students)</option>
                            <option value="published">Published (Visible)</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Remarks</label>
                        <input type="text" name="remarks" class="form-control" placeholder="Optional">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Schedule Lecture</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const deptSelect = document.getElementById('dyn_dept');
    const courseSelect = document.getElementById('dyn_course');
    const facSelect = document.getElementById('dyn_fac');
    const semInput = document.getElementById('dyn_sem');
    const subSelect = document.getElementById('dyn_sub');
    
    function loadSubjects() {
        const courseId = courseSelect.value;
        const sem = semInput.value;
        if(courseId && sem) {
            fetch(`api_timetable.php?action=get_subjects&course_id=${courseId}&semester=${sem}`)
            .then(r => r.json())
            .then(data => {
                subSelect.innerHTML = '<option value="">Select Subject...</option>';
                if(data.length > 0) {
                    data.forEach(s => {
                        subSelect.innerHTML += `<option value="${s.name}">${s.name} (${s.type})</option>`;
                    });
                } else {
                    subSelect.innerHTML = '<option value="">No subjects found. Enter manually:</option>';
                }
            });
        }
    }

    deptSelect.addEventListener('change', function() {
        const deptId = this.value;
        if(deptId) {
            // Load courses
            fetch(`api_timetable.php?action=get_courses&department_id=${deptId}`)
            .then(r => r.json())
            .then(data => {
                courseSelect.innerHTML = '<option value="">Select Course...</option>';
                data.forEach(c => {
                    courseSelect.innerHTML += `<option value="${c.id}">${c.name}</option>`;
                });
            });
            // Load faculty
            fetch(`api_timetable.php?action=get_faculty&department_id=${deptId}`)
            .then(r => r.json())
            .then(data => {
                facSelect.innerHTML = '<option value="">Select Faculty...</option>';
                data.forEach(f => {
                    facSelect.innerHTML += `<option value="${f.name}">${f.name}</option>`;
                });
            });
        } else {
            courseSelect.innerHTML = '<option value="">Select Department First...</option>';
            facSelect.innerHTML = '<option value="">Select Department First...</option>';
        }
    });

    courseSelect.addEventListener('change', loadSubjects);
    semInput.addEventListener('change', loadSubjects);
});
</script>

<?php require_once '../includes/footer.php'; ?>
