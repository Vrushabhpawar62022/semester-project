<?php
// admin/scholarships.php
require_once '../includes/auth.php';
require_once '../includes/admin_functions.php';
requireRole('admin');

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $category = trim($_POST['category']);
        $discount_type = $_POST['discount_type'];
        $discount_value = (float)$_POST['discount_value'];
        $max_limit = !empty($_POST['max_limit']) ? (float)$_POST['max_limit'] : null;
        $budget = !empty($_POST['budget']) ? (float)$_POST['budget'] : null;
        $start_date = $_POST['start_date'];
        $end_date = $_POST['end_date'];
        
        if ($discount_value <= 0) {
            $error = "Discount value must be greater than zero.";
        } elseif ($discount_type === 'percent' && $discount_value > 100) {
            $error = "Percentage discount cannot exceed 100%.";
        } elseif (strtotime($end_date) < strtotime($start_date)) {
            $error = "End date cannot be before start date.";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO scholarships (name, description, category, discount_type, discount_value, max_limit, budget, start_date, end_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$name, $description, $category, $discount_type, $discount_value, $max_limit, $budget, $start_date, $end_date]);
                $success = "Scholarship program added successfully.";
                logAdminActivity($pdo, 'Added Scholarship Program', 'scholarships', $pdo->lastInsertId(), "Name: $name");
            } catch (Exception $e) {
                $error = "Failed to add scholarship program.";
            }
        }
    } elseif ($_POST['action'] === 'toggle_status') {
        $id = (int)$_POST['id'];
        $new_status = $_POST['new_status'];
        try {
            $pdo->prepare("UPDATE scholarships SET status = ? WHERE id = ?")->execute([$new_status, $id]);
            $success = "Status updated to " . ucfirst($new_status) . ".";
        } catch (Exception $e) {
            $error = "Failed to update status.";
        }
    }
}

// Fetch all scholarships
$stmt = $pdo->query("SELECT * FROM scholarships ORDER BY created_at DESC");
$scholarships = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2>Scholarships & Concessions</h2>
        <p class="text-muted">Manage financial aid, discounts, and scholarship definitions.</p>
    </div>
    <div class="col-auto">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
            <i class="bi bi-plus-circle"></i> Create Program
        </button>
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
                        <th>Program Name</th>
                        <th>Category</th>
                        <th>Discount</th>
                        <th>Validity</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($scholarships): ?>
                        <?php foreach ($scholarships as $sch): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($sch['name']) ?></strong><br>
                                    <small class="text-muted"><?= htmlspecialchars(substr($sch['description'], 0, 50)) ?>...</small>
                                </td>
                                <td><?= htmlspecialchars($sch['category']) ?></td>
                                <td>
                                    <?php if ($sch['discount_type'] === 'fixed'): ?>
                                        ₹<?=  number_format($sch['discount_value'], 2) ?>
                                    <?php else: ?>
                                        <?= number_format($sch['discount_value'], 2) ?>% 
                                        <?php if ($sch['max_limit']): ?>
                                            <br><small class="text-muted">(Max: ₹<?=  number_format($sch['max_limit'], 2) ?>)</small>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= date('M j, Y', strtotime($sch['start_date'])) ?> to <br>
                                    <?= date('M j, Y', strtotime($sch['end_date'])) ?>
                                </td>
                                <td>
                                    <?php if ($sch['status'] === 'active'): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form method="post" class="d-inline">
                                        <input type="hidden" name="id" value="<?= $sch['id'] ?>">
                                        <input type="hidden" name="action" value="toggle_status">
                                        <?php if ($sch['status'] === 'active'): ?>
                                            <input type="hidden" name="new_status" value="inactive">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Deactivate</button>
                                        <?php else: ?>
                                            <input type="hidden" name="new_status" value="active">
                                            <button type="submit" class="btn btn-sm btn-outline-success">Activate</button>
                                        <?php endif; ?>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="text-center py-4 text-muted">No scholarship programs defined.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Modal -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="post" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">New Scholarship/Concession Program</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="action" value="add">
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Program Name</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Category</label>
                        <select name="category" class="form-select" required>
                            <option value="Merit Scholarship">Merit Scholarship</option>
                            <option value="Need-Based Scholarship">Need-Based Scholarship</option>
                            <option value="Government Scholarship">Government Scholarship</option>
                            <option value="Institutional Scholarship">Institutional Scholarship</option>
                            <option value="Tuition Fee Concession">Tuition Fee Concession</option>
                            <option value="Sibling Discount">Sibling Discount</option>
                            <option value="Special Administrative Concession">Special Administrative Concession</option>
                        </select>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Description & Eligibility Conditions</label>
                    <textarea name="description" class="form-control" rows="3" required></textarea>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Discount Type</label>
                        <select name="discount_type" class="form-select" required>
                            <option value="fixed">Fixed Amount (₹)</option>
                            <option value="percent">Percentage (%)</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Discount Value</label>
                        <input type="number" step="0.01" min="0.01" name="discount_value" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Max Limit (Optional for %)</label>
                        <input type="number" step="0.01" min="0" name="max_limit" class="form-control">
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Start Date</label>
                        <input type="date" name="start_date" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">End Date</label>
                        <input type="date" name="end_date" class="form-control" required>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Total Program Budget (₹) (Optional)</label>
                    <input type="number" step="0.01" min="0" name="budget" class="form-control">
                    <small class="text-muted">Leave empty for unlimited budget.</small>
                </div>
                
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Program</button>
            </div>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
