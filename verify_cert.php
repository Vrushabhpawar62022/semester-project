<?php
// verify_cert.php - Public endpoint for Certificate verification
require_once 'includes/db.php';

$serial = $_GET['serial'] ?? '';

if (empty($serial)) {
    $error = "Invalid or missing certificate serial number.";
} else {
    $stmt = $pdo->prepare("
        SELECT c.*, u.username, s.course_id, s.current_semester 
        FROM certificate_applications c 
        JOIN students s ON c.student_id = s.id 
        JOIN users u ON s.user_id = u.id 
        WHERE c.serial_number = ? AND c.status = 'Issued'
    ");
    $stmt->execute([$serial]);
    $cert = $stmt->fetch();
    
    if (!$cert) {
        $error = "Verification failed. The certificate serial number is invalid or has been revoked.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Certificate - CampusAI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center vh-100">

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6 text-center">
            
            <div class="mb-4">
                <h3 class="text-primary fw-bold"><i class="bi bi-patch-check"></i> CampusAI Certificate Verification</h3>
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
                        <h4 class="fw-bold mb-3">Valid Certificate</h4>
                        
                        <div class="bg-light p-3 rounded text-start mb-3 border">
                            <p class="mb-1 text-muted small text-uppercase">Serial Number</p>
                            <p class="fw-bold mb-3"><?= htmlspecialchars($cert['serial_number']) ?></p>
                            
                            <p class="mb-1 text-muted small text-uppercase">Certificate Type</p>
                            <p class="fw-bold mb-3"><?= htmlspecialchars($cert['type']) ?></p>
                            
                            <p class="mb-1 text-muted small text-uppercase">Issued To</p>
                            <p class="fw-bold mb-3"><?= htmlspecialchars($cert['username']) ?></p>
                            
                            <p class="mb-1 text-muted small text-uppercase">Issue Date</p>
                            <p class="fw-bold mb-0"><?= date('F j, Y', strtotime($cert['issued_at'])) ?></p>
                        </div>
                        <p class="small text-muted mb-0">This document is verified live against the official CampusAI database.</p>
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
