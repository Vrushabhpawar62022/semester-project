<?php
// index.php
require_once 'includes/config.php';
require_once 'includes/header.php';
?>

<div class="row align-items-center mt-5">
    <div class="col-md-6">
        <h1 class="display-4 fw-bold">CampusAI</h1>
        <p class="lead">Smart College Assistant - Ask Anything About Your College.</p>
        <p>Access your timetable, exam schedules, events, and get instant answers to your questions via our AI Assistant.</p>
        <?php if (!isset($_SESSION['user_id'])): ?>
            <a href="/login.php" class="btn btn-primary btn-lg mt-3">Login to Dashboard</a>
        <?php else: ?>
            <?php if ($_SESSION['user_role'] === 'admin'): ?>
                <a href="/admin/index.php" class="btn btn-primary btn-lg mt-3">Go to Admin Dashboard</a>
            <?php else: ?>
                <a href="/student/index.php" class="btn btn-primary btn-lg mt-3">Go to Student Dashboard</a>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    <div class="col-md-6 text-center">
        <i class="bi bi-robot" style="font-size: 15rem; color: #0d6efd;"></i>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>
