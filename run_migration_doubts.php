<?php
// run_migration_doubts.php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';

echo "Running Migration for Student Doubts Feature...\n";

try {
    // 1. Create student_doubts table
    $sql1 = "
    CREATE TABLE IF NOT EXISTS `student_doubts` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `student_id` INT NOT NULL,
      `admin_id` INT DEFAULT NULL COMMENT 'Specific admin chosen by student, or NULL for any admin',
      `subject` VARCHAR(255) NOT NULL,
      `category` ENUM('Academics', 'Examinations', 'Fees & Accounts', 'Timetable', 'Certificates & Documents', 'Hostel & Campus', 'General') DEFAULT 'General',
      `priority` ENUM('Low', 'Medium', 'High', 'Urgent') DEFAULT 'Medium',
      `doubt_text` TEXT NOT NULL,
      `status` ENUM('Pending', 'In Progress', 'Answered', 'Closed') DEFAULT 'Pending',
      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
      FOREIGN KEY (`admin_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($sql1);
    echo "[OK] Table 'student_doubts' created or verified.\n";

    // 2. Create doubt_replies table
    $sql2 = "
    CREATE TABLE IF NOT EXISTS `doubt_replies` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `doubt_id` INT NOT NULL,
      `user_id` INT NOT NULL,
      `reply_text` TEXT NOT NULL,
      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      FOREIGN KEY (`doubt_id`) REFERENCES `student_doubts`(`id`) ON DELETE CASCADE,
      FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($sql2);
    echo "[OK] Table 'doubt_replies' created or verified.\n";

    // 3. Update notifications category ENUM
    try {
        $pdo->exec("ALTER TABLE `notifications` MODIFY COLUMN `category` ENUM('Notice', 'Exam', 'Timetable', 'Fee', 'Certificate', 'System', 'Doubt') DEFAULT 'System'");
        echo "[OK] Notifications category ENUM updated with 'Doubt'.\n";
    } catch (Exception $e) {
        echo "[INFO] Notifications category update skipped or already applied: " . $e->getMessage() . "\n";
    }

    // 4. Ensure we have multiple admin accounts so students can select different admins
    $adminCount = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
    if ($adminCount < 2) {
        echo "[INFO] Only $adminCount admin found. Seeding specialized admin accounts for testing...\n";
        $passwordHash = password_hash('admin123', PASSWORD_DEFAULT);
        
        $newAdmins = [
            [
                'username' => 'academic_admin',
                'email' => 'academics@campusai.local',
                'password_hash' => $passwordHash,
                'role' => 'admin'
            ],
            [
                'username' => 'exam_admin',
                'email' => 'exams@campusai.local',
                'password_hash' => $passwordHash,
                'role' => 'admin'
            ],
            [
                'username' => 'accounts_admin',
                'email' => 'accounts@campusai.local',
                'password_hash' => $passwordHash,
                'role' => 'admin'
            ]
        ];

        $insertStmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)");
        foreach ($newAdmins as $adm) {
            $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $check->execute([$adm['username']]);
            if (!$check->fetch()) {
                $insertStmt->execute([$adm['username'], $adm['email'], $adm['password_hash'], $adm['role']]);
                echo "  + Created admin user: {$adm['username']} (password: admin123)\n";
            }
        }
    }

    echo "\n=== Migration completed successfully! ===\n";

} catch (PDOException $e) {
    echo "[ERROR] Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
