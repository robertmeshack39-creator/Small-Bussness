<?php
// Check if session is already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Function to check if user is admin
function isAdmin() {
    return (isset($_SESSION['user_id']) && isset($_SESSION['role']) && $_SESSION['role'] == 'admin');
}

// Function to check if user is regular user
function isUser() {
    return (isset($_SESSION['user_id']) && isset($_SESSION['role']) && $_SESSION['role'] == 'user');
}

// Function to redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: ../login.php");
        exit;
    }
}

// Function to redirect if not admin
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header("Location: ../user/user_dashboard.php");
        exit;
    }
}

// Function to redirect if not user
function requireUser() {
    requireLogin();
    if (!isUser()) {
        header("Location: ../php/admin_dashboard.php");
        exit;
    }
}

// Get current user info
function getCurrentUser($conn) {
    if (!isLoggedIn()) return null;
    
    $user_id = $_SESSION['user_id'];
    $query = mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id");
    return mysqli_fetch_assoc($query);
}
?>