<?php
// login.php
require_once 'includes/auth.php';

$error = '';
$selectedRole = $_POST['selected_role'] ?? $_GET['role'] ?? 'student';
if (!in_array($selectedRole, ['student', 'teacher', 'admin'])) {
    $selectedRole = 'student';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $selectedRole = trim($_POST['selected_role'] ?? 'student');

    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        if (loginUser($username, $password, $pdo, $selectedRole)) {
            if ($_SESSION['user_role'] === 'admin') {
                header("Location: /admin/index.php");
            } elseif ($_SESSION['user_role'] === 'teacher' || $_SESSION['user_role'] === 'faculty') {
                header("Location: /teacher/index.php");
            } else {
                header("Location: /student/index.php");
            }
            exit;
        } else {
            $error = $loginErrorMessage ?? 'Invalid username or password.';
        }
    }
}

require_once 'includes/header.php';
?>

<div class="row justify-content-center mt-3 mb-5 align-items-center" style="min-height: 75vh;">
    <div class="col-lg-6 col-md-8 col-sm-11">
        <div class="modern-card p-4 p-md-5 shadow-lg border border-secondary border-opacity-25 rounded-4">
            
            <!-- Step 1: Role Selection Heading -->
            <div class="text-center mb-4">
                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-3 py-1 rounded-pill small fw-semibold text-uppercase tracking-wider">
                    <i class="bi bi-shield-lock me-1"></i>Secure Campus Portal
                </span>
                <h3 class="fw-bold mt-2 text-white">Sign In to Your Account</h3>
                <p class="text-muted small mb-0">Please select whether you are a <strong>Student</strong>, <strong>Teacher</strong>, or <strong>Admin</strong></p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show modern-card border-danger d-flex align-items-center gap-2 mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill fs-5 text-danger flex-shrink-0"></i>
                    <div><?= htmlspecialchars($error) ?></div>
                    <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <form method="post" action="login.php" id="loginForm">
                
                <!-- 3 Role Selector Cards -->
                <div class="mb-4">
                    <label class="form-label text-muted small fw-bold text-uppercase d-block mb-2">
                        <i class="bi bi-person-badge me-1 text-primary"></i>1. Select Your Role:
                    </label>
                    <div class="row g-2">
                        <!-- Student Option -->
                        <div class="col-4">
                            <label class="role-card text-center p-3 rounded-3 d-flex flex-column align-items-center justify-content-center cursor-pointer transition w-100 <?= $selectedRole === 'student' ? 'active-student' : '' ?>" id="role-card-student" onclick="selectRole('student')">
                                <input type="radio" name="selected_role" value="student" class="d-none" id="role_student" <?= $selectedRole === 'student' ? 'checked' : '' ?>>
                                <div class="icon-circle mb-2 bg-primary bg-opacity-15 text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                                    <i class="bi bi-mortarboard-fill fs-5"></i>
                                </div>
                                <span class="fw-bold text-white small d-block">Student</span>
                                <span class="role-desc text-muted" style="font-size: 0.72rem;">विद्यार्थी</span>
                            </label>
                        </div>

                        <!-- Teacher Option -->
                        <div class="col-4">
                            <label class="role-card text-center p-3 rounded-3 d-flex flex-column align-items-center justify-content-center cursor-pointer transition w-100 <?= $selectedRole === 'teacher' ? 'active-teacher' : '' ?>" id="role-card-teacher" onclick="selectRole('teacher')">
                                <input type="radio" name="selected_role" value="teacher" class="d-none" id="role_teacher" <?= $selectedRole === 'teacher' ? 'checked' : '' ?>>
                                <div class="icon-circle mb-2 bg-success bg-opacity-15 text-success rounded-circle d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                                    <i class="bi bi-person-workspace fs-5"></i>
                                </div>
                                <span class="fw-bold text-white small d-block">Teacher</span>
                                <span class="role-desc text-muted" style="font-size: 0.72rem;">शिक्षक</span>
                            </label>
                        </div>

                        <!-- Admin Option -->
                        <div class="col-4">
                            <label class="role-card text-center p-3 rounded-3 d-flex flex-column align-items-center justify-content-center cursor-pointer transition w-100 <?= $selectedRole === 'admin' ? 'active-admin' : '' ?>" id="role-card-admin" onclick="selectRole('admin')">
                                <input type="radio" name="selected_role" value="admin" class="d-none" id="role_admin" <?= $selectedRole === 'admin' ? 'checked' : '' ?>>
                                <div class="icon-circle mb-2 bg-warning bg-opacity-15 text-warning rounded-circle d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                                    <i class="bi bi-shield-lock-fill fs-5"></i>
                                </div>
                                <span class="fw-bold text-white small d-block">Admin</span>
                                <span class="role-desc text-muted" style="font-size: 0.72rem;">प्रशासक</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Step 2: Selected Portal Indicator Banner -->
                <div class="portal-indicator p-3 rounded-3 mb-3 d-flex align-items-center justify-content-between" id="portalBanner">
                    <div class="d-flex align-items-center gap-2">
                        <i id="portalIcon" class="bi bi-mortarboard-fill fs-5 text-primary"></i>
                        <div>
                            <span class="small text-muted d-block" style="font-size: 0.75rem;">Logging into:</span>
                            <strong class="text-white small" id="portalTitle">Student Portal</strong>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-light py-1 px-2 text-nowrap rounded-pill small" id="btnAutofill" onclick="autofillCredentials()" style="font-size: 0.75rem;">
                        <i class="bi bi-magic me-1"></i>Fill Test Login
                    </button>
                </div>

                <!-- Username Input -->
                <div class="mb-3">
                    <label for="username" class="form-label fw-bold text-light" id="usernameLabel">Username or Enrollment Number</label>
                    <div class="input-group">
                        <span class="input-group-text bg-dark border-secondary text-muted" id="userIconSpan">
                            <i class="bi bi-person"></i>
                        </span>
                        <input type="text" class="form-control bg-dark border-secondary text-white py-2" id="username" name="username" placeholder="e.g. student" required autofocus>
                    </div>
                </div>

                <!-- Password Input -->
                <div class="mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label for="password" class="form-label fw-bold text-light mb-0">Password</label>
                        <a href="javascript:void(0)" onclick="togglePasswordVisibility()" class="text-decoration-none small text-muted">
                            <i class="bi bi-eye" id="togglePassIcon"></i> Show
                        </a>
                    </div>
                    <div class="input-group">
                        <span class="input-group-text bg-dark border-secondary text-muted">
                            <i class="bi bi-key"></i>
                        </span>
                        <input type="password" class="form-control bg-dark border-secondary text-white py-2" id="password" name="password" placeholder="Enter your password" required>
                    </div>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="btn w-100 py-2 fw-semibold rounded-pill shadow-sm transition" id="loginSubmitBtn">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Sign In as <span id="submitRoleText">Student</span>
                </button>
            </form>

            <!-- Quick Credentials Help Drawer -->
            <div class="mt-4 pt-3 border-top border-secondary border-opacity-25">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="small text-muted"><i class="bi bi-info-circle me-1"></i>Default Test Logins:</span>
                    <div class="d-flex gap-2">
                        <span class="badge bg-dark border border-primary border-opacity-50 text-primary cursor-pointer" onclick="selectRole('student'); autofillCredentials();">
                            🎓 student
                        </span>
                        <span class="badge bg-dark border border-success border-opacity-50 text-success cursor-pointer" onclick="selectRole('teacher'); autofillCredentials();">
                            👨‍🏫 teacher
                        </span>
                        <span class="badge bg-dark border border-warning border-opacity-50 text-warning cursor-pointer" onclick="selectRole('admin'); autofillCredentials();">
                            🛡️ admin
                        </span>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<style>
.cursor-pointer { cursor: pointer; }
.transition { transition: all 0.25s ease-in-out; }

.role-card {
    background: rgba(255, 255, 255, 0.03);
    border: 2px solid rgba(255, 255, 255, 0.1);
}
.role-card:hover {
    background: rgba(255, 255, 255, 0.08);
    border-color: rgba(255, 255, 255, 0.25);
    transform: translateY(-2px);
}

/* Active Student State */
.role-card.active-student {
    border-color: #0d6efd !important;
    background: rgba(13, 110, 253, 0.12) !important;
    box-shadow: 0 0 16px rgba(13, 110, 253, 0.3);
}

/* Active Teacher State */
.role-card.active-teacher {
    border-color: #198754 !important;
    background: rgba(25, 135, 84, 0.12) !important;
    box-shadow: 0 0 16px rgba(25, 135, 84, 0.3);
}

/* Active Admin State */
.role-card.active-admin {
    border-color: #ffc107 !important;
    background: rgba(255, 193, 7, 0.12) !important;
    box-shadow: 0 0 16px rgba(255, 193, 7, 0.3);
}
</style>

<script>
const roleConfig = {
    student: {
        title: "Student Portal (विद्यार्थी लॉगिन)",
        icon: "bi-mortarboard-fill",
        iconClass: "text-primary",
        bannerBg: "rgba(13, 110, 253, 0.1)",
        bannerBorder: "rgba(13, 110, 253, 0.3)",
        userLabel: "Student Username or Enrollment No",
        userPlaceholder: "e.g. student or ENR-2024-001",
        btnClass: "btn-primary",
        submitText: "Student",
        defaultUser: "student",
        defaultPass: "student123"
    },
    teacher: {
        title: "Teacher & Faculty Portal (शिक्षक लॉगिन)",
        icon: "bi-person-workspace",
        iconClass: "text-success",
        bannerBg: "rgba(25, 135, 84, 0.1)",
        bannerBorder: "rgba(25, 135, 84, 0.3)",
        userLabel: "Teacher Username or Employee Code",
        userPlaceholder: "e.g. teacher or EMP-CS01",
        btnClass: "btn-success",
        submitText: "Teacher",
        defaultUser: "teacher",
        defaultPass: "teacher123"
    },
    admin: {
        title: "Campus Administration Portal (प्रशासक लॉगिन)",
        icon: "bi-shield-lock-fill",
        iconClass: "text-warning",
        bannerBg: "rgba(255, 193, 7, 0.1)",
        bannerBorder: "rgba(255, 193, 7, 0.3)",
        userLabel: "Administrator Username",
        userPlaceholder: "e.g. admin",
        btnClass: "btn-warning text-dark",
        submitText: "Administrator",
        defaultUser: "admin",
        defaultPass: "admin123"
    }
};

let currentRole = "<?= $selectedRole ?>";

function selectRole(role) {
    currentRole = role;
    
    // Update Radio
    const radio = document.getElementById("role_" + role);
    if (radio) radio.checked = true;

    // Remove active styles from all cards
    document.querySelectorAll(".role-card").forEach(c => {
        c.classList.remove("active-student", "active-teacher", "active-admin");
    });

    // Add active style to selected card
    const activeCard = document.getElementById("role-card-" + role);
    if (activeCard) {
        activeCard.classList.add("active-" + role);
    }

    // Update banner & inputs
    const cfg = roleConfig[role];
    if (cfg) {
        document.getElementById("portalTitle").textContent = cfg.title;
        const pIcon = document.getElementById("portalIcon");
        pIcon.className = "bi " + cfg.icon + " fs-5 " + cfg.iconClass;

        const banner = document.getElementById("portalBanner");
        banner.style.background = cfg.bannerBg;
        banner.style.border = "1px solid " + cfg.bannerBorder;

        document.getElementById("usernameLabel").textContent = cfg.userLabel;
        document.getElementById("username").placeholder = cfg.userPlaceholder;
        document.getElementById("submitRoleText").textContent = cfg.submitText;

        const submitBtn = document.getElementById("loginSubmitBtn");
        submitBtn.className = "btn w-100 py-2 fw-semibold rounded-pill shadow-sm transition " + cfg.btnClass;
    }
}

function autofillCredentials() {
    const cfg = roleConfig[currentRole];
    if (cfg) {
        const uInput = document.getElementById("username");
        const pInput = document.getElementById("password");
        uInput.value = cfg.defaultUser;
        pInput.value = cfg.defaultPass;
        uInput.focus();
    }
}

function togglePasswordVisibility() {
    const passInput = document.getElementById("password");
    const icon = document.getElementById("togglePassIcon");
    if (passInput.type === "password") {
        passInput.type = "text";
        icon.className = "bi bi-eye-slash";
    } else {
        passInput.type = "password";
        icon.className = "bi bi-eye";
    }
}

// Initialize on page load
document.addEventListener("DOMContentLoaded", function() {
    selectRole(currentRole);
});
</script>

<?php require_once 'includes/footer.php'; ?>
