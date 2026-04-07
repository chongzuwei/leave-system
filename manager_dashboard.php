<?php
session_start();
require_once 'auth_helper.php';
require_once 'db_connect.php';

// Require Manager role to access this page
requireRole('Manager');

$user_id = getCurrentUserId();

// Get current user info
$query = "SELECT u.*, r.role_name 
          FROM users u 
          JOIN roles r ON u.role_id = r.role_id 
          WHERE u.user_id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "s", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

// Get statistics
$stats = [];

// Total applications
$total_apps_query = "SELECT COUNT(*) as total FROM leave_applications";
$total_apps_result = $conn->query($total_apps_query);
$stats['total'] = $total_apps_result->fetch_assoc()['total'];

// Pending applications
$pending_apps_query = "SELECT COUNT(*) as pending FROM leave_applications WHERE status_id = 1";
$pending_apps_result = $conn->query($pending_apps_query);
$stats['pending'] = $pending_apps_result->fetch_assoc()['pending'];

// Approved applications
$approved_apps_query = "SELECT COUNT(*) as approved FROM leave_applications WHERE status_id = 2";
$approved_apps_result = $conn->query($approved_apps_query);
$stats['approved'] = $approved_apps_result->fetch_assoc()['approved'];

// Rejected applications
$rejected_apps_query = "SELECT COUNT(*) as rejected FROM leave_applications WHERE status_id = 3";
$rejected_apps_result = $conn->query($rejected_apps_query);
$stats['rejected'] = $rejected_apps_result->fetch_assoc()['rejected'];

// Recent pending applications
$recent_pending_query = "SELECT la.*, u.name as user_name, lt.type_name
                         FROM leave_applications la
                         JOIN users u ON la.user_id = u.user_id
                         JOIN leave_types lt ON la.type_id = lt.type_id
                         WHERE la.status_id = 1
                         ORDER BY la.submission_date DESC
                         LIMIT 5";
$recent_pending_result = $conn->query($recent_pending_query);

$cookie_name = "Name";
$cookie_value = "Value";

// Setting the cookie
setcookie($cookie_name, $cookie_value, time()+3600);

include('header.php');
include('nav.php');
?>

<div class="container">
    <h2>Welcome, <?php echo htmlspecialchars($user['name']); ?></h2>
    <p class="text-muted">Manager Dashboard - Review and manage leave applications</p>

    <!-- Statistics Cards -->
    <div class="manager-stats-grid">
        <div class="stat-item">
            <h4><?php echo $stats['total']; ?></h4>
            <p>Total Applications</p>
        </div>
        <div class="stat-item">
            <h4><?php echo $stats['pending']; ?></h4>
            <p>Pending Review</p>
        </div>
        <div class="stat-item">
            <h4><?php echo $stats['approved']; ?></h4>
            <p>Approved</p>
        </div>
        <div class="stat-item">
            <h4><?php echo $stats['rejected']; ?></h4>
            <p>Rejected</p>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="card">
        <h3>Quick Actions</h3>
        <div class="dashboard-links">
            <a href="pending_applications.php" class="btn btn-primary">Review Pending</a>
            <a href="all_applications.php" class="btn btn-info">View All Applications</a>
            <a href="profile.php" class="btn btn-secondary">My Profile</a>
        </div>
    </div>

    <!-- Recent Pending Applications -->
    <div class="card">
        <h3>Recent Pending Applications</h3>
        <?php if ($recent_pending_result->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Leave Type</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Submitted</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($app = $recent_pending_result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($app['user_name']); ?></td>
                                <td><?php echo htmlspecialchars($app['type_name']); ?></td>
                                <td><?php echo date('M j, Y', strtotime($app['start_date'])); ?></td>
                                <td><?php echo date('M j, Y', strtotime($app['end_date'])); ?></td>
                                <td><?php echo date('M j, Y', strtotime($app['submission_date'])); ?></td>
                                <td>
                                    <a href="pending_applications.php" class="btn btn-sm btn-primary">Review</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <div class="text-center mt-20">
                <a href="pending_applications.php" class="btn btn-primary">View All Pending</a>
            </div>
        <?php else: ?>
            <p class="text-center text-muted">No pending applications at the moment.</p>
        <?php endif; ?>
    </div>
</div>

<?php include('footer.html'); ?>