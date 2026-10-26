<?php
// student/id_card.php
require_once '../includes/auth.php';
require_once '../includes/db.php';
requireRole('student');

// Ensure student has a QR token
$stmt = $pdo->prepare("SELECT s.*, u.username, u.email FROM students s JOIN users u ON s.user_id = u.id WHERE s.user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$student = $stmt->fetch();

if (!$student['qr_token']) {
    // Generate secure token
    $token = bin2hex(random_bytes(32));
    $pdo->prepare("UPDATE students SET qr_token = ? WHERE id = ?")->execute([$token, $student['id']]);
    $student['qr_token'] = $token;
}

// Generate the full verification URL (assuming localhost or specific domain)
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$domainName = $_SERVER['HTTP_HOST'];
$verifyUrl = $protocol . $domainName . "/verify.php?token=" . $student['qr_token'];

// Use an external open API for QR generation since we don't have composer/PHPQRCode installed
$qrImageUrl = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" . urlencode($verifyUrl);

require_once '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-4">
        <h3 class="mb-4 text-center">Digital Student ID</h3>
        
        <div class="card shadow border-0 overflow-hidden text-center rounded-4">
            <div class="bg-primary text-white p-3">
                <h4 class="mb-0 fw-bold">CampusAI College</h4>
                <small>Official Student Identity Card</small>
            </div>
            
            <div class="card-body p-4 bg-light">
                <div class="mb-3">
                    <img src="<?= $qrImageUrl ?>" alt="Verification QR Code" class="img-fluid border p-2 bg-white rounded shadow-sm">
                </div>
                
                <h4 class="mb-1 fw-bold"><?= htmlspecialchars($student['username']) ?></h4>
                <p class="text-muted mb-2">Student ID: <?= htmlspecialchars($student['id']) ?></p>
                
                <hr class="my-3">
                
                <div class="text-start">
                    <p class="mb-1 small text-muted text-uppercase">Course</p>
                    <p class="fw-bold">Course ID: <?= htmlspecialchars($student['course_id']) ?> (Sem <?= htmlspecialchars($student['current_semester']) ?>)</p>
                    
                    <p class="mb-1 small text-muted text-uppercase">Status</p>
                    <p class="fw-bold text-success"><i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($student['enrollment_status']) ?></p>
                </div>
            </div>
            <div class="card-footer bg-white text-muted small p-2">
                Scan QR to verify identity publicly.
            </div>
        </div>
        
        <div class="text-center mt-3">
            <a href="<?= htmlspecialchars($verifyUrl) ?>" target="_blank" class="btn btn-outline-secondary btn-sm">Test Public Verification</a>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
