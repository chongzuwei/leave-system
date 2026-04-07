<?php
session_start();
require_once 'auth_helper.php';
require_once 'db_connect.php';

// Require Manager or Admin role to access this page
requireAnyRole(['Manager', 'Admin']);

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

// Handle sorting and filtering
$sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'submission_date';
$sort_order = isset($_GET['order']) ? $_GET['order'] : 'DESC';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$type_filter = isset($_GET['type']) ? $_GET['type'] : '';

// Validate sort parameters
$allowed_sort_fields = ['submission_date', 'user_name', 'type_name', 'start_date', 'status_name'];
if (!in_array($sort_by, $allowed_sort_fields)) {
    $sort_by = 'submission_date';
}

$sort_order = strtoupper($sort_order) === 'ASC' ? 'ASC' : 'DESC';

// Build the query with filters
$where_conditions = [];
$params = [];
$param_types = '';

if (!empty($search)) {
    $where_conditions[] = "(u.name LIKE ? OR u.email LIKE ? OR la.reason LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $param_types .= 'sss';
}

if (!empty($status_filter)) {
    $where_conditions[] = "la.status_id = ?";
    $params[] = $status_filter;
    $param_types .= 'i';
}

if (!empty($type_filter)) {
    $where_conditions[] = "la.type_id = ?";
    $params[] = $type_filter;
    $param_types .= 'i';
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get applications with filters
$applications_query = "SELECT la.*, u.name as user_name, u.email, lt.type_name, s.status_name
                       FROM leave_applications la
                       JOIN users u ON la.user_id = u.user_id
                       JOIN leave_types lt ON la.type_id = lt.type_id
                       JOIN status s ON la.status_id = s.status_id
                       $where_clause
                       ORDER BY $sort_by $sort_order";

$applications_stmt = $conn->prepare($applications_query);
if (!empty($params)) {
    $applications_stmt->bind_param($param_types, ...$params);
}
$applications_stmt->execute();
$applications_result = $applications_stmt->get_result();

// Get filter options
$status_options_query = "SELECT * FROM status ORDER BY status_id";
$status_options_result = $conn->query($status_options_query);

$type_options_query = "SELECT * FROM leave_types ORDER BY type_name";
$type_options_result = $conn->query($type_options_query);

include('header.php');
include('nav.php');
?>

<div class="container">
    <h2>All Leave Applications</h2>

    <!-- Search and Filter Form -->
    <div class="card">
        <h3>Search and Filter</h3>
        <form method="GET" class="form">
            <div class="filter-grid">
                <div class="form-group">
                    <label for="search">Search:</label>
                    <input type="text" id="search" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by name, email, or reason">
                </div>
                <div class="form-group">
                    <label for="status">Status:</label>
                    <select id="status" name="status">
                        <option value="">All Statuses</option>
                        <?php while ($status = $status_options_result->fetch_assoc()): ?>
                            <option value="<?php echo $status['status_id']; ?>" <?php echo $status_filter == $status['status_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($status['status_name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="type">Leave Type:</label>
                    <select id="type" name="type">
                        <option value="">All Types</option>
                        <?php while ($type = $type_options_result->fetch_assoc()): ?>
                            <option value="<?php echo $type['type_id']; ?>" <?php echo $type_filter == $type['type_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($type['type_name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>&nbsp;</label>
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="all_applications.php" class="btn btn-secondary">Clear</a>
                </div>
            </div>
        </form>
    </div>

    <!-- Applications Table -->
    <div class="card">
        <h3>Applications (<?php echo $applications_result->num_rows; ?> found)</h3>
        <?php if ($applications_result->num_rows > 0): ?>
            <div class="table-responsive" id="applications-table">
                <table class="table">
                    <thead>
                        <tr>
                            <th>
                                <a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'submission_date', 'order' => $sort_by === 'submission_date' && $sort_order === 'ASC' ? 'DESC' : 'ASC'])); ?>#applications-table">
                                    ID
                                    <?php if ($sort_by === 'submission_date'): ?>
                                        <span class="sort-arrow"><?php echo $sort_order === 'ASC' ? '↑' : '↓'; ?></span>
                                    <?php endif; ?>
                                </a>
                            </th>
                            <th>
                                <a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'user_name', 'order' => $sort_by === 'user_name' && $sort_order === 'ASC' ? 'DESC' : 'ASC'])); ?>#applications-table">
                                    Employee
                                    <?php if ($sort_by === 'user_name'): ?>
                                        <span class="sort-arrow"><?php echo $sort_order === 'ASC' ? '↑' : '↓'; ?></span>
                                    <?php endif; ?>
                                </a>
                            </th>
                            <th>
                                <a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'type_name', 'order' => $sort_by === 'type_name' && $sort_order === 'ASC' ? 'DESC' : 'ASC'])); ?>#applications-table">
                                    Leave Type
                                    <?php if ($sort_by === 'type_name'): ?>
                                        <span class="sort-arrow"><?php echo $sort_order === 'ASC' ? '↑' : '↓'; ?></span>
                                    <?php endif; ?>
                                </a>
                            </th>
                            <th>
                                <a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'start_date', 'order' => $sort_by === 'start_date' && $sort_order === 'ASC' ? 'DESC' : 'ASC'])); ?>#applications-table">
                                    Start Date
                                    <?php if ($sort_by === 'start_date'): ?>
                                        <span class="sort-arrow"><?php echo $sort_order === 'ASC' ? '↑' : '↓'; ?></span>
                                    <?php endif; ?>
                                </a>
                            </th>
                            <th>End Date</th>
                            <th>Reason</th>
                            <th>
                                <a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'status_name', 'order' => $sort_by === 'status_name' && $sort_order === 'ASC' ? 'DESC' : 'ASC'])); ?>#applications-table">
                                    Status
                                    <?php if ($sort_by === 'status_name'): ?>
                                        <span class="sort-arrow"><?php echo $sort_order === 'ASC' ? '↑' : '↓'; ?></span>
                                    <?php endif; ?>
                                </a>
                            </th>
                            <th>Submitted</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($app = $applications_result->fetch_assoc()): ?>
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
                                <td>
                                    <span class="status-badge status-<?php echo strtolower($app['status_name']); ?>">
                                        <?php echo htmlspecialchars($app['status_name']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M j, Y', strtotime($app['submission_date'])); ?></td>
                                <td>
                                    <button class="btn btn-sm btn-info" onclick="viewDetails(<?php echo $app['leave_id']; ?>, '<?php echo htmlspecialchars($app['reason']); ?>', '<?php echo htmlspecialchars($app['user_name']); ?>')">View</button>
                                    <?php if ($app['status_id'] == 1): // Only show approve/reject for pending applications ?>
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
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="text-center text-muted">No applications found matching your criteria.</p>
        <?php endif; ?>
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

<script>
function viewDetails(leaveId, reason, userName) {
    // Show loading indicator
    document.getElementById('applicationDetails').innerHTML = '<p class="text-center">Loading...</p>';
    document.getElementById('detailsModal').style.display = 'block';
    
    // Fetch application details via AJAX
    fetch('get_leave_details.php?leave_id=' + leaveId)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                document.getElementById('applicationDetails').innerHTML = 
                    '<p class="text-center text-danger">Error: ' + data.error + '</p>';
                return;
            }
            
            // Format the details in HTML
            let statusClass = 'status-' + data.status_name.toLowerCase();
            let html = `
                <div class="application-detail">
                    <div class="detail-header">
                        <h4>Application #${data.leave_id}</h4>
                        <span class="status-badge ${statusClass}">${data.status_name}</span>
                    </div>
                    
                    <div class="detail-section">
                        <h5>Employee Information</h5>
                        <div class="detail-grid">
                            <div class="detail-item">
                                <label>Name:</label>
                                <span>${data.user_name}</span>
                            </div>
                            <div class="detail-item">
                                <label>Email:</label>
                                <span>${data.email}</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="detail-section">
                        <h5>Leave Information</h5>
                        <div class="detail-grid">
                            <div class="detail-item">
                                <label>Type:</label>
                                <span>${data.type_name}</span>
                            </div>
                            <div class="detail-item">
                                <label>Duration:</label>
                                <span>${data.duration_days} day(s)</span>
                            </div>
                            <div class="detail-item">
                                <label>Start Date:</label>
                                <span>${data.formatted_start_date}</span>
                            </div>
                            <div class="detail-item">
                                <label>End Date:</label>
                                <span>${data.formatted_end_date}</span>
                            </div>
                            <div class="detail-item">
                                <label>Submitted:</label>
                                <span>${data.formatted_submission_date}</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="detail-section">
                        <h5>Reason</h5>
                        <div class="reason-box">
                            ${data.reason}
                        </div>
                    </div>
                </div>
            `;
            
            document.getElementById('applicationDetails').innerHTML = html;
        })
        .catch(error => {
            document.getElementById('applicationDetails').innerHTML = 
                '<p class="text-center text-danger">Error loading details. Please try again.</p>';
            console.error('Error:', error);
        });
}

// Close modal when clicking on X or outside the modal
document.querySelector('.close').onclick = function() {
    document.getElementById('detailsModal').style.display = 'none';
}

window.onclick = function(event) {
    var modal = document.getElementById('detailsModal');
    if (event.target == modal) {
        modal.style.display = 'none';
    }
}
</script>

<style>
/* Modal styling */
.modal {
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    overflow: auto;
    background-color: rgba(0,0,0,0.4);
}

.modal-content {
    position: relative;
    background-color: #fff;
    margin: 5% auto;
    padding: 20px;
    border: 1px solid #888;
    border-radius: 5px;
    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
    max-height: 80vh;
    overflow-y: auto;
    width: 80%;
    max-width: 900px;
}

.close {
    position: absolute;
    right: 15px;
    top: 10px;
    color: #aaa;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
}

.close:hover,
.close:focus {
    color: #000;
    text-decoration: none;
}

.detail-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
    padding-bottom: 10px;
    border-bottom: 1px solid #eee;
}

.detail-section {
    margin-bottom: 20px;
}

.detail-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 10px;
}

.detail-item {
    margin-bottom: 10px;
}

.detail-item label {
    display: block;
    font-weight: bold;
    color: #666;
    font-size: 0.9em;
    margin-bottom: 3px;
}

.reason-box {
    background-color: #f9f9f9;
    border: 1px solid #eee;
    border-radius: 4px;
    padding: 15px;
    white-space: pre-wrap;
    max-height: 150px;
    overflow-y: auto;
    margin-bottom: 15px;
    line-height: 1.5;
    word-break: break-word;
}

.detail-actions {
    margin-top: 20px;
    padding-top: 15px;
    border-top: 1px solid #eee;
    text-align: right;
}

.detail-actions button {
    margin-left: 10px;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .modal-content {
        width: 95%;
        margin: 2% auto;
        max-height: 90vh;
        padding: 15px;
    }
    
    .detail-grid {
        grid-template-columns: 1fr;
    }
    
    .application-detail {
        max-height: none;
        overflow-y: visible;
    }
    
    .reason-box {
        max-height: 120px;
    }
    
    .detail-actions {
        display: flex;
        flex-direction: column;
        align-items: stretch;
    }
    
    .detail-actions form {
        margin-bottom: 10px;
    }
    
    .detail-actions button {
        width: 100%;
        margin-left: 0;
    }
}
</style>

<?php include('footer.html'); ?>