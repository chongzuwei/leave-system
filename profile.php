<?php
session_start();
include('db_connect.php');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validate current password with case sensitivity
    $check_password_sql = "SELECT password FROM users WHERE user_id = ?";
    $check_stmt = $conn->prepare($check_password_sql);
    $check_stmt->bind_param("s", $user_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    $user_data = $check_result->fetch_assoc();
    
    // Case-sensitive password comparison
    if ($user_data['password'] !== $current_password) {
        $error = "Current password is incorrect!";
    } elseif (!empty($new_password) && $new_password !== $confirm_password) {
        $error = "New passwords do not match!";
    } else {
        // Update user information
        if (!empty($new_password)) {
            // Update with new password
            $sql = "UPDATE users SET name = ?, email = ?, password = ? WHERE user_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssss", $name, $email, $new_password, $user_id);
        } else {
            // Update without changing password
            $sql = "UPDATE users SET name = ?, email = ? WHERE user_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sss", $name, $email, $user_id);
        }
        
        if ($stmt->execute()) {
            $message = "Profile updated successfully!";
            // Update session name if it was changed
            $_SESSION['name'] = $name;
        } else {
            $error = "Error updating profile: " . $conn->error;
        }
    }
}

// Get user information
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
    <h2>My Profile</h2>
    
    <?php if (isset($message)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="card">
        <h3>Profile Information</h3>
        <form method="POST" class="form">
            <div class="form-group">
                <label for="user_id">User ID:</label>
                <input type="text" id="user_id" value="<?php echo htmlspecialchars($user['user_id']); ?>" readonly>
                <small class="form-text text-muted">User ID cannot be changed</small>
            </div>
            
            <div class="form-group">
                <label for="role">Role:</label>
                <input type="text" id="role" value="<?php echo htmlspecialchars($user['role_name']); ?>" readonly>
                <small class="form-text text-muted">Role is assigned by administrator</small>
            </div>
            
            <div class="form-group">
                <label for="name">Name:</label>
                <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
            </div>
            
            <hr>
            <h4>Change Password (Optional)</h4>
            <div class="form-group">
                <label for="current_password">Current Password:</label>
                <input type="password" id="current_password" name="current_password" required>
            </div>
            
            <div class="form-group">
                <label for="new_password">New Password:</label>
                <input type="password" id="new_password" name="new_password">
                <small class="form-text text-muted">Leave blank if you don't want to change password</small>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Confirm New Password:</label>
                <input type="password" id="confirm_password" name="confirm_password">
            </div>
            
            <button type="submit" class="btn btn-primary">Update Profile</button>
        </form>
    </div>

    <!-- Account Statistics -->
    <div class="card">
        <h3>Account Statistics</h3>
        <?php
        // 根据角色决定统计范围
        if ($user['role_name'] === 'Admin' || $user['role_name'] === 'Manager') {
            // 全系统统计
            $stats_query = "SELECT 
                COUNT(*) as total_applications,
                SUM(CASE WHEN status_id = 1 THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status_id = 2 THEN 1 ELSE 0 END) as approved,
                SUM(CASE WHEN status_id = 3 THEN 1 ELSE 0 END) as rejected
                FROM leave_applications";
            $stats_result = $conn->query($stats_query);
            $stats = $stats_result->fetch_assoc();
        } else {
            // 个人统计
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
        }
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

<?php include('footer.html'); ?>