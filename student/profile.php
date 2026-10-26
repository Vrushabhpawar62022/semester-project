<?php
// student/profile.php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireRole('student');

$studentId = getStudentId($_SESSION['user_id'], $pdo);

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Only allow updating phone for this example, other fields are locked.
    $phone = trim($_POST['phone'] ?? '');

    if (!empty($phone) && strlen($phone) <= 15) {
        $stmt = $pdo->prepare("UPDATE students SET phone = ? WHERE id = ?");
        if ($stmt->execute([$phone, $studentId])) {
            $success = "Profile updated successfully.";
            logStudentActivity($studentId, 'Profile Update', 'Updated phone number.', $pdo);
        } else {
            $error = "Failed to update profile.";
        }
    } else {
        $error = "Invalid phone number.";
    }
}

// Fetch student specific data
$stmt = $pdo->prepare("
    SELECT s.*, c.name as course_name, d.name as department_name, u.email 
    FROM students s 
    LEFT JOIN courses c ON s.course_id = c.id 
    LEFT JOIN departments d ON c.department_id = d.id 
    JOIN users u ON s.user_id = u.id
    WHERE s.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$student = $stmt->fetch();

require_once '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2>My Profile</h2>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-body">
                <?php if ($success): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <?php if ($student): ?>
                <form method="post" action="profile.php">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label text-muted">First Name</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($student['first_name']) ?>" disabled>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted">Last Name</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($student['last_name']) ?>" disabled>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label text-muted">Enrollment Number</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($student['enrollment_no']) ?>" disabled>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted">Email</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($student['email']) ?>" disabled>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label text-muted">Department</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($student['department_name'] ?? 'N/A') ?>" disabled>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted">Course</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($student['course_name'] ?? 'N/A') ?>" disabled>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label text-muted">Semester</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($student['current_semester']) ?>" disabled>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Phone Number (Editable)</label>
                            <input type="text" class="form-control" name="phone" value="<?= htmlspecialchars($student['phone']) ?>">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">Update Profile</button>
                </form>
                <?php else: ?>
                    <p class="text-danger">Profile information is not available.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
