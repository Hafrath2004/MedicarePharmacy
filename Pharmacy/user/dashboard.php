<?php
require_once '../config/database.php';
require_once '../config/functions.php';

// Check if user is logged in
if (!isLoggedIn() || !isUser()) {
    redirect('login.php');
}

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Get products from database
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
$category = isset($_GET['category']) ? sanitizeInput($_GET['category']) : 'all';
$sort = isset($_GET['sort']) ? sanitizeInput($_GET['sort']) : 'newest';

// Build query
$query = "SELECT * FROM products WHERE 1=1";
$params = [];
$types = "";

if (!empty($search)) {
    $query .= " AND (product_name LIKE ? OR description LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "ss";
}

$query .= " ORDER BY ";
switch ($sort) {
    case 'price_low':
        $query .= "price ASC";
        break;
    case 'price_high':
        $query .= "price DESC";
        break;
    case 'name':
        $query .= "product_name ASC";
        break;
    default:
        $query .= "created_at DESC";
}

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$products = $stmt->get_result();

// Get unread notifications count
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$notif_result = $stmt->get_result();
$unread_count = $notif_result->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MediCare Pharmacy - Products</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/products.css">
</head>
<body class="user-theme">
    <!-- Top Promotional Banner -->
    <div class="promo-banner">
        <div class="promo-content">
            <span>Get 20% OFF your first order</span>
            <span>Order now and get it delivered within 20 minutes</span>
        </div>
    </div>

    <!-- Main Navigation -->
    <nav class="main-nav">
        <div class="nav-container">
            <div class="nav-left">
                <a href="dashboard.php" class="logo-nav">
                    <span class="cart-icon">🛒</span>
                    <span class="logo-text-nav">MediCare Pharmacy</span>
                </a>
                <div class="location">
                    <span class="location-icon">📍</span>
                    <span>Delivery to <?php echo htmlspecialchars($_SESSION['address'] ?? 'Your Location'); ?></span>
                </div>
            </div>
            <div class="nav-center">
                <form method="GET" action="dashboard.php" class="search-form">
                    <input type="text" name="search" placeholder="Search your products, Categories or Brands" value="<?php echo htmlspecialchars($search); ?>" class="search-input">
                    <button type="submit" class="search-btn">🔍</button>
                </form>
            </div>
            <div class="nav-right">
                <a href="notifications.php" class="nav-icon" title="Notifications">
                    <span>🔔</span>
                    <?php if ($unread_count > 0): ?>
                        <span class="notification-badge"><?php echo $unread_count; ?></span>
                    <?php endif; ?>
                </a>
                <a href="upload_prescription.php" class="nav-icon" title="Prescriptions">📋</a>
                <a href="logout.php" class="nav-icon" title="Logout">👤</a>
            </div>
        </div>
    </nav>

    <!-- Secondary Navigation -->
    <nav class="secondary-nav">
        <div class="nav-container">
            <div class="secondary-nav-left">
                <a href="dashboard.php" class="nav-link">Products</a>
                <a href="upload_prescription.php" class="nav-link">Upload Prescription</a>
                <a href="notifications.php" class="nav-link">Notifications</a>
            </div>
            <div class="secondary-nav-right">
                <a href="dashboard.php" class="nav-link">Help & Support</a>
            </div>
        </div>
    </nav>

    <!-- Hero Banner -->
    <div class="hero-banner">
        <div class="hero-content">
            <div class="hero-text">
                <h2>Get free delivery on shopping $200</h2>
                <p>Order medicines and healthcare products with fast and secure delivery</p>
                <a href="#products" class="learn-more-btn">Learn More +</a>
            </div>
            <div class="hero-image">
                <div class="hero-placeholder">💊</div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="content-container">
            <!-- Products Section Header -->
            <div class="products-header">
                <h1 class="section-title">All Products</h1>
                <div class="filters-sort">
                    <div class="filters">
                        <form method="GET" action="dashboard.php" class="filter-form">
                            <?php if (!empty($search)): ?>
                                <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                            <?php endif; ?>
                            <select name="sort" class="filter-select" onchange="this.form.submit()">
                                <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Sort by: Newest</option>
                                <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Sort by: Price Low to High</option>
                                <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Sort by: Price High to Low</option>
                                <option value="name" <?php echo $sort === 'name' ? 'selected' : ''; ?>>Sort by: Name</option>
                            </select>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Products Grid -->
            <div class="products-grid" id="products">
                <?php if ($products->num_rows > 0): ?>
                    <?php while ($product = $products->fetch_assoc()): ?>
                        <div class="product-card">
                            <?php if ($product['stock'] < 10): ?>
                                <span class="product-badge sale">Low Stock</span>
                            <?php elseif ($product['price'] < 50): ?>
                                <span class="product-badge best">Best Deal</span>
                            <?php endif; ?>
                            
                            <div class="product-image">
                                <?php if (!empty($product['image_url'])): ?>
                                    <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['product_name']); ?>" onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22200%22 height=%22200%22%3E%3Crect fill=%22%23f0f0f0%22 width=%22200%22 height=%22200%22/%3E%3Ctext fill=%22%23999%22 font-family=%22sans-serif%22 font-size=%2214%22 dy=%2210.5%22 x=%2250%25%22 y=%2250%25%22 text-anchor=%22middle%22%3ENo Image%3C/text%3E%3C/svg%3E'">
                                <?php else: ?>
                                    <div class="product-image-placeholder">💊</div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="product-info">
                                <h3 class="product-name"><?php echo htmlspecialchars($product['product_name']); ?></h3>
                                <p class="product-description"><?php echo htmlspecialchars(substr($product['description'], 0, 60)) . '...'; ?></p>
                                <p class="product-unit"><?php echo htmlspecialchars($product['stock']); ?> in stock</p>
                                
                                <div class="product-price">
                                    <span class="current-price">$<?php echo number_format($product['price'], 2); ?></span>
                                </div>
                                
                                <button class="add-to-cart-btn" onclick="addToCart(<?php echo $product['product_id']; ?>)">
                                    <span>+</span>
                                </button>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-products">
                        <p>No products found. Try adjusting your search or filters.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function addToCart(productId) {
            // Add to cart functionality - can be implemented later
            alert('Product added to cart! (Feature coming soon)');
        }
    </script>
    
    <!-- Footer -->
    <footer class="site-footer">
        <div class="footer-inner">
            <div class="footer-col footer-brand">
                <a href="../index.php" class="footer-logo">
                    <span class="footer-logo-icon">🛋️</span>
                    <div>
                        <div class="footer-logo-text">MediCare</div>
                        <div class="footer-logo-sub">Your Health, Our Priority</div>
                    </div>
                </a>
                <p class="footer-desc">Order authentic medicines and health products online. Fast delivery and trusted pharmacies near you.</p>
                <div class="footer-social">
                    <a href="#" aria-label="Facebook" class="social-item">f</a>
                    <a href="#" aria-label="Twitter" class="social-item">t</a>
                    <a href="#" aria-label="Instagram" class="social-item">in</a>
                    <a href="#" aria-label="LinkedIn" class="social-item">li</a>
                    <a href="#" aria-label="YouTube" class="social-item">yt</a>
                </div>
            </div>
            <div class="footer-col">
                <h4>Company</h4>
                <ul>
                    <li><a href="#">About Us</a></li>
                    <li><a href="#">Blog</a></li>
                    <li><a href="#">Contact Us</a></li>
                    <li><a href="#">Careers</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Customer Services</h4>
                <ul>
                    <li><a href="#">My Account</a></li>
                    <li><a href="#">Track Your Order</a></li>
                    <li><a href="#">Returns</a></li>
                    <li><a href="#">FAQ</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Our Information</h4>
                <ul>
                    <li><a href="#">Privacy</a></li>
                    <li><a href="#">Terms & Conditions</a></li>
                    <li><a href="#">Return Policy</a></li>
                </ul>
            </div>
            <div class="footer-col footer-contact">
                <h4>Contact Info</h4>
                <ul>
                    <li><span class="contact-icon">📞</span> +123-456-789</li>
                    <li><span class="contact-icon">✉️</span> support@medicare.com</li>
                    <li><span class="contact-icon">📍</span> 8022 Pastran Ave, Kalmunai, Sri Lanka</li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <div class="footer-bottom-inner">
                <span>Copyright © <?php echo date('Y'); ?> MediCare. All Rights Reserved.</span>
                <div class="footer-lang">
                    <span>English</span>
                    <span class="caret">▾</span>
                </div>
            </div>
        </div>
    </footer>
    
    <?php $conn->close(); ?>
</body>
</html>
