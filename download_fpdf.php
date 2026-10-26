<?php
$url = 'https://raw.githubusercontent.com/Setasign/FPDF/master/fpdf.php';
$dest = __DIR__ . '/includes/fpdf.php';
$data = file_get_contents($url);
if ($data !== false) {
    file_put_contents($dest, $data);
    echo "FPDF downloaded successfully.";
} else {
    echo "Failed to download FPDF.";
}
?>
