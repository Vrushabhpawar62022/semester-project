<?php
// student/certificate_download.php
require_once '../includes/auth.php';
require_once '../includes/db.php';
requireRole('student');

$appId = (int)($_GET['id'] ?? 0);

try {
    $stmt = $pdo->prepare("
        SELECT c.*, s.current_semester, u.username, s.first_name, s.last_name, co.name as course_name 
        FROM certificate_applications c 
        JOIN students s ON c.student_id = s.id 
        JOIN users u ON s.user_id = u.id 
        LEFT JOIN courses co ON s.course_id = co.id
        WHERE c.id = ? AND s.user_id = ? AND c.status = 'Issued'
    ");
    $stmt->execute([$appId, $_SESSION['user_id']]);
    $cert = $stmt->fetch();
    
    if (!$cert) {
        die("Certificate not found, not issued, or unauthorized.");
    }
} catch (Exception $e) {
    die("Database error: " . $e->getMessage());
}

// Ensure unique URL for QR code verification
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$domainName = $_SERVER['HTTP_HOST'];
$verifyUrl = $protocol . $domainName . "/verify_cert.php?serial=" . urlencode($cert['serial_number']);
$qrImageUrl = "https://api.qrserver.com/v1/create-qr-code/?size=120x120&data=" . urlencode($verifyUrl);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($cert['type']) ?> - <?= htmlspecialchars($cert['serial_number']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #525659; display: flex; justify-content: center; padding: 2rem; }
        .certificate-container { 
            background: white; 
            width: 800px; 
            padding: 40px; 
            box-shadow: 0 0 15px rgba(0,0,0,0.2); 
            border: 10px solid #f8f9fa;
            position: relative;
        }
        .cert-header { text-align: center; margin-bottom: 40px; border-bottom: 2px solid #0d6efd; padding-bottom: 20px; }
        .cert-title { font-family: Georgia, serif; font-size: 2.5rem; color: #0d6efd; margin-top: 10px;}
        .cert-body { font-size: 1.2rem; line-height: 2; margin-bottom: 40px; text-align: center; }
        .cert-footer { display: flex; justify-content: space-between; align-items: flex-end; margin-top: 50px; }
        .signature-line { border-top: 1px solid #000; width: 200px; text-align: center; padding-top: 5px; }
        @media print {
            body { background: white; padding: 0; display: block; }
            .certificate-container { width: 100%; box-shadow: none; border: none; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>

<div class="container my-4">
    <div class="text-end mb-3 no-print">
        <button onclick="downloadPDF()" class="btn btn-success"><i class="bi bi-file-earmark-pdf"></i> Download as PDF</button>
        <button onclick="window.print()" class="btn btn-primary"><i class="bi bi-printer"></i> Print</button>
    </div>
    
    <div class="certificate-container" id="certificate-content">
    
    <div class="cert-header">
        <h2>CampusAI College</h2>
        <div class="cert-title"><?= htmlspecialchars($cert['type']) ?></div>
    </div>
    
    <div class="cert-body">
        <p>This is to certify that</p>
        <h3 class="fw-bold"> <?= htmlspecialchars($cert['first_name'] ?? $cert['username']) ?> <?= htmlspecialchars($cert['last_name'] ?? '') ?> </h3>
        <p>is a bonafide student of this institution, currently enrolled in</p>
        <h4 class="fw-bold"> <?= htmlspecialchars($cert['course_name'] ?? 'N/A') ?> (Semester <?= htmlspecialchars($cert['current_semester'] ?? '1') ?>) </h4>
        <p>This document is issued based on the student's request with reference details: <em><?= htmlspecialchars($cert['details']) ?></em></p>
    </div>
    
    <div class="cert-footer">
        <div>
            <img src="<?= $qrImageUrl ?>" alt="QR Code" class="mb-2"><br>
            <small class="text-muted">Ref: <?= htmlspecialchars($cert['serial_number']) ?></small><br>
            <small class="text-muted">Issued: <?= date('M j, Y', strtotime($cert['issued_at'])) ?></small>
        </div>
        
        <div class="signature-line">
            Authorized Signatory<br>
            <strong>CampusAI Administrator</strong>
        </div>
    </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script>
function downloadPDF() {
    const element = document.getElementById('certificate-content');
    const opt = {
        margin:       [0.5, 0.5, 0.5, 0.5],
        filename:     '<?= addslashes(str_replace(' ', '_', $cert['type']) . '_' . $cert['serial_number']) ?>.pdf',
        image:        { type: 'jpeg', quality: 0.98 },
        html2canvas:  { scale: 2, useCORS: true },
        jsPDF:        { unit: 'in', format: 'letter', orientation: 'portrait' }
    };
    html2pdf().set(opt).from(element).save();
}
</script>

</body>
</html>
