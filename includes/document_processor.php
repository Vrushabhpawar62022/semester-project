<?php
// includes/document_processor.php
require_once 'db.php';
require_once 'admin_functions.php';

/**
 * Basic pure-PHP PDF text extractor (fallback when Composer/OCR is unavailable).
 * Handles uncompressed text streams or basic zlib compressed streams.
 */
function extractTextFromPDF($filePath) {
    if (!file_exists($filePath)) return false;
    
    $content = file_get_contents($filePath);
    $text = "";
    
    // Very naive PDF parsing for extracting text inside ( ) or [ ] blocks.
    // In a real production system, we'd use smalot/pdfparser or OCR.
    // This looks for stream objects, uncompresses them if needed, and strips PDF operators.
    
    if (preg_match_all('/stream(.*?)endstream/s', $content, $matches)) {
        foreach ($matches[1] as $stream) {
            $stream = trim($stream);
            // Try to uncompress if it's zlib compressed (FlateDecode)
            $uncompressed = @gzuncompress($stream);
            if ($uncompressed !== false) {
                $stream = $uncompressed;
            }
            // Extract strings in parentheses (Tj or TJ operators)
            if (preg_match_all('/\((.*?)\)/s', $stream, $textMatches)) {
                foreach ($textMatches[1] as $str) {
                    $clean = preg_replace('/\\\\([rnt()\\\\])/', '$1', $str);
                    $text .= $clean . " ";
                }
            }
        }
    }
    
    // If our naive extraction fails to find much, we fallback to just stripping all non-printables
    // from the whole file to at least get keywords, but it's messy.
    if (strlen(trim($text)) < 50) {
        $clean = preg_replace('/[^a-zA-Z0-9\s.,?!-]/', ' ', $content);
        $text = preg_replace('/\s+/', ' ', $clean);
    }
    
    return trim($text);
}

/**
 * Process a document: Extract text, chunk it, and index it into the database.
 */
function processDocument($pdo, $documentId) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM documents WHERE id = ? FOR UPDATE");
        $stmt->execute([$documentId]);
        $doc = $stmt->fetch();
        
        if (!$doc) return ['success' => false, 'message' => 'Document not found'];
        
        // Update status to processing
        $pdo->prepare("UPDATE documents SET indexing_status = 'Processing' WHERE id = ?")->execute([$documentId]);
        
        $filePath = __DIR__ . '/../' . $doc['file_path'];
        $contentHash = md5_file($filePath);
        
        // Skip if already indexed and hash matches
        if ($doc['indexing_status'] === 'Indexed' && $doc['content_hash'] === $contentHash) {
            return ['success' => true, 'message' => 'Document already indexed and unchanged'];
        }
        
        // Clear old chunks
        $pdo->prepare("DELETE FROM document_chunks WHERE document_id = ?")->execute([$documentId]);
        
        // Extract Text
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $text = "";
        
        if ($ext === 'pdf') {
            $text = extractTextFromPDF($filePath);
        } else if ($ext === 'txt' || $ext === 'md') {
            $text = file_get_contents($filePath);
        } else {
            throw new Exception("Unsupported file format for text extraction: $ext");
        }
        
        if (empty($text) || strlen($text) < 10) {
            throw new Exception("No extractable text found. (Scanned PDFs require OCR which is currently unavailable).");
        }
        
        // Chunking Strategy (overlap chunking, approx 500 characters per chunk)
        $chunkSize = 1000;
        $overlap = 200;
        $words = explode(' ', preg_replace('/\s+/', ' ', $text));
        
        $currentChunk = [];
        $currentLen = 0;
        $chunks = [];
        
        foreach ($words as $word) {
            $currentChunk[] = $word;
            $currentLen += strlen($word) + 1;
            
            if ($currentLen >= $chunkSize) {
                $chunks[] = implode(' ', $currentChunk);
                // Keep the last few words for overlap
                $keepCount = max(1, (int)(count($currentChunk) * ($overlap / $chunkSize)));
                $currentChunk = array_slice($currentChunk, -$keepCount);
                $currentLen = strlen(implode(' ', $currentChunk));
            }
        }
        if (!empty($currentChunk)) {
            $chunks[] = implode(' ', $currentChunk);
        }
        
        // Insert Chunks
        $stmtInsert = $pdo->prepare("INSERT INTO document_chunks (document_id, chunk_index, page_number, chunk_text) VALUES (?, ?, ?, ?)");
        foreach ($chunks as $index => $chunkText) {
            // Since we can't reliably extract page numbers without a real PDF library, we default to page 1.
            $stmtInsert->execute([$documentId, $index + 1, 1, trim($chunkText)]);
        }
        
        // Mark as Indexed
        $pdo->prepare("UPDATE documents SET indexing_status = 'Indexed', content_hash = ?, status_message = 'Success' WHERE id = ?")->execute([$contentHash, $documentId]);
        
        logAdminActivity($pdo, 'Indexed Document', 'documents', $documentId, "Extracted " . count($chunks) . " chunks.");
        
        return ['success' => true, 'message' => 'Document indexed successfully. Chunks created: ' . count($chunks)];
        
    } catch (Exception $e) {
        $pdo->prepare("UPDATE documents SET indexing_status = 'Failed', status_message = ? WHERE id = ?")->execute([$e->getMessage(), $documentId]);
        return ['success' => false, 'message' => 'Processing failed: ' . $e->getMessage()];
    }
}
?>
