<?php
// student/documents.php
require_once '../includes/auth.php';
requireRole('student');

$search = $_GET['search'] ?? '';

$query = "SELECT * FROM documents WHERE category IN ('syllabus', 'other', 'form')";
$params = [];

if ($search) {
    $query .= " AND title LIKE ?";
    $params[] = '%' . $search . '%';
}
$query .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$documents = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h2>Documents & Syllabus</h2>
        <p class="text-muted">Browse and download available materials.</p>
    </div>
    <div class="col-md-4">
        <form action="documents.php" method="get" class="d-flex">
            <input type="text" name="search" class="form-control me-2" placeholder="Search title..." value="<?= htmlspecialchars($search) ?>">
            <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i></button>
        </form>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Title</th>
                                <th>Category</th>
                                <th>Uploaded Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($documents): ?>
                                <?php foreach ($documents as $doc): ?>
                                    <tr>
                                        <td class="fw-bold"><?= htmlspecialchars($doc['title']) ?></td>
                                        <td><span class="badge bg-secondary"><?= ucfirst(htmlspecialchars($doc['category'])) ?></span></td>
                                        <td><?= date('M j, Y', strtotime($doc['created_at'])) ?></td>
                                        <td>
                                            <a href="<?= htmlspecialchars($doc['file_path']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                <i class="bi bi-download"></i> Download
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">No documents found matching your criteria.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
