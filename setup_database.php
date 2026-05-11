<?php
/**
 * Database Setup Script
 * This script creates all necessary tables for the crop price system
 */

require_once 'config/database.php';

$setup_queries = [
    // Create users table if not exists
    "CREATE TABLE IF NOT EXISTS users (
        id INT PRIMARY KEY AUTO_INCREMENT,
        username VARCHAR(100) UNIQUE NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        full_name VARCHAR(150),
        phone VARCHAR(20),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )",
    
    // Create crops table
    "CREATE TABLE IF NOT EXISTS crops (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(100) NOT NULL UNIQUE,
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    // Create locations table
    "CREATE TABLE IF NOT EXISTS locations (
        id INT PRIMARY KEY AUTO_INCREMENT,
        region VARCHAR(100) NOT NULL,
        district VARCHAR(100) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_region_district (region, district)
    )",
    
    // Create prices table
    "CREATE TABLE IF NOT EXISTS prices (
        id INT PRIMARY KEY AUTO_INCREMENT,
        crop_id INT NOT NULL,
        location_id INT NOT NULL,
        price_per_kg DECIMAL(10, 2) NOT NULL,
        price_per_bag DECIMAL(10, 2),
        effective_date DATE NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (crop_id) REFERENCES crops(id) ON DELETE CASCADE,
        FOREIGN KEY (location_id) REFERENCES locations(id) ON DELETE CASCADE,
        INDEX idx_crop_location (crop_id, location_id),
        INDEX idx_effective_date (effective_date)
    )",
    
    // Create advertisements table
    "CREATE TABLE IF NOT EXISTS advertisements (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        category VARCHAR(50),
        price DECIMAL(15, 2),
        phone VARCHAR(20),
        status VARCHAR(20) DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_user_id (user_id),
        INDEX idx_status (status),
        INDEX idx_created_at (created_at)
    )",
    
    // Create regions table
    "CREATE TABLE IF NOT EXISTS regions (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(100) NOT NULL UNIQUE,
        code VARCHAR(10),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    // Create districts table
    "CREATE TABLE IF NOT EXISTS districts (
        id INT PRIMARY KEY AUTO_INCREMENT,
        region_id INT NOT NULL,
        name VARCHAR(100) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_region_district (region_id, name),
        FOREIGN KEY (region_id) REFERENCES regions(id) ON DELETE CASCADE
    )",
    
    // Create crop_prices table for advanced API and charting
    "CREATE TABLE IF NOT EXISTS crop_prices (
        id INT PRIMARY KEY AUTO_INCREMENT,
        crop_name VARCHAR(100) NOT NULL,
        region_id INT NOT NULL,
        district_id INT NOT NULL,
        price_min DECIMAL(10, 2) NOT NULL,
        price_max DECIMAL(10, 2) NOT NULL,
        price_avg DECIMAL(10, 2) NOT NULL,
        price_bag_min DECIMAL(10, 2) NOT NULL,
        price_bag_max DECIMAL(10, 2) NOT NULL,
        price_bag_avg DECIMAL(10, 2) NOT NULL,
        bag_size_kg INT DEFAULT 100,
        unit VARCHAR(20) DEFAULT 'KG',
        trend VARCHAR(20) DEFAULT 'stable',
        percentage_change DECIMAL(8, 2) DEFAULT 0,
        quality VARCHAR(50) DEFAULT 'Standard',
        reported_at DATE DEFAULT CURDATE(),
        last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        source VARCHAR(100) DEFAULT 'Setup',
        is_verified BOOLEAN DEFAULT TRUE,
        UNIQUE KEY unique_price_record (crop_name, region_id, district_id),
        FOREIGN KEY (region_id) REFERENCES regions(id) ON DELETE CASCADE,
        FOREIGN KEY (district_id) REFERENCES districts(id) ON DELETE CASCADE
    )",
    
    // Create crop_price_history table for trends
    "CREATE TABLE IF NOT EXISTS crop_price_history (
        id INT PRIMARY KEY AUTO_INCREMENT,
        crop_name VARCHAR(100) NOT NULL,
        region_id INT NOT NULL,
        district_id INT NOT NULL,
        price_kg DECIMAL(10, 2) NOT NULL,
        price_bag DECIMAL(10, 2) NOT NULL,
        recorded_at DATE NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_history_record (crop_name, region_id, district_id, recorded_at),
        FOREIGN KEY (region_id) REFERENCES regions(id) ON DELETE CASCADE,
        FOREIGN KEY (district_id) REFERENCES districts(id) ON DELETE CASCADE
    )",
    
    // Create price_update_log table for updater history
    "CREATE TABLE IF NOT EXISTS price_update_log (
        id INT PRIMARY KEY AUTO_INCREMENT,
        update_date DATE NOT NULL,
        status VARCHAR(50) NOT NULL,
        crops_updated INT DEFAULT 0,
        message TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    // Create listings table for marketplace
    "CREATE TABLE IF NOT EXISTS listings (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL,
        crop_name VARCHAR(100) NOT NULL,
        quantity INT DEFAULT 0,
        price DECIMAL(15, 2) DEFAULT 0,
        location VARCHAR(255) DEFAULT '',
        phone VARCHAR(50) DEFAULT '',
        whatsapp VARCHAR(50) DEFAULT '',
        seller_image VARCHAR(255) DEFAULT '',
        description TEXT,
        category VARCHAR(100) DEFAULT 'Other',
        product_condition VARCHAR(100) DEFAULT 'Fresh',
        views INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )",
    
    // Create likes table for marketplace interest
    "CREATE TABLE IF NOT EXISTS likes (
        id INT PRIMARY KEY AUTO_INCREMENT,
        listing_id INT NOT NULL,
        buyer_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_like (listing_id, buyer_id),
        FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE CASCADE,
        FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE CASCADE
    )",
    
    // Create security logs and session tracking tables
    "CREATE TABLE IF NOT EXISTS security_logs (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL,
        action VARCHAR(100) NOT NULL,
        ip_address VARCHAR(45) NOT NULL,
        user_agent TEXT,
        location VARCHAR(255),
        status VARCHAR(20) DEFAULT 'success',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )",
    
    "CREATE TABLE IF NOT EXISTS user_sessions (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL,
        session_token VARCHAR(255) NOT NULL,
        ip_address VARCHAR(45) NOT NULL,
        user_agent TEXT,
        device_type VARCHAR(50),
        is_active BOOLEAN DEFAULT TRUE,
        last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )",
    
    "CREATE TABLE IF NOT EXISTS two_factor_auth (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL,
        secret_key VARCHAR(255),
        backup_codes TEXT,
        is_enabled BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )"
];

// Execute setup queries
foreach ($setup_queries as $query) {
    if ($conn->query($query) === TRUE) {
        echo "✓ Table created/verified successfully<br>";
    } else {
        echo "✗ Error: " . $conn->error . "<br>";
    }
}

// Insert sample crops if table is empty
$check_crops = $conn->query("SELECT COUNT(*) as count FROM crops");
$crop_count = $check_crops->fetch_assoc()['count'];

if ($crop_count == 0) {
    $sample_crops = [
        ['Mahindi', 'Corn - Important staple crop'],
        ['Arabi', 'Beans - Protein-rich legume'],
        ['Mpunga', 'Rice - Staple grain crop'],
        ['Maharagwe', 'Groundnuts - Protein source'],
        ['Mchicha', 'Vegetables - Various leafy greens']
    ];
    
    foreach ($sample_crops as $crop) {
        $stmt = $conn->prepare("INSERT INTO crops (name, description) VALUES (?, ?)");
        $stmt->bind_param("ss", $crop[0], $crop[1]);
        if ($stmt->execute()) {
            echo "✓ Added crop: " . $crop[0] . "<br>";
        } else {
            echo "✗ Error adding crop: " . $conn->error . "<br>";
        }
    }
}

// Insert sample locations if table is empty
$check_locations = $conn->query("SELECT COUNT(*) as count FROM locations");
$location_count = $check_locations->fetch_assoc()['count'];

$sample_locations = [
    ['Dar es Salaam', 'Kinondoni'],
    ['Dar es Salaam', 'Ilala'],
    ['Dar es Salaam', 'Temeke'],
    ['Dar es Salaam', 'Ubungo'],
    ['Dar es Salaam', 'Kigamboni'],
    ['Mbeya', 'Mbeya Urban'],
    ['Mbeya', 'Mbozi'],
    ['Mbeya', 'Kyela'],
    ['Mbeya', 'Rungwe'],
    ['Arusha', 'Arusha Urban'],
    ['Arusha', 'Meru'],
    ['Arusha', 'Karatu'],
    ['Arusha', 'Monduli'],
    ['Mwanza', 'Nyamagana'],
    ['Mwanza', 'Ilemela'],
    ['Mwanza', 'Sengerema'],
    ['Morogoro', 'Morogoro Urban'],
    ['Morogoro', 'Kilosa'],
    ['Morogoro', 'Mvomero']
];

if ($location_count == 0) {
    foreach ($sample_locations as $location) {
        $stmt = $conn->prepare("INSERT INTO locations (region, district) VALUES (?, ?)");
        $stmt->bind_param("ss", $location[0], $location[1]);
        if ($stmt->execute()) {
            echo "✓ Added location: " . $location[0] . " - " . $location[1] . "<br>";
        } else {
            if (strpos($conn->error, 'Duplicate') !== false) {
                // Location already exists
            } else {
                echo "✗ Error adding location: " . $conn->error . "<br>";
            }
        }
    }
}

// Insert sample regions and districts if tables are empty
$check_regions = $conn->query("SELECT COUNT(*) as count FROM regions");
$region_count = $check_regions->fetch_assoc()['count'];

if ($region_count == 0) {
    $unique_regions = [];
    foreach ($sample_locations as $location) {
        $region_name = $location[0];
        if (!isset($unique_regions[$region_name])) {
            $unique_regions[$region_name] = strtoupper(substr(preg_replace('/\s+/', '', $region_name), 0, 4));
        }
    }

    $region_stmt = $conn->prepare("INSERT INTO regions (name, code) VALUES (?, ?) ON DUPLICATE KEY UPDATE name = name");
    foreach ($unique_regions as $region_name => $region_code) {
        $region_stmt->bind_param("ss", $region_name, $region_code);
        if ($region_stmt->execute()) {
            echo "✓ Added region: " . $region_name . "<br>";
        } else {
            echo "✗ Error adding region: " . $conn->error . "<br>";
        }
    }
}

$check_districts = $conn->query("SELECT COUNT(*) as count FROM districts");
$district_count = $check_districts->fetch_assoc()['count'];

if ($district_count == 0) {
    $district_stmt = $conn->prepare("INSERT INTO districts (region_id, name) VALUES (?, ?) ON DUPLICATE KEY UPDATE name = name");
    $region_select = $conn->prepare("SELECT id FROM regions WHERE name = ?");

    foreach ($sample_locations as $location) {
        $region_name = $location[0];
        $district_name = $location[1];
        $region_select->bind_param("s", $region_name);
        $region_select->execute();
        $region_result = $region_select->get_result();
        if ($region_row = $region_result->fetch_assoc()) {
            $region_id = $region_row['id'];
            $district_stmt->bind_param("is", $region_id, $district_name);
            if ($district_stmt->execute()) {
                echo "✓ Added district: " . $district_name . " (" . $region_name . ")<br>";
            } else {
                echo "✗ Error adding district: " . $conn->error . "<br>";
            }
        }
    }
}

// Insert sample prices if prices table is empty
$check_prices = $conn->query("SELECT COUNT(*) as count FROM prices");
$price_count = $check_prices->fetch_assoc()['count'];

if ($price_count == 0) {
    $price_data = [
        'Mahindi' => ['kg' => 800, 'bag' => 80000],
        'Mpunga' => ['kg' => 1200, 'bag' => 120000],
        'Maharagwe' => ['kg' => 2000, 'bag' => 200000],
        'Mchicha' => ['kg' => 900, 'bag' => 90000],
        'Arabi' => ['kg' => 1500, 'bag' => 150000]
    ];

    $crops = $conn->query("SELECT id, name FROM crops");
    $locations = $conn->query("SELECT id FROM locations");

    $crop_ids = [];
    while ($crop = $crops->fetch_assoc()) {
        $crop_ids[] = $crop;
    }

    $location_ids = [];
    while ($location = $locations->fetch_assoc()) {
        $location_ids[] = $location['id'];
    }

    foreach ($crop_ids as $crop) {
        foreach ($location_ids as $location_id) {
            $price_per_kg = $price_data[$crop['name']]['kg'] ?? rand(500, 2500);
            $price_per_bag = $price_data[$crop['name']]['bag'] ?? ($price_per_kg * 100);
            $effective_date = date('Y-m-d');
            
            $stmt = $conn->prepare("INSERT INTO prices (crop_id, location_id, price_per_kg, price_per_bag, effective_date) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("iidds", $crop['id'], $location_id, $price_per_kg, $price_per_bag, $effective_date);
            if ($stmt->execute()) {
                echo "✓ Added sample price: " . $crop['name'] . "<br>";
            }
        }
    }
}

// Populate advanced crop_prices table from existing prices if empty
$check_crop_prices = $conn->query("SELECT COUNT(*) as count FROM crop_prices");
$crop_prices_count = $check_crop_prices->fetch_assoc()['count'];

if ($crop_prices_count == 0) {
    $price_rows = $conn->query(
        "SELECT p.price_per_kg, p.price_per_bag, c.name AS crop_name, l.region, l.district 
         FROM prices p 
         JOIN crops c ON p.crop_id = c.id 
         JOIN locations l ON p.location_id = l.id"
    );

    if ($price_rows && $price_rows->num_rows > 0) {
        $insert_stmt = $conn->prepare(
            "INSERT INTO crop_prices (crop_name, region_id, district_id, price_min, price_max, price_avg, price_bag_min, price_bag_max, price_bag_avg, bag_size_kg, trend, percentage_change, quality, reported_at, source, is_verified)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'stable', 0, 'Standard', CURDATE(), 'Initial Setup', 1)"
        );

        $region_select = $conn->prepare("SELECT id FROM regions WHERE name = ?");
        $district_select = $conn->prepare("SELECT id FROM districts WHERE region_id = ? AND name = ?");

        while ($row = $price_rows->fetch_assoc()) {
            $region_select->bind_param("s", $row['region']);
            $region_select->execute();
            $region_result = $region_select->get_result();
            if (!$region = $region_result->fetch_assoc()) {
                continue;
            }

            $region_id = $region['id'];
            $district_select->bind_param("is", $region_id, $row['district']);
            $district_select->execute();
            $district_result = $district_select->get_result();
            if (!$district = $district_result->fetch_assoc()) {
                continue;
            }

            $district_id = $district['id'];
            $price_per_kg = (float)$row['price_per_kg'];
            $price_bag = $row['price_per_bag'] ? (float)$row['price_per_bag'] : $price_per_kg * 100;
            $bag_size = 100;
            $insert_stmt->bind_param(
                "siiddddddi",
                $row['crop_name'],
                $region_id,
                $district_id,
                $price_per_kg,
                $price_per_kg,
                $price_per_kg,
                $price_bag,
                $price_bag,
                $price_bag,
                $bag_size
            );
            if ($insert_stmt->execute()) {
                echo "✓ Added advanced crop price: " . $row['crop_name'] . " @ " . $row['district'] . "<br>";
            }
        }
    } else {
        echo "✗ No existing prices found to populate crop_prices.<br>";
    }
}

echo "<br><strong>✓ Database setup completed successfully!</strong><br>";
echo "<a href='dashboard.php'>Go to Dashboard</a>";
?>
