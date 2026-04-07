<?php
/**
 * Authentication and Authorization Helper Functions
 */

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Check if user has a specific role
 */
function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

/**
 * Check if user has any of the specified roles
 */
function hasAnyRole($roles) {
    if (!isLoggedIn()) {
        return false;
    }
    
    if (is_array($roles)) {
        return in_array($_SESSION['role'], $roles);
    }
    
    return $_SESSION['role'] === $roles;
}

/**
 * Require user to be logged in, redirect to login if not
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: index.php");
        exit();
    }
}

/**
 * Require user to have a specific role, redirect to dashboard if not
 */
function requireRole($role) {
    requireLogin();
    
    if (!hasRole($role)) {
        $current_role = $_SESSION['role'];
        header("Location: " . strtolower($current_role) . "_dashboard.php?error=unauthorized");
        exit();
    }
}

/**
 * Require user to have any of the specified roles
 */
function requireAnyRole($roles) {
    requireLogin();
    
    if (!hasAnyRole($roles)) {
        $current_role = $_SESSION['role'];
        header("Location: " . strtolower($current_role) . "_dashboard.php?error=unauthorized");
        exit();
    }
}

/**
 * Get current user's role
 */
function getCurrentRole() {
    return $_SESSION['role'] ?? null;
}

/**
 * Get current user's ID
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user's name
 */
function getCurrentUserName() {
    return $_SESSION['name'] ?? null;
}

/**
 * Check if current user can access a specific page
 */
function canAccessPage($page) {
    $role = getCurrentRole();
    
    // Define page access rules
    $pageAccess = [
        'manage_users.php' => ['Admin'],
        'admin_dashboard.php' => ['Admin'],
        'manager_dashboard.php' => ['Manager'],
        'staff_dashboard.php' => ['Staff'],
        'pending_applications.php' => ['Manager', 'Admin'],
        'all_applications.php' => ['Manager', 'Admin'],
        'apply_leave.php' => ['Staff'],
        'my_applications.php' => ['Staff'],
        'profile.php' => ['Admin', 'Manager', 'Staff']
    ];
    
    if (!isset($pageAccess[$page])) {
        return false;
    }
    
    return in_array($role, $pageAccess[$page]);
}

/**
 * Log user activity
 */
function logActivity($action, $details = '') {
    // This could be expanded to log user activities to a database
    error_log("User Activity: " . getCurrentUserId() . " - " . $action . " - " . $details);
}
?> 