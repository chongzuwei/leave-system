<?php
session_start();
require_once 'auth_helper.php';
require_once 'db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Not authenticated']);
    exit();
}

// Get leave application details
if (isset($_GET['leave_id'])) {
    $leave_id = $_GET['leave_id'];
    
    // Prepare query to get all details
    $query = "SELECT la.*, lt.type_name, s.status_name, u.name as user_name, u.email
              FROM leave_applications la
              JOIN leave_types lt ON la.type_id = lt.type_id
              JOIN status s ON la.status_id = s.status_id
              JOIN users u ON la.user_id = u.user_id
              WHERE la.leave_id = ?";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $leave_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $application = $result->fetch_assoc();
        
        // Format dates for display
        $application['formatted_start_date'] = date('F j, Y', strtotime($application['start_date']));
        $application['formatted_end_date'] = date('F j, Y', strtotime($application['end_date']));
        $application['formatted_submission_date'] = date('F j, Y g:i A', strtotime($application['submission_date']));
        
        // Calculate duration
        $start = new DateTime($application['start_date']);
        $end = new DateTime($application['end_date']);
        $end->modify('+1 day'); // Include end date in the count
        $interval = $start->diff($end);
        $application['duration_days'] = $interval->days;
        
        header('Content-Type: application/json');
        echo json_encode($application);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Application not found']);
    }
} else {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'No leave ID provided']);
}
?>