<?php
// admin/fee_structures.php
require_once '../includes/auth.php';
require_once '../includes/admin_functions.php';
requireRole('admin');

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $academic_year = trim($_POST['academic_year']);
        $course_id = (int)$_POST['course_id'];
        $semester = (int)$_POST['semester'];
        $fee_component = trim($_POST['fee_component']);
        $amount = (float)$_POST['amount'];
        $due_date = $_POST['due_date'];
        
        if ($amount < 0) {
            $error = "Amount cannot be negative.";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO fee_structures (academic_year, course_id, semester, fee_component, amount, due_date) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$academic_year, $course_id, $semester, $fee_component, $amount, $due_date]);
                $success = "Fee structure added successfully.";
                logAdminActivity($pdo, 'Added Fee Structure', 'fee_structures', $pdo->lastInsertId(), "Component: $fee_component, Amount: ₹$amount");
            } catch (Exception $e) {
                $error = "Failed to add fee structure.";
            }
        }
    } elseif ($_POST['action'] === 'edit') {
        $id = (int)$_POST['id'];
        $academic_year = trim($_POST['academic_year']);
        $course_id = (int)$_POST['course_id'];
        $semester = (int)$_POST['semester'];
        $fee_component = trim($_POST['fee_component']);
        $amount = (float)$_POST['amount'];
        $due_date = $_POST['due_date'];
        
        if ($amount < 0) {
            $error = "Amount cannot be negative.";
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE fee_structures SET academic_year=?, course_id=?, semester=?, fee_component=?, amount=?, due_date=? WHERE id=?");
                $stmt->execute([$academic_year, $course_id, $semester, $fee_component, $amount, $due_date, $id]);
                $success = "Fee structure updated successfully.";
                logAdminActivity($pdo, 'Updated Fee Structure', 'fee_structures', $id, "Component: $fee_component, Amount: ₹$amount");
            } catch (Exception $e) {
                $error = "Failed to update fee structure.";
            }
        }
    } elseif ($_POST['action'] === 'deactivate') {
        $id = (int)$_POST['id'];
        try {
            $pdo->prepare("UPDATE fee_structures SET status = 'inactive' WHERE id = ?")->execute([$id]);
            $success = "Fee structure deactivated.";
            logAdminActivity($pdo, 'Deactivated Fee Structure', 'fee_structures', $id, "");
        } catch (Exception $e) {
            $error = "Failed to deactivate.";
        }
    } elseif ($_POST['action'] === 'activate') {
        $id = (int)$_POST['id'];
        try {
            $pdo->prepare("UPDATE fee_structures SET status = 'active' WHERE id = ?")->execute([$id]);
            $success = "Fee structure activated.";
            logAdminActivity($pdo, 'Activated Fee Structure', 'fee_structures', $id, "");
        } catch (Exception $e) {
            $error = "Failed to activate.";
        }
    }
}

// Filters
$filter_course = isset($_GET['course_id']) ? (int)$_GET['course_id'] : '';
$filter_semester = isset($_GET['semester']) ? (int)$_GET['semester'] : '';
$filter_year = isset($_GET['academic_year']) ? trim($_GET['academic_year']) : '';

$query = "
    SELECT fs.*, c.name as course_name 
    FROM fee_structures fs 
    JOIN courses c ON fs.course_id = c.id 
    WHERE 1=1
";
$params = [];

if ($filter_course) {
    $query .= " AND fs.course_id = ?";
    $params[] = $filter_course;
}
if ($filter_semester) {
    $query .= " AND fs.semester = ?";
    $params[] = $filter_semester;
}
if ($filter_year) {
    $query .= " AND fs.academic_year = ?";
    $params[] = $filter_year;
}

$query .= " ORDER BY fs.academic_year DESC, fs.course_id ASC, fs.semester ASC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$structures = $stmt->fetchAll();

// Fetch Courses for Dropdown
$courses = $pdo->query("SELECT * FROM courses ORDER BY name ASC")->fetchAll();

require_once '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2>Fee Structures</h2>
        <p class="text-muted">Manage institution fee structures and components.</p>
    </div>
    <div class="col-auto">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addStructureModal">
            <i class="bi bi-plus-circle"></i> Add Fee Structure
        </button>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Filter by Course (Branch)</label>
                <select name="course_id" class="form-select">
                    <option value="">All Courses</option>
                    <?php foreach ($courses as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $filter_course == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Filter by Semester (Year)</label>
                <select name="semester" class="form-select">
                    <option value="">All Semesters</option>
                    <?php for($i=1; $i<=8; $i++): ?>
                        <?php 
                            $year_label = "";
                            if($i<=2) $year_label = " (1st Year)";
                            elseif($i<=4) $year_label = " (2nd Year)";
                            elseif($i<=6) $year_label = " (3rd Year)";
                            else $year_label = " (4th Year)";
                        ?>
                        <option value="<?= $i ?>" <?= $filter_semester == $i ? 'selected' : '' ?>>Semester <?= $i ?><?= $year_label ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Academic Year</label>
                <input type="text" name="academic_year" class="form-control" placeholder="e.g., 2026-2027" value="<?= htmlspecialchars($filter_year) ?>">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary me-2"><i class="bi bi-search"></i> Filter</button>
                <a href="fee_structures.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Academic Year</th>
                        <th>Course</th>
                        <th>Semester</th>
                        <th>Component</th>
                        <th>Amount</th>
                        <th>Due Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($structures): ?>
                        <?php foreach ($structures as $s): ?>
                            <tr>
                                <td><?= htmlspecialchars($s['academic_year']) ?></td>
                                <td><?= htmlspecialchars($s['course_name']) ?></td>
                                <td>Sem <?= $s['semester'] ?></td>
                                <td><?= htmlspecialchars($s['fee_component']) ?></td>
                                <td class="fw-bold">₹<?=  number_format($s['amount'], 2) ?></td>
                                <td><?= date('M j, Y', strtotime($s['due_date'])) ?></td>
                                <td>
                                    <?php if ($s['status'] === 'active'): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editStructureModal<?= $s['id'] ?>">Edit</button>
                                    <form method="post" class="d-inline">
                                        <input type="hidden" name="id" value="<?= $s['id'] ?>">
                                        <?php if ($s['status'] === 'active'): ?>
                                            <input type="hidden" name="action" value="deactivate">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Deactivate</button>
                                        <?php else: ?>
                                            <input type="hidden" name="action" value="activate">
                                            <button type="submit" class="btn btn-sm btn-outline-success">Activate</button>
                                        <?php endif; ?>
                                    </form>
                                </td>
                            </tr>
                            
                            <!-- Edit Modal -->
                            <div class="modal fade" id="editStructureModal<?= $s['id'] ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <form method="post" class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Edit Fee Structure</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <input type="hidden" name="action" value="edit">
                                            <input type="hidden" name="id" value="<?= $s['id'] ?>">
                                            
                                            <div class="mb-3">
                                                <label class="form-label">Academic Year</label>
                                                <input type="text" name="academic_year" class="form-control" value="<?= htmlspecialchars($s['academic_year']) ?>" required>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label">Course</label>
                                                <select name="course_id" class="form-select" required>
                                                    <?php foreach ($courses as $c): ?>
                                                        <option value="<?= $c['id'] ?>" <?= $s['course_id'] == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label">Semester</label>
                                                <input type="number" name="semester" class="form-control" min="1" max="8" value="<?= $s['semester'] ?>" required>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label">Fee Component</label>
                                                <select name="fee_component" class="form-select" required>
                                                    <option value="Tuition Fee" <?= $s['fee_component'] == 'Tuition Fee' ? 'selected' : '' ?>>Tuition Fee</option>
                                                    <option value="Library Fee" <?= $s['fee_component'] == 'Library Fee' ? 'selected' : '' ?>>Library Fee</option>
                                                    <option value="Laboratory Fee" <?= $s['fee_component'] == 'Laboratory Fee' ? 'selected' : '' ?>>Laboratory Fee</option>
                                                    <option value="Examination Fee" <?= $s['fee_component'] == 'Examination Fee' ? 'selected' : '' ?>>Examination Fee</option>
                                                    <option value="Development Fee" <?= $s['fee_component'] == 'Development Fee' ? 'selected' : '' ?>>Development Fee</option>
                                                    <option value="Other Charges" <?= $s['fee_component'] == 'Other Charges' ? 'selected' : '' ?>>Other Charges</option>
                                                </select>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label">Amount (₹)</label>
                                                <input type="number" step="0.01" min="0" name="amount" class="form-control" value="<?= $s['amount'] ?>" required>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label">Due Date</label>
                                                <input type="date" name="due_date" class="form-control" value="<?= $s['due_date'] ?>" required>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-primary">Update</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="8" class="text-center py-4 text-muted">No fee structures defined.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Structure Modal -->
<div class="modal fade" id="addStructureModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">New Fee Structure</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="action" value="add">
                
                <div class="mb-3">
                    <label class="form-label">Academic Year</label>
                    <input type="text" name="academic_year" class="form-control" placeholder="e.g., 2026-2027" required>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Course</label>
                    <select name="course_id" class="form-select" required>
                        <option value="">Select Course...</option>
                        <?php foreach ($courses as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Semester</label>
                    <input type="number" name="semester" class="form-control" min="1" max="8" required>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Fee Component</label>
                    <select name="fee_component" class="form-select" required>
                        <option value="Tuition Fee">Tuition Fee</option>
                        <option value="Library Fee">Library Fee</option>
                        <option value="Laboratory Fee">Laboratory Fee</option>
                        <option value="Examination Fee">Examination Fee</option>
                        <option value="Development Fee">Development Fee</option>
                        <option value="Other Charges">Other Charges</option>
                    </select>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Amount (₹)</label>
                    <input type="number" step="0.01" min="0" name="amount" class="form-control" required>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Due Date</label>
                    <input type="date" name="due_date" class="form-control" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Fee Structure</button>
            </div>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
