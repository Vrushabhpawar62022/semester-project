<?php
require_once __DIR__ . '/fpdf.php';

function generateNoticePDF($title, $description, $dateStr) {
    $pdf = new FPDF();
    $pdf->AddPage();
    
    // Header
    $pdf->SetFont('Arial', 'B', 16);
    $pdf->Cell(0, 10, 'CampusAI Institute of Technology', 0, 1, 'C');
    $pdf->SetFont('Arial', '', 12);
    $pdf->Cell(0, 10, 'Official Notice', 0, 1, 'C');
    $pdf->Ln(10);
    
    // Date
    $pdf->SetFont('Arial', '', 11);
    $pdf->Cell(0, 10, 'Date: ' . date('d M Y, h:i A', strtotime($dateStr)), 0, 1, 'R');
    $pdf->Ln(5);
    
    // Title
    $pdf->SetFont('Arial', 'B', 14);
    $pdf->MultiCell(0, 10, $title, 0, 'L');
    $pdf->Ln(5);
    
    // Description
    $pdf->SetFont('Arial', '', 12);
    $pdf->MultiCell(0, 8, $description);
    $pdf->Ln(20);
    
    // Footer / Signature
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(0, 10, 'Approved by:', 0, 1, 'R');
    $pdf->SetFont('Arial', '', 12);
    $pdf->Cell(0, 10, 'Principal', 0, 1, 'R');
    
    // Save to file
    $uploadDir = __DIR__ . '/../uploads/notices/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    $filename = uniqid('notice_') . '.pdf';
    $filePath = $uploadDir . $filename;
    $dbPath = 'uploads/notices/' . $filename;
    
    $pdf->Output('F', $filePath);
    
    return $dbPath;
}
?>
