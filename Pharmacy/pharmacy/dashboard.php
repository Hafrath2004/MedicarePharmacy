<?php
require_once '../config/database.php';
require_once '../config/functions.php';

// Check if pharmacy is logged in
if (!isLoggedIn() || !isPharmacy()) {
    redirect('login.php');
}

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Get pharmacy admin information from admins table
$stmt = $conn->prepare("SELECT a.*, u.name, u.email, u.address, u.contact_no 
                        FROM admins a 
                        JOIN users u ON a.user_id = u.user_id 
                        WHERE a.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$admin_result = $stmt->get_result();
$admin_info = $admin_result->fetch_assoc();

// Get unread notifications count
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$notif_result = $stmt->get_result();
$unread_count = $notif_result->fetch_assoc()['count'];

// Filter prescriptions by status if requested
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
if ($status_filter !== 'all') {
    $stmt = $conn->prepare("SELECT p.*, u.name as user_name, u.email as user_email FROM prescriptions p JOIN users u ON p.user_id = u.user_id WHERE p.status = ? ORDER BY p.uploaded_at DESC");
    $stmt->bind_param("s", $status_filter);
    $stmt->execute();
    $prescriptions = $stmt->get_result();
} else {
    $prescriptions = $conn->query("SELECT p.*, u.name as user_name, u.email as user_email FROM prescriptions p JOIN users u ON p.user_id = u.user_id ORDER BY p.uploaded_at DESC");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pharmacy Dashboard - MediCare Pharmacy</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="admin-theme">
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
                <h1>
                    <?php if ($admin_info && isset($admin_info['pharmacy_name'])): ?>
                        <?php echo htmlspecialchars($admin_info['pharmacy_name']); ?> - Admin Dashboard
                    <?php else: ?>
                        Pharmacy Admin Dashboard
                    <?php endif; ?>
                </h1>
                <p>Welcome, <?php echo htmlspecialchars($admin_info['name'] ?? 'Admin'); ?> (Admin ID: <?php echo $admin_info['admin_id'] ?? 'N/A'; ?>)</p>
                <?php if ($admin_info): ?>
                    <p style="font-size: 12px; color: #666; margin-top: 5px;">
                        Admin Since: <?php echo date('Y-m-d', strtotime($admin_info['created_at'])); ?>
                    </p>
                <?php endif; ?>
            </div>
            <div class="dashboard-nav">
                <a href="notifications.php" class="btn btn-info">
                    Notifications 
                    <?php if ($unread_count > 0): ?>
                        <span class="badge"><?php echo $unread_count; ?></span>
                    <?php endif; ?>
                </a>
                <a href="logout.php" class="btn btn-danger">Logout</a>
            </div>
        </div>

        <div style="background: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);">
            <h3 style="margin-bottom: 15px; color: #333;">Pharmacy Information</h3>
            <?php if ($admin_info): ?>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                    <div>
                        <strong>Pharmacy Name:</strong><br>
                        <?php echo htmlspecialchars($admin_info['pharmacy_name']); ?>
                    </div>
                    <div>
                        <strong>Admin Name:</strong><br>
                        <?php echo htmlspecialchars($admin_info['name']); ?>
                    </div>
                    <div>
                        <strong>Email:</strong><br>
                        <?php echo htmlspecialchars($admin_info['email']); ?>
                    </div>
                    <div>
                        <strong>Contact:</strong><br>
                        <?php echo htmlspecialchars($admin_info['contact_no'] ?? 'N/A'); ?>
                    </div>
                </div>
            <?php else: ?>
                <p style="color: #dc3545;">Admin information not found in database. Please contact system administrator.</p>
            <?php endif; ?>
        </div>

        <div style="background: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
            <h2 style="margin: 0;">All Prescriptions</h2>
            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <a href="dashboard.php?status=all" class="btn btn-secondary <?php echo $status_filter === 'all' ? 'active' : ''; ?>" style="padding: 8px 15px; font-size: 14px;">All</a>
                <a href="dashboard.php?status=pending" class="btn btn-secondary <?php echo $status_filter === 'pending' ? 'active' : ''; ?>" style="padding: 8px 15px; font-size: 14px;">Pending</a>
                <a href="dashboard.php?status=quoted" class="btn btn-secondary <?php echo $status_filter === 'quoted' ? 'active' : ''; ?>" style="padding: 8px 15px; font-size: 14px;">Quoted</a>
                <a href="dashboard.php?status=accepted" class="btn btn-secondary <?php echo $status_filter === 'accepted' ? 'active' : ''; ?>" style="padding: 8px 15px; font-size: 14px;">Accepted</a>
                <a href="dashboard.php?status=rejected" class="btn btn-secondary <?php echo $status_filter === 'rejected' ? 'active' : ''; ?>" style="padding: 8px 15px; font-size: 14px;">Rejected</a>
            </div>
        </div>
        
        <?php if ($prescriptions->num_rows > 0): ?>
            <div class="prescriptions-grid">
                <?php while ($prescription = $prescriptions->fetch_assoc()): ?>
                    <div class="prescription-card">
                        <h3>Prescription #<?php echo $prescription['prescription_id']; ?></h3>
                        <p><strong>User:</strong> <?php echo htmlspecialchars($prescription['user_name']); ?> (<?php echo htmlspecialchars($prescription['user_email']); ?>)</p>
                        <p><strong>Status:</strong> <span class="status-<?php echo strtolower($prescription['status']); ?>"><?php echo ucfirst($prescription['status']); ?></span></p>
                        <p><strong>Uploaded:</strong> <?php echo date('Y-m-d H:i', strtotime($prescription['uploaded_at'])); ?></p>
                        
                        <?php if (!empty($prescription['note'])): ?>
                            <p><strong>Note:</strong> <?php echo htmlspecialchars($prescription['note']); ?></p>
                        <?php endif; ?>
                        
                        <?php if (!empty($prescription['delivery_address'])): ?>
                            <p><strong>Delivery Address:</strong> <?php echo htmlspecialchars($prescription['delivery_address']); ?></p>
                        <?php endif; ?>
                        
                        <?php if (!empty($prescription['delivery_time'])): ?>
                            <p><strong>Delivery Time:</strong> <?php echo htmlspecialchars($prescription['delivery_time']); ?></p>
                        <?php endif; ?>
                        
                        <div class="prescription-images">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <?php if (!empty($prescription['image' . $i])): ?>
                                    <img src="../uploads/<?php echo htmlspecialchars($prescription['image' . $i]); ?>" alt="Prescription Image <?php echo $i; ?>" class="prescription-img">
                                <?php endif; ?>
                            <?php endfor; ?>
                        </div>
                        
                        <?php
                        // Check if quotation exists
                        $stmt2 = $conn->prepare("SELECT * FROM quotations WHERE prescription_id = ?");
                        $stmt2->bind_param("i", $prescription['prescription_id']);
                        $stmt2->execute();
                        $quotations = $stmt2->get_result();
                        
                        if ($quotations->num_rows > 0):
                            $total = 0;
                        ?>
                            <div class="quotation-section">
                                <h4>Quotation</h4>
                                <table class="quotation-table">
                                    <thead>
                                        <tr>
                                            <th>Drug Name</th>
                                            <th>Quantity</th>
                                            <th>Unit Price</th>
                                            <th>Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($quote = $quotations->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($quote['drug_name']); ?></td>
                                                <td><?php echo $quote['quantity']; ?></td>
                                                <td>Rs. <?php echo number_format($quote['unit_price'], 2); ?></td>
                                                <td>Rs. <?php echo number_format($quote['amount'], 2); ?></td>
                                            </tr>
                                            <?php $total += $quote['amount']; ?>
                                        <?php endwhile; ?>
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <th colspan="3">Total</th>
                                            <th>Rs. <?php echo number_format($total, 2); ?></th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($prescription['status'] === 'pending' && $quotations->num_rows == 0): ?>
                            <div class="prescription-actions">
                                <a href="create_quotation.php?prescription_id=<?php echo $prescription['prescription_id']; ?>" class="btn btn-primary">Create Quotation</a>
                            </div>
                        <?php elseif ($prescription['status'] === 'accepted'): ?>
                            <div class="prescription-actions">
                                <p class="status-message" style="background: #d4edda; color: #155724; border: 1px solid #c3e6cb;">
                                    ✅ User has ACCEPTED this quotation
                                </p>
                            </div>
                        <?php elseif ($prescription['status'] === 'rejected'): ?>
                            <div class="prescription-actions">
                                <p class="status-message" style="background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb;">
                                    ❌ User has REJECTED this quotation
                                </p>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <p class="no-data">No prescriptions available</p>
        <?php endif; ?>
        
        <?php $conn->close(); ?>
    </div>
</body>
</html>

