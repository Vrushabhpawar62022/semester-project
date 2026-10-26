<?php
// includes/auth.php
require_once 'db.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getLoggedUserRole() {
    return isset($_SESSION['user_role']) ? $_SESSION['user_role'] : null;
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: /login.php");
        exit;
    }
}

function requireRole($role) {
    requireLogin();
    $currentRole = getLoggedUserRole();
    if (is_array($role)) {
        if (!in_array($currentRole, $role)) {
            die("Access Denied: You do not have permission to view this page.");
        }
    } else {
        if ($currentRole !== $role) {
            die("Access Denied: You do not have permission to view this page.");
        }
    }
}

function getTeacherId($userId, $pdo) {
    $stmt = $pdo->prepare("SELECT id FROM teachers WHERE user_id = ?");
    $stmt->execute([$userId]);
    $t = $stmt->fetch();
    return $t ? (int)$t['id'] : null;
}

function loginUser($username, $password, $pdo, $selectedRole = null) {
    global $loginErrorMessage;
    $stmt = $pdo->prepare("
        SELECT u.* 
        FROM users u 
        LEFT JOIN students s ON s.user_id = u.id 
        LEFT JOIN teachers t ON t.user_id = u.id 
        WHERE u.username = :login 
           OR u.email = :login 
           OR s.enrollment_no = :login 
           OR t.employee_code = :login
        LIMIT 1
    ");
    $stmt->execute(['login' => $username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        if (!empty($selectedRole)) {
            $userRole = $user['role'];
            if ($selectedRole === 'teacher' && !in_array($userRole, ['teacher', 'faculty'])) {
                $loginErrorMessage = "Role Mismatch: This account is registered as a " . ucfirst($userRole) . ". Please select the '" . ucfirst($userRole) . "' portal above to log in.";
                return false;
            }
            if ($selectedRole === 'student' && $userRole !== 'student') {
                $loginErrorMessage = "Role Mismatch: This account is registered as a " . ucfirst($userRole) . ". Please select the '" . ucfirst($userRole) . "' portal above to log in.";
                return false;
            }
            if ($selectedRole === 'admin' && $userRole !== 'admin') {
                $loginErrorMessage = "Role Mismatch: This account is registered as an " . ucfirst($userRole) . ". Please select the '" . ucfirst($userRole) . "' portal above to log in.";
                return false;
            }
        }

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['username'] = $user['username'];
        return true;
    }
    $loginErrorMessage = 'Invalid username or password.';
    return false;
}

function logoutUser() {
    session_destroy();
    header("Location: /login.php");
    exit;
}
?>
