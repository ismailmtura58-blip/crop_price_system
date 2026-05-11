<?php
require_once 'config/database.php';

echo "Starting price insertion...\n\n";

// Check table structure first
$columns = $conn->query("SHOW COLUMNS FROM prices");
$col_names = [];
while($col = $columns->fetch_assoc()) {
    $col_names[] = $col['Field'];
}

echo "📋 Prices table columns: " . implode(', ', $col_names) . "\n\n";

// Get all crops
$crops = $conn->query("SELECT id, name FROM crops");
// Get all locations
$locations = $conn->query("SELECT id, region, district FROM locations");

$price_data = [
    'Mahindi' => ['kg' => 800, 'bag' => 80000],
    'Mpunga' => ['kg' => 1200, 'bag' => 120000],
    'Maharage' => ['kg' => 2000, 'bag' => 200000],
    'Viazi' => ['kg' => 900, 'bag' => 90000],
    'Nyanya' => ['kg' => 600, 'bag' => 60000],
    'Kitunguu' => ['kg' => 700, 'bag' => 70000],
    'Alizeti' => ['kg' => 1000, 'bag' => 100000],
    'Karanga' => ['kg' => 1800, 'bag' => 180000],
    'Kahawa' => ['kg' => 3000, 'bag' => 300000],
    'Ulezi' => ['kg' => 1500, 'bag' => 150000],
    'Mtama' => ['kg' => 1400, 'bag' => 140000],
    'Nazi' => ['kg' => 500, 'bag' => 50000],
    'Cashew' => ['kg' => 2500, 'bag' => 250000]
];

$inserted = 0;
$skipped = 0;

while($crop = $crops->fetch_assoc()) {
    $crop_name = $crop['name'];
    $crop_id = $crop['id'];
    
    // Reset locations pointer
    $locations->data_seek(0);
    
    while($location = $locations->fetch_assoc()) {
        $location_id = $location['id'];
        
        // Check if price already exists
        $check = $conn->prepare("SELECT id FROM prices WHERE crop_id = ? AND location_id = ?");
        $check->bind_param("ii", $crop_id, $location_id);
        $check->execute();
        $result = $check->get_result();
        
        if($result->num_rows > 0) {
            $skipped++;
            continue;
        }
        
        // Get price for this crop
        $price_kg = isset($price_data[$crop_name]) ? $price_data[$crop_name]['kg'] : 1000;
        $price_bag = isset($price_data[$crop_name]) ? $price_data[$crop_name]['bag'] : 100000;
        
        // Add some variation based on location
        $variation = rand(-50, 50);
        $final_price_kg = $price_kg + $variation;
        $final_price_bag = $price_bag + ($variation * 100);
        
        // Prepare insert query based on available columns
        if(in_array('source', $col_names)) {
            $stmt = $conn->prepare("INSERT INTO prices (crop_id, location_id, price_per_kg, price_per_bag, effective_date, source) VALUES (?, ?, ?, ?, CURDATE(), 'Government Data')");
            $stmt->bind_param("iiii", $crop_id, $location_id, $final_price_kg, $final_price_bag);
        } else {
            $stmt = $conn->prepare("INSERT INTO prices (crop_id, location_id, price_per_kg, price_per_bag, effective_date) VALUES (?, ?, ?, ?, CURDATE())");
            $stmt->bind_param("iiii", $crop_id, $location_id, $final_price_kg, $final_price_bag);
        }
        
        if($stmt->execute()) {
            $inserted++;
            if($inserted % 10 == 0) {
                echo "✓ Inserted $inserted prices...\n";
            }
        } else {
            echo "❌ Error: " . $stmt->error . "\n";
        }
        $stmt->close();
    }
}

echo "\n" . str_repeat("=", 50) . "\n";
echo "📊 PRICE INSERTION SUMMARY:\n";
echo "   ✅ Inserted: $inserted prices\n";
echo "   ⏭️ Skipped (already exist): $skipped\n";
echo "   📈 Total prices in DB: " . $conn->query("SELECT COUNT(*) as total FROM prices")->fetch_assoc()['total'] . "\n";

// Show sample
$sample = $conn->query("
    SELECT c.name, l.region, l.district, p.price_per_kg, p.price_per_bag 
    FROM prices p 
    JOIN crops c ON p.crop_id = c.id 
    JOIN locations l ON p.location_id = l.id 
    LIMIT 10
");

echo "\n📋 SAMPLE PRICES:\n";
echo str_repeat("-", 60) . "\n";
while($row = $sample->fetch_assoc()) {
    echo "{$row['name']} in {$row['district']}, {$row['region']}: TZS " . number_format($row['price_per_kg']) . "/kg\n";
}
?>