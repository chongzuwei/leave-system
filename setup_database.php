<?php
$host = 'localhost';
$username = 'root';
$password = '';

$conn = new mysqli($host, $username, $password);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$sql = "CREATE DATABASE IF NOT EXISTS leave_system";
if ($conn->query($sql) === TRUE) {

    $conn->select_db("leave_system");
    
    $sql = "CREATE TABLE IF NOT EXISTS roles (
        role_id INT AUTO_INCREMENT PRIMARY KEY,
        role_name VARCHAR(50) NOT NULL UNIQUE
    )";
    $conn->query($sql);
    
    $sql = "INSERT IGNORE INTO roles (role_name) VALUES 
        ('Admin'),
        ('Manager'),
        ('Staff')";
    $conn->query($sql);
    
    $sql = "CREATE TABLE IF NOT EXISTS status (
        status_id INT AUTO_INCREMENT PRIMARY KEY,
        status_name VARCHAR(20) NOT NULL UNIQUE
    )";
    $conn->query($sql);
    
    $sql = "INSERT IGNORE INTO status (status_name) VALUES 
        ('Pending'),
        ('Approved'),
        ('Rejected')";
    $conn->query($sql);
    
    $sql = "CREATE TABLE IF NOT EXISTS leave_types (
        type_id INT AUTO_INCREMENT PRIMARY KEY,
        type_name VARCHAR(50) NOT NULL UNIQUE
    )";
    $conn->query($sql);
    
    $sql = "INSERT IGNORE INTO leave_types (type_name) VALUES
        ('Annual Leave'),
        ('Sick Leave'),
        ('Emergency Leave')";
    $conn->query($sql);
    
    $sql = "CREATE TABLE IF NOT EXISTS users (
        user_id VARCHAR(20) PRIMARY KEY,
        password VARCHAR(255) NOT NULL,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100),
        role_id INT,
        FOREIGN KEY (role_id) REFERENCES roles(role_id)
    )";
    $conn->query($sql);
    
    $sql = "INSERT IGNORE INTO users (user_id, password, name, email, role_id) VALUES
        ('A001', 'admin123', 'Admin User', 'admin@email.com', 1),
        ('M001', 'manager123', 'Manager User', 'manager@email.com', 2),
        ('S001', 'staff123', 'Staff User', 'staff@email.com', 3)";
    $conn->query($sql);
    
    $sql = "CREATE TABLE IF NOT EXISTS leave_applications (
        leave_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id VARCHAR(20) NOT NULL,
        type_id INT NOT NULL,
        reason TEXT,
        start_date DATE,
        end_date DATE,
        status_id INT DEFAULT 1,
        submission_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(user_id),
        FOREIGN KEY (type_id) REFERENCES leave_types(type_id),
        FOREIGN KEY (status_id) REFERENCES status(status_id)
    )";
    $conn->query($sql);
    
} else {
    echo "Error creating database: " . $conn->error;
}

$conn->close();
?> 