<?php
// includes/admin_functions.php
require_once 'db.php';
require_once 'auth.php';

function logAdminActivity($pdo, $action, $entityType = null, $entityId = null, $details = null) {
    if (!isset($_SESSION['user_id'])) return;
    
    $stmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, entity_type, entity_id, details) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([
        $_SESSION['user_id'],
        $action,
        $entityType,
        $entityId,
        $details
    ]);
}
?>
