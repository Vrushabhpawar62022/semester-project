<?php
// admin/documents.php
require_once '../includes/auth.php';
require_once '../includes/admin_functions.php';
require_once '../includes/document_processor.php';
requireRole('admin');

$success = '';
$error = '';
$uploadDir = '../uploads/documents/';

// Create upload directory if it doesn't exist
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'upload_doc' && isset($_FILES['document_file'])) {
        $title = trim($_POST['title']);
        $category = $_POST['category'];
        $file = $_FILES['document_file'];
        
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowedExts = ['pdf', 'txt', 'md'];
        
        if (!in_array($ext, $allowedExts)) {
            $error = "Unsupported file type. Allowed: PDF, TXT, MD.";
        } else if ($file['size'] > 10 * 1024 * 1024) { // 10MB limit
            $error = "File is too large (max 10MB).";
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
                    logAdminActivity($pdo, 'Uploaded Document', 'documents', $docId, "Title: $title");
                    
                    // Trigger immediate processing (in real app, use queue)
                    $result = processDocument($pdo, $docId);
                    if ($result['success']) {
                        $success = "Document uploaded and indexed successfully.";
                    } else {
                        $success = "Document uploaded, but indexing failed: " . $result['message'];
                    }
                } else {
                    $error = "Database error saving document metadata.";
                }
            } else {
                $error = "Failed to move uploaded file.";
            }
        }
    } elseif ($_POST['action'] === 'reindex') {
        $docId = (int)$_POST['doc_id'];
        $result = processDocument($pdo, $docId);
        if ($result['success']) {
            $success = $result['message'];
        } else {
            $error = $result['message'];
        }
    } elseif ($_POST['action'] === 'toggle_publish') {
        $docId = (int)$_POST['doc_id'];
        $current = (int)$_POST['current_status'];
        $newStatus = $current ? 0 : 1;
        $pdo->prepare("UPDATE documents SET is_published = ? WHERE id = ?")->execute([$newStatus, $docId]);
        $success = "Publication status updated.";
    }
}

$stmt = $pdo->query("SELECT * FROM documents ORDER BY created_at DESC");
$documents = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2>Document Management (RAG Pipeline)</h2>
        <p class="text-muted">Upload college documents. Successfully indexed documents are used by the CampusAI Assistant to answer student questions.</p>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="row">
    <!-- Upload Form -->
    <div class="col-md-4 mb-4">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Upload Document</h5>
            </div>
            <div class="card-body">
                <form method="post" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="upload_doc">
                    <div class="mb-3">
                        <label class="form-label">Document Title</label>
                        <input type="text" name="title" class="form-control" required placeholder="e.g. Examination Rules 2026">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Category</label>
                        <select name="category" class="form-select">
                            <option value="syllabus">Syllabus</option>
                            <option value="policy">Policy & Rules</option>
                            <option value="notice">Notice</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">File (PDF, TXT, MD)</label>
                        <input type="file" name="document_file" class="form-control" accept=".pdf,.txt,.md" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Upload & Index</button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Document List -->
    <div class="col-md-8 mb-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white">
                <h5 class="mb-0">Document Library</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle text-sm">
                        <thead class="table-light">
                            <tr>
                                <th>Title / File</th>
                                <th>Category</th>
                                <th>Status</th>
                                <th>Published</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($documents): ?>
                                <?php foreach ($documents as $doc): ?>
                                    <?php 
                                        $badge = 'bg-secondary';
                                        if ($doc['indexing_status'] === 'Indexed') $badge = 'bg-success';
                                        if ($doc['indexing_status'] === 'Failed') $badge = 'bg-danger';
                                        if ($doc['indexing_status'] === 'Processing') $badge = 'bg-warning text-dark';
                                    ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($doc['title']) ?></strong><br>
                                            <small class="text-muted"><?= htmlspecialchars($doc['filename']) ?></small>
                                            <?php if ($doc['indexing_status'] === 'Failed'): ?>
                                                <br><small class="text-danger"><?= htmlspecialchars($doc['status_message']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= ucfirst($doc['category']) ?></td>
                                        <td><span class="badge <?= $badge ?>"><?= $doc['indexing_status'] ?></span></td>
                                        <td>
                                            <form method="post" class="d-inline">
                                                <input type="hidden" name="action" value="toggle_publish">
                                                <input type="hidden" name="doc_id" value="<?= $doc['id'] ?>">
                                                <input type="hidden" name="current_status" value="<?= $doc['is_published'] ?>">
                                                <?php if ($doc['is_published']): ?>
                                                    <button type="submit" class="btn btn-sm btn-success py-0 px-2"><i class="bi bi-eye"></i></button>
                                                <?php else: ?>
                                                    <button type="submit" class="btn btn-sm btn-secondary py-0 px-2"><i class="bi bi-eye-slash"></i></button>
                                                <?php endif; ?>
                                            </form>
                                        </td>
                                        <td>
                                            <form method="post" class="d-inline">
                                                <input type="hidden" name="action" value="reindex">
                                                <input type="hidden" name="doc_id" value="<?= $doc['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-primary" title="Reprocess & Reindex"><i class="bi bi-arrow-repeat"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="5" class="text-center py-4 text-muted">No documents uploaded yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
