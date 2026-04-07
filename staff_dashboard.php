<?php
session_start();
require_once 'auth_helper.php';
require_once 'db_connect.php';

// Require Staff role to access this page
requireRole('Staff');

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

// Get user's application statistics
$stats_query = "SELECT 
                COUNT(*) as total_applications,
                SUM(CASE WHEN status_id = 1 THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status_id = 2 THEN 1 ELSE 0 END) as approved,
                SUM(CASE WHEN status_id = 3 THEN 1 ELSE 0 END) as rejected
                FROM leave_applications 
                WHERE user_id = ?";
$stats_stmt = $conn->prepare($stats_query);
$stats_stmt->bind_param("s", $user_id);
$stats_stmt->execute();
$stats_result = $stats_stmt->get_result();
$stats = $stats_result->fetch_assoc();

// Get recent applications
$recent_apps_query = "SELECT la.*, lt.type_name, s.status_name
                      FROM leave_applications la
                      JOIN leave_types lt ON la.type_id = lt.type_id
                      JOIN status s ON la.status_id = s.status_id
                      WHERE la.user_id = ?
                      ORDER BY la.submission_date DESC
                      LIMIT 5";
$recent_apps_stmt = $conn->prepare($recent_apps_query);
$recent_apps_stmt->bind_param("s", $user_id);
$recent_apps_stmt->execute();
$recent_apps_result = $recent_apps_stmt->get_result();

$cookie_name = "Name";
$cookie_value = "Value";

// Setting the cookie
setcookie($cookie_name, $cookie_value, time()+3600);

include('header.php');
include('nav.php');
?>

<div class="container">
    <h2>Welcome, <?php echo htmlspecialchars($user['name']); ?></h2>
    <p class="text-muted">Staff Dashboard - Manage your leave applications</p>

    <!-- Statistics Cards -->
    <div class="staff-stats-grid">
        <div class="stat-item">
            <h4><?php echo $stats['total_applications']; ?></h4>
            <p>Total Applications</p>
        </div>
        <div class="stat-item">
            <h4><?php echo $stats['pending']; ?></h4>
            <p>Pending</p>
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
            <a href="apply_leave.php" class="btn btn-primary">Apply for Leave</a>
            <a href="my_applications.php" class="btn btn-info">My Applications</a>
            <a href="profile.php" class="btn btn-secondary">My Profile</a>
        </div>
    </div>

    <!-- Recent Applications -->
    <div class="card">
        <h3>My Recent Applications</h3>
        <?php if ($recent_apps_result->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th style="min-width: 130px;">Type</th>
                            <th style="min-width: 120px;">Start Date</th>
                            <th style="min-width: 120px;">End Date</th>
                            <th style="min-width: 100px;">Status</th>
                            <th style="min-width: 120px;">Submitted</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($app = $recent_apps_result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($app['type_name']); ?></td>
                                <td><?php echo date('M j, Y', strtotime($app['start_date'])); ?></td>
                                <td><?php echo date('M j, Y', strtotime($app['end_date'])); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo strtolower($app['status_name']); ?>">
                                        <?php echo htmlspecialchars($app['status_name']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M j, Y', strtotime($app['submission_date'])); ?></td>
                                <td>
                                    <a href="my_applications.php" class="btn btn-sm btn-info">View Details</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <div class="text-center mt-20">
                <a href="my_applications.php" class="btn btn-primary">View All Applications</a>
            </div>
        <?php else: ?>
            <p class="text-center text-muted">You haven't submitted any leave applications yet.</p>
            <div class="text-center">
                <a href="apply_leave.php" class="btn btn-primary">Apply for Leave</a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Application Guidelines -->
    <div class="card">
        <h3>Application Guidelines</h3>
        <ul>
            <li>Submit applications at least 3 days in advance when possible</li>
            <li>Provide detailed reasons for your leave request</li>
            <li>Ensure all dates are correct before submission</li>
            <li>Check your application status regularly</li>
            <li>Contact your manager for urgent leave requests</li>
        </ul>
    </div>
</div>

<?php include('footer.html'); ?>