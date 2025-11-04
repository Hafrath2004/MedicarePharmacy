<?php
require_once '../config/database.php';
require_once '../config/functions.php';

// Check if user is logged in
if (!isLoggedIn() || !isUser()) {
    redirect('login.php');
}

if (isset($_GET['prescription_id'])) {
    $prescription_id = intval($_GET['prescription_id']);
    $user_id = $_SESSION['user_id'];
    
    $conn = getDBConnection();
    
    // Verify prescription belongs to user
    $stmt = $conn->prepare("SELECT * FROM prescriptions WHERE prescription_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $prescription_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Update prescription status
        $stmt = $conn->prepare("UPDATE prescriptions SET status = 'rejected' WHERE prescription_id = ?");
        $stmt->bind_param("i", $prescription_id);
        $stmt->execute();
        
        // Get pharmacy user_id
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE role = 'pharmacy' LIMIT 1");
        $stmt->execute();
        $pharmacy_result = $stmt->get_result();
        if ($pharmacy_result->num_rows > 0) {
            $pharmacy = $pharmacy_result->fetch_assoc();
            $message = "Quotation for prescription #" . $prescription_id . " has been rejected by " . $_SESSION['name'];
            createNotification($conn, $pharmacy['user_id'], $message);
            
            // Send email notification
            $stmt = $conn->prepare("SELECT email FROM users WHERE user_id = ?");
            $stmt->bind_param("i", $pharmacy['user_id']);
            $stmt->execute();
            $email_result = $stmt->get_result();
            if ($email_result->num_rows > 0) {
                $pharmacy_email = $email_result->fetch_assoc()['email'];
                $subject = "Quotation Rejected - Prescription #" . $prescription_id;
                $email_message = "The quotation for prescription #" . $prescription_id . " has been rejected by " . $_SESSION['name'] . ".";
                sendEmailNotification($pharmacy_email, $subject, $email_message);
            }
        }
        
        $_SESSION['success'] = 'Quotation rejected successfully!';
    }
    
    $conn->close();
}

redirect('dashboard.php');
?>

