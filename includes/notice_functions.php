<?php
// includes/notice_functions.php
// Helper functions for Notice CRUD operations
require_once 'db.php';

/**
 * Retrieve all notices ordered by publish date descending.
 */
function getAllNotices(PDO $pdo): array {
    $stmt = $pdo->prepare("SELECT * FROM documents WHERE category = 'notice' ORDER BY publish_date DESC");
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Retrieve a single notice by ID.
 */
function getNotice(PDO $pdo, int $id): ?array {
    $stmt = $pdo->prepare("SELECT * FROM documents WHERE id = ? AND category = 'notice'");
    $stmt->execute([$id]);
    $notice = $stmt->fetch();
    return $notice ?: null;
}

/**
 * Create a new notice.
 */
function createNotice(PDO $pdo, string $title, string $description, string $publishDate, ?string $expiryDate, string $filePath, int $uploadedBy, ?int $targetDepartmentId = null, ?int $targetYear = null, ?int $targetSemester = null): bool {
    $stmt = $pdo->prepare(
        "INSERT INTO documents (title, file_path, category, uploaded_by, created_at, description, publish_date, expiry_date, target_department_id, target_year, target_semester) " .
        "VALUES (:title, :file_path, 'notice', :uploaded_by, NOW(), :description, :publish_date, :expiry_date, :target_department_id, :target_year, :target_semester)"
    );
    return $stmt->execute([
        ':title' => $title,
        ':file_path' => $filePath,
        ':uploaded_by' => $uploadedBy,
        ':description' => $description,
        ':publish_date' => $publishDate,
        ':expiry_date' => $expiryDate,
        ':target_department_id' => $targetDepartmentId,
        ':target_year' => $targetYear,
        ':target_semester' => $targetSemester
    ]);
}

/**
 * Update an existing notice.
 */
function updateNotice(PDO $pdo, int $id, string $title, string $description, string $publishDate, ?string $expiryDate, ?string $filePath = null, ?int $targetDepartmentId = null, ?int $targetYear = null, ?int $targetSemester = null): bool {
    // Build dynamic query depending on whether a new file is uploaded
    $fields = [
        'title = :title',
        'description = :description',
        'publish_date = :publish_date',
        'expiry_date = :expiry_date',
        'target_department_id = :target_department_id',
        'target_year = :target_year',
        'target_semester = :target_semester'
    ];
    $params = [
        ':title' => $title,
        ':description' => $description,
        ':publish_date' => $publishDate,
        ':expiry_date' => $expiryDate,
        ':target_department_id' => $targetDepartmentId,
        ':target_year' => $targetYear,
        ':target_semester' => $targetSemester,
        ':id' => $id
    ];
    if ($filePath !== null) {
        $fields[] = 'file_path = :file_path';
        $params[':file_path'] = $filePath;
    }
    $sql = "UPDATE documents SET " . implode(', ', $fields) . " WHERE id = :id AND category = 'notice'";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute($params);
}

/**
 * Delete a notice.
 */
function deleteNotice(PDO $pdo, int $id): bool {
    $stmt = $pdo->prepare("DELETE FROM documents WHERE id = ? AND category = 'notice'");
    return $stmt->execute([$id]);
}
?>
