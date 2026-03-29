<?php
/**
 * login.php
 * Handles POST from index.php for both Librarian and Student login.
 */
session_start();
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit();
}

$login_type = $_POST['login_type'] ?? '';

/* ── LIBRARIAN LOGIN ── */
if ($login_type === 'librarian') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($username) || empty($password)) {
        header("Location: index.php?error=Please+fill+all+fields");
        exit();
    }

    // Prepared statement: fetch user by username
    $stmt = $conn->prepare("SELECT user_id, username, password, role FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        // Compare plain password (use password_hash/password_verify in production)
        if ($password === $user['password']) {
            $_SESSION['user_id']  = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role']     = 'LIBRARIAN';
            header("Location: librarian_dashboard.php");
            exit();
        }
    }

    $stmt->close();
    header("Location: index.php?error=Invalid+username+or+password");
    exit();
}

/* ── STUDENT LOGIN ── */
if ($login_type === 'student') {
    $student_id = trim($_POST['student_id'] ?? '');

    // Validate: must be exactly 9 digits
    if (!preg_match('/^\d{9}$/', $student_id)) {
        header("Location: index.php?error=Student+ID+must+be+exactly+9+digits&tab=student");
        exit();
    }

    $stmt = $conn->prepare("SELECT student_id, name FROM students WHERE student_id = ?");
    $stmt->bind_param("s", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $student = $result->fetch_assoc();
        $_SESSION['student_id']   = $student['student_id'];
        $_SESSION['student_name'] = $student['name'];
        $_SESSION['role']         = 'STUDENT';
        header("Location: student_dashboard.php");
        exit();
    }

    $stmt->close();
    header("Location: index.php?error=Student+ID+not+found.+Please+contact+the+librarian.&tab=student");
    exit();
}

// Fallback
header("Location: index.php?error=Invalid+login+attempt");
exit();
