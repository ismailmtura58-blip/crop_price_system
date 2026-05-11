<?php
/**
 * Automatic Crop Price Updater
 * This script automatically updates crop prices daily
 * Run via cron job: 0 8 * * * php /path/to/auto_price_updater.php
 */

require_once __DIR__ . '/../config/database.php';

class AutoPriceUpdater {
    private $conn;
    private $regions = [];
    private $districts = [];
    private $crops = ['Maize', 'Rice', 'Beans', 'Tomatoes', 'Onions', 'Potatoes', 'Cassava', 'Coffee', 'Tea', 'Cashew Nuts'];
    
    public function __construct($db) {
        $this->conn = $db;
        $this->loadRegions();
        $this->loadDistricts();
    }
    
    private function loadRegions() {
        $result = $this->conn->query("SELECT id, name, code FROM regions");
        while($row = $result->fetch_assoc()) {
            $this->regions[$row['id']] = $row;
        }
    }
    
    private function loadDistricts() {
        $result = $this->conn->query("SELECT id, name, region_id FROM districts");
        while($row = $result->fetch_assoc()) {
            $this->districts[$row['region_id']][] = $row;
        }
    }
    
    // Get market price from external API (example using sample data)
    private function getMarketPrice($crop, $region, $district) {
        // Base prices per KG for different crops (TZS)
        $basePrices = [
            'Maize' => ['min' => 800, 'max' => 1200],
            'Rice' => ['min' => 2000, 'max' => 3500],
            'Beans' => ['min' => 2500, 'max' => 4000],
            'Tomatoes' => ['min' => 500, 'max' => 1500],
            'Onions' => ['min' => 800, 'max' => 2000],
            'Potatoes' => ['min' => 600, 'max' => 1500],
            'Cassava' => ['min' => 300, 'max' => 800],
            'Coffee' => ['min' => 5000, 'max' => 8000],
            'Tea' => ['min' => 3000, 'max' => 5000],
            'Cashew Nuts' => ['min' => 4000, 'max' => 7000]
        ];
        
        // Regional price multipliers
        $regionMultipliers = [
            'Dar es Salaam' => 1.3,  // Higher prices in city
            'Arusha' => 1.2,
            'Kilimanjaro' => 1.15,
            'Mwanza' => 1.1,
            'Mbeya' => 1.1,
            'Morogoro' => 1.05
        ];
        
        $basePrice = $basePrices[$crop] ?? ['min' => 500, 'max' => 1000];
        $multiplier = $regionMultipliers[$region['name']] ?? 1.0;
        
        // Add some random variation for realism
        $variation = rand(-5, 5) / 100;
        $finalMultiplier = $multiplier * (1 + $variation);
        
        $price_kg_min = round($basePrice['min'] * $finalMultiplier);
        $price_kg_max = round($basePrice['max'] * $finalMultiplier);
        $price_kg_avg = round(($price_kg_min + $price_kg_max) / 2);
        
        // Bag prices (assuming 100kg bag)
        $bag_size = 100;
        $price_bag_min = $price_kg_min * $bag_size;
        $price_bag_max = $price_kg_max * $bag_size;
        $price_bag_avg = $price_kg_avg * $bag_size;
        
        return [
            'price_kg_min' => $price_kg_min,
            'price_kg_max' => $price_kg_max,
            'price_kg_avg' => $price_kg_avg,
            'price_bag_min' => $price_bag_min,
            'price_bag_max' => $price_bag_max,
            'price_bag_avg' => $price_bag_avg,
            'bag_size' => $bag_size
        ];
    }
    
    // Get previous day's price for trend calculation
    private function getPreviousPrice($crop, $district_id) {
        $query = "SELECT price_avg FROM crop_price_history 
                  WHERE crop_name = ? AND district_id = ? 
                  AND recorded_at = DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("si", $crop, $district_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            return $row['price_avg'];
        }
        return null;
    }
    
    // Calculate trend based on price change
    private function calculateTrend($currentPrice, $previousPrice) {
        if (!$previousPrice) return ['trend' => 'stable', 'change' => 0];
        
        $change = (($currentPrice - $previousPrice) / $previousPrice) * 100;
        
        if ($change > 5) return ['trend' => 'up', 'change' => $change];
        if ($change < -5) return ['trend' => 'down', 'change' => $change];
        return ['trend' => 'stable', 'change' => $change];
    }
    
    // Update prices for a specific crop and district
    private function updatePrices($crop, $district_id, $region_id, $region_name) {
        $prices = $this->getMarketPrice($crop, ['name' => $region_name], $district_id);
        
        // Get previous price for trend
        $previousPrice = $this->getPreviousPrice($crop, $district_id);
        $trendData = $this->calculateTrend($prices['price_kg_avg'], $previousPrice);
        
        // Update current prices
        $updateQuery = "UPDATE crop_prices 
                        SET price_min = ?, price_max = ?, price_avg = ?,
                            price_bag_min = ?, price_bag_max = ?, price_bag_avg = ?,
                            trend = ?, percentage_change = ?, 
                            reported_at = NOW(), is_verified = 1
                        WHERE crop_name = ? AND district_id = ? AND region_id = ?";
        
        $checkQuery = "SELECT id FROM crop_prices WHERE crop_name = ? AND district_id = ? AND region_id = ?";
        $checkStmt = $this->conn->prepare($checkQuery);
        $checkStmt->bind_param("sii", $crop, $district_id, $region_id);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();

        if ($checkResult && $checkResult->num_rows > 0) {
            $stmt = $this->conn->prepare($updateQuery);
            $stmt->bind_param("dddddddsii", 
                $prices['price_kg_min'], $prices['price_kg_max'], $prices['price_kg_avg'],
                $prices['price_bag_min'], $prices['price_bag_max'], $prices['price_bag_avg'],
                $trendData['trend'], $trendData['change'],
                $crop, $district_id, $region_id
            );
            $stmt->execute();
        } else {
            $insertQuery = "INSERT INTO crop_prices 
                            (crop_name, district_id, region_id, price_min, price_max, price_avg,
                             price_bag_min, price_bag_max, price_bag_avg, bag_size_kg,
                             trend, percentage_change, unit, quality, source, is_verified)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'KG', 'Standard', 'Auto Update', 1)";
            
            $stmt2 = $this->conn->prepare($insertQuery);
            $bag_size = 100;
            $stmt2->bind_param("siiddddddisd", 
                $crop, $district_id, $region_id,
                $prices['price_kg_min'], $prices['price_kg_max'], $prices['price_kg_avg'],
                $prices['price_bag_min'], $prices['price_bag_max'], $prices['price_bag_avg'],
                $bag_size, $trendData['trend'], $trendData['change']
            );
            $stmt2->execute();
        }
        
        // Save to history
        $historyQuery = "INSERT INTO crop_price_history 
                         (crop_name, district_id, region_id, price_kg, price_bag, recorded_at)
                         VALUES (?, ?, ?, ?, ?, CURDATE())
                         ON DUPLICATE KEY UPDATE 
                         price_kg = VALUES(price_kg), price_bag = VALUES(price_bag)";
        
        $stmt3 = $this->conn->prepare($historyQuery);
        $stmt3->bind_param("siidd", $crop, $district_id, $region_id, 
                           $prices['price_kg_avg'], $prices['price_bag_avg']);
        $stmt3->execute();
        
        return true;
    }
    
    // Run full update
    public function runUpdate() {
        $logQuery = "INSERT INTO price_update_log (update_date, status) VALUES (CURDATE(), 'running')";
        $this->conn->query($logQuery);
        $logId = $this->conn->insert_id;
        
        $totalUpdated = 0;
        $errors = [];
        
        foreach ($this->crops as $crop) {
            foreach ($this->regions as $region_id => $region) {
                if (isset($this->districts[$region_id])) {
                    foreach ($this->districts[$region_id] as $district) {
                        try {
                            $this->updatePrices($crop, $district['id'], $region_id, $region['name']);
                            $totalUpdated++;
                        } catch (Exception $e) {
                            $errors[] = "Error updating {$crop} in {$district['name']}: " . $e->getMessage();
                        }
                    }
                }
            }
        }
        
        $status = empty($errors) ? 'completed' : 'completed_with_errors';
        $message = empty($errors) ? "Successfully updated {$totalUpdated} price records" : implode("; ", $errors);
        
        $updateLog = "UPDATE price_update_log SET crops_updated = ?, status = ?, message = ? WHERE id = ?";
        $stmt = $this->conn->prepare($updateLog);
        $stmt->bind_param("issi", $totalUpdated, $status, $message, $logId);
        $stmt->execute();
        
        return [
            'success' => empty($errors),
            'total_updated' => $totalUpdated,
            'errors' => $errors,
            'message' => $message
        ];
    }
}

// Run the updater
$updater = new AutoPriceUpdater($conn);
$result = $updater->runUpdate();

// Output result
header('Content-Type: application/json');
echo json_encode($result);
?>