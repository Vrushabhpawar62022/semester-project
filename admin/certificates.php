<?php
// admin/certificates.php
require_once '../includes/auth.php';
require_once '../includes/admin_functions.php';
requireRole('admin');

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $appId = (int)$_POST['app_id'];
    $action = $_POST['action'];
    $reason = trim($_POST['rejection_reason'] ?? '');

    try {
        $stmt = $pdo->prepare("SELECT c.*, s.user_id FROM certificate_applications c JOIN students s ON c.student_id = s.id WHERE c.id = ?");
        $stmt->execute([$appId]);
        $app = $stmt->fetch();

        if ($app) {
            $newStatus = $app['status'];
            $serial = $app['serial_number'];
            $issuedAt = $app['issued_at'];
            
            if ($action === 'approve') {
                $newStatus = 'Issued';
                $serial = 'CERT-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(4)));
                $issuedAt = date('Y-m-d H:i:s');
                
                // Add notification
                $pdo->prepare("INSERT INTO notifications (user_id, category, title, message) VALUES (?, 'Certificate', 'Certificate Issued', 'Your application for {$app['type']} has been approved and issued. You can now download it.')")->execute([$app['user_id']]);
                
            } elseif ($action === 'reject') {
                $newStatus = 'Rejected';
                
                $pdo->prepare("INSERT INTO notifications (user_id, category, title, message) VALUES (?, 'Certificate', 'Application Rejected', 'Your application for {$app['type']} has been rejected. Reason: $reason')")->execute([$app['user_id']]);
                
            }

            $upd = $pdo->prepare("UPDATE certificate_applications SET status = ?, rejection_reason = ?, serial_number = ?, issued_at = ? WHERE id = ?");
            if ($upd->execute([$newStatus, $reason, $serial, $issuedAt, $appId])) {
                $success = "Application status updated to $newStatus.";
                logAdminActivity($pdo, 'Certificate Update', 'certificate_applications', $appId, "Status changed to $newStatus");
            }
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$stmt = $pdo->query("
    SELECT c.*, u.username, u.email, s.course_id, s.current_semester 
    FROM certificate_applications c 
    JOIN students s ON c.student_id = s.id 
    JOIN users u ON s.user_id = u.id 
    ORDER BY c.created_at DESC
");
$applications = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2>Certificate Applications</h2>
        <p class="text-muted">Review, approve, and issue student certificates.</p>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Student</th>
                        <th>Type / Details</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($applications as $app): ?>
                        <?php
                            $badge = 'bg-secondary';
                            if ($app['status'] === 'Approved') $badge = 'bg-success';
                            if ($app['status'] === 'Rejected') $badge = 'bg-danger';
                            if ($app['status'] === 'Submitted' || $app['status'] === 'Pending') $badge = 'bg-warning text-dark';
                            if ($app['status'] === 'Issued') $badge = 'bg-primary';
                        ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($app['username'] ?? '') ?></strong><br>
                                <small class="text-muted"><?= htmlspecialchars($app['course_id'] ?? 'N/A') ?> (Sem <?= htmlspecialchars($app['current_semester'] ?? '1') ?>)</small>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($app['type'] ?? '') ?></strong><br>
                                <small class="text-muted"><?= htmlspecialchars($app['details'] ?? '') ?></small>
                                <?php if ($app['serial_number']): ?>
                                    <br><small class="text-primary">Ref: <?= htmlspecialchars($app['serial_number']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge <?= $badge ?>"><?= htmlspecialchars($app['status']) ?></span></td>
                            <td>
                                <?php if ($app['status'] === 'Submitted' || $app['status'] === 'Pending'): ?>
                                    <form method="post" class="d-inline">
                                        <input type="hidden" name="action" value="approve">
                                        <input type="hidden" name="app_id" value="<?= $app['id'] ?>">
                                        <button class="btn btn-sm btn-success">Approve & Issue</button>
                                    </form>
                                    <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#rejectModal<?= $app['id'] ?>">Reject</button>
                                <?php elseif ($app['status'] === 'Rejected'): ?>
                                    <small class="text-danger"><?= htmlspecialchars($app['rejection_reason']) ?></small>
                                <?php elseif ($app['status'] === 'Issued'): ?>
                                    <span class="text-muted"><i class="bi bi-check-all"></i> Issued</span>
                                <?php endif; ?>

                                <!-- Reject Modal -->
                                <div class="modal fade" id="rejectModal<?= $app['id'] ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form method="post">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Reject Application</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <input type="hidden" name="action" value="reject">
                                                    <input type="hidden" name="app_id" value="<?= $app['id'] ?>">
                                                    <div class="mb-3">
                                                        <label class="form-label">Reason for Rejection</label>
                                                        <textarea name="rejection_reason" class="form-control" required></textarea>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-danger">Confirm Reject</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
