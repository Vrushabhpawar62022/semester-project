<?php
// student/certificates.php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireRole('student');

$studentId = getStudentId($_SESSION['user_id'], $pdo);

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_certificate'])) {
    $type = trim($_POST['cert_type'] ?? '');
    $details = trim($_POST['details'] ?? '');
    
    if ($type && $studentId) {
        $stmt = $pdo->prepare("INSERT INTO certificate_applications (student_id, type, details) VALUES (?, ?, ?)");
        if ($stmt->execute([$studentId, $type, $details])) {
            $success = "Application submitted successfully! It is now pending administrative review.";
            logStudentActivity($studentId, 'Certificate Application', "Applied for $type", $pdo);
        } else {
            $error = "Failed to submit application. Please try again.";
        }
    } else {
        $error = "Invalid application data.";
    }
}

// Fetch existing applications
$stmt = $pdo->prepare("SELECT * FROM certificate_applications WHERE student_id = ? ORDER BY created_at DESC");
$stmt->execute([$studentId]);
$applications = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2>Certificate Applications</h2>
        <p class="text-muted">Apply for official college certificates and track their status.</p>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($success) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-md-4 mb-4">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">New Application</h5>
            </div>
            <div class="card-body">
                <form method="post" action="certificates.php">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Certificate Type</label>
                        <select name="cert_type" class="form-select" required>
                            <option value="">Select...</option>
                            <option value="Bonafide Certificate">Bonafide Certificate</option>
                            <option value="Character Certificate">Character Certificate</option>
                            <option value="Fee Receipt">Fee Receipt Duplicate</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Additional Details / Reason</label>
                        <textarea name="details" class="form-control" rows="3" placeholder="Provide context if necessary..."></textarea>
                    </div>
                    <button type="submit" name="apply_certificate" class="btn btn-primary w-100">Submit Application</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-8 mb-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white">
                <h5 class="mb-0">My Applications</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Type</th>
                                <th>Date Applied</th>
                                <th>Status</th>
                                <th>Comments/Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($applications): ?>
                                <?php foreach ($applications as $app): ?>
                                    <?php
                                        $badge = 'bg-secondary';
                                        if ($app['status'] === 'Approved') $badge = 'bg-success';
                                        if ($app['status'] === 'Rejected') $badge = 'bg-danger';
                                        if ($app['status'] === 'Pending' || $app['status'] === 'Submitted') $badge = 'bg-warning text-dark';
                                        if ($app['status'] === 'Under Review') $badge = 'bg-info text-dark';
                                        if ($app['status'] === 'Issued') $badge = 'bg-primary text-white';
                                    ?>
                                    <tr>
                                        <td class="fw-bold"><?= htmlspecialchars($app['type']) ?></td>
                                        <td><?= date('M j, Y', strtotime($app['created_at'])) ?></td>
                                        <td><span class="badge <?= $badge ?>"><?= htmlspecialchars($app['status']) ?></span></td>
                                        <td class="small">
                                            <?php if ($app['status'] === 'Rejected'): ?>
                                                <span class="text-danger"><?= htmlspecialchars($app['rejection_reason'] ?? $app['admin_comments'] ?? 'Rejected') ?></span>
                                            <?php elseif ($app['status'] === 'Issued'): ?>
                                                <a href="/student/certificate_download.php?id=<?= $app['id'] ?>" class="btn btn-sm btn-outline-primary py-0"><i class="bi bi-file-earmark-pdf"></i> Download PDF</a>
                                                <br><small class="text-muted">Ref: <?= htmlspecialchars($app['serial_number']) ?></small>
                                            <?php else: ?>
                                                <span class="text-muted"><?= htmlspecialchars($app['admin_comments'] ?? '-') ?></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">No certificate applications found.</td>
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
