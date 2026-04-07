<?php
session_start();
require_once 'auth_helper.php';
require_once 'db_connect.php';

// Require Admin role to access this page
requireRole('Admin');

$user_id = getCurrentUserId();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $new_user_id = trim($_POST['user_id']);
                $new_password = $_POST['password'];
                $confirm_password = $_POST['confirm_password'];
                $new_name = trim($_POST['name']);
                $new_email = trim($_POST['email']);
                $new_role_id = $_POST['role_id'];
                
                // Validate input
                if (empty($new_user_id) || empty($new_password) || empty($confirm_password) || empty($new_name) || empty($new_email)) {
                    $error = "All fields are required!";
                } elseif ($new_password !== $confirm_password) {
                    $error = "Passwords do not match!";
                } else {
                    // Check if user ID already exists
                    $check_sql = "SELECT user_id FROM users WHERE user_id = ?";
                    $check_stmt = $conn->prepare($check_sql);
                    $check_stmt->bind_param("s", $new_user_id);
                    $check_stmt->execute();
                    $check_result = $check_stmt->get_result();
                    
                    if ($check_result->num_rows > 0) {
                        $error = "User ID already exists!";
                    } else {
                        // Store password as-is to maintain case sensitivity
                        $sql = "INSERT INTO users (user_id, password, name, email, role_id) VALUES (?, ?, ?, ?, ?)";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("ssssi", $new_user_id, $new_password, $new_name, $new_email, $new_role_id);
                        
                        if ($stmt->execute()) {
                            $message = "User added successfully!";
                            logActivity("Added new user", "User ID: " . $new_user_id);
                        } else {
                            $error = "Error adding user: " . $conn->error;
                        }
                    }
                }
                break;
                
            case 'edit':
                $edit_user_id = $_POST['user_id'];
                $edit_name = trim($_POST['name']);
                $edit_email = trim($_POST['email']);
                $edit_role_id = $_POST['role_id'];
                
                // Validate input (user ID and password editing removed)
                if (empty($edit_name) || empty($edit_email)) {
                    $error = "Name and email are required!";
                } else {
                    // Update only name, email, and role (user_id and password are no longer editable)
                    $sql = "UPDATE users SET name = ?, email = ?, role_id = ? WHERE user_id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("ssis", $edit_name, $edit_email, $edit_role_id, $edit_user_id);
                    
                    if ($stmt->execute()) {
                        $message = "User updated successfully!";
                        logActivity("Updated user", "User ID: " . $edit_user_id);
                    } else {
                        $error = "Error updating user: " . $conn->error;
                    }
                }
                break;
                
            case 'delete':
                $delete_user_id = $_POST['user_id'];
                
                // Don't allow admin to delete themselves
                if ($delete_user_id === $user_id) {
                    $error = "You cannot delete your own account!";
                } else {
                    // Check if user has any leave applications
                    $check_apps_sql = "SELECT COUNT(*) as app_count FROM leave_applications WHERE user_id = ?";
                    $check_apps_stmt = $conn->prepare($check_apps_sql);
                    $check_apps_stmt->bind_param("s", $delete_user_id);
                    $check_apps_stmt->execute();
                    $check_apps_result = $check_apps_stmt->get_result();
                    $app_count = $check_apps_result->fetch_assoc()['app_count'];
                    
                    if ($app_count > 0) {
                        $error = "Cannot delete user with existing leave applications. Please delete applications first.";
                    } else {
                        $sql = "DELETE FROM users WHERE user_id = ?";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("s", $delete_user_id);
                        
                        if ($stmt->execute()) {
                            $message = "User deleted successfully!";
                            logActivity("Deleted user", "User ID: " . $delete_user_id);
                        } else {
                            $error = "Error deleting user: " . $conn->error;
                        }
                    }
                }
                break;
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

// Get all users for display
$all_users_query = "SELECT u.*, r.role_name 
                    FROM users u 
                    JOIN roles r ON u.role_id = r.role_id 
                    ORDER BY u.user_id";
$all_users_result = $conn->query($all_users_query);

// Get roles for dropdown
$roles_query = "SELECT * FROM roles ORDER BY role_id";
$roles_result = $conn->query($roles_query);

include('header.php');
include('nav.php');
?>

<div class="container">
    <h2>Manage Users</h2>
    
    <?php if (isset($message)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <!-- Add New User Form -->
    <div class="card">
        <h3>Add New User</h3>
        <form method="POST" class="form">
            <input type="hidden" name="action" value="add">
            <div class="form-group">
                <label for="user_id">User ID:</label>
                <input type="text" id="user_id" name="user_id" required maxlength="20">
            </div>
            <div class="form-group">
                <label for="password">Password:</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm Password:</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>
            <div class="form-group">
                <label for="name">Name:</label>
                <input type="text" id="name" name="name" required maxlength="100">
            </div>
            <div class="form-group">
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" required maxlength="100">
            </div>
            <div class="form-group">
                <label for="role_id">Role:</label>
                <select id="role_id" name="role_id" required>
                    <?php while ($role = $roles_result->fetch_assoc()): ?>
                        <option value="<?php echo $role['role_id']; ?>">
                            <?php echo htmlspecialchars($role['role_name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Add User</button>
        </form>
    </div>

    <!-- Users List -->
    <div class="card">
        <h3>Current Users</h3>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>User ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Password</th>
                        <th>Role</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $all_users_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['user_id']); ?></td>
                            <td><?php echo htmlspecialchars($row['name']); ?></td>
                            <td><?php echo htmlspecialchars($row['email']); ?></td>
                            <td><?php echo htmlspecialchars($row['password']); ?></td>
                            <td>
                                <span class="role-badge role-<?php echo strtolower($row['role_name']); ?>">
                                    <?php echo htmlspecialchars($row['role_name']); ?>
                                </span>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-primary" onclick="editUser('<?php echo $row['user_id']; ?>', '<?php echo htmlspecialchars($row['name']); ?>', '<?php echo htmlspecialchars($row['email']); ?>', <?php echo $row['role_id']; ?>, '<?php echo htmlspecialchars($row['password']); ?>')">Edit</button>
                                <?php if ($row['user_id'] !== $user_id): ?>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this user? This action cannot be undone.')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="user_id" value="<?php echo $row['user_id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted">Current User</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Edit User Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h3>Edit User</h3>
            <form method="POST" class="form">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" id="edit_user_id" name="user_id">
                <div class="form-group">
                    <label for="edit_new_user_id">User ID:</label>
                    <input type="text" id="edit_new_user_id" name="new_user_id" readonly class="input-disabled" maxlength="20">
                </div>
                <div class="form-group">
                    <label for="edit_password">Password:</label>
                    <input type="text" id="edit_password" name="password" readonly class="input-disabled" placeholder="Password is view-only">
                </div>
                <div class="form-group" style="display: none;">
                    <label for="edit_confirm_password">Confirm Password:</label>
                    <input type="password" id="edit_confirm_password" name="confirm_password" placeholder="Leave blank to keep current password">
                </div>
                <div class="form-group">
                    <label for="edit_name">Name:</label>
                    <input type="text" id="edit_name" name="name" required maxlength="100">
                </div>
                <div class="form-group">
                    <label for="edit_email">Email:</label>
                    <input type="email" id="edit_email" name="email" required maxlength="100">
                </div>
                <div class="form-group">
                    <label for="edit_role_id">Role:</label>
                    <select id="edit_role_id" name="role_id" required>
                        <?php 
                        $roles_result->data_seek(0);
                        while ($role = $roles_result->fetch_assoc()): 
                        ?>
                            <option value="<?php echo $role['role_id']; ?>">
                                <?php echo htmlspecialchars($role['role_name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Update User</button>
            </form>
        </div>
    </div>
</div>

<style>
/* Modal base styling */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    overflow: auto;
    background-color: rgba(0,0,0,0.4);
}

/* Modal content styling */
.modal-content {
    background-color: #fefefe;
    margin: 5% auto;
    padding: 20px;
    border: 1px solid #888;
    width: 80%;
    max-width: 600px;
    max-height: 80vh;
    overflow-y: auto;
    border-radius: 5px;
    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
}

/* Close button */
.close {
    color: #aaa;
    float: right;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
}

.close:hover,
.close:focus {
    color: black;
    text-decoration: none;
}

/* Form elements */
#edit_role_id {
    min-width: 200px;
    width: 100%;
}

.modal-content .form-group select {
    min-width: 200px;
}

.modal-content .form-group {
    margin-bottom: 15px;
}

.modal-content input,
.modal-content select {
    padding: 8px;
    width: 100%;
    box-sizing: border-box;
}
</style>

<!-- JavaScript functions moved to script.js -->
<script src="script.js"></script>

<?php include('footer.html'); ?>