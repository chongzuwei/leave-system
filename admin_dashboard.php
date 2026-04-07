<?php
session_start();
require_once 'auth_helper.php';
require_once 'db_connect.php';

// Require Admin role to access this page
requireRole('Admin');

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

// Total users by role
$user_stats_query = "SELECT r.role_name, COUNT(u.user_id) as count 
                     FROM roles r 
                     LEFT JOIN users u ON r.role_id = u.role_id 
                     GROUP BY r.role_id, r.role_name";
$user_stats_result = $conn->query($user_stats_query);
$user_stats = [];
while ($row = $user_stats_result->fetch_assoc()) {
    $user_stats[$row['role_name']] = $row['count'];
}

// Leave application statistics
$leave_stats_query = "SELECT 
                        COUNT(*) as total_applications,
                        SUM(CASE WHEN status_id = 1 THEN 1 ELSE 0 END) as pending,
                        SUM(CASE WHEN status_id = 2 THEN 1 ELSE 0 END) as approved,
                        SUM(CASE WHEN status_id = 3 THEN 1 ELSE 0 END) as rejected
                        FROM leave_applications";
$leave_stats_result = $conn->query($leave_stats_query);
$leave_stats = $leave_stats_result->fetch_assoc();

// Recent applications
$recent_apps_query = "SELECT la.*, u.name as user_name, lt.type_name, s.status_name
                      FROM leave_applications la
                      JOIN users u ON la.user_id = u.user_id
                      JOIN leave_types lt ON la.type_id = lt.type_id
                      JOIN status s ON la.status_id = s.status_id
                      ORDER BY la.submission_date DESC
                      LIMIT 5";
$recent_apps_result = $conn->query($recent_apps_query);

$cookie_name = "Name";
$cookie_value = "Value";

// Setting the cookie
setcookie($cookie_name, $cookie_value, time()+3600);

include('header.php');
include('nav.php');
?>

<div class="container">
    <h2>Welcome, <?php echo htmlspecialchars($user['name']); ?></h2>
    <p class="text-muted">Admin Dashboard - Manage your leave application system</p>

    <!-- Statistics Cards -->
    <div class="stats-grid admin-stats-grid">
        <div class="stat-item">
            <h4><?php echo array_sum($user_stats); ?></h4>
            <p>Total Users</p>
        </div>
        <div class="stat-item">
            <h4><?php echo $leave_stats['total_applications']; ?></h4>
            <p>Total Applications</p>
        </div>
        <div class="stat-item">
            <h4><?php echo $leave_stats['pending']; ?></h4>
            <p>Pending Applications</p>
        </div>
        <div class="stat-item">
            <h4><?php echo $leave_stats['approved']; ?></h4>
            <p>Approved Applications</p>
        </div>
    </div>

    <!-- User Statistics -->
    <div class="card">
        <h3>User Distribution</h3>
        <div class="stats-grid">
            <div class="stat-item">
                <h4><?php echo $user_stats['Admin'] ?? 0; ?></h4>
                <p>Administrators</p>
            </div>
            <div class="stat-item">
                <h4><?php echo $user_stats['Manager'] ?? 0; ?></h4>
                <p>Managers</p>
            </div>
            <div class="stat-item">
                <h4><?php echo $user_stats['Staff'] ?? 0; ?></h4>
                <p>Staff Members</p>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="card">
        <h3>Quick Actions</h3>
        <div class="dashboard-links">
            <a href="manage_users.php" class="btn btn-primary">Manage Users</a>
            <a href="all_applications.php" class="btn btn-info">View All Applications</a>
            <a href="profile.php" class="btn btn-secondary">My Profile</a>
        </div>
    </div>

    <!-- Recent Applications -->
    <div class="card">
        <h3>Recent Leave Applications</h3>
        <?php if ($recent_apps_result->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Type</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Status</th>
                            <th>Submitted</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($app = $recent_apps_result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($app['user_name']); ?></td>
                                <td><?php echo htmlspecialchars($app['type_name']); ?></td>
                                <td><?php echo htmlspecialchars($app['start_date']); ?></td>
                                <td><?php echo htmlspecialchars($app['end_date']); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo strtolower($app['status_name']); ?>">
                                        <?php echo htmlspecialchars($app['status_name']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M j, Y', strtotime($app['submission_date'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <div class="text-center mt-20">
                <a href="all_applications.php" class="btn btn-primary">View All Applications</a>
            </div>
        <?php else: ?>
            <p class="text-center text-muted">No leave applications found.</p>
        <?php endif; ?>
    </div>
</div>

<?php include('footer.html'); ?> 