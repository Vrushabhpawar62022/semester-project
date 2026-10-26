<?php
// admin/audit_logs.php
require_once '../includes/auth.php';
requireRole('admin');

// Pagination
$limit = 50;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

$total_stmt = $pdo->query("SELECT COUNT(*) FROM audit_logs");
$total_logs = $total_stmt->fetchColumn();
$total_pages = ceil($total_logs / $limit);

$stmt = $pdo->prepare("
    SELECT a.*, u.username, u.role 
    FROM audit_logs a 
    JOIN users u ON a.user_id = u.id 
    ORDER BY a.created_at DESC 
    LIMIT ? OFFSET ?
");
$stmt->bindValue(1, $limit, PDO::PARAM_INT);
$stmt->bindValue(2, $offset, PDO::PARAM_INT);
$stmt->execute();
$logs = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2>System Audit Logs</h2>
        <p class="text-muted">Track administrative actions and security events.</p>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0 text-sm align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>Timestamp</th>
                                <th>User</th>
                                <th>Action</th>
                                <th>Entity</th>
                                <th>Entity ID</th>
                                <th>Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($logs): ?>
                                <?php foreach ($logs as $log): ?>
                                    <tr>
                                        <td class="text-nowrap"><?= date('Y-m-d H:i:s', strtotime($log['created_at'])) ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($log['username']) ?></strong><br>
                                            <span class="badge bg-secondary"><?= htmlspecialchars($log['role']) ?></span>
                                        </td>
                                        <td class="fw-bold text-primary"><?= htmlspecialchars($log['action']) ?></td>
                                        <td><?= htmlspecialchars($log['entity_type'] ?? 'N/A') ?></td>
                                        <td><?= htmlspecialchars($log['entity_id'] ?? 'N/A') ?></td>
                                        <td class="small text-muted"><?= htmlspecialchars($log['details'] ?? 'None') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="6" class="text-center py-4">No audit logs found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php if ($total_pages > 1): ?>
                <div class="card-footer bg-white">
                    <nav>
                        <ul class="pagination pagination-sm justify-content-center mb-0">
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                    <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                                </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
