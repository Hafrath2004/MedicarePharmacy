<?php
/**
 * Pharmacy User Setup Script
 * Run this file once to create a pharmacy admin user
 * After running, delete this file for security
 */

require_once '../config/database.php';
require_once '../config/functions.php';

$conn = getDBConnection();

// Check if pharmacy user already exists
$stmt = $conn->prepare("SELECT user_id FROM users WHERE role = 'pharmacy'");
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo "<h2>Pharmacy user already exists!</h2>";
    echo "<p>If you want to create a new pharmacy user, please delete the existing one first or use a different email.</p>";
} else {
    // Default pharmacy credentials
    $name = "Pharmacy Admin";
    $email = "pharmacy@example.com";
    $password = "pharmacy123"; // Change this password after first login
    $address = "Main Street, City";
    $contact_no = "1234567890";
    $dob = "1990-01-01";
    $role = "pharmacy";
    $pharmacy_name = "City Pharmacy"; // Pharmacy name for admins table
    
    $hashed_password = hashPassword($password);
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Insert into users table
        $stmt = $conn->prepare("INSERT INTO users (name, email, password, address, contact_no, dob, role, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("sssssss", $name, $email, $hashed_password, $address, $contact_no, $dob, $role);
        
        if ($stmt->execute()) {
            $user_id = $conn->insert_id;
            
            // Insert into admins table
            $stmt2 = $conn->prepare("INSERT INTO admins (user_id, pharmacy_name, created_at) VALUES (?, ?, NOW())");
            $stmt2->bind_param("is", $user_id, $pharmacy_name);
            
            if ($stmt2->execute()) {
                $conn->commit();
                echo "<h2>Pharmacy user created successfully!</h2>";
                echo "<p><strong>Pharmacy Name:</strong> " . htmlspecialchars($pharmacy_name) . "</p>";
                echo "<p><strong>Email:</strong> " . htmlspecialchars($email) . "</p>";
                echo "<p><strong>Password:</strong> " . htmlspecialchars($password) . "</p>";
                echo "<p style='color: red;'><strong>IMPORTANT:</strong> Please change the password after first login and delete this setup file!</p>";
                echo "<p><a href='../pharmacy/login.php'>Go to Pharmacy Login</a></p>";
            } else {
                throw new Exception("Failed to create admin record");
            }
        } else {
            throw new Exception("Failed to create user record");
        }
    } catch (Exception $e) {
        $conn->rollback();
        echo "<h2>Error creating pharmacy user!</h2>";
        echo "<p>Please check your database connection and try again.</p>";
        echo "<p>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pharmacy User Setup</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 600px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        h2 {
            color: #333;
        }
        p {
            margin: 10px 0;
        }
        a {
            color: #667eea;
            text-decoration: none;
        }
        a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
</body>
</html>

