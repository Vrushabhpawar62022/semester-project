<?php
require_once 'includes/db.php';
require_once 'includes/notice_functions.php';
// Simulate admin user ID 1
$uploadedBy = 1;
$title = 'Test Notice';
$description = 'This is a test notice.';
$publishDate = date('Y-m-d H:i:s');
$expiryDate = null;
$filePath = '';
$result = createNotice($pdo, $title, $description, $publishDate, $expiryDate, $filePath, $uploadedBy);
if ($result) {
    echo "Notice created successfully. ID: {$pdo->lastInsertId()}\n";
} else {
    echo "Failed to create notice.\n";
}
?>
