<?php
session_start();
require_once 'db_connect.php';

$user_id = $_POST['user_id'];
$password = $_POST['password'];

// Changed query to only fetch by user_id, then we'll verify password with case sensitivity
$sql = "SELECT u.*, r.role_name FROM users u 
        JOIN roles r ON u.role_id = r.role_id 
        WHERE u.user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    
    // Case-sensitive password comparison
    if ($user['password'] === $password) {
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['role'] = $user['role_name'];
        $_SESSION['name'] = $user['name'];
        
        header("Location: " . strtolower($user['role_name']) . "_dashboard.php");
        exit();
    } else {
        // Password doesn't match
        header("Location: index.php?error=1");
        exit();
    }
} else {
    // User not found
    header("Location: index.php?error=1");
    exit();
}
?>
