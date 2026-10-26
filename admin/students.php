<?php
// admin/students.php
require_once '../includes/auth.php';
require_once '../includes/admin_functions.php';
requireRole('admin');

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_student') {
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $password = password_hash(trim($_POST['password']), PASSWORD_DEFAULT);
        $enrollment_no = trim($_POST['enrollment_no']);
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        $course_id = !empty($_POST['course_id']) ? (int)$_POST['course_id'] : null;
        $semester = !empty($_POST['semester']) ? (int)$_POST['semester'] : 1;
        
        try {
            $pdo->beginTransaction();
            $stmtUser = $pdo->prepare("INSERT INTO users (role, username, email, password_hash) VALUES ('student', ?, ?, ?)");
            $stmtUser->execute([$username, $email, $password]);
            $userId = $pdo->lastInsertId();
            
            $stmtStudent = $pdo->prepare("INSERT INTO students (user_id, enrollment_no, first_name, last_name, course_id, current_semester) VALUES (?, ?, ?, ?, ?, ?)");
            $stmtStudent->execute([$userId, $enrollment_no, $first_name, $last_name, $course_id, $semester]);
            
            $pdo->commit();
            logAdminActivity($pdo, 'Created Student', 'students', $pdo->lastInsertId(), "Enrollment: $enrollment_no");
            $success = "Student added successfully.";
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = "Failed to add student. Ensure username, email, and enrollment number are unique.";
        }
    }
}

$stmt = $pdo->query("SELECT s.*, u.email, u.username, c.name as course_name FROM students s JOIN users u ON s.user_id = u.id LEFT JOIN courses c ON s.course_id = c.id ORDER BY s.id DESC");
$students = $stmt->fetchAll();

$courses = $pdo->query("SELECT id, name FROM courses")->fetchAll();
require_once '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2>Student Management</h2>
        <p class="text-muted">Manage student records and accounts.</p>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-md-4 mb-4">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Add New Student</h5>
            </div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="action" value="add_student">
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Enrollment Number</label>
                        <input type="text" name="enrollment_no" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">First Name</label>
                        <input type="text" name="first_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Last Name</label>
                        <input type="text" name="last_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Course</label>
                        <select name="course_id" class="form-select">
                            <option value="">Select Course...</option>
                            <?php foreach ($courses as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Semester</label>
                        <input type="number" name="semester" class="form-control" min="1" max="8" value="1">
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Create Student Account</button>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-8 mb-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white">
                <h5 class="mb-0">Student Directory</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Enrollment No</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Course ID</th>
                                <th>Semester</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($students): ?>
                                <?php foreach ($students as $student): ?>
                                    <tr>
                                        <td class="fw-bold"><?= htmlspecialchars($student['enrollment_no']) ?></td>
                                        <td><?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?></td>
                                        <td><?= htmlspecialchars($student['email']) ?></td>
                                        <td><?= htmlspecialchars($student['course_name'] ?? 'N/A') ?></td>
                                        <td><?= htmlspecialchars($student['current_semester']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="5" class="text-center py-4 text-muted">No students found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
