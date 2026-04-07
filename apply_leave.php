<?php
session_start();
require_once 'auth_helper.php';
require_once 'db_connect.php';

// Require Staff role to access this page
requireRole('Staff');

$user_id = getCurrentUserId();

// Get leave types for the dropdown
$types_result = mysqli_query($conn, "SELECT type_id, type_name FROM leave_types");

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type_id = $_POST['type_id'];
    $reason = trim($_POST['reason']);
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];

    // Validate input
    if (empty($type_id) || empty($reason) || empty($start_date) || empty($end_date)) {
        $error = "All fields are required!";
    } elseif (strlen($reason) < 10) {
        $error = "Reason must be at least 10 characters long!";
    } elseif ($start_date > $end_date) {
        $error = "Start date cannot be after end date!";
    } elseif ($start_date < date('Y-m-d')) {
        $error = "Start date cannot be in the past!";
    } else {
        // Insert leave application
        $sql = "INSERT INTO leave_applications (user_id, type_id, reason, start_date, end_date, status_id) 
                VALUES (?, ?, ?, ?, ?, 1)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sisss", $user_id, $type_id, $reason, $start_date, $end_date);

        if ($stmt->execute()) {
            $message = "Leave application submitted successfully!";
            logActivity("Submitted leave application", "Type: $type_id, Dates: $start_date to $end_date");
        } else {
            $error = "Error submitting application: " . $conn->error;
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

include('header.php');
include('nav.php');
?>

<div class="container">
    <h2>Apply for Leave</h2>

    <?php if (isset($message)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="card">
        <h3>Leave Application Form</h3>
        <form method="POST" class="form" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
            <div class="form-group">
                <label for="type_id">Leave Type:</label>
                <select id="type_id" name="type_id" required>
                    <option value="">Select Leave Type</option>
                    <?php if ($types_result): while ($type = mysqli_fetch_assoc($types_result)): ?>
                        <option value="<?php echo $type['type_id']; ?>" <?php echo (isset($_POST['type_id']) && $_POST['type_id'] == $type['type_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($type['type_name']); ?>
                        </option>
                    <?php endwhile; endif; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="start_date">Start Date:</label>
                <input type="date" id="start_date" name="start_date" required min="<?php echo date('Y-m-d'); ?>" value="<?php echo isset($_POST['start_date']) ? htmlspecialchars($_POST['start_date']) : ''; ?>">
            </div>

            <div class="form-group">
                <label for="end_date">End Date:</label>
                <input type="date" id="end_date" name="end_date" required min="<?php echo date('Y-m-d'); ?>" value="<?php echo isset($_POST['end_date']) ? htmlspecialchars($_POST['end_date']) : ''; ?>">
            </div>

            <div class="form-group">
                <label for="reason">Reason for Leave:</label>
                <textarea id="reason" name="reason" rows="4" required placeholder="Please provide a detailed reason (min 10 characters)"><?php echo isset($_POST['reason']) ? htmlspecialchars($_POST['reason']) : ''; ?></textarea>
                <small class="form-text text-muted">Please provide a detailed explanation for your leave request.</small>
            </div>

            <button type="submit" class="btn btn-primary">Submit Application</button>
        </form>
    </div>

    <!-- Application Guidelines -->
    <div class="card">
        <h3>Application Guidelines</h3>
        <ul>
            <li>All fields are mandatory</li>
            <li>Start date cannot be in the past</li>
            <li>End date must be after or equal to start date</li>
            <li>Reason must be at least 10 characters long</li>
            <li>Applications will be reviewed by your manager</li>
            <li>You will be notified of the approval/rejection status</li>
        </ul>
    </div>
</div>

<script>
// Set minimum end date based on selected start date
document.getElementById('start_date').addEventListener('change', function () {
    const startDate = this.value;
    const endDateInput = document.getElementById('end_date');
    endDateInput.min = startDate;
    if (endDateInput.value < startDate) {
        endDateInput.value = startDate;
    }
});
</script>

<?php include('footer.html'); ?>
