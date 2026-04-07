<?php
session_start();
include('setup_database.php');
include('db_connect.php');

if (isset($_SESSION['user_id'])) {
    header("Location: " . strtolower($_SESSION['role']) . "_dashboard.php");
    exit();
}

$error = "";
if (isset($_GET['error'])) {
    $error = "Invalid username or password.";
}

include('header.php');
?>

<div class="main-content">
    <div class="welcome-message">
        <h1>Welcome to Leave Application<br>Management System</h1>
        <p>Please login to access your account</p>
    </div>

    <div class="login-container">
        <div class="form-box">
            <h2 class="page-title">User Login</h2>
            <?php if ($error): ?>
                <p class="alert-error"><?= $error ?></p>
            <?php endif; ?>

            <form action="auth.php" method="post">
                <div class="form-group">
                    <label for="user_id" class="form-label">User ID</label>
                    <input type="text" name="user_id" id="user_id" class="form-input" required>
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" name="password" id="password" class="form-input" required>
                </div>

                <button type="submit" class="btn btn-primary">Login</button>
            </form>
        </div>
    </div>
</div>

<?php include('footer.html'); ?>
