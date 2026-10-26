<?php
// admin/study_manage.php
require_once '../includes/auth.php';
require_once '../includes/db.php';
requireRole('admin');

// Handle Subject Creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_subject') {
        $stmt = $pdo->prepare("INSERT INTO study_subjects (department_id, year, semester, subject_code, subject_name) VALUES (1, ?, ?, ?, ?)");
        $stmt->execute([$_POST['year'], $_POST['semester'], $_POST['subject_code'], $_POST['subject_name']]);
        $success = "Subject added.";
    } elseif ($_POST['action'] === 'add_unit') {
        $stmt = $pdo->prepare("INSERT INTO study_units (subject_id, unit_number, unit_name) VALUES (?, ?, ?)");
        $stmt->execute([$_POST['subject_id'], $_POST['unit_number'], $_POST['unit_name']]);
        $success = "Unit added.";
    } elseif ($_POST['action'] === 'add_topic') {
        $stmt = $pdo->prepare("INSERT INTO study_topics (unit_id, topic_name, description) VALUES (?, ?, ?)");
        $stmt->execute([$_POST['unit_id'], $_POST['topic_name'], $_POST['description']]);
        $success = "Topic added.";
    } elseif ($_POST['action'] === 'add_material') {
        $topicId = $_POST['topic_id'];
        $title = $_POST['title'];
        $textContent = $_POST['content_text']; // For MVP, allow pasting text context directly instead of complex PDF parsing
        
        $stmt = $pdo->prepare("INSERT INTO study_materials (topic_id, title, file_path, content_text, uploaded_by) VALUES (?, ?, '', ?, ?)");
        $stmt->execute([$topicId, $title, $textContent, $_SESSION['user_id']]);
        $success = "Material added.";
    }
}

// Fetch all for display
$subjects = $pdo->query("SELECT * FROM study_subjects ORDER BY semester, subject_name")->fetchAll();
$units = $pdo->query("SELECT u.*, s.subject_name FROM study_units u JOIN study_subjects s ON u.subject_id = s.id ORDER BY s.semester, s.subject_name, u.unit_number")->fetchAll();
$topics = $pdo->query("SELECT t.*, u.unit_name, s.subject_name FROM study_topics t JOIN study_units u ON t.unit_id = u.id JOIN study_subjects s ON u.subject_id = s.id ORDER BY s.subject_name, u.unit_number")->fetchAll();
$materials = $pdo->query("SELECT m.*, t.topic_name FROM study_materials m JOIN study_topics t ON m.topic_id = t.id ORDER BY m.created_at DESC")->fetchAll();

require_once '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2>Study Material Management</h2>
        <p class="text-muted">Manage CE Syllabus and Study Notes for the AI Assistant.</p>
    </div>
</div>

<?php if (isset($success)): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-md-6 mb-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white"><h5>Add Subject (Computer Engineering)</h5></div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="action" value="add_subject">
                    <div class="mb-2"><label>Year</label>
                        <select name="year" class="form-select" required>
                            <option value="1">First Year</option>
                            <option value="2">Second Year</option>
                        </select>
                    </div>
                    <div class="mb-2"><label>Semester</label>
                        <select name="semester" class="form-select" required>
                            <option value="1">Semester 1</option>
                            <option value="2">Semester 2</option>
                            <option value="3">Semester 3</option>
                            <option value="4">Semester 4</option>
                        </select>
                    </div>
                    <div class="mb-2"><label>Code</label><input type="text" name="subject_code" class="form-control" required></div>
                    <div class="mb-3"><label>Name</label><input type="text" name="subject_name" class="form-control" required></div>
                    <button class="btn btn-primary">Add Subject</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-6 mb-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white"><h5>Add Unit</h5></div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="action" value="add_unit">
                    <div class="mb-2"><label>Subject</label>
                        <select name="subject_id" class="form-select" required>
                            <?php foreach($subjects as $s): ?>
                                <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['subject_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2"><label>Unit Number</label><input type="number" name="unit_number" class="form-control" required></div>
                    <div class="mb-3"><label>Unit Name</label><input type="text" name="unit_name" class="form-control" required></div>
                    <button class="btn btn-primary">Add Unit</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-6 mb-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white"><h5>Add Topic</h5></div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="action" value="add_topic">
                    <div class="mb-2"><label>Unit</label>
                        <select name="unit_id" class="form-select" required>
                            <?php foreach($units as $u): ?>
                                <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['subject_name'] . ' - Unit ' . $u['unit_number']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2"><label>Topic Name</label><input type="text" name="topic_name" class="form-control" required></div>
                    <div class="mb-3"><label>Description</label><textarea name="description" class="form-control" rows="2"></textarea></div>
                    <button class="btn btn-primary">Add Topic</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-6 mb-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white"><h5>Upload Study Material</h5></div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="action" value="add_material">
                    <div class="mb-2"><label>Topic</label>
                        <select name="topic_id" class="form-select" required>
                            <?php foreach($topics as $t): ?>
                                <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['subject_name'] . ' - ' . $t['topic_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2"><label>Material Title</label><input type="text" name="title" class="form-control" required></div>
                    <div class="mb-3"><label>Extracted Text Content (For AI Retrieval)</label>
                        <textarea name="content_text" class="form-control" rows="4" placeholder="Paste study notes or PDF text here so the AI can read it..." required></textarea>
                    </div>
                    <button class="btn btn-success">Save Material</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
