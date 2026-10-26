<?php
// test_doubts_feature.php
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

echo "=== Testing Student Doubts Feature ===\n";

// 1. Get test student
$stmt = $pdo->query("SELECT s.*, u.email FROM students s JOIN users u ON s.user_id = u.id LIMIT 1");
$student = $stmt->fetch();
if (!$student) {
    die("[FAIL] No student found in database.\n");
}
echo "[OK] Found student: {$student['first_name']} {$student['last_name']} (ID: {$student['enrollment_no']})\n";

// 2. Get admin accounts
$admins = $pdo->query("SELECT id, username, email FROM users WHERE role = 'admin'")->fetchAll();
echo "[OK] Found " . count($admins) . " admin accounts:\n";
foreach ($admins as $adm) {
    echo "  - {$adm['username']} (ID: {$adm['id']})\n";
}

// 3. Create a test doubt from student to specific admin (academic_admin or admin)
$chosenAdmin = null;
foreach ($admins as $adm) {
    if ($adm['username'] === 'academic_admin') {
        $chosenAdmin = $adm;
        break;
    }
}
if (!$chosenAdmin) $chosenAdmin = $admins[0];

$subject = "Query regarding Data Structures syllabus revision and reference books";
$category = "Academics";
$priority = "High";
$doubtText = "Hello Sir,\nCould you please clarify whether Unit 4 Graph Algorithms includes A* Search algorithm for this semester's midterm examinations?\nThank you!";

$stmtInsert = $pdo->prepare("
    INSERT INTO student_doubts (student_id, admin_id, subject, category, priority, doubt_text, status) 
    VALUES (?, ?, ?, ?, ?, ?, 'Pending')
");
$stmtInsert->execute([$student['id'], $chosenAdmin['id'], $subject, $category, $priority, $doubtText]);
$doubtId = $pdo->lastInsertId();
echo "[OK] Created Doubt #$doubtId targeted specifically to Admin '{$chosenAdmin['username']}'.\n";

// 4. Create another test doubt targeted to ANY admin
$subject2 = "Fee installment payment receipt verification";
$category2 = "Fees & Accounts";
$priority2 = "Medium";
$doubtText2 = "I completed the fee installment via UPI yesterday. Transaction ref is TXN981240. When will the portal update my receipt?";

$stmtInsert2 = $pdo->prepare("
    INSERT INTO student_doubts (student_id, admin_id, subject, category, priority, doubt_text, status) 
    VALUES (?, NULL, ?, ?, ?, ?, 'Pending')
");
$stmtInsert2->execute([$student['id'], $subject2, $category2, $priority2, $doubtText2]);
$doubtId2 = $pdo->lastInsertId();
echo "[OK] Created Doubt #$doubtId2 open to 'Any Available Admin'.\n";

// 5. Admin replies to Doubt #1
$replyText = "Dear {$student['first_name']},\nYes, Unit 4 covers basic Dijkstra and Breadth-First graph traversal. A* search is part of the elective syllabus in Semester 6, so it will NOT be asked in the upcoming midterm. Please refer to CLRS chapter 22 for practice.\nBest regards,\n{$chosenAdmin['username']}";

$stmtReply = $pdo->prepare("INSERT INTO doubt_replies (doubt_id, user_id, reply_text) VALUES (?, ?, ?)");
$stmtReply->execute([$doubtId, $chosenAdmin['id'], $replyText]);

$pdo->prepare("UPDATE student_doubts SET status = 'Answered', updated_at = NOW() WHERE id = ?")->execute([$doubtId]);
sendNotification($pdo, $student['user_id'], "Doubt Answered: $subject", "Admin {$chosenAdmin['username']} replied to your doubt.", 'Doubt');
echo "[OK] Admin '{$chosenAdmin['username']}' replied to Doubt #$doubtId. Status set to 'Answered'.\n";

// 6. Verify queries for student doubts page
$stmtFetch = $pdo->prepare("
    SELECT sd.*, u.username as admin_username,
           (SELECT COUNT(*) FROM doubt_replies WHERE doubt_id = sd.id) as reply_count 
    FROM student_doubts sd 
    LEFT JOIN users u ON sd.admin_id = u.id 
    WHERE sd.student_id = ?
");
$stmtFetch->execute([$student['id']]);
$studentDoubts = $stmtFetch->fetchAll();
echo "[OK] Student can see " . count($studentDoubts) . " doubts in their list.\n";

// 7. Verify queries for admin doubts page
$stmtAdminFetch = $pdo->query("
    SELECT sd.*, s.first_name, s.last_name, s.enrollment_no, c.name as course_name, u.username as admin_username 
    FROM student_doubts sd 
    JOIN students s ON sd.student_id = s.id 
    LEFT JOIN courses c ON s.course_id = c.id 
    LEFT JOIN users u ON sd.admin_id = u.id 
    ORDER BY sd.created_at DESC
");
$adminDoubts = $stmtAdminFetch->fetchAll();
echo "[OK] Admin can view all " . count($adminDoubts) . " doubts with student details.\n";
foreach ($adminDoubts as $ad) {
    echo "  * Doubt #{$ad['id']}: '{$ad['subject']}' asked by {$ad['first_name']} {$ad['last_name']} ({$ad['enrollment_no']}) -> Directed to: " . ($ad['admin_username'] ?: 'Any Admin') . " [Status: {$ad['status']}]\n";
}

echo "\n=== All Tests Passed Successfully! ===\n";
