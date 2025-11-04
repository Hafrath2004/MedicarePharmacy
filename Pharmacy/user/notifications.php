<?php
require_once '../config/database.php';
require_once '../config/functions.php';

// Check if user is logged in
if (!isLoggedIn() || !isUser()) {
    redirect('login.php');
}

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Mark all notifications as read
if (isset($_GET['mark_read'])) {
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    redirect('notifications.php');
}

// Get all notifications
$stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$notifications = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - MediCare Pharmacy</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="user-theme page-theme">
    <div class="container">
        <div class="dashboard-header">
            <div>
                <a href="../index.php" class="logo" style="margin-bottom: 10px;">
                    <span class="logo-icon">💊</span>
                    <div>
                        <div class="logo-text">MediCare Pharmacy</div>
                        <div class="logo-subtitle">Your Health, Our Priority</div>
                    </div>
                </a>
                <h1>Notifications</h1>
                <p>For <?php echo htmlspecialchars($_SESSION['name']); ?></p>
            </div>
            <div class="dashboard-nav">
                <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
                <a href="?mark_read=1" class="btn btn-info">Mark All as Read</a>
            </div>
        </div>

        <?php if ($notifications->num_rows > 0): ?>
            <div class="notifications-list">
                <?php while ($notification = $notifications->fetch_assoc()): ?>
                    <div class="notification-card <?php echo $notification['is_read'] ? 'read' : 'unread'; ?>">
                        <p><?php echo htmlspecialchars($notification['message']); ?></p>
                        <small><?php echo date('Y-m-d H:i:s', strtotime($notification['created_at'])); ?></small>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <p class="no-data">No notifications</p>
        <?php endif; ?>
        
        <?php $conn->close(); ?>
    </div>
</body>
</html>

