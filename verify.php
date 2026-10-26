<?php
// verify.php - Public endpoint for QR verification
require_once 'includes/db.php';

$token = $_GET['token'] ?? '';

if (empty($token) || strlen($token) !== 64) {
    $error = "Invalid or missing verification token.";
} else {
    $stmt = $pdo->prepare("SELECT s.id, s.course_id, s.current_semester, s.enrollment_status, u.username FROM students s JOIN users u ON s.user_id = u.id WHERE s.qr_token = ?");
    $stmt->execute([$token]);
    $student = $stmt->fetch();
    
    if (!$student) {
        $error = "Verification failed. The token is invalid or has been revoked.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Student - CampusAI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center vh-100">

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5 text-center">
            
            <div class="mb-4">
                <h3 class="text-primary fw-bold"><i class="bi bi-shield-check"></i> CampusAI Verification</h3>
            </div>
            
            <div class="card shadow border-0 rounded-4">
                <div class="card-body p-4">
                    <?php if (isset($error)): ?>
                        <div class="text-danger mb-3">
                            <i class="bi bi-x-circle-fill display-1"></i>
                        </div>
                        <h4 class="fw-bold">Verification Failed</h4>
                        <p class="text-muted"><?= htmlspecialchars($error) ?></p>
                    <?php else: ?>
                        <div class="text-success mb-3">
                            <i class="bi bi-check-circle-fill display-1"></i>
                        </div>
                        <h4 class="fw-bold mb-3">Verified Student</h4>
                        
                        <div class="bg-light p-3 rounded text-start mb-3 border">
                            <p class="mb-1 text-muted small text-uppercase">Student Name</p>
                            <p class="fw-bold mb-3"><?= htmlspecialchars($student['username']) ?></p>
                            
                            <p class="mb-1 text-muted small text-uppercase">Course / Semester</p>
                            <p class="fw-bold mb-3">Course ID: <?= htmlspecialchars($student['course_id']) ?> / Sem <?= htmlspecialchars($student['current_semester']) ?></p>
                            
                            <p class="mb-1 text-muted small text-uppercase">Status</p>
                            <span class="badge <?= $student['enrollment_status'] === 'Active' ? 'bg-success' : 'bg-danger' ?> fs-6">
                                <?= htmlspecialchars($student['enrollment_status']) ?>
                            </span>
                        </div>
                        <p class="small text-muted mb-0">This record is verified live against the official CampusAI database.</p>
                    <?php endif; ?>
                </div>
            </div>
            <div class="mt-4 text-muted small">
                &copy; <?= date('Y') ?> CampusAI
            </div>
        </div>
    </div>
</div>

</body>
</html>
