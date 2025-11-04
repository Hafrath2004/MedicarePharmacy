<?php
require_once 'config/database.php';
require_once 'config/functions.php';

// Redirect if already logged in
if (isLoggedIn()) {
    if (isPharmacy()) {
        redirect('pharmacy/dashboard.php');
    } else {
        redirect('user/dashboard.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MediCare Pharmacy - Medical Prescription Upload System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="user-theme">
    <div class="container">
        <div class="welcome-card">
            <a href="index.php" class="logo">
                <span class="logo-icon">💊</span>
                <div>
                    <div class="logo-text">MediCare Pharmacy</div>
                    <div class="logo-subtitle">Your Health, Our Priority</div>
                </div>
            </a>
            <h1>Medical Prescription Upload System</h1>
            <p>Welcome to our pharmacy management system. Upload your prescriptions and get instant quotations!</p>
            <div class="button-group">
                <a href="user/register.php" class="btn btn-primary">User Registration</a>
                <a href="user/login.php" class="btn btn-secondary">User Login</a>
            </div>
            <p style="text-align: center; margin-top: 20px; color: #666;">
                <small>Pharmacy Admin? <a href="pharmacy/login.php" style="color: #667eea; font-weight: 600;">Login here</a> | <a href="pharmacy/register.php" style="color: #667eea; font-weight: 600;">Register here</a></small>
            </p>
        </div>
    </div>
</body>
</html>

