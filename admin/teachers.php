<?php
// admin/teachers.php
require_once '../includes/auth.php';
require_once '../includes/admin_functions.php';
requireRole('admin');

$success = '';
$error = '';

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_teacher') {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $rawPassword = trim($_POST['password'] ?? '');
        $employee_code = trim($_POST['employee_code'] ?? '');
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $department_id = !empty($_POST['department_id']) ? (int)$_POST['department_id'] : null;
        $designation = trim($_POST['designation'] ?? 'Assistant Professor');
        $subject_specialization = trim($_POST['subject_specialization'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if (empty($username) || empty($email) || empty($rawPassword) || empty($employee_code) || empty($first_name) || empty($last_name)) {
            $error = "Please fill in all required fields.";
        } else {
            try {
                // Check if username, email, or employee code exists
                $chk = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
                $chk->execute([$username, $email]);
                if ($chk->fetch()) {
                    $error = "Username or Email is already registered.";
                } else {
                    $chkEmp = $pdo->prepare("SELECT id FROM teachers WHERE employee_code = ?");
                    $chkEmp->execute([$employee_code]);
                    if ($chkEmp->fetch()) {
                        $error = "Employee code already exists. Please choose a unique code.";
                    } else {
                        $pdo->beginTransaction();
                        $password_hash = password_hash($rawPassword, PASSWORD_DEFAULT);
                        $stmtU = $pdo->prepare("INSERT INTO users (role, username, email, password_hash) VALUES ('teacher', ?, ?, ?)");
                        $stmtU->execute([$username, $email, $password_hash]);
                        $newUserId = $pdo->lastInsertId();

                        $stmtT = $pdo->prepare("
                            INSERT INTO teachers (user_id, department_id, employee_code, first_name, last_name, designation, subject_specialization, phone, status)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active')
                        ");
                        $stmtT->execute([$newUserId, $department_id, $employee_code, $first_name, $last_name, $designation, $subject_specialization, $phone]);

                        // Keep faculty table synced if it exists
                        try {
                            $stmtFac = $pdo->prepare("INSERT INTO faculty (user_id, department_id, name, employee_code, status) VALUES (?, ?, ?, ?, 'active')");
                            $stmtFac->execute([$newUserId, $department_id, $first_name . ' ' . $last_name, $employee_code]);
                        } catch (Exception $e) {}

                        $pdo->commit();
                        logAdminActivity($pdo, 'Created Teacher', 'teachers', $newUserId, "Teacher: {$first_name} {$last_name} ({$employee_code})");
                        $success = "Teacher '{$first_name} {$last_name}' added successfully!";
                    }
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = "Database Error: " . $e->getMessage();
            }
        }
    } elseif ($_POST['action'] === 'edit_teacher') {
        $teacher_id = (int)($_POST['teacher_id'] ?? 0);
        $user_id = (int)($_POST['user_id'] ?? 0);
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $department_id = !empty($_POST['department_id']) ? (int)$_POST['department_id'] : null;
        $designation = trim($_POST['designation'] ?? 'Assistant Professor');
        $subject_specialization = trim($_POST['subject_specialization'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $status = in_array($_POST['status'] ?? '', ['active', 'inactive']) ? $_POST['status'] : 'active';

        if ($teacher_id > 0 && $user_id > 0 && !empty($first_name) && !empty($last_name) && !empty($email)) {
            try {
                $pdo->beginTransaction();
                $stmtU = $pdo->prepare("UPDATE users SET email = ? WHERE id = ?");
                $stmtU->execute([$email, $user_id]);

                $stmtT = $pdo->prepare("
                    UPDATE teachers 
                    SET first_name = ?, last_name = ?, department_id = ?, designation = ?, subject_specialization = ?, phone = ?, status = ? 
                    WHERE id = ?
                ");
                $stmtT->execute([$first_name, $last_name, $department_id, $designation, $subject_specialization, $phone, $status, $teacher_id]);
                
                $pdo->commit();
                logAdminActivity($pdo, 'Updated Teacher', 'teachers', $teacher_id, "Updated: {$first_name} {$last_name}");
                $success = "Teacher details updated successfully.";
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = "Update failed: " . $e->getMessage();
            }
        }
    } elseif ($_POST['action'] === 'reset_password') {
        $user_id = (int)($_POST['user_id'] ?? 0);
        $new_pass = trim($_POST['new_password'] ?? '');

        if ($user_id > 0 && !empty($new_pass)) {
            $hash = password_hash($new_pass, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ? AND (role = 'teacher' OR role = 'faculty')");
            $stmt->execute([$hash, $user_id]);
            logAdminActivity($pdo, 'Reset Teacher Password', 'users', $user_id, "Password reset by admin");
            $success = "Teacher password reset successfully.";
        }
    } elseif ($_POST['action'] === 'delete_teacher') {
        $teacher_id = (int)($_POST['teacher_id'] ?? 0);
        $user_id = (int)($_POST['user_id'] ?? 0);

        if ($teacher_id > 0 && $user_id > 0) {
            try {
                $pdo->beginTransaction();
                $pdo->prepare("DELETE FROM teachers WHERE id = ?")->execute([$teacher_id]);
                $pdo->prepare("DELETE FROM faculty WHERE user_id = ?")->execute([$user_id]);
                $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$user_id]);
                $pdo->commit();
                logAdminActivity($pdo, 'Deleted Teacher', 'teachers', $teacher_id, "Teacher deleted (User #$user_id)");
                $success = "Teacher account deleted successfully.";
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = "Failed to delete teacher: " . $e->getMessage();
            }
        }
    }
}

// Fetch departments for dropdown
$departments = $pdo->query("SELECT id, name, code FROM departments ORDER BY name ASC")->fetchAll();

// Query Teachers
$search = trim($_GET['search'] ?? '');
$deptFilter = !empty($_GET['dept_id']) ? (int)$_GET['dept_id'] : 0;

$sql = "
    SELECT t.*, u.username, u.email, d.name as department_name, d.code as department_code,
           (SELECT COUNT(*) FROM student_doubts WHERE teacher_id = t.id) as doubts_count
    FROM teachers t
    JOIN users u ON t.user_id = u.id
    LEFT JOIN departments d ON t.department_id = d.id
    WHERE 1=1
";
$params = [];

if (!empty($search)) {
    $sql .= " AND (t.first_name LIKE ? OR t.last_name LIKE ? OR t.employee_code LIKE ? OR u.username LIKE ? OR u.email LIKE ?)";
    $term = "%$search%";
    $params = array_merge($params, [$term, $term, $term, $term, $term]);
}

if ($deptFilter > 0) {
    $sql .= " AND t.department_id = ?";
    $params[] = $deptFilter;
}

$sql .= " ORDER BY t.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$teachers = $stmt->fetchAll();

// Stats
$totalTeachers = count($teachers);
$activeTeachers = count(array_filter($teachers, fn($t) => $t['status'] === 'active'));

require_once '../includes/header.php';
?>

<div class="row mb-4 align-items-center">
    <div class="col-md-7">
        <h2 class="fw-bold mb-1"><i class="bi bi-person-workspace text-primary me-2"></i>Teacher Management</h2>
        <p class="text-muted mb-0">Create, manage, and assign faculty accounts and permissions.</p>
    </div>
    <div class="col-md-5 text-md-end mt-3 mt-md-0">
        <button class="btn btn-primary px-3 rounded-pill shadow-sm" data-bs-toggle="modal" data-bs-target="#addTeacherModal">
            <i class="bi bi-person-plus-fill me-1"></i> Add New Teacher
        </button>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($success) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<!-- Stats Row -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card shadow-sm border-0 border-start border-primary border-4 bg-dark text-white p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted small text-uppercase fw-bold">Total Teachers</span>
                    <h3 class="fw-bold mb-0 text-primary"><?= $totalTeachers ?></h3>
                </div>
                <div class="fs-1 text-primary opacity-50"><i class="bi bi-people-fill"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm border-0 border-start border-success border-4 bg-dark text-white p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted small text-uppercase fw-bold">Active Status</span>
                    <h3 class="fw-bold mb-0 text-success"><?= $activeTeachers ?></h3>
                </div>
                <div class="fs-1 text-success opacity-50"><i class="bi bi-check-circle-fill"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm border-0 border-start border-warning border-4 bg-dark text-white p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted small text-uppercase fw-bold">Departments</span>
                    <h3 class="fw-bold mb-0 text-warning"><?= count($departments) ?></h3>
                </div>
                <div class="fs-1 text-warning opacity-50"><i class="bi bi-building"></i></div>
            </div>
        </div>
    </div>
</div>

<!-- Search & Filter Bar -->
<div class="card bg-dark border-secondary border-opacity-25 shadow-sm mb-4">
    <div class="card-body p-3">
        <form method="get" class="row g-2 align-items-center">
            <div class="col-md-6">
                <div class="input-group">
                    <span class="input-group-text bg-dark border-secondary text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control bg-dark border-secondary text-white" placeholder="Search by name, employee code, username, or email..." value="<?= htmlspecialchars($search) ?>">
                </div>
            </div>
            <div class="col-md-4">
                <select name="dept_id" class="form-select bg-dark border-secondary text-white">
                    <option value="">All Departments</option>
                    <?php foreach ($departments as $d): ?>
                        <option value="<?= $d['id'] ?>" <?= $deptFilter == $d['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($d['name']) ?> (<?= htmlspecialchars($d['code']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-funnel me-1"></i>Filter</button>
                <?php if (!empty($search) || $deptFilter > 0): ?>
                    <a href="teachers.php" class="btn btn-outline-secondary"><i class="bi bi-x-circle"></i></a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Teachers Table -->
<div class="card shadow-sm bg-dark border-secondary border-opacity-25">
    <div class="card-header bg-dark border-secondary border-opacity-50 py-3 d-flex justify-content-between align-items-center">
        <h5 class="mb-0 text-white fw-bold"><i class="bi bi-card-list me-2 text-primary"></i>Faculty / Teachers Directory</h5>
        <span class="badge bg-secondary"><?= count($teachers) ?> Records</span>
    </div>
    <div class="card-body p-0">
        <?php if (empty($teachers)): ?>
            <div class="text-center py-5 text-muted">
                <i class="bi bi-person-x display-3 mb-2"></i>
                <h5>No teachers found matching your criteria.</h5>
                <p class="small">Click "Add New Teacher" above to create faculty accounts.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle mb-0">
                    <thead class="table-secondary text-uppercase small">
                        <tr>
                            <th class="ps-3">Teacher / Faculty</th>
                            <th>Emp Code</th>
                            <th>Department</th>
                            <th>Specialization</th>
                            <th>Username & Contact</th>
                            <th>Doubts</th>
                            <th>Status</th>
                            <th class="text-end pe-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($teachers as $t): ?>
                            <tr>
                                <td class="ps-3">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="rounded-circle bg-primary bg-opacity-25 text-primary d-flex align-items-center justify-content-center fw-bold" style="width: 40px; height: 40px;">
                                            <?= strtoupper(substr($t['first_name'], 0, 1) . substr($t['last_name'], 0, 1)) ?>
                                        </div>
                                        <div>
                                            <span class="fw-bold text-white d-block"><?= htmlspecialchars($t['first_name'] . ' ' . $t['last_name']) ?></span>
                                            <span class="badge bg-secondary bg-opacity-50 small"><?= htmlspecialchars($t['designation']) ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-dark border border-secondary text-light font-monospace"><?= htmlspecialchars($t['employee_code']) ?></span>
                                </td>
                                <td>
                                    <?= htmlspecialchars($t['department_name'] ?? 'General Academics') ?>
                                </td>
                                <td>
                                    <small class="text-muted"><?= htmlspecialchars($t['subject_specialization'] ?: 'General') ?></small>
                                </td>
                                <td>
                                    <div class="small">
                                        <i class="bi bi-person text-primary me-1"></i><?= htmlspecialchars($t['username']) ?><br>
                                        <i class="bi bi-envelope text-muted me-1"></i><?= htmlspecialchars($t['email']) ?>
                                        <?php if ($t['phone']): ?>
                                            <br><i class="bi bi-telephone text-muted me-1"></i><?= htmlspecialchars($t['phone']) ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25">
                                        <?= (int)$t['doubts_count'] ?> assigned
                                    </span>
                                </td>
                                <td>
                                    <?php if ($t['status'] === 'active'): ?>
                                        <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-3">
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-info" title="Edit Teacher" data-bs-toggle="modal" data-bs-target="#editModal<?= $t['id'] ?>">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <button class="btn btn-outline-warning" title="Reset Password" data-bs-toggle="modal" data-bs-target="#resetModal<?= $t['id'] ?>">
                                            <i class="bi bi-key"></i>
                                        </button>
                                        <form method="post" onsubmit="return confirm('Delete this teacher account? This action cannot be undone.');" class="d-inline">
                                            <input type="hidden" name="action" value="delete_teacher">
                                            <input type="hidden" name="teacher_id" value="<?= $t['id'] ?>">
                                            <input type="hidden" name="user_id" value="<?= $t['user_id'] ?>">
                                            <button type="submit" class="btn btn-outline-danger" title="Delete">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>

                            <!-- Edit Modal -->
                            <div class="modal fade" id="editModal<?= $t['id'] ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-lg modal-dialog-centered">
                                    <div class="modal-content bg-dark text-white border-secondary">
                                        <form method="post">
                                            <input type="hidden" name="action" value="edit_teacher">
                                            <input type="hidden" name="teacher_id" value="<?= $t['id'] ?>">
                                            <input type="hidden" name="user_id" value="<?= $t['user_id'] ?>">
                                            <div class="modal-header border-secondary">
                                                <h5 class="modal-title"><i class="bi bi-pencil-square text-info me-2"></i>Edit Teacher: <?= htmlspecialchars($t['first_name'] . ' ' . $t['last_name']) ?></h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body p-4">
                                                <div class="row g-3">
                                                    <div class="col-md-6">
                                                        <label class="form-label">First Name</label>
                                                        <input type="text" name="first_name" class="form-control bg-dark border-secondary text-white" value="<?= htmlspecialchars($t['first_name']) ?>" required>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label class="form-label">Last Name</label>
                                                        <input type="text" name="last_name" class="form-control bg-dark border-secondary text-white" value="<?= htmlspecialchars($t['last_name']) ?>" required>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label class="form-label">Email</label>
                                                        <input type="email" name="email" class="form-control bg-dark border-secondary text-white" value="<?= htmlspecialchars($t['email']) ?>" required>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label class="form-label">Phone</label>
                                                        <input type="text" name="phone" class="form-control bg-dark border-secondary text-white" value="<?= htmlspecialchars($t['phone'] ?? '') ?>">
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label class="form-label">Department</label>
                                                        <select name="department_id" class="form-select bg-dark border-secondary text-white">
                                                            <option value="">Select Department...</option>
                                                            <?php foreach ($departments as $d): ?>
                                                                <option value="<?= $d['id'] ?>" <?= $t['department_id'] == $d['id'] ? 'selected' : '' ?>>
                                                                    <?= htmlspecialchars($d['name']) ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label class="form-label">Designation</label>
                                                        <input type="text" name="designation" class="form-control bg-dark border-secondary text-white" value="<?= htmlspecialchars($t['designation']) ?>" required>
                                                    </div>
                                                    <div class="col-md-8">
                                                        <label class="form-label">Subject Specialization</label>
                                                        <input type="text" name="subject_specialization" class="form-control bg-dark border-secondary text-white" value="<?= htmlspecialchars($t['subject_specialization'] ?? '') ?>" placeholder="e.g. Machine Learning, Web Engineering">
                                                    </div>
                                                    <div class="col-md-4">
                                                        <label class="form-label">Status</label>
                                                        <select name="status" class="form-select bg-dark border-secondary text-white">
                                                            <option value="active" <?= $t['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                                            <option value="inactive" <?= $t['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                                        </select>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="modal-footer border-secondary">
                                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-primary">Save Changes</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- Reset Password Modal -->
                            <div class="modal fade" id="resetModal<?= $t['id'] ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content bg-dark text-white border-secondary">
                                        <form method="post">
                                            <input type="hidden" name="action" value="reset_password">
                                            <input type="hidden" name="user_id" value="<?= $t['user_id'] ?>">
                                            <div class="modal-header border-secondary">
                                                <h5 class="modal-title"><i class="bi bi-key text-warning me-2"></i>Reset Password for <?= htmlspecialchars($t['username']) ?></h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body p-4">
                                                <div class="mb-3">
                                                    <label class="form-label">New Password</label>
                                                    <input type="password" name="new_password" class="form-control bg-dark border-secondary text-white" placeholder="Enter new password" required>
                                                </div>
                                            </div>
                                            <div class="modal-footer border-secondary">
                                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-warning">Update Password</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal: Add New Teacher -->
<div class="modal fade" id="addTeacherModal" tabindex="-1" aria-labelledby="addTeacherModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content bg-dark text-white border-secondary">
            <form method="post">
                <input type="hidden" name="action" value="add_teacher">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title fw-bold" id="addTeacherModalLabel">
                        <i class="bi bi-person-plus-fill text-primary me-2"></i>Add New Faculty / Teacher
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">First Name <span class="text-danger">*</span></label>
                            <input type="text" name="first_name" class="form-control bg-dark border-secondary text-white" placeholder="e.g. Prof. Rajesh" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Last Name <span class="text-danger">*</span></label>
                            <input type="text" name="last_name" class="form-control bg-dark border-secondary text-white" placeholder="e.g. Sharma" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Employee Code / ID <span class="text-danger">*</span></label>
                            <input type="text" name="employee_code" class="form-control bg-dark border-secondary text-white font-monospace" placeholder="e.g. EMP-T102" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Department</label>
                            <select name="department_id" class="form-select bg-dark border-secondary text-white">
                                <option value="">Select Department...</option>
                                <?php foreach ($departments as $d): ?>
                                    <option value="<?= $d['id'] ?>">
                                        <?= htmlspecialchars($d['name']) ?> (<?= htmlspecialchars($d['code']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Designation</label>
                            <select name="designation" class="form-select bg-dark border-secondary text-white">
                                <option value="Assistant Professor" selected>Assistant Professor</option>
                                <option value="Associate Professor">Associate Professor</option>
                                <option value="Professor">Professor</option>
                                <option value="Head of Department (HOD)">Head of Department (HOD)</option>
                                <option value="Lecturer">Lecturer</option>
                                <option value="Visiting Faculty">Visiting Faculty</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Subject Specialization</label>
                            <input type="text" name="subject_specialization" class="form-control bg-dark border-secondary text-white" placeholder="e.g. Operating Systems, AI, Java">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Email Address <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control bg-dark border-secondary text-white" placeholder="e.g. rsharma@campusai.local" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Phone Number</label>
                            <input type="text" name="phone" class="form-control bg-dark border-secondary text-white" placeholder="e.g. 9876543210">
                        </div>

                        <hr class="border-secondary my-3">
                        <h6 class="text-primary fw-bold mb-2"><i class="bi bi-shield-lock me-1"></i>Login Credentials</h6>

                        <div class="col-md-6">
                            <label class="form-label fw-bold">Login Username <span class="text-danger">*</span></label>
                            <input type="text" name="username" class="form-control bg-dark border-secondary text-white" placeholder="e.g. prof_sharma" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Initial Password <span class="text-danger">*</span></label>
                            <input type="password" name="password" class="form-control bg-dark border-secondary text-white" placeholder="Create teacher password" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-check-circle me-1"></i>Create Teacher Account
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
