<?php
// admin/timetable_generator.php
require_once '../includes/auth.php';
require_once '../includes/admin_functions.php';
requireRole('admin');

$success = '';
$error = '';
$warning = '';

// Handle Configurations
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'save_subject_req') {
        $subject_id = (int)$_POST['subject_id'];
        $academic_year = trim($_POST['academic_year']);
        $division = trim($_POST['division']);
        $theory = (int)$_POST['theory_per_week'];
        $practical = (int)$_POST['practical_per_week'];
        $lab = (int)$_POST['lab_per_week'];
        
        $stmt = $pdo->prepare("INSERT INTO subject_requirements (subject_id, academic_year, division, theory_per_week, practical_per_week, lab_per_week) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE theory_per_week=?, practical_per_week=?, lab_per_week=?");
        if ($stmt->execute([$subject_id, $academic_year, $division, $theory, $practical, $lab, $theory, $practical, $lab])) {
            $success = "Subject requirements saved successfully.";
        } else {
            $error = "Failed to save subject requirements.";
        }
    } elseif ($_POST['action'] === 'save_faculty_avail') {
        $faculty_id = (int)$_POST['faculty_id'];
        $academic_year = trim($_POST['academic_year']);
        $days = isset($_POST['working_days']) ? json_encode($_POST['working_days']) : '[]';
        $start_time = $_POST['start_time'];
        $end_time = $_POST['end_time'];
        $max_lec = (int)$_POST['max_lectures_per_day'];
        $max_hrs = (int)$_POST['max_hours_per_week'];
        
        $stmt = $pdo->prepare("INSERT INTO faculty_availability (faculty_id, academic_year, working_days, start_time, end_time, max_lectures_per_day, max_hours_per_week) VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE working_days=?, start_time=?, end_time=?, max_lectures_per_day=?, max_hours_per_week=?");
        if ($stmt->execute([$faculty_id, $academic_year, $days, $start_time, $end_time, $max_lec, $max_hrs, $days, $start_time, $end_time, $max_lec, $max_hrs])) {
            $success = "Faculty availability saved successfully.";
        } else {
            $error = "Failed to save faculty availability.";
        }
    } elseif ($_POST['action'] === 'generate_timetable') {
        // Logic for Generator
        // This will be implemented separately in an API or inline via POST
    }
}

// Fetch lists
$courses = $pdo->query("SELECT * FROM courses ORDER BY name ASC")->fetchAll();
$subjects = $pdo->query("SELECT s.*, c.name as course_name FROM subjects s JOIN courses c ON s.course_id = c.id ORDER BY course_name, semester, s.name")->fetchAll();
$faculty_list = $pdo->query("SELECT * FROM faculty WHERE status='active' ORDER BY name ASC")->fetchAll();
$classrooms_list = $pdo->query("SELECT room_number, room_type FROM classrooms WHERE status='active' ORDER BY room_number ASC")->fetchAll();

require_once '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col d-flex justify-content-between align-items-center">
        <div>
            <h2>Timetable Generator</h2>
            <p class="text-muted">Configure requirements and auto-generate schedules.</p>
        </div>
        <a href="timetable.php" class="btn btn-secondary">Back to Timetable</a>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($success) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars($error) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if ($warning): ?>
    <div class="alert alert-warning alert-dismissible fade show"><?= htmlspecialchars($warning) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<!-- Tabs -->
<ul class="nav nav-tabs mb-4" id="generatorTabs" role="tablist">
    <li class="nav-item">
        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-generate" type="button">Auto-Generator</button>
    </li>
    <li class="nav-item">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-config-subject" type="button">Subject Requirements</button>
    </li>
    <li class="nav-item">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-config-faculty" type="button">Faculty Availability</button>
    </li>
    <li class="nav-item">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-quality" type="button">Quality Report</button>
    </li>
</ul>

<div class="tab-content">
    
    <!-- Generator Tab -->
    <div class="tab-pane fade show active" id="tab-generate">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white"><h5 class="mb-0">Generate Timetable</h5></div>
            <div class="card-body">
                <form id="generateForm" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Academic Year</label>
                        <input type="text" id="gen_year" class="form-control" value="2026-2027" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Course</label>
                        <select id="gen_course" class="form-select" required>
                            <option value="">Select Course...</option>
                            <?php foreach ($courses as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Semester</label>
                        <input type="number" id="gen_sem" class="form-control" min="1" max="8" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Division</label>
                        <input type="text" id="gen_div" class="form-control" value="A" required>
                    </div>
                    <div class="col-md-12 mt-4 text-center">
                        <button type="button" id="btnPreview" class="btn btn-primary px-5">Preview Generation</button>
                    </div>
                </form>
                
                <div id="generationResults" class="mt-4" style="display:none;">
                    <hr>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5>Generation Preview</h5>
                        <button id="btnSaveDraft" class="btn btn-success">Save as Draft</button>
                    </div>
                    <div id="previewStatus"></div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm text-center" id="previewTable">
                            <thead class="table-light">
                                <tr><th>Day</th><th>Time</th><th>Subject</th><th>Type</th><th>Faculty</th><th>Classroom</th></tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                    
                    <h5 class="mt-4 text-danger">Unscheduled Sessions (Constraints Failed)</h5>
                    <ul id="unscheduledList" class="text-danger"></ul>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Subject Config Tab -->
    <div class="tab-pane fade" id="tab-config-subject">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white"><h5 class="mb-0">Configure Subject Hours</h5></div>
            <div class="card-body">
                <form method="post" class="row g-3">
                    <input type="hidden" name="action" value="save_subject_req">
                    <div class="col-md-4">
                        <label class="form-label">Subject</label>
                        <select name="subject_id" class="form-select" required>
                            <option value="">Select Subject...</option>
                            <?php foreach ($subjects as $s): ?>
                                <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['course_name'] . ' - Sem ' . $s['semester'] . ' - ' . $s['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Academic Year</label>
                        <input type="text" name="academic_year" class="form-control" value="2026-2027" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Division</label>
                        <input type="text" name="division" class="form-control" value="A" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Theory Sessions (per week)</label>
                        <input type="number" name="theory_per_week" class="form-control" value="3" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Practical Sessions (per week)</label>
                        <input type="number" name="practical_per_week" class="form-control" value="1" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Laboratory Sessions (per week)</label>
                        <input type="number" name="lab_per_week" class="form-control" value="0" required>
                    </div>
                    <div class="col-md-12">
                        <button type="submit" class="btn btn-primary">Save Requirements</button>
                    </div>
                </form>
                
                <hr>
                <h6>Existing Requirements</h6>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead><tr><th>Subject</th><th>Year</th><th>Div</th><th>Theory</th><th>Practical</th><th>Lab</th></tr></thead>
                        <tbody>
                            <?php 
                            $reqs = $pdo->query("SELECT sr.*, s.name as subject_name FROM subject_requirements sr JOIN subjects s ON sr.subject_id = s.id ORDER BY sr.academic_year, s.name")->fetchAll();
                            foreach($reqs as $r): ?>
                                <tr>
                                    <td><?= htmlspecialchars($r['subject_name']) ?></td>
                                    <td><?= htmlspecialchars($r['academic_year']) ?></td>
                                    <td><?= htmlspecialchars($r['division']) ?></td>
                                    <td><?= $r['theory_per_week'] ?></td>
                                    <td><?= $r['practical_per_week'] ?></td>
                                    <td><?= $r['lab_per_week'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Faculty Config Tab -->
    <div class="tab-pane fade" id="tab-config-faculty">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white"><h5 class="mb-0">Configure Faculty Availability</h5></div>
            <div class="card-body">
                <form method="post" class="row g-3">
                    <input type="hidden" name="action" value="save_faculty_avail">
                    <div class="col-md-6">
                        <label class="form-label">Faculty Member</label>
                        <select name="faculty_id" class="form-select" required>
                            <option value="">Select Faculty...</option>
                            <?php foreach ($faculty_list as $f): ?>
                                <option value="<?= $f['id'] ?>"><?= htmlspecialchars($f['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Academic Year</label>
                        <input type="text" name="academic_year" class="form-control" value="2026-2027" required>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label">Working Days</label><br>
                        <?php foreach(['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'] as $d): ?>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="checkbox" name="working_days[]" value="<?= $d ?>" checked>
                                <label class="form-check-label"><?= $d ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Start Time</label>
                        <input type="time" name="start_time" class="form-control" value="09:00" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">End Time</label>
                        <input type="time" name="end_time" class="form-control" value="17:00" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Max Lectures/Day</label>
                        <input type="number" name="max_lectures_per_day" class="form-control" value="4" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Max Hours/Week</label>
                        <input type="number" name="max_hours_per_week" class="form-control" value="18" required>
                    </div>
                    <div class="col-md-12">
                        <button type="submit" class="btn btn-primary">Save Availability</button>
                    </div>
                </form>
                
                <hr>
                <h6>Existing Availability Rules</h6>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead><tr><th>Faculty</th><th>Year</th><th>Working Days</th><th>Hours</th><th>Max/Day</th></tr></thead>
                        <tbody>
                            <?php 
                            $avails = $pdo->query("SELECT fa.*, f.name as faculty_name FROM faculty_availability fa JOIN faculty f ON fa.faculty_id = f.id ORDER BY fa.academic_year, f.name")->fetchAll();
                            foreach($avails as $a): ?>
                                <tr>
                                    <td><?= htmlspecialchars($a['faculty_name']) ?></td>
                                    <td><?= htmlspecialchars($a['academic_year']) ?></td>
                                    <td><small><?= htmlspecialchars($a['working_days']) ?></small></td>
                                    <td><?= date('h:ia', strtotime($a['start_time'])) ?> - <?= date('h:ia', strtotime($a['end_time'])) ?></td>
                                    <td><?= $a['max_lectures_per_day'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Quality Report Tab -->
    <div class="tab-pane fade" id="tab-quality">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white"><h5 class="mb-0">Timetable Quality Report</h5></div>
            <div class="card-body" id="qualityReportArea">
                <p>Loading report data...</p>
            </div>
        </div>
    </div>
    
</div>

<script>
let currentPreview = [];
document.addEventListener('DOMContentLoaded', function() {
    
    document.getElementById('btnPreview').addEventListener('click', function() {
        const payload = {
            action: 'generate',
            academic_year: document.getElementById('gen_year').value,
            course_id: document.getElementById('gen_course').value,
            semester: document.getElementById('gen_sem').value,
            division: document.getElementById('gen_div').value
        };
        
        if(!payload.course_id || !payload.semester || !payload.division) {
            alert('Please fill out all generation fields.'); return;
        }
        
        fetch('api_timetable_generate.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(payload)
        })
        .then(r => r.json())
        .then(res => {
            document.getElementById('generationResults').style.display = 'block';
            if (res.error) {
                document.getElementById('previewStatus').innerHTML = `<div class="alert alert-danger">${res.error}</div>`;
                document.getElementById('previewTable').querySelector('tbody').innerHTML = '';
                document.getElementById('unscheduledList').innerHTML = '';
                return;
            }
            
            document.getElementById('previewStatus').innerHTML = `<div class="alert alert-info">Generated ${res.scheduled.length} sessions. Existing timetable will not be overwritten until you explicitly Publish from the Timetable dashboard. This draft will be appended safely.</div>`;
            
            currentPreview = res.scheduled; // save state for later submission
            
            let html = '';
            res.scheduled.forEach(item => {
                html += `<tr>
                    <td>${item.day_of_week}</td>
                    <td>${item.start_time} - ${item.end_time}</td>
                    <td>${item.subject}</td>
                    <td>${item.lecture_type}</td>
                    <td>${item.faculty_name || 'TBA'}</td>
                    <td>${item.classroom || 'TBA'}</td>
                </tr>`;
            });
            document.getElementById('previewTable').querySelector('tbody').innerHTML = html;
            
            let uHtml = '';
            res.unscheduled.forEach(item => {
                uHtml += `<li>${item.subject} (${item.lecture_type}): ${item.reason}</li>`;
            });
            if(res.unscheduled.length === 0) uHtml = '<li>All requested sessions were scheduled successfully.</li>';
            document.getElementById('unscheduledList').innerHTML = uHtml;
        });
    });
    
    document.getElementById('btnSaveDraft').addEventListener('click', function() {
        if (currentPreview.length === 0) {
            alert("No preview generated."); return;
        }
        if (!confirm("Save these generated sessions as DRAFT?")) return;
        
        fetch('api_timetable_generate.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                action: 'save_draft',
                academic_year: document.getElementById('gen_year').value,
                course_id: document.getElementById('gen_course').value,
                semester: document.getElementById('gen_sem').value,
                division: document.getElementById('gen_div').value,
                sessions: currentPreview
            })
        })
        .then(r => r.json())
        .then(res => {
            if(res.success) {
                alert('Draft saved successfully! You can review and publish it from the Timetable Dashboard.');
                window.location.href = 'timetable.php';
            } else {
                alert('Error: ' + res.error);
            }
        });
    });
    
    // Load Quality Report via JS
    fetch('api_timetable_generate.php?action=quality_report')
    .then(r => r.json())
    .then(data => {
        let h = `
            <div class="row">
                <div class="col-md-4">
                    <h6>Total Published Sessions</h6>
                    <p class="fs-4">${data.total_published}</p>
                </div>
                <div class="col-md-4">
                    <h6>Total Draft Sessions</h6>
                    <p class="fs-4">${data.total_draft}</p>
                </div>
                <div class="col-md-4">
                    <h6>Detected Conflicts (Published)</h6>
                    <p class="fs-4 text-${data.conflicts > 0 ? 'danger' : 'success'}">${data.conflicts}</p>
                </div>
            </div>
            <hr>
            <h6>Faculty Workload (Published Lectures/Week)</h6>
            <ul class="list-group list-group-flush mb-3">
        `;
        data.faculty_workload.forEach(fw => {
            h += `<li class="list-group-item d-flex justify-content-between align-items-center">
                ${fw.name} <span class="badge bg-primary rounded-pill">${fw.count} sessions</span>
            </li>`;
        });
        h += `</ul>`;
        document.getElementById('qualityReportArea').innerHTML = h;
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>
