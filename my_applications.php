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

// Get user's leave applications
$applications_query = "SELECT la.*, lt.type_name, s.status_name
                       FROM leave_applications la
                       JOIN leave_types lt ON la.type_id = lt.type_id
                       JOIN status s ON la.status_id = s.status_id
                       WHERE la.user_id = ?
                       ORDER BY la.submission_date DESC";
$applications_stmt = $conn->prepare($applications_query);
$applications_stmt->bind_param("s", $user_id);
$applications_stmt->execute();
$applications_result = $applications_stmt->get_result();

include('header.php');
include('nav.php');
?>

<div class="container">
    <h2>My Leave Applications</h2>
    
    <?php if ($applications_result->num_rows > 0): ?>
        <div class="card">
            <h3>Application History</h3>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Application ID</th>
                            <th>Leave Type</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Reason</th>
                            <th>Status</th>
                            <th>Submitted</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($app = $applications_result->fetch_assoc()): ?>
                            <tr>
                                <td>#<?php echo $app['leave_id']; ?></td>
                                <td><?php echo htmlspecialchars($app['type_name']); ?></td>
                                <td><?php echo date('M j, Y', strtotime($app['start_date'])); ?></td>
                                <td><?php echo date('M j, Y', strtotime($app['end_date'])); ?></td>
                                <td>
                                    <div class="reason-text">
                                        <?php echo htmlspecialchars(substr($app['reason'], 0, 50)); ?>
                                        <?php if (strlen($app['reason']) > 50): ?>
                                            <span class="text-muted">...</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo strtolower($app['status_name']); ?>">
                                        <?php echo htmlspecialchars($app['status_name']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M j, Y', strtotime($app['submission_date'])); ?></td>
                                <td>
                                    <button class="btn btn-sm btn-info" onclick="viewDetails(<?php echo $app['leave_id']; ?>)">View Details</button>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php else: ?>
        <div class="card">
            <h3>No Applications Found</h3>
            <p class="text-center text-muted">You haven't submitted any leave applications yet.</p>
            <div class="text-center">
                <a href="apply_leave.php" class="btn btn-primary">Apply for Leave</a>
            </div>
        </div>
    <?php endif; ?>

    <!-- Application Statistics -->
    <div class="card">
        <h3>My Application Statistics</h3>
        <?php
        // Get application statistics for this user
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
        ?>
        
        <div class="stats-grid">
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
    </div>
</div>

<!-- Application Details Modal -->
<div id="detailsModal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <h3>Application Details</h3>
        <div id="applicationDetails">
            <!-- Details will be loaded here -->
        </div>
    </div>
</div>

<script src="script.js"></script>

<?php include('footer.html'); ?>