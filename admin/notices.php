<?php
// admin/notices.php
require_once '../includes/auth.php';
require_once '../includes/admin_functions.php';
require_once '../includes/notice_functions.php';
requireRole('admin');

// CSRF token generation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

$uploadDir = '../uploads/notices/';
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

$success = '';
$error = '';

// Handle form submissions (create, edit, delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['csrf_token'] === $csrf_token) {
    $action = $_POST['action'];
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $publishDate = $_POST['publish_date'] ?? date('Y-m-d H:i:s');
    $expiryDate = $_POST['expiry_date'] ?? null;
    $expiryDate = $expiryDate !== '' ? $expiryDate : null;
    $uploadedBy = $_SESSION['user_id'];
    
    $targetDepartmentId = !empty($_POST['target_department_id']) ? (int)$_POST['target_department_id'] : null;
    $targetYear = !empty($_POST['target_year']) ? (int)$_POST['target_year'] : null;
    $targetSemester = !empty($_POST['target_semester']) ? (int)$_POST['target_semester'] : null;

    require_once '../includes/pdf_generator.php';
    
    // Auto-generate the PDF for the notice
    $dbPath = generateNoticePDF($title, $description, $publishDate);
    $error = '';

    if (empty($error)) {
        if ($action === 'create') {
            $result = createNotice($pdo, $title, $description, $publishDate, $expiryDate, $dbPath ?? '', $uploadedBy, $targetDepartmentId, $targetYear, $targetSemester);
            if ($result) {
                $success = "Notice created successfully.";
                logAdminActivity($pdo, 'Created Notice', 'notice', $pdo->lastInsertId(), $title);
            } else {
                $error = "Failed to create notice.";
            }
        } elseif ($action === 'edit') {
            $id = (int)$_POST['id'];
            
            // If editing, you might want to regenerate the PDF.
            // For simplicity, we just regenerate it and overwrite the DB path.
            $dbPath = generateNoticePDF($title, $description, $publishDate);
            
            $result = updateNotice($pdo, $id, $title, $description, $publishDate, $expiryDate, $dbPath, $targetDepartmentId, $targetYear, $targetSemester);
            if ($result) {
                $success = "Notice updated successfully.";
                logAdminActivity($pdo, 'Edited Notice', 'notice', $id, $title);
            } else {
                $error = "Failed to update notice.";
            }
        } elseif ($action === 'delete') {
            $id = (int)$_POST['id'];
            $result = deleteNotice($pdo, $id);
            if ($result) {
                $success = "Notice deleted successfully.";
                logAdminActivity($pdo, 'Deleted Notice', 'notice', $id, "ID $id");
            } else {
                $error = "Failed to delete notice.";
            }
        }
    }
}

// Fetch all notices for display
$notices = getAllNotices($pdo);

// Fetch departments for dropdown
$stmt = $pdo->query("SELECT id, name FROM departments ORDER BY name ASC");
$departments = $stmt->fetchAll();

require_once '../includes/header.php';
?>
<div class="row mb-4">
    <div class="col">
        <h2>Notice Management</h2>
        <p class="text-muted">Create, edit, and delete campus notices.</p>
    </div>
</div>
<?php if ($success): ?>
    <div class="alert alert-success"><?=htmlspecialchars($success)?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?=htmlspecialchars($error)?></div>
<?php endif; ?>
<!-- Notice Form -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0" id="form-title">Create New Notice</h5>
    </div>
    <div class="card-body">
        <form method="post" enctype="multipart/form-data" id="notice-form">
            <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($csrf_token)?>">
            <input type="hidden" name="action" id="form-action" value="create">
            <input type="hidden" name="id" id="notice-id" value="">
            <div class="mb-3"><label class="form-label">Title</label><input type="text" name="title" class="form-control" required></div>
            <div class="mb-3"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="3"></textarea></div>
            <div class="mb-3"><label class="form-label">Publish Date</label><input type="datetime-local" name="publish_date" class="form-control" value="<?=date('Y-m-d\TH:i')?>" required></div>
            <div class="mb-3"><label class="form-label">Expiry Date (optional)</label><input type="datetime-local" name="expiry_date" class="form-control"></div>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Target Branch (optional)</label>
                    <select name="target_department_id" class="form-select">
                        <option value="">All Branches</option>
                        <?php foreach ($departments as $dept): ?>
                            <option value="<?= $dept['id'] ?>"><?= htmlspecialchars($dept['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Target Year (optional)</label>
                    <select name="target_year" class="form-select">
                        <option value="">All Years</option>
                        <option value="1">1st Year</option>
                        <option value="2">2nd Year</option>
                        <option value="3">3rd Year</option>
                        <option value="4">4th Year</option>
                        <option value="5">5th Year</option>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Target Semester (optional)</label>
                    <select name="target_semester" class="form-select">
                        <option value="">All Semesters</option>
                        <?php for($i=1; $i<=10; $i++): ?>
                            <option value="<?= $i ?>">Semester <?= $i ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>
            <button type="submit" class="btn btn-success" id="form-submit">Create & Generate PDF</button>
            <button type="button" class="btn btn-secondary" id="form-cancel" style="display:none;">Cancel</button>
        </form>
    </div>
</div>
<!-- Notice List -->
<table class="table table-hover align-middle">
    <thead class="table-light"><tr><th>Title</th><th>Publish</th><th>Expiry</th><th>Targets</th><th>Attachment</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($notices as $notice): ?>
        <tr>
            <td><?=htmlspecialchars($notice['title'])?></td>
            <td><?=htmlspecialchars(date('M d, Y H:i', strtotime($notice['publish_date'])))?></td>
            <td><?= $notice['expiry_date'] ? htmlspecialchars(date('M d, Y H:i', strtotime($notice['expiry_date']))) : '-' ?></td>
            <td>
                <?php
                $targets = [];
                if ($notice['target_department_id']) {
                    $deptName = 'Dept ' . $notice['target_department_id']; // Can fetch proper name but for simple view it's ok, or map it.
                    foreach($departments as $d) { if ($d['id'] == $notice['target_department_id']) { $deptName = $d['name']; break; } }
                    $targets[] = "Branch: " . $deptName;
                }
                if ($notice['target_year']) $targets[] = "Year: " . $notice['target_year'];
                if ($notice['target_semester']) $targets[] = "Sem: " . $notice['target_semester'];
                echo empty($targets) ? 'All Students' : htmlspecialchars(implode(', ', $targets));
                ?>
            </td>
            <td>
                <?php if (!empty($notice['file_path'])): ?>
                    <a href="/<?=htmlspecialchars($notice['file_path'])?>" target="_blank" class="btn btn-sm btn-outline-primary">View</a>
                <?php else: ?>
                    -
                <?php endif; ?>
            </td>
            <td>
                <button class="btn btn-sm btn-primary me-1" onclick='populateEdit(<?=htmlspecialchars(json_encode($notice))?>)'>Edit</button>
                <form method="post" class="d-inline" onsubmit="return confirm('Delete this notice?');">
                    <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($csrf_token)?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?=htmlspecialchars($notice['id'])?>">
                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<script>
function populateEdit(notice) {
    document.getElementById('form-title').innerText = 'Edit Notice';
    document.getElementById('form-action').value = 'edit';
    document.getElementById('notice-id').value = notice.id;
    document.querySelector('input[name="title"]').value = notice.title;
    document.querySelector('textarea[name="description"]').value = notice.description ?? '';
    document.querySelector('input[name="publish_date"]').value = notice.publish_date.replace(' ', 'T').slice(0,16);
    document.querySelector('input[name="expiry_date"]').value = notice.expiry_date ? notice.expiry_date.replace(' ', 'T').slice(0,16) : '';
    document.querySelector('select[name="target_department_id"]').value = notice.target_department_id || '';
    document.querySelector('select[name="target_year"]').value = notice.target_year || '';
    document.querySelector('select[name="target_semester"]').value = notice.target_semester || '';
    document.getElementById('form-submit').innerText = 'Update & Regenerate PDF';
    document.getElementById('form-cancel').style.display = 'inline-block';
}
document.getElementById('form-cancel').addEventListener('click', function(){
    document.getElementById('form-title').innerText = 'Create New Notice';
    document.getElementById('form-action').value = 'create';
    document.getElementById('notice-id').value = '';
    document.querySelector('input[name="title"]').value = '';
    document.querySelector('textarea[name="description"]').value = '';
    document.querySelector('input[name="publish_date"]').value = '<?=date('Y-m-d\TH:i')?>';
    document.querySelector('input[name="expiry_date"]').value = '';
    document.querySelector('select[name="target_department_id"]').value = '';
    document.querySelector('select[name="target_year"]').value = '';
    document.querySelector('select[name="target_semester"]').value = '';
    document.getElementById('form-submit').innerText = 'Create & Generate PDF';
    this.style.display = 'none';
});
</script>
<?php require_once '../includes/footer.php'; ?>
