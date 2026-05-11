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

// Fetch user data
$user_query = $conn->prepare("SELECT * FROM users WHERE id = ?");
$user_query->bind_param("i", $user_id);
$user_query->execute();
$user = $user_query->get_result()->fetch_assoc();

// Create security_logs table if not exists
$conn->query("CREATE TABLE IF NOT EXISTS `security_logs` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `user_id` INT NOT NULL,
    `action` VARCHAR(100) NOT NULL,
    `ip_address` VARCHAR(45) NOT NULL,
    `user_agent` TEXT,
    `location` VARCHAR(255),
    `status` VARCHAR(20) DEFAULT 'success',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
)");

// Create user_sessions table if not exists
$conn->query("CREATE TABLE IF NOT EXISTS `user_sessions` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `user_id` INT NOT NULL,
    `session_token` VARCHAR(255) NOT NULL,
    `ip_address` VARCHAR(45) NOT NULL,
    `user_agent` TEXT,
    `device_type` VARCHAR(50),
    `is_active` BOOLEAN DEFAULT TRUE,
    `last_activity` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
)");

// Create two_factor_auth table if not exists
$conn->query("CREATE TABLE IF NOT EXISTS `two_factor_auth` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `user_id` INT NOT NULL,
    `secret_key` VARCHAR(255),
    `backup_codes` TEXT,
    `is_enabled` BOOLEAN DEFAULT FALSE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
)");

// Handle password change
if (isset($_POST['change_password'])) {
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];
    
    $pass_query = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $pass_query->bind_param("i", $user_id);
    $pass_query->execute();
    $stored = $pass_query->get_result()->fetch_assoc()['password'];
    
    if (password_verify($current, $stored)) {
        if ($new === $confirm && strlen($new) >= 8) {
            $hashed = password_hash($new, PASSWORD_DEFAULT);
            $update_pass = $conn->prepare("UPDATE users SET password = ?, password_changed_at = NOW() WHERE id = ?");
            $update_pass->bind_param("si", $hashed, $user_id);
            if ($update_pass->execute()) {
                // Log the password change
                $log = $conn->prepare("INSERT INTO security_logs (user_id, action, ip_address, user_agent) VALUES (?, 'password_changed', ?, ?)");
                $ip = $_SERVER['REMOTE_ADDR'];
                $agent = $_SERVER['HTTP_USER_AGENT'];
                $log->bind_param("iss", $user_id, $ip, $agent);
                $log->execute();
                
                $_SESSION['success'] = "Password changed successfully!";
                header("Location: security.php");
                exit();
            }
        } else {
            $error = "Password must be at least 8 characters and match";
        }
    } else {
        $error = "Current password is incorrect";
    }
}

// Handle email change request
if (isset($_POST['change_email'])) {
    $new_email = filter_var($_POST['new_email'], FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'];
    
    if ($new_email) {
        $pass_query = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $pass_query->bind_param("i", $user_id);
        $pass_query->execute();
        $stored = $pass_query->get_result()->fetch_assoc()['password'];
        
        if (password_verify($password, $stored)) {
            // Check if email already exists
            $check = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $check->bind_param("si", $new_email, $user_id);
            $check->execute();
            if ($check->get_result()->num_rows == 0) {
                $update = $conn->prepare("UPDATE users SET email = ?, email_verified = FALSE WHERE id = ?");
                $update->bind_param("si", $new_email, $user_id);
                if ($update->execute()) {
                    // Send verification email logic here
                    $_SESSION['success'] = "Email updated! Please verify your new email.";
                    header("Location: security.php");
                    exit();
                }
            } else {
                $error = "Email already in use";
            }
        } else {
            $error = "Incorrect password";
        }
    } else {
        $error = "Invalid email address";
    }
}

// Handle 2FA toggle
if (isset($_POST['toggle_2fa'])) {
    $action = $_POST['2fa_action'];
    $password = $_POST['password'];
    
    $pass_query = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $pass_query->bind_param("i", $user_id);
    $pass_query->execute();
    $stored = $pass_query->get_result()->fetch_assoc()['password'];
    
    if (password_verify($password, $stored)) {
        if ($action == 'enable') {
            // Generate 2FA secret
            $secret = bin2hex(random_bytes(20));
            $backup_codes = [];
            for ($i = 0; $i < 8; $i++) {
                $backup_codes[] = bin2hex(random_bytes(4));
            }
            $codes_json = json_encode($backup_codes);
            
            $check = $conn->prepare("SELECT id FROM two_factor_auth WHERE user_id = ?");
            $check->bind_param("i", $user_id);
            $check->execute();
            if ($check->get_result()->num_rows > 0) {
                $update = $conn->prepare("UPDATE two_factor_auth SET secret_key = ?, backup_codes = ?, is_enabled = TRUE WHERE user_id = ?");
                $update->bind_param("ssi", $secret, $codes_json, $user_id);
                $update->execute();
            } else {
                $insert = $conn->prepare("INSERT INTO two_factor_auth (user_id, secret_key, backup_codes, is_enabled) VALUES (?, ?, ?, TRUE)");
                $insert->bind_param("iss", $user_id, $secret, $codes_json);
                $insert->execute();
            }
            $_SESSION['success'] = "2FA enabled! Save your backup codes.";
        } else {
            $update = $conn->prepare("UPDATE two_factor_auth SET is_enabled = FALSE WHERE user_id = ?");
            $update->bind_param("i", $user_id);
            $update->execute();
            $_SESSION['success'] = "2FA disabled";
        }
        header("Location: security.php");
        exit();
    } else {
        $error = "Incorrect password";
    }
}

// Handle session termination
if (isset($_GET['terminate_session']) && isset($_GET['session_id'])) {
    $session_id = $_GET['session_id'];
    $terminate = $conn->prepare("DELETE FROM user_sessions WHERE id = ? AND user_id = ?");
    $terminate->bind_param("ii", $session_id, $user_id);
    $terminate->execute();
    header("Location: security.php");
    exit();
}

// Terminate all other sessions
if (isset($_POST['terminate_all'])) {
    $password = $_POST['password'];
    $pass_query = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $pass_query->bind_param("i", $user_id);
    $pass_query->execute();
    $stored = $pass_query->get_result()->fetch_assoc()['password'];
    
    if (password_verify($password, $stored)) {
        $current_session = session_id();
        $terminate = $conn->prepare("DELETE FROM user_sessions WHERE user_id = ? AND session_token != ?");
        $terminate->bind_param("is", $user_id, $current_session);
        $terminate->execute();
        $_SESSION['success'] = "All other sessions terminated";
        header("Location: security.php");
        exit();
    } else {
        $error = "Incorrect password";
    }
}

// Fetch security logs
$logs_query = $conn->prepare("SELECT * FROM security_logs WHERE user_id = ? ORDER BY created_at DESC LIMIT 20");
$logs_query->bind_param("i", $user_id);
$logs_query->execute();
$security_logs = $logs_query->get_result();

// Fetch active sessions
$sessions_query = $conn->prepare("SELECT * FROM user_sessions WHERE user_id = ? AND is_active = TRUE ORDER BY last_activity DESC");
$sessions_query->bind_param("i", $user_id);
$sessions_query->execute();
$active_sessions = $sessions_query->get_result();

// Fetch 2FA status
$twofa_query = $conn->prepare("SELECT * FROM two_factor_auth WHERE user_id = ?");
$twofa_query->bind_param("i", $user_id);
$twofa_query->execute();
$twofa = $twofa_query->get_result()->fetch_assoc();
$twofa_enabled = $twofa && $twofa['is_enabled'];

$success = $_SESSION['success'] ?? '';
$error = $error ?? '';
unset($_SESSION['success']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Security Center - SokoShamba</title>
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
    --secondary: #3b82f6;
    --danger: #ef4444;
    --warning: #f59e0b;
    --success: #22c55e;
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
    --card: #1e293b;
    --text: #f1f5f9;
    --text-light: #94a3b8;
    --border: #334155;
    --bg: #0f172a;
}

/* Navbar */
.navbar {
    background: rgba(255, 255, 255, 0.98);
    backdrop-filter: blur(10px);
    padding: 0.8rem 2rem;
    position: sticky;
    top: 0;
    z-index: 1000;
}

body.dark-mode .navbar {
    background: rgba(30, 41, 59, 0.98);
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

.security-score {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-top: 1rem;
}

.score-circle {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: rgba(255,255,255,0.2);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    font-weight: 800;
}

/* Stats Grid */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 1rem;
    margin-bottom: 2rem;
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

/* Security Cards Grid */
.security-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.security-card {
    background: var(--card);
    border-radius: 20px;
    padding: 1.5rem;
}

.card-header {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid var(--border);
}

.card-header i {
    font-size: 1.8rem;
    color: var(--primary);
}

.card-header h3 {
    font-size: 1.2rem;
    color: var(--text);
}

/* Form Styles */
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

.form-group input {
    width: 100%;
    padding: 0.7rem;
    border: 1px solid var(--border);
    border-radius: 12px;
    font-size: 0.85rem;
    background: var(--bg);
    color: var(--text);
}

.form-group input:focus {
    outline: none;
    border-color: var(--primary);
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

.btn-danger {
    background: var(--danger);
    color: white;
}

.btn-warning {
    background: var(--warning);
    color: white;
}

/* Activity Table */
.activity-table {
    background: var(--card);
    border-radius: 16px;
    overflow-x: auto;
    margin-bottom: 2rem;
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

.status-badge {
    display: inline-block;
    padding: 0.2rem 0.5rem;
    border-radius: 20px;
    font-size: 0.7rem;
}

.status-success {
    background: rgba(34, 197, 94, 0.2);
    color: var(--success);
}

.status-failed {
    background: rgba(239, 68, 68, 0.2);
    color: var(--danger);
}

/* Session Cards */
.sessions-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 1rem;
    margin-bottom: 2rem;
}

.session-card {
    background: var(--card);
    border-radius: 16px;
    padding: 1rem;
    display: flex;
    align-items: center;
    gap: 1rem;
}

.session-icon {
    width: 50px;
    height: 50px;
    background: var(--bg);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.session-icon i {
    font-size: 1.5rem;
    color: var(--primary);
}

.session-info {
    flex: 1;
}

.session-device {
    font-weight: 600;
    font-size: 0.9rem;
    color: var(--text);
}

.session-details {
    font-size: 0.7rem;
    color: var(--text-light);
}

.session-current {
    background: var(--primary);
    color: white;
}

.session-current .session-device,
.session-current .session-details {
    color: white;
}

.terminate-btn {
    background: none;
    border: none;
    color: var(--danger);
    cursor: pointer;
    font-size: 1rem;
}

/* Alert */
.alert {
    padding: 0.8rem;
    border-radius: 12px;
    margin-bottom: 1rem;
    font-size: 0.8rem;
}

.alert-success {
    background: rgba(34, 197, 94, 0.2);
    border-left: 3px solid var(--success);
    color: var(--success);
}

.alert-danger {
    background: rgba(239, 68, 68, 0.2);
    border-left: 3px solid var(--danger);
    color: var(--danger);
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
    backdrop-filter: blur(5px);
    z-index: 2000;
    justify-content: center;
    align-items: center;
}

.modal-content {
    background: var(--card);
    border-radius: 20px;
    max-width: 450px;
    width: 90%;
    padding: 1.5rem;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
}

.close-modal {
    background: none;
    border: none;
    font-size: 1.5rem;
    cursor: pointer;
    color: var(--text-light);
}

/* Footer */
.footer {
    background: rgba(0,0,0,0.85);
    color: white;
    text-align: center;
    padding: 1.5rem;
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
    
    .security-grid {
        grid-template-columns: 1fr;
    }
    
    .hero-left h1 {
        font-size: 1.3rem;
    }
    
    th, td {
        padding: 0.5rem;
        font-size: 0.7rem;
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
            <a href="profile.php"><i class="fas fa-user"></i><span>Profile</span></a>
            <a href="security.php" class="active"><i class="fas fa-shield-alt"></i><span>Security</span></a>
            <a href="#" onclick="toggleDarkMode()"><i class="fas fa-moon"></i><span>Dark</span></a>
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i><span>Exit</span></a>
        </div>
    </div>
</div>

<div class="container">
    <?php if($success): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    
    <?php if($error): ?>
        <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <!-- Hero Section -->
    <div class="hero-section">
        <div class="hero-content">
            <div class="hero-left">
                <h1><i class="fas fa-shield-alt"></i> Security Center</h1>
                <p>Manage your account security and privacy settings</p>
                <div class="security-score">
                    <div class="score-circle">85%</div>
                    <span>Your security score is Good</span>
                </div>
            </div>
            <div class="hero-right">
                <i class="fas fa-shield-alt" style="font-size: 4rem; opacity: 0.5;"></i>
            </div>
        </div>
    </div>
    
    <!-- Quick Stats -->
    <div class="stats-grid">
        <div class="stat-card">
            <i class="fas fa-history"></i>
            <div class="value"><?= $security_logs->num_rows ?></div>
            <div class="label">Security Events</div>
        </div>
        <div class="stat-card">
            <i class="fas fa-desktop"></i>
            <div class="value"><?= $active_sessions->num_rows ?></div>
            <div class="label">Active Sessions</div>
        </div>
        <div class="stat-card">
            <i class="fas fa-calendar"></i>
            <div class="value"><?= date('M d, Y', strtotime($user['password_changed_at'] ?? 'now')) ?></div>
            <div class="label">Last Password Change</div>
        </div>
        <div class="stat-card">
            <i class="fas fa-fingerprint"></i>
            <div class="value"><?= $twofa_enabled ? 'ON' : 'OFF' ?></div>
            <div class="label">2-Factor Auth</div>
        </div>
    </div>
    
    <!-- Security Settings Grid -->
    <div class="security-grid">
        <!-- Change Password Card -->
        <div class="security-card">
            <div class="card-header">
                <i class="fas fa-key"></i>
                <h3>Change Password</h3>
            </div>
            <form method="POST">
                <div class="form-group">
                    <label>Current Password</label>
                    <input type="password" name="current_password" required>
                </div>
                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="new_password" required>
                </div>
                <div class="form-group">
                    <label>Confirm New Password</label>
                    <input type="password" name="confirm_password" required>
                </div>
                <button type="submit" name="change_password" class="btn btn-primary">Update Password</button>
            </form>
        </div>
        
        <!-- Change Email Card -->
        <div class="security-card">
            <div class="card-header">
                <i class="fas fa-envelope"></i>
                <h3>Change Email</h3>
            </div>
            <form method="POST">
                <div class="form-group">
                    <label>Current Email</label>
                    <input type="email" value="<?= htmlspecialchars($user['email']) ?>" disabled>
                </div>
                <div class="form-group">
                    <label>New Email</label>
                    <input type="email" name="new_email" required>
                </div>
                <div class="form-group">
                    <label>Confirm with Password</label>
                    <input type="password" name="password" required>
                </div>
                <button type="submit" name="change_email" class="btn btn-primary">Change Email</button>
            </form>
        </div>
        
        <!-- Two-Factor Authentication Card -->
        <div class="security-card">
            <div class="card-header">
                <i class="fas fa-fingerprint"></i>
                <h3>Two-Factor Authentication</h3>
            </div>
            <p style="font-size: 0.8rem; color: var(--text-light); margin-bottom: 1rem;">
                <?= $twofa_enabled ? '2FA is enabled. Your account is more secure.' : 'Add an extra layer of security to your account.' ?>
            </p>
            <form method="POST">
                <div class="form-group">
                    <label>Confirm with Password</label>
                    <input type="password" name="password" required>
                </div>
                <?php if($twofa_enabled): ?>
                    <button type="submit" name="toggle_2fa" value="disable" class="btn btn-danger">Disable 2FA</button>
                <?php else: ?>
                    <button type="submit" name="toggle_2fa" value="enable" class="btn btn-primary">Enable 2FA</button>
                <?php endif; ?>
                <input type="hidden" name="2fa_action" value="<?= $twofa_enabled ? 'disable' : 'enable' ?>">
            </form>
        </div>
        
        <!-- Session Management Card -->
        <div class="security-card">
            <div class="card-header">
                <i class="fas fa-desktop"></i>
                <h3>Session Management</h3>
            </div>
            <p style="font-size: 0.8rem; color: var(--text-light); margin-bottom: 1rem;">
                Terminate all other active sessions except this one.
            </p>
            <form method="POST">
                <div class="form-group">
                    <label>Confirm with Password</label>
                    <input type="password" name="password" required>
                </div>
                <button type="submit" name="terminate_all" class="btn btn-warning">Terminate Other Sessions</button>
            </form>
        </div>
    </div>
    
    <!-- Active Sessions Section -->
    <h3 style="color: var(--text); margin-bottom: 1rem;"><i class="fas fa-desktop"></i> Active Sessions</h3>
    <div class="sessions-grid">
        <?php 
        $current_session = session_id();
        while($session = $active_sessions->fetch_assoc()): 
            $is_current = ($session['session_token'] == $current_session);
            $device_icon = strpos($session['user_agent'], 'Mobile') !== false ? 'fa-mobile-alt' : 'fa-desktop';
            $browser = 'Unknown';
            if(strpos($session['user_agent'], 'Chrome') !== false) $browser = 'Chrome';
            elseif(strpos($session['user_agent'], 'Firefox') !== false) $browser = 'Firefox';
            elseif(strpos($session['user_agent'], 'Safari') !== false) $browser = 'Safari';
        ?>
            <div class="session-card <?= $is_current ? 'session-current' : '' ?>">
                <div class="session-icon">
                    <i class="fas <?= $device_icon ?>"></i>
                </div>
                <div class="session-info">
                    <div class="session-device">
                        <?= $browser ?> · <?= $session['device_type'] ?? 'Desktop' ?>
                        <?php if($is_current): ?> <span style="font-size: 0.7rem;">(Current)</span> <?php endif; ?>
                    </div>
                    <div class="session-details">
                        <i class="fas fa-map-marker-alt"></i> IP: <?= $session['ip_address'] ?> <br>
                        <i class="fas fa-clock"></i> Last active: <?= date('M d, H:i', strtotime($session['last_activity'])) ?>
                    </div>
                </div>
                <?php if(!$is_current): ?>
                    <a href="?terminate_session=1&session_id=<?= $session['id'] ?>" class="terminate-btn" onclick="return confirm('Terminate this session?')">
                        <i class="fas fa-times-circle"></i>
                    </a>
                <?php endif; ?>
            </div>
        <?php endwhile; ?>
        
        <?php if($active_sessions->num_rows == 0): ?>
            <div class="session-card">
                <div class="session-icon"><i class="fas fa-desktop"></i></div>
                <div class="session-info">
                    <div class="session-device">Current Session</div>
                    <div class="session-details">You are logged in on this device</div>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Security Activity Log -->
    <h3 style="color: var(--text); margin-bottom: 1rem;"><i class="fas fa-history"></i> Security Activity Log</h3>
    <div class="activity-table">
        <table>
            <thead>
                <tr>
                    <th>Action</th>
                    <th>IP Address</th>
                    <th>Location</th>
                    <th>Status</th>
                    <th>Date & Time</th>
                </tr>
            </thead>
            <tbody>
                <?php while($log = $security_logs->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <?php 
                            $action_icon = '';
                            switch($log['action']) {
                                case 'login': $action_icon = '<i class="fas fa-sign-in-alt"></i> Login'; break;
                                case 'logout': $action_icon = '<i class="fas fa-sign-out-alt"></i> Logout'; break;
                                case 'password_changed': $action_icon = '<i class="fas fa-key"></i> Password Changed'; break;
                                case 'email_changed': $action_icon = '<i class="fas fa-envelope"></i> Email Changed'; break;
                                default: $action_icon = '<i class="fas fa-shield-alt"></i> ' . ucfirst($log['action']);
                            }
                            echo $action_icon;
                            ?>
                        </td>
                        <td><?= htmlspecialchars($log['ip_address']) ?></td>
                        <td><?= htmlspecialchars($log['location'] ?? 'Unknown') ?></td>
                        <td>
                            <span class="status-badge status-<?= $log['status'] ?>">
                                <?= ucfirst($log['status']) ?>
                            </span>
                        </td>
                        <td><?= date('M d, Y H:i:s', strtotime($log['created_at'])) ?></td>
                    </tr>
                <?php endwhile; ?>
                
                <?php if($security_logs->num_rows == 0): ?>
                    <tr>
                        <td colspan="5" style="text-align: center;">No security events recorded yet</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<footer class="footer">
    <p>© 2024 SokoShamba — Secure Farming Marketplace</p>
    <p style="margin-top: 0.5rem; font-size: 0.7rem;">
        <i class="fas fa-shield-alt"></i> SSL Encrypted | 
        <i class="fas fa-lock"></i> Secure Payments | 
        <i class="fas fa-fingerprint"></i> 2FA Available
    </p>
</footer>

<script>
function toggleDarkMode() {
    document.body.classList.toggle('dark-mode');
    localStorage.setItem('darkMode', document.body.classList.contains('dark-mode'));
}

if (localStorage.getItem('darkMode') === 'true') {
    document.body.classList.add('dark-mode');
}

// Animate numbers
function animateNumbers() {
    document.querySelectorAll('.stat-card .value').forEach(el => {
        const text = el.innerText;
        const final = parseInt(text);
        if (!isNaN(final) && final > 0) {
            let current = 0;
            const interval = setInterval(() => {
                current += Math.ceil(final / 30);
                if (current >= final) {
                    el.innerText = final.toString();
                    clearInterval(interval);
                } else {
                    el.innerText = current.toString();
                }
            }, 30);
        }
    });
}

animateNumbers();
</script>

</body>
</html>