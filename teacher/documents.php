<?php
// teacher/documents.php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/document_processor.php';
requireRole(['teacher', 'faculty']);

$success = '';
$error = '';
$uploadDir = __DIR__ . '/../uploads/documents/';

if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'upload_doc' && isset($_FILES['document_file'])) {
        $title = trim($_POST['title']);
        $category = $_POST['category'];
        $file = $_FILES['document_file'];
        
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowedExts = ['pdf', 'txt', 'md', 'doc', 'docx'];
        
        if (!in_array($ext, $allowedExts)) {
            $error = "Unsupported file type. Allowed: PDF, TXT, MD, DOC, DOCX.";
        } else if ($file['size'] > 15 * 1024 * 1024) {
            $error = "File is too large (max 15MB).";
        } else if ($file['error'] !== UPLOAD_ERR_OK) {
            $error = "Upload failed with error code: " . $file['error'];
        } else {
            $filename = uniqid('doc_') . '.' . $ext;
            $filePath = $uploadDir . $filename;
            $dbPath = 'uploads/documents/' . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $filePath)) {
                $stmt = $pdo->prepare("INSERT INTO documents (title, filename, file_path, category) VALUES (?, ?, ?, ?)");
                if ($stmt->execute([$title, $file['name'], $dbPath, $category])) {
                    $docId = $pdo->lastInsertId();
                    if (in_array($ext, ['pdf', 'txt', 'md'])) {
                        @processDocument($pdo, $docId);
                    }
                    $success = "Document uploaded successfully!";
                } else {
                    $error = "Database error saving document record.";
                }
            } else {
                $error = "Failed to move uploaded file.";
            }
        }
    }
}

$categoryFilter = $_GET['category'] ?? 'all';
$query = "SELECT * FROM documents WHERE 1=1";
$params = [];
if ($categoryFilter !== 'all') {
    $query .= " AND category = ?";
    $params[] = $categoryFilter;
}
$query .= " ORDER BY id DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$documents = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4 align-items-center">
    <div class="col-md-7">
        <h2 class="fw-bold mb-1"><i class="bi bi-file-earmark-text text-success me-2"></i>Academic Documents & Syllabus</h2>
        <p class="text-muted mb-0">Browse and upload reference materials, curriculum syllabi, and official forms.</p>
    </div>
    <div class="col-md-5 text-md-end mt-3 mt-md-0">
        <button type="button" class="btn btn-success px-4 py-2 rounded-pill fw-semibold" data-bs-toggle="modal" data-bs-target="#uploadDocModal">
            <i class="bi bi-cloud-arrow-up me-1"></i>Upload Document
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

<!-- Documents Table -->
<div class="modern-card shadow-sm p-4">
    <?php if (empty($documents)): ?>
        <div class="text-center py-5 text-muted">
            <i class="bi bi-folder-x display-1 opacity-50 mb-3 d-block"></i>
            <h5>No documents found</h5>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr class="text-muted small">
                        <th>Title</th>
                        <th>Category</th>
                        <th>Original File</th>
                        <th>Date Uploaded</th>
                        <th class="text-end">Download</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($documents as $doc): ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-white"><?= htmlspecialchars($doc['title']) ?></div>
                            </td>
                            <td>
                                <span class="badge bg-secondary bg-opacity-50"><?= htmlspecialchars($doc['category']) ?></span>
                            </td>
                            <td>
                                <small class="text-muted font-monospace"><?= htmlspecialchars($doc['filename']) ?></small>
                            </td>
                            <td class="text-muted small">
                                <?= date('M j, Y', strtotime($doc['created_at'])) ?>
                            </td>
                            <td class="text-end">
                                <a href="/<?= htmlspecialchars($doc['file_path']) ?>" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                    <i class="bi bi-download me-1"></i>Open File
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Modal: Upload Document -->
<div class="modal fade" id="uploadDocModal" tabindex="-1" aria-labelledby="uploadDocModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-dark text-white border-secondary">
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="action" value="upload_doc">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title fw-bold" id="uploadDocModalLabel"><i class="bi bi-cloud-arrow-up text-success me-2"></i>Upload Academic Document</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Document Title</label>
                        <input type="text" name="title" class="form-control bg-dark border-secondary text-white" placeholder="e.g. CE Semester 3 Syllabus Structure" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Category</label>
                        <select name="category" class="form-select bg-dark border-secondary text-white" required>
                            <option value="syllabus">Syllabus</option>
                            <option value="notice">Notice</option>
                            <option value="rules">Rules & Regulations</option>
                            <option value="fees">Fees Structure</option>
                            <option value="general">General Resource</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Select File</label>
                        <input type="file" name="document_file" class="form-control bg-dark border-secondary text-white" required>
                        <small class="text-muted">Allowed formats: PDF, TXT, MD, DOCX (Max 15MB)</small>
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success px-4"><i class="bi bi-upload me-1"></i>Upload</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
