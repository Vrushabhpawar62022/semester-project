<?php
// admin/departments.php
require_once '../includes/auth.php';
require_once '../includes/admin_functions.php';
requireRole('admin');

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_dept') {
        $name = trim($_POST['dept_name']);
        $code = trim($_POST['dept_code']);
        
        $stmt = $pdo->prepare("INSERT INTO departments (name, code) VALUES (?, ?)");
        try {
            if ($stmt->execute([$name, $code])) {
                logAdminActivity($pdo, 'Created Department', 'departments', $pdo->lastInsertId(), "Code: $code");
                $success = "Department created successfully.";
            }
        } catch (PDOException $e) {
            $error = "Failed to create department. Code might not be unique.";
        }
    } elseif ($_POST['action'] === 'add_course') {
        $dept_id = (int)$_POST['dept_id'];
        $name = trim($_POST['course_name']);
        $duration = (int)$_POST['duration_years'];
        
        $stmt = $pdo->prepare("INSERT INTO courses (department_id, name, duration_years) VALUES (?, ?, ?)");
        if ($stmt->execute([$dept_id, $name, $duration])) {
            logAdminActivity($pdo, 'Created Course', 'courses', $pdo->lastInsertId(), "Course: $name");
            $success = "Course created successfully.";
        } else {
            $error = "Failed to create course.";
        }
    }
}

$departments = $pdo->query("SELECT * FROM departments ORDER BY name")->fetchAll();
$courses = $pdo->query("SELECT c.*, d.name as dept_name FROM courses c JOIN departments d ON c.department_id = d.id ORDER BY d.name, c.name")->fetchAll();

require_once '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2>Departments & Courses</h2>
        <p class="text-muted">Manage the academic structure.</p>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="row">
    <!-- Departments -->
    <div class="col-md-6 mb-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Departments</h5>
                <button class="btn btn-sm btn-light text-success" data-bs-toggle="collapse" data-bs-target="#addDeptForm">Add New</button>
            </div>
            <div class="card-body">
                <div class="collapse mb-4" id="addDeptForm">
                    <form method="post" class="border p-3 rounded bg-light">
                        <input type="hidden" name="action" value="add_dept">
                        <div class="mb-2">
                            <label class="form-label">Department Name</label>
                            <input type="text" name="dept_name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Code</label>
                            <input type="text" name="dept_code" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-success btn-sm w-100">Save Department</button>
                    </form>
                </div>
                
                <ul class="list-group">
                    <?php foreach ($departments as $dept): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <?= htmlspecialchars($dept['name']) ?>
                            <span class="badge bg-secondary rounded-pill"><?= htmlspecialchars($dept['code']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
    
    <!-- Courses -->
    <div class="col-md-6 mb-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Courses</h5>
                <button class="btn btn-sm btn-light text-info" data-bs-toggle="collapse" data-bs-target="#addCourseForm">Add New</button>
            </div>
            <div class="card-body">
                <div class="collapse mb-4" id="addCourseForm">
                    <form method="post" class="border p-3 rounded bg-light">
                        <input type="hidden" name="action" value="add_course">
                        <div class="mb-2">
                            <label class="form-label">Department</label>
                            <select name="dept_id" class="form-select" required>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?= $dept['id'] ?>"><?= htmlspecialchars($dept['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Course Name</label>
                            <input type="text" name="course_name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Duration (Years)</label>
                            <input type="number" name="duration_years" class="form-control" min="1" max="6" required>
                        </div>
                        <button type="submit" class="btn btn-info text-white btn-sm w-100">Save Course</button>
                    </form>
                </div>
                
                <ul class="list-group">
                    <?php foreach ($courses as $course): ?>
                        <li class="list-group-item">
                            <div class="d-flex justify-content-between align-items-center">
                                <strong><?= htmlspecialchars($course['name']) ?></strong>
                                <span class="badge bg-light text-dark border"><?= $course['duration_years'] ?> Years</span>
                            </div>
                            <small class="text-muted"><?= htmlspecialchars($course['dept_name']) ?></small>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
