<?php
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$role = $_SESSION['role'];
?>

<nav class="navbar">
    <div class="nav-home">
        <a href="<?php echo strtolower($role) . '_dashboard.php'; ?>">Leave Application Management System</a>
        <div class="menu">
            <span></span>
            <span></span>
            <span></span>
        </div>
    </div>
    
    <div class="nav-links">
        <?php if ($role === 'Admin'): ?>
            <a href="admin_dashboard.php">Dashboard</a>
            <a href="manage_users.php">Manage Users</a>
            <a href="all_applications.php">All Applications</a>
        <?php elseif ($role === 'Manager'): ?>
            <a href="manager_dashboard.php">Dashboard</a>
            <a href="pending_applications.php">Pending Applications</a>
            <a href="all_applications.php">All Applications</a>
        <?php else: ?>
            <a href="staff_dashboard.php">Dashboard</a>
            <a href="apply_leave.php">Apply for Leave</a>
            <a href="my_applications.php">My Applications</a>
        <?php endif; ?>
        
        <div class="nav-right">
            <a href="profile.php">Profile</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>
</nav>
