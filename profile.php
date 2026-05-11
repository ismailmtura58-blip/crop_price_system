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

// Check if users table exists
$table_check = $conn->query("SHOW TABLES LIKE 'users'");
if ($table_check->num_rows == 0) {
    die("Error: Users table does not exist. Please run the database setup.");
}

// Fetch user data with error handling
$user_query = $conn->prepare("SELECT * FROM users WHERE id = ?");
if (!$user_query) {
    die("Error preparing query: " . $conn->error);
}
$user_query->bind_param("i", $user_id);
$user_query->execute();
$user_result = $user_query->get_result();
$user = $user_result->fetch_assoc();

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// Check if listings table exists
$listings_check = $conn->query("SHOW TABLES LIKE 'listings'");
$has_listings_table = ($listings_check->num_rows > 0);

// Fetch user listings if table exists
$user_listings = null;
$total_listings = 0;
if ($has_listings_table) {
    $listings_query = $conn->prepare("SELECT * FROM listings WHERE user_id = ? ORDER BY id DESC");
    if ($listings_query) {
        $listings_query->bind_param("i", $user_id);
        $listings_query->execute();
        $user_listings = $listings_query->get_result();
        $total_listings = $user_listings->num_rows;
    }
}

// Check if likes table exists
$likes_check = $conn->query("SHOW TABLES LIKE 'likes'");
$has_likes_table = ($likes_check->num_rows > 0);

// Fetch interested buyers if likes table exists
$interested_buyers = null;
$total_likes = 0;
if ($has_likes_table) {
    $likes_query = $conn->prepare("
        SELECT l.*, u.full_name, u.email, u.phone, li.crop_name, li.price, li.seller_image 
        FROM likes l 
        JOIN users u ON u.id = l.buyer_id 
        JOIN listings li ON li.id = l.listing_id 
        WHERE li.user_id = ? 
        ORDER BY l.created_at DESC
    ");
    if ($likes_query) {
        $likes_query->bind_param("i", $user_id);
        $likes_query->execute();
        $interested_buyers = $likes_query->get_result();
        $total_likes = $interested_buyers->num_rows;
    }
}

// Get total views
$total_views = 0;
if ($has_listings_table) {
    $views_result = $conn->query("SELECT SUM(views) as total FROM listings WHERE user_id = $user_id");
    if ($views_result) {
        $total_views = $views_result->fetch_assoc()['total'] ?? 0;
    }
}

// Handle profile update
if (isset($_POST['update_profile'])) {
    $full_name = $conn->real_escape_string($_POST['full_name']);
    $email = $conn->real_escape_string($_POST['email']);
    $phone = $conn->real_escape_string($_POST['phone']);
    $location = $conn->real_escape_string($_POST['location']);
    $bio = $conn->real_escape_string($_POST['bio']);
    
    $profile_image = $user['profile_image'] ?? 'default-avatar.png';
    if (!empty($_FILES['profile_image']['name'])) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ext = strtolower(pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            if (!file_exists('uploads/profiles/')) {
                mkdir('uploads/profiles/', 0777, true);
            }
            $profile_image = time() . "_" . uniqid() . "." . $ext;
            move_uploaded_file($_FILES['profile_image']['tmp_name'], "uploads/profiles/" . $profile_image);
        }
    }
    
    $update_query = $conn->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, location = ?, bio = ?, profile_image = ? WHERE id = ?");
    if ($update_query) {
        $update_query->bind_param("ssssssi", $full_name, $email, $phone, $location, $bio, $profile_image, $user_id);
        if ($update_query->execute()) {
            $_SESSION['success'] = "Profile updated!";
            header("Location: profile.php");
            exit();
        }
    }
}

// Handle password change
if (isset($_POST['change_password'])) {
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];
    
    $pass_query = $conn->prepare("SELECT password FROM users WHERE id = ?");
    if ($pass_query) {
        $pass_query->bind_param("i", $user_id);
        $pass_query->execute();
        $stored = $pass_query->get_result()->fetch_assoc()['password'];
        
        if (password_verify($current, $stored)) {
            if ($new === $confirm) {
                $hashed = password_hash($new, PASSWORD_DEFAULT);
                $update_pass = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                if ($update_pass) {
                    $update_pass->bind_param("si", $hashed, $user_id);
                    if ($update_pass->execute()) {
                        $_SESSION['success'] = "Password changed!";
                        header("Location: profile.php");
                        exit();
                    }
                }
            } else {
                $pass_error = "Passwords don't match";
            }
        } else {
            $pass_error = "Wrong password";
        }
    }
}

// Create likes table if it doesn't exist
if (!$has_likes_table) {
    $create_likes = "CREATE TABLE IF NOT EXISTS `likes` (
        `id` INT PRIMARY KEY AUTO_INCREMENT,
        `listing_id` INT NOT NULL,
        `buyer_id` INT NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY `unique_like` (`listing_id`, `buyer_id`),
        FOREIGN KEY (`listing_id`) REFERENCES `listings`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`buyer_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
    )";
    $conn->query($create_likes);
}

// Add views column if it doesn't exist
if ($has_listings_table) {
    $check_column = $conn->query("SHOW COLUMNS FROM listings LIKE 'views'");
    if ($check_column->num_rows == 0) {
        $conn->query("ALTER TABLE listings ADD COLUMN views INT DEFAULT 0");
    }
}

$success = $_SESSION['success'] ?? '';
unset($_SESSION['success']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Dashboard - SokoShamba</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

:root {
    --primary: #10b981;
    --primary-dark: #059669;
    --primary-light: #34d399;
    --secondary: #3b82f6;
    --purple: #8b5cf6;
    --pink: #ec4899;
    --orange: #f59e0b;
    --red: #ef4444;
    --dark: #0f172a;
    --card: #ffffff;
    --text: #1e293b;
    --text-light: #64748b;
    --border: #e2e8f0;
    --bg: #f8fafc;
}

body {
    font-family: 'Inter', sans-serif;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    min-height: 100vh;
}

body.dark-mode {
    --dark: #ffffff;
    --card: #1e293b;
    --text: #f1f5f9;
    --text-light: #94a3b8;
    --border: #334155;
    --bg: #0f172a;
}

/* Navbar */
.navbar {
    background: rgba(255,255,255,0.98);
    backdrop-filter: blur(10px);
    padding: 0.8rem 2rem;
    position: sticky;
    top: 0;
    z-index: 100;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

body.dark-mode .navbar {
    background: rgba(30,41,59,0.98);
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
    font-size: 1.3rem;
    font-weight: 800;
    background: linear-gradient(135deg, var(--primary), var(--secondary));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}

.nav-links {
    display: flex;
    gap: 1.5rem;
    align-items: center;
    flex-wrap: wrap;
}

.nav-links a {
    text-decoration: none;
    color: var(--text);
    font-weight: 500;
    transition: 0.3s;
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 0.9rem;
}

.nav-links a:hover {
    color: var(--primary);
}

/* Container */
.container {
    max-width: 1400px;
    margin: 1.5rem auto;
    padding: 0 1.5rem;
}

/* Hero Section */
.hero-section {
    background: linear-gradient(135deg, var(--primary), var(--secondary));
    border-radius: 24px;
    padding: 2rem;
    margin-bottom: 2rem;
    color: white;
    position: relative;
    overflow: hidden;
}

.hero-section::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, rgba(255,255,255,0.1) 1px, transparent 1px);
    background-size: 50px 50px;
    animation: move 20s linear infinite;
}

@keyframes move {
    0% { transform: translate(0, 0); }
    100% { transform: translate(50px, 50px); }
}

.hero-content {
    position: relative;
    z-index: 1;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1.5rem;
}

.hero-left h1 {
    font-size: 1.8rem;
    margin-bottom: 0.5rem;
}

.hero-left p {
    opacity: 0.9;
}

.hero-stats {
    display: flex;
    gap: 2rem;
}

.hero-stat {
    text-align: center;
}

.hero-stat .number {
    font-size: 1.5rem;
    font-weight: 800;
}

.hero-stat .label {
    font-size: 0.75rem;
    opacity: 0.8;
}

/* Profile Card */
.profile-card {
    background: var(--card);
    border-radius: 20px;
    padding: 1.5rem;
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 1.5rem;
    flex-wrap: wrap;
    box-shadow: 0 4px 15px rgba(0,0,0,0.05);
}

.avatar {
    position: relative;
}

.avatar-img {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    object-fit: cover;
    border: 3px solid var(--primary);
}

.camera-btn {
    position: absolute;
    bottom: 0;
    right: 0;
    background: var(--primary);
    width: 28px;
    height: 28px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: 0.3s;
}

.profile-details h2 {
    font-size: 1.3rem;
    color: var(--primary);
}

.profile-details p {
    color: var(--text-light);
    font-size: 0.8rem;
    margin: 0.2rem 0;
}

/* Stats Grid */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 1rem;
    margin-bottom: 1.5rem;
}

.stat-card {
    background: var(--card);
    border-radius: 16px;
    padding: 1rem;
    text-align: center;
    transition: all 0.3s;
}

.stat-card:hover {
    transform: translateY(-3px);
}

.stat-card i {
    font-size: 1.8rem;
    margin-bottom: 0.5rem;
}

.stat-card .value {
    font-size: 1.3rem;
    font-weight: 800;
    color: var(--primary);
}

.stat-card .label {
    font-size: 0.7rem;
    color: var(--text-light);
}

/* Section Title */
.section-title {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
    flex-wrap: wrap;
    gap: 0.5rem;
}

.section-title h3 {
    font-size: 1.1rem;
    color: var(--text);
}

.section-title a {
    color: var(--primary);
    text-decoration: none;
    font-size: 0.8rem;
}

/* Products Grid */
.products-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 1rem;
    margin-bottom: 2rem;
}

.product-card {
    background: var(--card);
    border-radius: 16px;
    overflow: hidden;
    transition: all 0.3s;
}

.product-card:hover {
    transform: translateY(-3px);
}

.product-img {
    width: 100%;
    height: 150px;
    object-fit: cover;
}

.product-info {
    padding: 0.8rem;
}

.product-name {
    font-weight: 700;
    color: var(--primary);
    font-size: 0.9rem;
}

.product-details {
    font-size: 0.7rem;
    color: var(--text-light);
    margin: 0.3rem 0;
    display: flex;
    justify-content: space-between;
}

/* Buyers Table */
.buyers-table {
    background: var(--card);
    border-radius: 16px;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th, td {
    padding: 0.8rem;
    text-align: left;
    border-bottom: 1px solid var(--border);
}

th {
    background: var(--bg);
    font-weight: 600;
    font-size: 0.8rem;
    color: var(--text);
}

td {
    font-size: 0.8rem;
    color: var(--text);
}

.buyer-avatar {
    width: 35px;
    height: 35px;
    border-radius: 50%;
    object-fit: cover;
}

.whatsapp-btn {
    background: #25D366;
    color: white;
    padding: 0.3rem 0.8rem;
    border-radius: 20px;
    text-decoration: none;
    font-size: 0.7rem;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

/* Tabs */
.tabs {
    display: flex;
    gap: 0.5rem;
    margin-bottom: 1.5rem;
    flex-wrap: wrap;
}

.tab-btn {
    background: var(--card);
    border: none;
    padding: 0.5rem 1.2rem;
    border-radius: 30px;
    font-weight: 500;
    cursor: pointer;
    transition: 0.3s;
    color: var(--text);
    font-size: 0.8rem;
}

.tab-btn.active {
    background: var(--primary);
    color: white;
}

.tab-content {
    display: none;
    animation: fade 0.3s;
}

.tab-content.active {
    display: block;
}

@keyframes fade {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Forms */
.form-group {
    margin-bottom: 1rem;
}

.form-group label {
    display: block;
    margin-bottom: 0.3rem;
    font-weight: 500;
    font-size: 0.8rem;
    color: var(--text);
}

.form-group input,
.form-group textarea {
    width: 100%;
    padding: 0.7rem;
    border: 1px solid var(--border);
    border-radius: 12px;
    font-size: 0.85rem;
    background: var(--bg);
    color: var(--text);
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
}

.btn {
    padding: 0.6rem 1.2rem;
    border: none;
    border-radius: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.3s;
    font-size: 0.8rem;
}

.btn-primary {
    background: var(--primary);
    color: white;
}

.btn-primary:hover {
    background: var(--primary-dark);
}

.empty-state {
    text-align: center;
    padding: 2rem;
    background: var(--card);
    border-radius: 16px;
}

.empty-state i {
    font-size: 3rem;
    color: var(--primary);
    margin-bottom: 0.5rem;
}

/* Alert */
.alert {
    background: var(--card);
    border-left: 3px solid var(--primary);
    padding: 0.8rem;
    border-radius: 12px;
    margin-bottom: 1rem;
    font-size: 0.8rem;
}

/* Footer */
.footer {
    text-align: center;
    padding: 1rem;
    color: white;
    font-size: 0.7rem;
    margin-top: 2rem;
}

/* Responsive */
@media (max-width: 768px) {
    .navbar {
        padding: 0.8rem 1rem;
    }
    
    .nav-links span {
        display: none;
    }
    
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .hero-stats {
        gap: 1rem;
    }
    
    .hero-stat .number {
        font-size: 1rem;
    }
    
    th, td {
        padding: 0.5rem;
        font-size: 0.7rem;
    }
    
    .whatsapp-btn {
        padding: 0.2rem 0.5rem;
        font-size: 0.6rem;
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
            <a href="dashboard.php"><i class="fas fa-home"></i><span>Home</span></a>
            <a href="market.php"><i class="fas fa-store"></i><span>Market</span></a>
            <a href="#" onclick="toggleDarkMode()"><i class="fas fa-moon"></i><span>Dark</span></a>
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i><span>Exit</span></a>
        </div>
    </div>
</div>

<div class="container">
    <?php if($success): ?>
        <div class="alert"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    
    <!-- Hero Section -->
    <div class="hero-section">
        <div class="hero-content">
            <div class="hero-left">
                <h1>Welcome back, <?= htmlspecialchars($user['full_name']) ?>!</h1>
                <p>Your farming business is growing</p>
            </div>
            <div class="hero-stats">
                <div class="hero-stat">
                    <div class="number"><?= $total_listings ?></div>
                    <div class="label">Products</div>
                </div>
                <div class="hero-stat">
                    <div class="number"><?= $total_likes ?></div>
                    <div class="label">Interests</div>
                </div>
                <div class="hero-stat">
                    <div class="number"><?= $total_views ?></div>
                    <div class="label">Views</div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Profile Card -->
    <div class="profile-card">
        <div class="avatar">
            <?php $avatar = !empty($user['profile_image']) ? $user['profile_image'] : 'default-avatar.png'; ?>
            <img src="uploads/profiles/<?= htmlspecialchars($avatar) ?>" class="avatar-img" id="avatarPreview">
            <div class="camera-btn" onclick="document.getElementById('photoFile').click()">
                <i class="fas fa-camera" style="font-size: 12px; color: white;"></i>
            </div>
            <input type="file" id="photoFile" style="display:none" accept="image/*">
        </div>
        <div class="profile-details">
            <h2><?= htmlspecialchars($user['full_name']) ?></h2>
            <p><i class="fas fa-envelope"></i> <?= htmlspecialchars($user['email']) ?></p>
            <p><i class="fas fa-phone"></i> <?= htmlspecialchars($user['phone'] ?? 'Add phone number') ?></p>
            <p><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($user['location'] ?? 'Add location') ?></p>
        </div>
    </div>
    
    <!-- Quick Stats -->
    <div class="stats-grid">
        <div class="stat-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
            <i class="fas fa-chart-line"></i>
            <div class="value">+<?= rand(15, 45) ?>%</div>
            <div class="label">Growth this month</div>
        </div>
        <div class="stat-card">
            <i class="fas fa-eye"></i>
            <div class="value"><?= $total_views ?></div>
            <div class="label">Total Views</div>
        </div>
        <div class="stat-card">
            <i class="fas fa-heart" style="color: #ec4899;"></i>
            <div class="value"><?= $total_likes ?></div>
            <div class="label">Interested Buyers</div>
        </div>
        <div class="stat-card">
            <i class="fas fa-calendar"></i>
            <div class="value">Member</div>
            <div class="label"><?= date('M Y', strtotime($user['created_at'] ?? 'now')) ?></div>
        </div>
    </div>
    
    <!-- My Products Section -->
    <div class="section-title">
        <h3><i class="fas fa-box"></i> My Products (<?= $total_listings ?>)</h3>
        <a href="market.php"><i class="fas fa-plus"></i> Add New Product</a>
    </div>
    
    <?php if($user_listings && $user_listings->num_rows > 0): ?>
        <div class="products-grid">
            <?php while($product = $user_listings->fetch_assoc()): ?>
                <div class="product-card">
                    <img src="uploads/<?= htmlspecialchars($product['seller_image']) ?>" class="product-img">
                    <div class="product-info">
                        <div class="product-name"><?= htmlspecialchars($product['crop_name']) ?></div>
                        <div class="product-details">
                            <span><i class="fas fa-weight-hanging"></i> <?= number_format($product['quantity']) ?> KG</span>
                            <span><i class="fas fa-tag"></i> TZS <?= number_format($product['price']) ?></span>
                        </div>
                        <div class="product-details">
                            <span><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($product['location']) ?></span>
                            <span><i class="fas fa-eye"></i> <?= $product['views'] ?? 0 ?> views</span>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-box-open"></i>
            <p>No products yet</p>
            <a href="market.php" class="btn btn-primary" style="margin-top: 0.5rem;">Post Your First Product</a>
        </div>
    <?php endif; ?>
    
    <!-- Interested Buyers Section -->
    <div class="section-title">
        <h3><i class="fas fa-users"></i> Interested Buyers (<?= $total_likes ?>)</h3>
    </div>
    
    <?php if($interested_buyers && $interested_buyers->num_rows > 0): ?>
        <div class="buyers-table">
            <table>
                <thead>
                    <tr>
                        <th>Buyer</th>
                        <th>Product</th>
                        <th>Price</th>
                        <th>Contact</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($buyer = $interested_buyers->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <img src="uploads/profiles/default-avatar.png" class="buyer-avatar">
                                    <div>
                                        <strong><?= htmlspecialchars($buyer['full_name']) ?></strong>
                                    </div>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($buyer['crop_name']) ?></td>
                            <td>TZS <?= number_format($buyer['price']) ?></td>
                            <td>
                                <div style="font-size: 0.7rem;">
                                    <div><i class="fas fa-envelope"></i> <?= htmlspecialchars($buyer['email']) ?></div>
                                    <div><i class="fas fa-phone"></i> <?= htmlspecialchars($buyer['phone'] ?? 'N/A') ?></div>
                                </div>
                            </td>
                            <td><?= date('M d, Y', strtotime($buyer['created_at'])) ?></td>
                            <td>
                                <a href="https://wa.me/<?= $buyer['phone'] ?>?text=Hello%20<?= urlencode($buyer['full_name']) ?>%2C%20Thank%20you%20for%20your%20interest%20in%20my%20<?= urlencode($buyer['crop_name']) ?>%20on%20SokoShamba" target="_blank" class="whatsapp-btn">
                                    <i class="fab fa-whatsapp"></i> Chat
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-user-friends"></i>
            <p>No interested buyers yet</p>
            <p style="font-size: 0.7rem;">When buyers like your products, they'll appear here</p>
        </div>
    <?php endif; ?>
    
    <!-- Settings Tabs -->
    <div class="section-title" style="margin-top: 2rem;">
        <h3><i class="fas fa-cog"></i> Account Settings</h3>
    </div>
    
    <div class="tabs">
        <button class="tab-btn active" onclick="switchTab('info')"><i class="fas fa-user"></i> Profile</button>
        <button class="tab-btn" onclick="switchTab('security')"><i class="fas fa-lock"></i> Security</button>
    </div>
    
    <!-- Profile Info Tab -->
    <div id="info-tab" class="tab-content active">
        <form method="POST" enctype="multipart/form-data">
            <div class="form-row">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" value="<?= htmlspecialchars($user['full_name']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Phone</label>
                    <input type="tel" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Location</label>
                    <input type="text" name="location" value="<?= htmlspecialchars($user['location'] ?? '') ?>">
                </div>
            </div>
            <div class="form-group">
                <label>Bio</label>
                <textarea name="bio" rows="3" placeholder="Tell buyers about yourself..."><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
            </div>
            <button type="submit" name="update_profile" class="btn btn-primary">Save Changes</button>
        </form>
    </div>
    
    <!-- Security Tab -->
    <div id="security-tab" class="tab-content">
        <form method="POST">
            <div class="form-group">
                <label>Current Password</label>
                <input type="password" name="current_password" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="new_password" required>
                </div>
                <div class="form-group">
                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password" required>
                </div>
            </div>
            <button type="submit" name="change_password" class="btn btn-primary">Change Password</button>
        </form>
    </div>
</div>

<footer class="footer">
    <p>© 2024 SokoShamba — Grow Your Farming Business</p>
</footer>

<script>
function switchTab(tab) {
    document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    const targetTab = document.getElementById(`${tab}-tab`);
    if (targetTab) targetTab.classList.add('active');
    if (event && event.target) {
        event.target.classList.add('active');
    }
}

function toggleDarkMode() {
    document.body.classList.toggle('dark-mode');
    localStorage.setItem('darkMode', document.body.classList.contains('dark-mode'));
}

if (localStorage.getItem('darkMode') === 'true') {
    document.body.classList.add('dark-mode');
}

// Photo upload
document.getElementById('photoFile')?.addEventListener('change', function(e) {
    if (e.target.files && e.target.files[0]) {
        const file = e.target.files[0];
        const formData = new FormData();
        formData.append('profile_image', file);
        
        const reader = new FileReader();
        reader.onload = function(ev) {
            const avatarPreview = document.getElementById('avatarPreview');
            if (avatarPreview) avatarPreview.src = ev.target.result;
        };
        reader.readAsDataURL(file);
        
        fetch('upload-profile-photo.php', {
            method: 'POST',
            body: formData
        }).then(res => res.json()).then(data => {
            if (data.success) location.reload();
        }).catch(err => console.log('Upload error:', err));
    }
});

// Animate numbers
document.querySelectorAll('.stat-card .value, .hero-stat .number').forEach(el => {
    const text = el.innerText;
    const isPercentage = text.includes('%');
    const final = parseInt(text);
    
    if (!isNaN(final) && !isPercentage && final > 0) {
        let current = 0;
        const interval = setInterval(() => {
            current += Math.ceil(final / 30);
            if (current >= final) {
                el.innerText = final.toLocaleString();
                clearInterval(interval);
            } else {
                el.innerText = current.toLocaleString();
            }
        }, 30);
    }
});
</script>

</body>
</html>