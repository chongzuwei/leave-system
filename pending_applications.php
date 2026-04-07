<?php
session_start();
require_once 'auth_helper.php';
require_once 'db_connect.php';

// Require Manager or Admin role to access this page
requireAnyRole(['Manager', 'Admin']);

$user_id = getCurrentUserId();

// Handle approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && isset($_POST['leave_id'])) {
        $leave_id = $_POST['leave_id'];
        $action = $_POST['action'];
        
        if ($action === 'approve') {
            $status_id = 2; // Approved
            $message = "Application approved successfully!";
        } elseif ($action === 'reject') {
            $status_id = 3; // Rejected
            $message = "Application rejected successfully!";
        } else {
            $error = "Invalid action!";
        }
        
        if (isset($status_id)) {
            $sql = "UPDATE leave_applications SET status_id = ? WHERE leave_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ii", $status_id, $leave_id);
            
            if ($stmt->execute()) {
                $success_message = $message;
                logActivity("Updated application status", "Leave ID: " . $leave_id . ", Action: " . $action);
            } else {
                $error = "Error updating application: " . $conn->error;
            }
        }
    }
}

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

// Get pending applications
$pending_query = "SELECT la.*, u.name as user_name, u.email, lt.type_name, s.status_name
                  FROM leave_applications la
                  JOIN users u ON la.user_id = u.user_id
                  JOIN leave_types lt ON la.type_id = lt.type_id
                  JOIN status s ON la.status_id = s.status_id
                  WHERE la.status_id = 1
                  ORDER BY la.submission_date ASC";
$pending_result = $conn->query($pending_query);

include('header.php');
include('nav.php');
?>

<div class="container">
    <h2>Pending Leave Applications</h2>
    
    <?php if (isset($success_message)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if ($pending_result->num_rows > 0): ?>
        <div class="card">
            <h3>Applications Requiring Approval</h3>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Application ID</th>
                            <th>Employee</th>
                            <th>Leave Type</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Reason</th>
                            <th>Submitted</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($app = $pending_result->fetch_assoc()): ?>
                            <tr>
                                <td>#<?php echo $app['leave_id']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($app['user_name']); ?></strong><br>
                                    <small class="text-muted"><?php echo htmlspecialchars($app['email']); ?></small>
                                </td>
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
                                <td><?php echo date('M j, Y', strtotime($app['submission_date'])); ?></td>
                                 <td>
                                    <button class="btn btn-sm btn-info" onclick="viewDetails(<?php echo $app['leave_id']; ?>, '<?php echo htmlspecialchars($app['reason']); ?>')">View Details</button>
                                    <form method="POST" action="pending_applications.php" style="display: inline;" onsubmit="return confirm('Are you sure you want to approve this application?')">
                                        <input type="hidden" name="action" value="approve">
                                        <input type="hidden" name="leave_id" value="<?php echo $app['leave_id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-success">Approve</button>
                                    </form>
                                    <form method="POST" action="pending_applications.php" style="display: inline;" onsubmit="return confirm('Are you sure you want to reject this application?')">
                                        <input type="hidden" name="action" value="reject">
                                        <input type="hidden" name="leave_id" value="<?php echo $app['leave_id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Reject</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php else: ?>
        <div class="card">
            <h3>No Pending Applications</h3>
            <p class="text-center text-muted">There are no leave applications pending approval.</p>
        </div>
    <?php endif; ?>

    <!-- Quick Statistics -->
    <div class="card">
        <h3>Application Overview</h3>
        <?php
        // Get application statistics
        $stats_query = "SELECT 
                        COUNT(*) as total_applications,
                        SUM(CASE WHEN status_id = 1 THEN 1 ELSE 0 END) as pending,
                        SUM(CASE WHEN status_id = 2 THEN 1 ELSE 0 END) as approved,
                        SUM(CASE WHEN status_id = 3 THEN 1 ELSE 0 END) as rejected
                        FROM leave_applications";
        $stats_result = $conn->query($stats_query);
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
    <div class="modal-content modal-wider">
        <span class="close">&times;</span>
        <h3>Application Details</h3>
        <div id="applicationDetails">
            <!-- Details will be loaded here -->
        </div>
    </div>
</div>

<!-- JavaScript functions moved to script.js -->
<script src="script.js"></script>

<?php include('footer.html'); ?>