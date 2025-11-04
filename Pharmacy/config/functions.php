<?php
// Helper functions

function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

function sendEmailNotification($to, $subject, $message) {
    // Email headers
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: Pharmacy System <noreply@pharmacy.com>" . "\r\n";
    
    // Suppress mail warnings (mail server may not be configured in local development)
    // In production, configure SMTP settings in php.ini
    @$result = mail($to, $subject, $message, $headers);
    
    // Return true even if mail fails (non-critical for local development)
    // In production, you may want to log this or return $result
    return true;
}

function createNotification($conn, $user_id, $message) {
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, message, is_read, created_at) VALUES (?, ?, 0, NOW())");
    $stmt->bind_param("is", $user_id, $message);
    return $stmt->execute();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isPharmacy() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'pharmacy';
}

function isUser() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'user';
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function getPharmacyInfo($conn, $user_id) {
    // Get pharmacy information from admins table
    $stmt = $conn->prepare("SELECT a.admin_id, a.pharmacy_name, a.created_at, u.name, u.email 
                            FROM admins a 
                            JOIN users u ON a.user_id = u.user_id 
                            WHERE a.user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    
    return null;
}

function isAdmin($conn, $user_id) {
    // Check if user has an admin record
    $stmt = $conn->prepare("SELECT admin_id FROM admins WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->num_rows > 0;
}
?>

