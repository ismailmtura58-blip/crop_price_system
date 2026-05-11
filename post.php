<?php
require_once __DIR__ . '/config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user = $conn->query("SELECT * FROM users WHERE id=$user_id")->fetch_assoc();

// Check if whatsapp column exists in listings table
$check_column = $conn->query("SHOW COLUMNS FROM listings LIKE 'whatsapp'");
$has_whatsapp = ($check_column && $check_column->num_rows > 0);

// If whatsapp column doesn't exist, add it
if (!$has_whatsapp) {
    $conn->query("ALTER TABLE listings ADD COLUMN whatsapp VARCHAR(20) AFTER phone");
    $has_whatsapp = true;
}

// Check if district column exists in listings table
$check_district = $conn->query("SHOW COLUMNS FROM listings LIKE 'district'");
$has_district = ($check_district && $check_district->num_rows > 0);

// If district column doesn't exist, add it
if (!$has_district) {
    $conn->query("ALTER TABLE listings ADD COLUMN district VARCHAR(100) AFTER location");
    $has_district = true;
}

// Create likes table if not exists
$conn->query("CREATE TABLE IF NOT EXISTS `likes` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `listing_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_like` (`listing_id`, `user_id`)
)");

/* POST Advertisement */
if (isset($_POST['post_ad'])) {
    $crop = $conn->real_escape_string($_POST['crop']);
    $qty = (int)$_POST['quantity'];
    $price = (float)$_POST['price'];
    $location = $conn->real_escape_string($_POST['location']);
    $district = $conn->real_escape_string($_POST['district'] ?? '');
    $phone = $conn->real_escape_string($_POST['phone']);
    $whatsapp = $conn->real_escape_string($_POST['whatsapp'] ?? $phone);
    $description = $conn->real_escape_string($_POST['description'] ?? '');
    $category = $conn->real_escape_string($_POST['category'] ?? 'Other');

    $image = "default.png";
    if (!empty($_FILES['image']['name'])) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $image = time() . "_" . uniqid() . "." . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], "uploads/" . $image);
        }
    }

    // Insert with district if column exists
    if ($has_district && $has_whatsapp) {
        $stmt = $conn->prepare("INSERT INTO listings(user_id,crop_name,quantity,price,location,district,phone,whatsapp,seller_image,description,category) VALUES(?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param("isidsssssss", $user_id, $crop, $qty, $price, $location, $district, $phone, $whatsapp, $image, $description, $category);
    } else {
        $stmt = $conn->prepare("INSERT INTO listings(user_id,crop_name,quantity,price,location,phone,whatsapp,seller_image,description,category) VALUES(?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param("isidssssss", $user_id, $crop, $qty, $price, $location, $phone, $whatsapp, $image, $description, $category);
    }
    $stmt->execute();

    header("Location: market.php?success=1");
    exit();
}

// Handle like/unlike via AJAX
if (isset($_POST['toggle_like'])) {
    $listing_id = (int)$_POST['listing_id'];
    $check = $conn->prepare("SELECT id FROM likes WHERE listing_id = ? AND user_id = ?");
    $check->bind_param("ii", $listing_id, $user_id);
    $check->execute();
    
    if ($check->get_result()->num_rows > 0) {
        $delete = $conn->prepare("DELETE FROM likes WHERE listing_id = ? AND user_id = ?");
        $delete->bind_param("ii", $listing_id, $user_id);
        $delete->execute();
        echo json_encode(['liked' => false]);
    } else {
        $insert = $conn->prepare("INSERT INTO likes (listing_id, user_id) VALUES (?, ?)");
        $insert->bind_param("ii", $listing_id, $user_id);
        $insert->execute();
        echo json_encode(['liked' => true]);
    }
    exit();
}

// Get likes count for listings
$likes_count = [];
$likes_result = $conn->query("SELECT listing_id, COUNT(*) as count FROM likes GROUP BY listing_id");
if ($likes_result) {
    while($row = $likes_result->fetch_assoc()) {
        $likes_count[$row['listing_id']] = $row['count'];
    }
}

// Get user's liked listings
$user_likes = [];
$user_likes_result = $conn->prepare("SELECT listing_id FROM likes WHERE user_id = ?");
$user_likes_result->bind_param("i", $user_id);
$user_likes_result->execute();
$result = $user_likes_result->get_result();
while($row = $result->fetch_assoc()) {
    $user_likes[$row['listing_id']] = true;
}

// Search
$search = $_GET['search'] ?? '';

// Build query
$sql = "SELECT l.*, u.full_name FROM listings l JOIN users u ON u.id=l.user_id WHERE 1=1";

if ($search) {
    $search_escaped = $conn->real_escape_string($search);
    $sql .= " AND (l.crop_name LIKE '%$search_escaped%' 
              OR u.full_name LIKE '%$search_escaped%' 
              OR l.location LIKE '%$search_escaped%'
              OR l.district LIKE '%$search_escaped%')";
}

$sql .= " ORDER BY l.id DESC";
$listings = $conn->query($sql);

// Get stats
$total_listings = $conn->query("SELECT COUNT(*) as total FROM listings")->fetch_assoc()['total'];
$total_farmers = $conn->query("SELECT COUNT(DISTINCT user_id) as total FROM listings")->fetch_assoc()['total'];
$avg_price = $conn->query("SELECT AVG(price) as avg FROM listings")->fetch_assoc()['avg'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SokoShamba - Market</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

:root {
    --primary: #10b981;
    --primary-dark: #059669;
    --secondary: #3b82f6;
    --danger: #ef4444;
    --dark: #1f2937;
    --card: #ffffff;
    --text: #374151;
    --text-light: #6b7280;
    --border: #e5e7eb;
    --bg: #f3f4f6;
}

body {
    font-family: 'Inter', sans-serif;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    min-height: 100vh;
}

body.dark-mode {
    --card: #1f2937;
    --text: #f3f4f6;
    --text-light: #9ca3af;
    --border: #374151;
    --bg: #111827;
}

/* Navbar */
.navbar {
    background: rgba(255,255,255,0.95);
    backdrop-filter: blur(10px);
    padding: 0.75rem 2rem;
    position: sticky;
    top: 0;
    z-index: 100;
}

body.dark-mode .navbar {
    background: rgba(31,41,55,0.95);
}

.nav-container {
    max-width: 1400px;
    margin: 0 auto;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
}

.logo {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 1.2rem;
    font-weight: 800;
    background: linear-gradient(135deg, var(--primary), var(--secondary));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}

.nav-links {
    display: flex;
    gap: 1rem;
    align-items: center;
}

.nav-links a {
    text-decoration: none;
    color: var(--text);
    font-weight: 500;
    transition: 0.3s;
    font-size: 0.85rem;
}

.nav-links a:hover {
    color: var(--primary);
}

/* Hero */
.hero {
    background: linear-gradient(135deg, var(--primary), var(--secondary));
    padding: 2rem;
    text-align: center;
    color: white;
}

.hero h1 {
    font-size: 1.8rem;
    margin-bottom: 0.5rem;
}

.hero p {
    font-size: 0.9rem;
    opacity: 0.9;
}

/* Search */
.search-section {
    max-width: 1400px;
    margin: 1.5rem auto;
    padding: 0 1rem;
}

.search-box {
    background: var(--card);
    border-radius: 12px;
    padding: 0.5rem;
    display: flex;
    gap: 0.5rem;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.search-input {
    flex: 1;
    position: relative;
}

.search-input i {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--text-light);
    font-size: 0.9rem;
}

.search-input input {
    width: 100%;
    padding: 0.7rem 1rem 0.7rem 2.2rem;
    border: 1px solid var(--border);
    border-radius: 8px;
    font-size: 0.85rem;
    background: var(--bg);
    color: var(--text);
}

.search-btn {
    background: var(--primary);
    color: white;
    border: none;
    padding: 0 1.2rem;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 500;
    font-size: 0.85rem;
}

/* Stats */
.stats-grid {
    max-width: 1400px;
    margin: 1.5rem auto;
    padding: 0 1rem;
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 1rem;
}

.stat-card {
    background: var(--card);
    border-radius: 12px;
    padding: 0.8rem;
    text-align: center;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}

.stat-card i {
    font-size: 1.3rem;
    color: var(--primary);
    margin-bottom: 0.3rem;
}

.stat-number {
    font-size: 1.2rem;
    font-weight: 800;
    color: var(--primary);
}

.stat-label {
    font-size: 0.65rem;
    color: var(--text-light);
}

/* Product Grid */
.product-grid {
    max-width: 1400px;
    margin: 1.5rem auto;
    padding: 0 1rem;
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 1.2rem;
}

/* Product Card */
.product-card {
    background: var(--card);
    border-radius: 12px;
    overflow: hidden;
    transition: all 0.3s;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    display: flex;
    flex-direction: column;
}

.product-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(0,0,0,0.12);
}

.product-image {
    width: 100%;
    height: 160px;
    object-fit: cover;
    background: var(--bg);
}

.product-info {
    padding: 0.8rem;
}

/* Seller Info */
.seller-info {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 0.5rem;
}

.seller-avatar {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid var(--primary);
}

.seller-name {
    font-weight: 600;
    font-size: 0.8rem;
    color: var(--text);
}

.product-title {
    font-size: 0.9rem;
    font-weight: 700;
    color: var(--primary);
    margin-bottom: 0.3rem;
}

/* Product Details - Now with 3 columns */
.product-details-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin: 0.5rem 0;
    padding: 0.3rem 0;
    border-top: 1px solid var(--border);
    border-bottom: 1px solid var(--border);
    flex-wrap: wrap;
    gap: 0.3rem;
}

.detail-item {
    display: flex;
    align-items: center;
    gap: 5px;
    font-size: 0.7rem;
    color: var(--text);
}

.detail-item i {
    color: var(--primary);
    width: 14px;
    font-size: 0.7rem;
}

/* Location group for region and district */
.location-group {
    display: flex;
    flex-direction: column;
    gap: 0.2rem;
}

.location-item {
    display: flex;
    align-items: center;
    gap: 5px;
    font-size: 0.7rem;
    color: var(--text);
}

.location-item i {
    color: var(--primary);
    width: 14px;
    font-size: 0.7rem;
}

/* Price */
.product-price {
    font-size: 1rem;
    font-weight: 800;
    color: var(--primary);
    margin: 0.3rem 0;
}

/* Phone Display */
.phone-display {
    background: var(--bg);
    padding: 0.4rem;
    border-radius: 8px;
    margin: 0.3rem 0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 0.7rem;
}

.phone-number {
    font-family: monospace;
    font-weight: 600;
    color: var(--primary);
}

/* Action Buttons Row */
.action-buttons {
    display: flex;
    gap: 0.5rem;
    margin-top: 0.5rem;
}

/* WhatsApp Button */
.whatsapp-btn {
    flex: 2;
    background: #25D366;
    color: white;
    padding: 0.5rem;
    border-radius: 8px;
    text-align: center;
    text-decoration: none;
    font-weight: 600;
    font-size: 0.75rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    transition: all 0.3s;
}

.whatsapp-btn:hover {
    transform: translateY(-2px);
    filter: brightness(1.05);
}

/* Like Button */
.like-btn {
    flex: 1;
    background: var(--bg);
    border: 1px solid var(--border);
    padding: 0.5rem;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    font-size: 0.75rem;
    font-weight: 500;
    color: var(--text);
}

.like-btn:hover {
    transform: translateY(-2px);
}

.like-btn.liked {
    background: #fee2e2;
    border-color: var(--danger);
    color: var(--danger);
}

.like-btn.liked i {
    color: var(--danger);
}

.like-btn i {
    font-size: 0.85rem;
    color: var(--text-light);
}

.like-count {
    font-size: 0.7rem;
    font-weight: 600;
}

/* Footer */
.footer {
    background: rgba(0,0,0,0.85);
    color: white;
    text-align: center;
    padding: 1rem;
    margin-top: 2rem;
    font-size: 0.7rem;
}

/* Modal */
.modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.8);
    z-index: 1000;
    justify-content: center;
    align-items: center;
}

.modal-content {
    background: var(--card);
    border-radius: 16px;
    max-width: 500px;
    width: 90%;
    max-height: 85vh;
    overflow-y: auto;
}

.modal-header {
    padding: 1rem;
    border-bottom: 1px solid var(--border);
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-header h2 {
    font-size: 1.2rem;
    color: var(--primary);
}

.close-modal {
    background: none;
    border: none;
    font-size: 1.3rem;
    cursor: pointer;
    color: var(--text-light);
}

.modal-body {
    padding: 1rem;
}

.form-group {
    margin-bottom: 0.8rem;
}

.form-group label {
    display: block;
    margin-bottom: 0.3rem;
    font-size: 0.75rem;
    font-weight: 500;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 0.6rem;
    border: 1px solid var(--border);
    border-radius: 8px;
    font-size: 0.8rem;
    background: var(--bg);
    color: var(--text);
}

.submit-btn {
    background: var(--primary);
    color: white;
    border: none;
    padding: 0.7rem;
    border-radius: 8px;
    width: 100%;
    font-weight: 600;
    cursor: pointer;
}

/* Toast */
.toast {
    position: fixed;
    bottom: 1rem;
    right: 1rem;
    background: var(--card);
    padding: 0.6rem 1rem;
    border-radius: 8px;
    display: none;
    align-items: center;
    gap: 8px;
    z-index: 1000;
    font-size: 0.8rem;
    box-shadow: 0 2px 10px rgba(0,0,0,0.2);
}

.empty-state {
    text-align: center;
    padding: 2rem;
    background: var(--card);
    border-radius: 12px;
}

.empty-state i {
    font-size: 2.5rem;
    color: var(--primary);
    margin-bottom: 0.5rem;
}

/* Responsive */
@media (max-width: 640px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .product-grid {
        grid-template-columns: 1fr;
    }
    
    .navbar {
        padding: 0.75rem 1rem;
    }
    
    .nav-links span {
        display: none;
    }
    
    .hero h1 {
        font-size: 1.3rem;
    }
    
    .action-buttons {
        flex-direction: column;
    }
    
    .product-details-row {
        flex-direction: column;
        align-items: flex-start;
    }
}
</style>
</head>

<body>

<div class="navbar">
    <div class="nav-container">
        <div class="logo">
            <i class="fas fa-leaf"></i>
            <span>SokoShamba</span>
        </div>
        <div class="nav-links">
            <a href="dashboard.php"><i class="fas fa-home"></i><span> Home</span></a>
            <a href="profile.php"><i class="fas fa-user"></i><span> Profile</span></a>
            <a href="#" onclick="toggleDarkMode()"><i class="fas fa-moon"></i><span> Dark</span></a>
            <a href="#" onclick="openModal()" style="background: var(--primary); color: white; padding: 0.4rem 0.8rem; border-radius: 8px;"><i class="fas fa-plus"></i><span> Post</span></a>
        </div>
    </div>
</div>

<div class="hero">
    <h1><i class="fas fa-store"></i> SokoShamba Market</h1>
    <p>Fresh farm produce directly from farmers</p>
</div>

<!-- Search -->
<div class="search-section">
    <div class="search-box">
        <div class="search-input">
            <i class="fas fa-search"></i>
            <input type="text" id="searchInput" placeholder="Search crop, farmer, location or district..." value="<?= htmlspecialchars($search) ?>">
        </div>
        <button class="search-btn" onclick="performSearch()">Search</button>
    </div>
</div>

<!-- Stats -->
<div class="stats-grid">
    <div class="stat-card">
        <i class="fas fa-seedling"></i>
        <div class="stat-number"><?= $total_listings ?></div>
        <div class="stat-label">Listings</div>
    </div>
    <div class="stat-card">
        <i class="fas fa-users"></i>
        <div class="stat-number"><?= $total_farmers ?></div>
        <div class="stat-label">Farmers</div>
    </div>
    <div class="stat-card">
        <i class="fas fa-chart-line"></i>
        <div class="stat-number">TZS <?= number_format($avg_price, 0) ?></div>
        <div class="stat-label">Avg Price/KG</div>
    </div>
    <div class="stat-card">
        <i class="fas fa-truck"></i>
        <div class="stat-number">24/7</div>
        <div class="stat-label">Delivery</div>
    </div>
</div>

<!-- Product Grid -->
<div class="product-grid">
    <?php if($listings && $listings->num_rows > 0): ?>
        <?php while($row = $listings->fetch_assoc()): 
            $listing_id = $row['id'];
            $like_count = $likes_count[$listing_id] ?? 0;
            $is_liked = isset($user_likes[$listing_id]);
            // Get WhatsApp number
            $whatsapp_number = $row['whatsapp'] ?? $row['phone'] ?? '';
            $clean_whatsapp = preg_replace('/[^0-9]/', '', $whatsapp_number);
            if (strlen($clean_whatsapp) == 9) {
                $clean_whatsapp = '255' . $clean_whatsapp;
            } elseif (strlen($clean_whatsapp) == 10 && substr($clean_whatsapp, 0, 1) == '0') {
                $clean_whatsapp = '255' . substr($clean_whatsapp, 1);
            }
            $phone_number = $row['phone'] ?? 'Not provided';
            // Get district (if exists)
            $district_name = $row['district'] ?? '';
            $location_name = $row['location'] ?? '';
        ?>
        <div class="product-card" data-id="<?= $listing_id ?>">
            <img src="uploads/<?= htmlspecialchars($row['seller_image']) ?>" alt="<?= htmlspecialchars($row['crop_name']) ?>" class="product-image" onerror="this.src='uploads/default.png'">
            <div class="product-info">
                <!-- Seller info -->
                <div class="seller-info">
                    <img src="uploads/<?= htmlspecialchars($row['seller_image']) ?>" alt="Seller" class="seller-avatar" onerror="this.src='uploads/default.png'">
                    <div class="seller-name"><?= htmlspecialchars($row['full_name']) ?></div>
                </div>
                
                <!-- Crop name -->
                <div class="product-title">🌾 <?= htmlspecialchars($row['crop_name']) ?></div>
                
                <!-- Quantity and Location with District -->
                <div class="product-details-row">
                    <div class="detail-item">
                        <i class="fas fa-weight-hanging"></i>
                        <span><?= number_format($row['quantity']) ?> KG</span>
                    </div>
                    <div class="detail-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <span><?= htmlspecialchars($location_name) ?></span>
                    </div>
                    <?php if(!empty($district_name)): ?>
                    <div class="detail-item">
                        <i class="fas fa-city"></i>
                        <span><?= htmlspecialchars($district_name) ?></span>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Price -->
                <div class="product-price">
                    TZS <?= number_format($row['price']) ?> <span style="font-size: 0.7rem; font-weight: normal;">/KG</span>
                </div>
                
                <!-- Phone Number -->
                <div class="phone-display">
                    <span><i class="fas fa-phone"></i> Phone:</span>
                    <span class="phone-number"><?= htmlspecialchars($phone_number) ?></span>
                </div>
                
                <!-- Action Buttons -->
                <div class="action-buttons">
                    <!-- WhatsApp Button -->
                    <?php if(!empty($clean_whatsapp) && strlen($clean_whatsapp) >= 9): ?>
                    <a href="https://wa.me/<?= $clean_whatsapp ?>?text=Hello%20<?= urlencode($row['full_name']) ?>%2C%20I%27m%20interested%20in%20your%20<?= urlencode($row['crop_name']) ?>%20(%20<?= number_format($row['quantity']) ?>KG%20at%20TZS%20<?= number_format($row['price']) ?>%20per%20KG%20)<?= !empty($district_name) ? '%20located%20in%20' . urlencode($district_name) : '' ?>" target="_blank" class="whatsapp-btn">
                        <i class="fab fa-whatsapp"></i> WhatsApp
                    </a>
                    <?php else: ?>
                    <a href="https://wa.me/<?= $clean_whatsapp ?>" target="_blank" class="whatsapp-btn">
                        <i class="fab fa-whatsapp"></i> WhatsApp
                    </a>
                    <?php endif; ?>
                    
                    <!-- Like Button -->
                    <button class="like-btn <?= $is_liked ? 'liked' : '' ?>" onclick="toggleLike(this, <?= $listing_id ?>)">
                        <i class="fas fa-heart"></i>
                        <span class="like-count"><?= $like_count ?></span>
                    </button>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-box-open"></i>
            <h3>No listings found</h3>
            <p>Be the first to post an ad!</p>
            <button class="search-btn" onclick="openModal()" style="margin-top: 0.5rem;">Post Your Ad</button>
        </div>
    <?php endif; ?>
</div>

<!-- Post Modal -->
<div class="modal" id="postModal">
    <div class="modal-content">
        <div class="modal-header">
            <h2><i class="fas fa-plus-circle"></i> Post Advertisement</h2>
            <button class="close-modal" onclick="closeModal()">&times;</button>
        </div>
        <div class="modal-body">
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Crop Name</label>
                    <input type="text" name="crop" placeholder="e.g., Maize, Rice, Beans" required>
                </div>
                <div class="form-group">
                    <label>Quantity (KG)</label>
                    <input type="number" name="quantity" placeholder="Quantity in KG" required>
                </div>
                <div class="form-group">
                    <label>Price (TZS per KG)</label>
                    <input type="number" name="price" placeholder="Price per KG" required>
                </div>
                <div class="form-group">
                    <label>Region/Location</label>
                    <input type="text" name="location" placeholder="e.g., Dar es Salaam, Arusha" required>
                </div>
                <div class="form-group">
                    <label>District/Wilaya</label>
                    <input type="text" name="district" placeholder="e.g., Ilala, Kinondoni, Arusha City">
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="tel" name="phone" placeholder="Phone number" required>
                </div>
                <div class="form-group">
                    <label>WhatsApp Number</label>
                    <input type="tel" name="whatsapp" placeholder="WhatsApp number (same as phone if empty)">
                </div>
                <div class="form-group">
                    <label>Description (Optional)</label>
                    <textarea name="description" rows="2" placeholder="Describe your product..."></textarea>
                </div>
                <div class="form-group">
                    <label>Product Image</label>
                    <input type="file" name="image" accept="image/*">
                </div>
                <button type="submit" name="post_ad" class="submit-btn">Post Advertisement</button>
            </form>
        </div>
    </div>
</div>

<!-- Toast -->
<div class="toast" id="toast">
    <i class="fas fa-check-circle" style="color: var(--primary);"></i>
    <span id="toastMessage">Success!</span>
</div>

<footer class="footer">
    <p>© 2024 SokoShamba — Connect. Sell. Grow.</p>
</footer>

<script>
// Search function
function performSearch() {
    const searchTerm = document.getElementById('searchInput').value;
    let url = new URL(window.location.href);
    if (searchTerm) url.searchParams.set('search', searchTerm);
    else url.searchParams.delete('search');
    window.location.href = url;
}

// Live search
let searchTimeout;
const searchInput = document.getElementById('searchInput');
if (searchInput) {
    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(performSearch, 500);
    });
}

// Modal functions
function openModal() {
    document.getElementById('postModal').style.display = 'flex';
}

function closeModal() {
    document.getElementById('postModal').style.display = 'none';
}

// Dark mode
function toggleDarkMode() {
    document.body.classList.toggle('dark-mode');
    localStorage.setItem('darkMode', document.body.classList.contains('dark-mode'));
}

if (localStorage.getItem('darkMode') === 'true') {
    document.body.classList.add('dark-mode');
}

// Close modal on outside click
window.onclick = function(event) {
    const modal = document.getElementById('postModal');
    if (event.target === modal) closeModal();
}

// Toast notification
function showToast(message, isError = false) {
    const toast = document.getElementById('toast');
    const toastMessage = document.getElementById('toastMessage');
    const icon = toast.querySelector('i');
    
    toastMessage.textContent = message;
    if (isError) {
        icon.style.color = '#ef4444';
        icon.className = 'fas fa-exclamation-circle';
    } else {
        icon.style.color = '#10b981';
        icon.className = 'fas fa-check-circle';
    }
    
    toast.style.display = 'flex';
    setTimeout(() => {
        toast.style.display = 'none';
    }, 3000);
}

// Toggle Like Function
function toggleLike(button, listingId) {
    fetch('market.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'toggle_like=1&listing_id=' + listingId
    })
    .then(response => response.json())
    .then(data => {
        if (data.liked) {
            button.classList.add('liked');
            let countSpan = button.querySelector('.like-count');
            let currentCount = parseInt(countSpan.innerText) || 0;
            countSpan.innerText = currentCount + 1;
            showToast('❤️ You liked this product!');
        } else {
            button.classList.remove('liked');
            let countSpan = button.querySelector('.like-count');
            let currentCount = parseInt(countSpan.innerText) || 0;
            countSpan.innerText = Math.max(0, currentCount - 1);
            showToast('💔 You removed your like');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Failed to process like', true);
    });
}

// Show success toast on page load
<?php if(isset($_GET['success'])): ?>
showToast('Advertisement posted successfully! 🎉');
<?php endif; ?>

// Animate stats numbers
function animateNumbers() {
    document.querySelectorAll('.stat-number').forEach(el => {
        const text = el.innerText;
        const final = parseInt(text.replace(/[^0-9]/g, ''));
        if (!isNaN(final) && final > 0) {
            let current = 0;
            const interval = setInterval(() => {
                current += Math.ceil(final / 30);
                if (current >= final) {
                    if (text.includes('TZS')) {
                        el.innerText = 'TZS ' + final.toLocaleString();
                    } else {
                        el.innerText = final.toLocaleString();
                    }
                    clearInterval(interval);
                } else {
                    if (text.includes('TZS')) {
                        el.innerText = 'TZS ' + current.toLocaleString();
                    } else {
                        el.innerText = current.toLocaleString();
                    }
                }
            }, 30);
        }
    });
}
animateNumbers();

// Auto-add district column if not exists
<?php if(!$has_district): ?>
fetch('add_district_column.php');
<?php endif; ?>
</script>

</body>
</html>