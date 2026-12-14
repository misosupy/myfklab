<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$timeout_duration = 1800;

if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout_duration) {
    session_unset();
    session_destroy();
    header("Location: login.php?timeout=1");
    exit();
}

$_SESSION['last_activity'] = time();

function requireLogin() {
    if (!isset($_SESSION['user_ID']) || !isset($_SESSION['role'])) {
        header("Location: login.php");
        exit();
    }
}

function requireRole($allowed_roles) {
    requireLogin();
    if (!in_array($_SESSION['role'], $allowed_roles, true)) {
        if ($_SESSION['role'] === 'Student') {
            header("Location: student_profile.php");
        } else {
            header("Location: admin_users.php");
        }
        exit();
    }
}
?>