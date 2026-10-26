<?php
// teacher/notices.php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/notice_functions.php';
requireRole(['teacher', 'faculty']);

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_notice') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $publishDate = $_POST['publish_date'] ?? date('Y-m-d H:i:s');
    $expiryDate = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : null;
    $targetDeptId = !empty($_POST['target_department_id']) ? (int)$_POST['target_department_id'] : null;

    if (!empty($title) && !empty($description)) {
        require_once __DIR__ . '/../includes/pdf_generator.php';
        $dbPath = generateNoticePDF($title, $description, $publishDate);
        $res = createNotice($pdo, $title, $description, $publishDate, $expiryDate, $dbPath ?? '', $_SESSION['user_id'], $targetDeptId, null, null);
        if ($res) {
            $success = "Notice published successfully.";
        } else {
            $error = "Failed to publish notice.";
        }
    } else {
        $error = "Notice title and description cannot be empty.";
    }
}

$departments = $pdo->query("SELECT id, name FROM departments ORDER BY name ASC")->fetchAll();

$query = "
    SELECT n.*, d.name as department_name, u.username as publisher_name 
    FROM documents n 
    LEFT JOIN departments d ON n.target_department_id = d.id 
    LEFT JOIN users u ON n.uploaded_by = u.id 
    WHERE n.category = 'notice'
    ORDER BY n.publish_date DESC
";
$notices = $pdo->query($query)->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4 align-items-center">
    <div class="col-md-7">
        <h2 class="fw-bold mb-1"><i class="bi bi-megaphone text-danger me-2"></i>Notices & Announcements</h2>
        <p class="text-muted mb-0">Publish academic circulars, class updates, or view college announcements.</p>
    </div>
    <div class="col-md-5 text-md-end mt-3 mt-md-0">
        <button type="button" class="btn btn-primary px-4 py-2 rounded-pill fw-semibold" data-bs-toggle="modal" data-bs-target="#newNoticeModal">
            <i class="bi bi-plus-circle me-1"></i>Publish Notice
        </button>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show modern-card border-success" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($success) ?>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show modern-card border-danger" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="row g-4">
    <?php if (empty($notices)): ?>
        <div class="col-12">
            <div class="modern-card p-5 text-center my-4">
                <i class="bi bi-megaphone display-1 text-muted opacity-50 mb-3 d-block"></i>
                <h5>No notices published</h5>
                <p class="small text-muted mb-0">Use the button above to publish your first notice.</p>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($notices as $notice): ?>
            <?php
            $isExpired = !empty($notice['expiry_date']) && strtotime($notice['expiry_date']) < time();
            ?>
            <div class="col-md-6 col-lg-4">
                <div class="modern-card shadow-sm h-100 p-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge bg-primary bg-opacity-25 text-primary border border-primary border-opacity-25 small">
                                <i class="bi bi-building me-1"></i><?= htmlspecialchars($notice['department_name'] ?? 'All Departments') ?>
                            </span>
                            <?php if ($isExpired): ?>
                                <span class="badge bg-secondary">Expired</span>
                            <?php else: ?>
                                <span class="badge bg-success">Active</span>
                            <?php endif; ?>
                        </div>
                        <h5 class="fw-bold text-white mb-2"><?= htmlspecialchars($notice['title']) ?></h5>
                        <p class="text-muted small mb-3" style="display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;">
                            <?= htmlspecialchars($notice['description']) ?>
                        </p>
                    </div>
                    <div class="pt-3 border-top border-secondary border-opacity-25 d-flex justify-content-between align-items-center">
                        <small class="text-muted">
                            <i class="bi bi-clock me-1"></i><?= date('M j, Y', strtotime($notice['publish_date'])) ?>
                        </small>
                        <?php if (!empty($notice['file_path'])): ?>
                            <a href="/<?= htmlspecialchars($notice['file_path']) ?>" target="_blank" class="btn btn-sm btn-outline-info rounded-pill">
                                <i class="bi bi-file-earmark-pdf me-1"></i>PDF
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Modal: Publish Notice -->
<div class="modal fade" id="newNoticeModal" tabindex="-1" aria-labelledby="newNoticeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content bg-dark text-white border-secondary">
            <form method="post">
                <input type="hidden" name="action" value="create_notice">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title fw-bold" id="newNoticeModalLabel"><i class="bi bi-megaphone me-2 text-danger"></i>Publish New Notice</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Notice Title</label>
                        <input type="text" name="title" class="form-control bg-dark border-secondary text-white" placeholder="e.g. Schedule for Practical Submissions" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Target Department</label>
                        <select name="target_department_id" class="form-select bg-dark border-secondary text-white">
                            <option value="">All Departments (Campus-wide)</option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?= $dept['id'] ?>"><?= htmlspecialchars($dept['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row mb-3">
                        <div class="col-6">
                            <label class="form-label fw-bold">Publish Date</label>
                            <input type="datetime-local" name="publish_date" class="form-control bg-dark border-secondary text-white" value="<?= date('Y-m-d\TH:i') ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-bold">Expiry Date (Optional)</label>
                            <input type="datetime-local" name="expiry_date" class="form-control bg-dark border-secondary text-white">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Notice Content / Description</label>
                        <textarea name="description" rows="5" class="form-control bg-dark border-secondary text-white" placeholder="Write the complete announcement text..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4"><i class="bi bi-send me-1"></i>Publish Notice</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
