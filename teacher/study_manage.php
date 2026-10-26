<?php
// teacher/study_manage.php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
requireRole(['teacher', 'faculty']);

$success = '';
$error = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_subject') {
        $year = (int)$_POST['year'];
        $semester = (int)$_POST['semester'];
        $subject_code = trim($_POST['subject_code']);
        $subject_name = trim($_POST['subject_name']);

        if (!empty($subject_code) && !empty($subject_name)) {
            $stmt = $pdo->prepare("INSERT INTO study_subjects (department_id, year, semester, subject_code, subject_name) VALUES (1, ?, ?, ?, ?)");
            $stmt->execute([$year, $semester, $subject_code, $subject_name]);
            $success = "Subject added successfully.";
        }
    } elseif ($_POST['action'] === 'add_unit') {
        $subject_id = (int)$_POST['subject_id'];
        $unit_number = (int)$_POST['unit_number'];
        $unit_name = trim($_POST['unit_name']);

        if ($subject_id > 0 && !empty($unit_name)) {
            $stmt = $pdo->prepare("INSERT INTO study_units (subject_id, unit_number, unit_name) VALUES (?, ?, ?)");
            $stmt->execute([$subject_id, $unit_number, $unit_name]);
            $success = "Unit added successfully.";
        }
    } elseif ($_POST['action'] === 'add_topic') {
        $unit_id = (int)$_POST['unit_id'];
        $topic_name = trim($_POST['topic_name']);
        $description = trim($_POST['description'] ?? '');

        if ($unit_id > 0 && !empty($topic_name)) {
            $stmt = $pdo->prepare("INSERT INTO study_topics (unit_id, topic_name, description) VALUES (?, ?, ?)");
            $stmt->execute([$unit_id, $topic_name, $description]);
            $success = "Topic added successfully.";
        }
    } elseif ($_POST['action'] === 'add_material') {
        $topicId = (int)$_POST['topic_id'];
        $title = trim($_POST['title']);
        $textContent = trim($_POST['content_text']);

        if ($topicId > 0 && !empty($title)) {
            $stmt = $pdo->prepare("INSERT INTO study_materials (topic_id, title, file_path, content_text, uploaded_by) VALUES (?, ?, '', ?, ?)");
            $stmt->execute([$topicId, $title, $textContent, $_SESSION['user_id']]);
            $success = "Study material added successfully.";
        }
    }
}

// Fetch subjects, units, topics, materials
$subjects = $pdo->query("SELECT * FROM study_subjects ORDER BY semester, subject_name")->fetchAll();
$units = $pdo->query("SELECT u.*, s.subject_name FROM study_units u JOIN study_subjects s ON u.subject_id = s.id ORDER BY s.semester, s.subject_name, u.unit_number")->fetchAll();
$topics = $pdo->query("SELECT t.*, u.unit_name, s.subject_name FROM study_topics t JOIN study_units u ON t.unit_id = u.id JOIN study_subjects s ON u.subject_id = s.id ORDER BY s.subject_name, u.unit_number")->fetchAll();
$materials = $pdo->query("SELECT m.*, t.topic_name FROM study_materials m JOIN study_topics t ON m.topic_id = t.id ORDER BY m.created_at DESC")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4 align-items-center">
    <div class="col-md-8">
        <h2 class="fw-bold mb-1"><i class="bi bi-journal-bookmark text-success me-2"></i>Syllabus & Study Materials Management</h2>
        <p class="text-muted mb-0">Add course subjects, units, topics, and study notes for students and AI Assistant knowledgebase.</p>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show modern-card border-success" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($success) ?>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <!-- Add Subject -->
    <div class="col-md-6">
        <div class="modern-card shadow-sm h-100 p-4">
            <h5 class="fw-bold text-white mb-3"><i class="bi bi-book me-2 text-primary"></i>Add New Subject</h5>
            <form method="post">
                <input type="hidden" name="action" value="add_subject">
                <div class="row mb-3">
                    <div class="col-6">
                        <label class="form-label text-muted small fw-bold">Year</label>
                        <select name="year" class="form-select bg-dark border-secondary text-white" required>
                            <option value="1">First Year</option>
                            <option value="2">Second Year</option>
                            <option value="3">Third Year</option>
                            <option value="4">Final Year</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label text-muted small fw-bold">Semester</label>
                        <select name="semester" class="form-select bg-dark border-secondary text-white" required>
                            <?php for ($i = 1; $i <= 8; $i++): ?>
                                <option value="<?= $i ?>">Semester <?= $i ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label text-muted small fw-bold">Subject Code</label>
                    <input type="text" name="subject_code" class="form-control bg-dark border-secondary text-white" placeholder="e.g. CS301" required>
                </div>
                <div class="mb-3">
                    <label class="form-label text-muted small fw-bold">Subject Name</label>
                    <input type="text" name="subject_name" class="form-control bg-dark border-secondary text-white" placeholder="e.g. Data Structures & Algorithms" required>
                </div>
                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-plus-lg me-1"></i>Add Subject</button>
            </form>
        </div>
    </div>

    <!-- Add Unit -->
    <div class="col-md-6">
        <div class="modern-card shadow-sm h-100 p-4">
            <h5 class="fw-bold text-white mb-3"><i class="bi bi-folder-plus me-2 text-info"></i>Add Syllabus Unit</h5>
            <form method="post">
                <input type="hidden" name="action" value="add_unit">
                <div class="mb-3">
                    <label class="form-label text-muted small fw-bold">Select Subject</label>
                    <select name="subject_id" class="form-select bg-dark border-secondary text-white" required>
                        <?php foreach($subjects as $s): ?>
                            <option value="<?= $s['id'] ?>">Sem <?= $s['semester'] ?>: <?= htmlspecialchars($s['subject_name']) ?> (<?= htmlspecialchars($s['subject_code']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label text-muted small fw-bold">Unit Number</label>
                    <input type="number" name="unit_number" class="form-control bg-dark border-secondary text-white" min="1" max="10" value="1" required>
                </div>
                <div class="mb-3">
                    <label class="form-label text-muted small fw-bold">Unit Name / Chapter Title</label>
                    <input type="text" name="unit_name" class="form-control bg-dark border-secondary text-white" placeholder="e.g. Trees and Binary Search Trees" required>
                </div>
                <button type="submit" class="btn btn-info px-4 text-dark fw-semibold"><i class="bi bi-plus-lg me-1"></i>Add Unit</button>
            </form>
        </div>
    </div>

    <!-- Add Topic -->
    <div class="col-md-6">
        <div class="modern-card shadow-sm h-100 p-4">
            <h5 class="fw-bold text-white mb-3"><i class="bi bi-file-earmark-text me-2 text-warning"></i>Add Unit Topic</h5>
            <form method="post">
                <input type="hidden" name="action" value="add_topic">
                <div class="mb-3">
                    <label class="form-label text-muted small fw-bold">Select Unit</label>
                    <select name="unit_id" class="form-select bg-dark border-secondary text-white" required>
                        <?php foreach($units as $u): ?>
                            <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['subject_name'] . ' - Unit ' . $u['unit_number'] . ': ' . $u['unit_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label text-muted small fw-bold">Topic Name</label>
                    <input type="text" name="topic_name" class="form-control bg-dark border-secondary text-white" placeholder="e.g. AVL Trees and Balancing Rotations" required>
                </div>
                <div class="mb-3">
                    <label class="form-label text-muted small fw-bold">Brief Description / Key Points</label>
                    <textarea name="description" class="form-control bg-dark border-secondary text-white" rows="2" placeholder="Brief outline of this topic..."></textarea>
                </div>
                <button type="submit" class="btn btn-warning px-4 text-dark fw-semibold"><i class="bi bi-plus-lg me-1"></i>Add Topic</button>
            </form>
        </div>
    </div>

    <!-- Add Material / Notes -->
    <div class="col-md-6">
        <div class="modern-card shadow-sm h-100 p-4">
            <h5 class="fw-bold text-white mb-3"><i class="bi bi-cloud-arrow-up me-2 text-success"></i>Add Study Notes & Content</h5>
            <form method="post">
                <input type="hidden" name="action" value="add_material">
                <div class="mb-3">
                    <label class="form-label text-muted small fw-bold">Select Topic</label>
                    <select name="topic_id" class="form-select bg-dark border-secondary text-white" required>
                        <?php foreach($topics as $t): ?>
                            <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['subject_name'] . ' - ' . $t['topic_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label text-muted small fw-bold">Material Title</label>
                    <input type="text" name="title" class="form-control bg-dark border-secondary text-white" placeholder="e.g. AVL Trees Comprehensive Lecture Notes" required>
                </div>
                <div class="mb-3">
                    <label class="form-label text-muted small fw-bold">Content / Text Context</label>
                    <textarea name="content_text" class="form-control bg-dark border-secondary text-white" rows="3" placeholder="Paste notes summary, key formulas, or definitions..." required></textarea>
                </div>
                <button type="submit" class="btn btn-success px-4 fw-semibold"><i class="bi bi-check-lg me-1"></i>Save Study Material</button>
            </form>
        </div>
    </div>
</div>

<!-- Uploaded Materials List -->
<div class="modern-card shadow-sm p-4">
    <h5 class="fw-bold text-white mb-3"><i class="bi bi-collection me-2 text-info"></i>Recently Added Study Materials</h5>
    <?php if (empty($materials)): ?>
        <p class="text-muted mb-0">No study materials added yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr class="text-muted small">
                        <th>Title</th>
                        <th>Topic</th>
                        <th>Added Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($materials as $m): ?>
                        <tr>
                            <td class="fw-bold text-white"><?= htmlspecialchars($m['title']) ?></td>
                            <td><span class="badge bg-secondary bg-opacity-50"><?= htmlspecialchars($m['topic_name']) ?></span></td>
                            <td class="text-muted small"><?= date('M j, Y', strtotime($m['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
