<?php
require_once '../config/database.php';
require_once '../config/functions.php';

// Check if pharmacy is logged in
if (!isLoggedIn() || !isPharmacy()) {
    redirect('login.php');
}

if (!isset($_GET['prescription_id'])) {
    redirect('dashboard.php');
}

$prescription_id = intval($_GET['prescription_id']);
$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Verify admin record exists
$stmt = $conn->prepare("SELECT a.admin_id, a.pharmacy_name FROM admins a WHERE a.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$admin_check = $stmt->get_result();
if ($admin_check->num_rows === 0) {
    redirect('login.php');
}

// Get prescription details
$stmt = $conn->prepare("SELECT * FROM prescriptions WHERE prescription_id = ?");
$stmt->bind_param("i", $prescription_id);
$stmt->execute();
$prescription_result = $stmt->get_result();

if ($prescription_result->num_rows === 0) {
    redirect('dashboard.php');
}

$prescription = $prescription_result->fetch_assoc();

// Check if quotation already exists
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM quotations WHERE prescription_id = ?");
$stmt->bind_param("i", $prescription_id);
$stmt->execute();
$quote_result = $stmt->get_result();
$quote_count = $quote_result->fetch_assoc()['count'];

if ($quote_count > 0) {
    redirect('dashboard.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $drugs = $_POST['drugs'] ?? [];
    
    if (empty($drugs) || !is_array($drugs)) {
        $error = 'Please add at least one drug to the quotation';
    } else {
        $conn->begin_transaction();
        
        try {
            // Delete existing quotations for this prescription (if any)
            $stmt = $conn->prepare("DELETE FROM quotations WHERE prescription_id = ?");
            $stmt->bind_param("i", $prescription_id);
            $stmt->execute();
            
            // Insert new quotations
            $stmt = $conn->prepare("INSERT INTO quotations (prescription_id, drug_name, quantity, unit_price, amount, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
            
            foreach ($drugs as $drug) {
                $drug_name = sanitizeInput($drug['name'] ?? '');
                $quantity = intval($drug['quantity'] ?? 0);
                $unit_price = floatval($drug['unit_price'] ?? 0);
                $amount = $quantity * $unit_price;
                
                if (!empty($drug_name) && $quantity > 0 && $unit_price > 0) {
                    $stmt->bind_param("isidd", $prescription_id, $drug_name, $quantity, $unit_price, $amount);
                    $stmt->execute();
                }
            }
            
            // Update prescription status
            $stmt = $conn->prepare("UPDATE prescriptions SET status = 'pending' WHERE prescription_id = ?");
            $stmt->bind_param("i", $prescription_id);
            $stmt->execute();
            
            $conn->commit();
            
            // Get user details for notification
            $stmt = $conn->prepare("SELECT user_id, name, email FROM users WHERE user_id = ?");
            $user_id = $prescription['user_id'];
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $user_result = $stmt->get_result();
            $user = $user_result->fetch_assoc();
            
            // Create notification
            $message = "Quotation has been created for your prescription #" . $prescription_id;
            createNotification($conn, $user['user_id'], $message);
            
            // Send email notification
            $subject = "Quotation Ready - Prescription #" . $prescription_id;
            $email_message = "A quotation has been created for your prescription #" . $prescription_id . ". Please check your dashboard to view and accept/reject the quotation.";
            sendEmailNotification($user['email'], $subject, $email_message);
            
            $success = 'Quotation created successfully!';
            
        } catch (Exception $e) {
            $conn->rollback();
            $error = 'Failed to create quotation. Please try again.';
        }
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Quotation - MediCare Pharmacy</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script>
        function addDrugRow() {
            const container = document.getElementById('drugs-container');
            const row = document.createElement('div');
            row.className = 'drug-row';
            row.innerHTML = `
                <div class="form-group">
                    <input type="text" name="drugs[][name]" placeholder="Drug Name" required>
                </div>
                <div class="form-group">
                    <input type="number" name="drugs[][quantity]" placeholder="Quantity" min="1" required>
                </div>
                <div class="form-group">
                    <input type="number" name="drugs[][unit_price]" placeholder="Unit Price (Rs.)" step="0.01" min="0" required>
                </div>
                <div class="form-group">
                    <button type="button" class="btn btn-danger" onclick="this.parentElement.parentElement.remove()">Remove</button>
                </div>
            `;
            container.appendChild(row);
        }
    </script>
</head>
<body class="admin-theme">
    <div class="container">
        <div class="form-card">
            <a href="../index.php" class="logo">
                <span class="logo-icon">💊</span>
                <div>
                    <div class="logo-text">MediCare Pharmacy</div>
                    <div class="logo-subtitle">Your Health, Our Priority</div>
                </div>
            </a>
            <h2>Create Quotation for Prescription #<?php echo $prescription_id; ?></h2>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
                <p class="text-center"><a href="dashboard.php" class="btn btn-primary">Back to Dashboard</a></p>
            <?php else: ?>
                <form method="POST" action="" id="quotation-form">
                    <div id="drugs-container">
                        <div class="drug-row">
                            <div class="form-group">
                                <label>Drug Name</label>
                                <input type="text" name="drugs[][name]" placeholder="Drug Name" required>
                            </div>
                            <div class="form-group">
                                <label>Quantity</label>
                                <input type="number" name="drugs[][quantity]" placeholder="Quantity" min="1" required>
                            </div>
                            <div class="form-group">
                                <label>Unit Price (Rs.)</label>
                                <input type="number" name="drugs[][unit_price]" placeholder="Unit Price" step="0.01" min="0" required>
                            </div>
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <button type="button" class="btn btn-danger" onclick="this.parentElement.parentElement.remove()">Remove</button>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <button type="button" class="btn btn-secondary" onclick="addDrugRow()">Add Another Drug</button>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Create Quotation</button>
                </form>
                
                <p class="text-center" style="margin-top: 20px;">
                    <a href="dashboard.php">Back to Dashboard</a>
                </p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

