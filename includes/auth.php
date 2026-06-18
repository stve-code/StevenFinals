<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ── Admin ──────────────────────────────────────────
function isLoggedIn() {
    return isset($_SESSION['admin_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /STEVENFINALS/index.php');
        exit();
    }
}

// ── Faculty ────────────────────────────────────────
function isFacultyLoggedIn() {
    return isset($_SESSION['faculty_id']);
}

function requireFacultyLogin() {
    if (!isFacultyLoggedIn()) {
        header('Location: /STEVENFINALS/faculty/index.php');
        exit();
    }
}

// ── Student ────────────────────────────────────────
function isStudentLoggedIn() {
    return isset($_SESSION['student_id']);
}

function requireStudentLogin() {
    if (!isStudentLoggedIn()) {
        header('Location: /STEVENFINALS/student/index.php');
        exit();
    }
}

// ── Logout (all portals) ───────────────────────────
function logout() {
    // Detect who is logging out before clearing session
    $isAdmin   = isset($_SESSION['admin_id']);
    $isFaculty = isset($_SESSION['faculty_id']);
    $isStudent = isset($_SESSION['student_id']);

    $_SESSION = array();

    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }

    session_destroy();

    // Redirect to the correct login page
    if ($isAdmin) {
        header('Location: /STEVENFINALS/faculty/index.php');
    } elseif ($isFaculty) {
        header('Location: /STEVENFINALS/student/index.php');
    } elseif ($isStudent) {
        header('Location: /STEVENFINALS/student/index.php');
    } else {
        header('Location: /STEVENFINALS/index.php');
    }
    exit();
}

// ── Activity Logger ────────────────────────────────
function logActivity($conn, $message) {
    if (isset($_SESSION['admin_id'])) {
        $userId = (int)$_SESSION['admin_id'];
        $role   = 'admin';
    } elseif (isset($_SESSION['faculty_id'])) {
        $userId = (int)$_SESSION['faculty_id'];
        $role   = 'faculty';
    } elseif (isset($_SESSION['student_id'])) {
        $userId = (int)$_SESSION['student_id'];
        $role   = 'student';
    } else {
        return;
    }

    $message = $conn->real_escape_string($message);
    $conn->query("INSERT INTO activity_logs (user_id, role, message, created_at) 
                  VALUES ($userId, '$role', '$message', NOW())");
}
?>