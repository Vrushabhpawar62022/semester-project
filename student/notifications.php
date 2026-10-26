<?php
// student/notifications.php
require_once '../includes/auth.php';
require_once '../includes/db.php';
requireRole('student');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'mark_read' && isset($_POST['id'])) {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
        $stmt->execute([$_POST['id'], $_SESSION['user_id']]);
    } elseif ($_POST['action'] === 'mark_all_read') {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
    }
    // Redirect to clear POST
    header("Location: notifications.php");
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50");
$stmt->execute([$_SESSION['user_id']]);
$notifications = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col d-flex justify-content-between align-items-center">
        <h2><i class="bi bi-bell"></i> Notifications</h2>
        <?php if (!empty($notifications)): ?>
            <form method="post">
                <input type="hidden" name="action" value="mark_all_read">
                <button type="submit" class="btn btn-outline-primary btn-sm">Mark All as Read</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="row">
    <div class="col-md-8 mx-auto">
        <?php if (empty($notifications)): ?>
            <div class="alert alert-info text-center py-5">
                <i class="bi bi-bell-slash display-4"></i>
                <p class="mt-3 mb-0">You have no notifications.</p>
            </div>
        <?php else: ?>
            <div class="list-group shadow-sm">
                <?php foreach ($notifications as $n): ?>
                    <div class="list-group-item list-group-item-action p-3 <?= $n['is_read'] ? 'bg-light text-muted' : '' ?>">
                        <div class="d-flex w-100 justify-content-between">
                            <h6 class="mb-1 fw-bold">
                                <?php if (!$n['is_read']): ?>
                                    <span class="p-1 bg-primary rounded-circle d-inline-block me-1" style="width: 8px; height: 8px;"></span>
                                <?php endif; ?>
                                <?= htmlspecialchars($n['title']) ?>
                            </h6>
                            <small><?= date('M j, g:i a', strtotime($n['created_at'])) ?></small>
                        </div>
                        <p class="mb-1 small"><?= nl2br(htmlspecialchars($n['message'])) ?></p>
                        <div class="d-flex justify-content-between align-items-center mt-2">
                            <span class="badge bg-secondary"><?= $n['category'] ?></span>
                            <?php if (!$n['is_read']): ?>
                                <form method="post" class="m-0 p-0">
                                    <input type="hidden" name="action" value="mark_read">
                                    <input type="hidden" name="id" value="<?= $n['id'] ?>">
                                    <button type="submit" class="btn btn-link btn-sm text-decoration-none p-0">Mark Read</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
