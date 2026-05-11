<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../config/database.php';

class CropPriceAPI {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    // Get all regions with their districts
    public function getAllRegions() {
        $query = "SELECT r.id, r.name, r.code, 
                         COUNT(DISTINCT d.id) as district_count,
                         COUNT(DISTINCT cp.crop_name) as crops_count
                  FROM regions r
                  LEFT JOIN districts d ON d.region_id = r.id
                  LEFT JOIN crop_prices cp ON cp.region_id = r.id
                  GROUP BY r.id
                  ORDER BY r.name";
        $result = $this->conn->query($query);
        
        $regions = [];
        while($row = $result->fetch_assoc()) {
            $regions[] = $row;
        }
        
        return ['success' => true, 'data' => $regions];
    }
    
    // Get current prices by region and district
    public function getCurrentPrices($region_id = null, $district_id = null, $crop_name = null) {
        $query = "SELECT 
                    cp.*,
                    r.name as region_name,
                    d.name as district_name,
                    (cp.price_bag_min / cp.bag_size_kg) as price_per_kg_from_bag,
                    CASE 
                        WHEN cp.trend = 'up' THEN '📈 Rising'
                        WHEN cp.trend = 'down' THEN '📉 Falling'
                        ELSE '➡️ Stable'
                    END as trend_text
                  FROM crop_prices cp
                  JOIN regions r ON r.id = cp.region_id
                  JOIN districts d ON d.id = cp.district_id
                  WHERE 1=1";
        
        $params = [];
        $types = "";
        
        if ($region_id) {
            $query .= " AND cp.region_id = ?";
            $params[] = $region_id;
            $types .= "i";
        }
        
        if ($district_id) {
            $query .= " AND cp.district_id = ?";
            $params[] = $district_id;
            $types .= "i";
        }
        
        if ($crop_name) {
            $query .= " AND cp.crop_name LIKE ?";
            $params[] = "%$crop_name%";
            $types .= "s";
        }
        
        $query .= " ORDER BY cp.crop_name, r.name, d.name";
        
        $stmt = $this->conn->prepare($query);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        
        $prices = [];
        while($row = $result->fetch_assoc()) {
            $prices[] = [
                'id' => $row['id'],
                'crop' => $row['crop_name'],
                'region' => $row['region_name'],
                'district' => $row['district_name'],
                'kg' => [
                    'min' => (float)$row['price_min'],
                    'max' => (float)$row['price_max'],
                    'avg' => (float)$row['price_avg'],
                    'unit' => 'KG'
                ],
                'bag' => [
                    'min' => (float)$row['price_bag_min'],
                    'max' => (float)$row['price_bag_max'],
                    'avg' => (float)$row['price_bag_avg'],
                    'size_kg' => (int)$row['bag_size_kg'],
                    'unit' => 'Bag (' . $row['bag_size_kg'] . ' KG)'
                ],
                'trend' => $row['trend'],
                'trend_text' => $row['trend_text'],
                'percentage_change' => (float)$row['percentage_change'],
                'quality' => $row['quality'],
                'last_updated' => $row['last_updated']
            ];
        }
        
        return ['success' => true, 'data' => $prices, 'count' => count($prices)];
    }
    
    // Get price by specific crop with comparison across regions
    public function getCropPriceComparison($crop_name) {
        $query = "SELECT 
                    r.name as region,
                    AVG(cp.price_avg) as avg_kg_price,
                    AVG(cp.price_bag_avg) as avg_bag_price,
                    MIN(cp.price_min) as lowest_kg,
                    MAX(cp.price_max) as highest_kg,
                    COUNT(DISTINCT cp.district_id) as markets_count,
                    MAX(cp.last_updated) as last_update
                  FROM crop_prices cp
                  JOIN regions r ON r.id = cp.region_id
                  WHERE cp.crop_name LIKE ?
                  GROUP BY r.id
                  ORDER BY avg_kg_price DESC";
        
        $stmt = $this->conn->prepare($query);
        $crop_param = "%$crop_name%";
        $stmt->bind_param("s", $crop_param);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $comparison = [];
        $national_avg_kg = 0;
        $national_avg_bag = 0;
        $total_markets = 0;
        
        while($row = $result->fetch_assoc()) {
            $comparison[] = $row;
            $national_avg_kg += $row['avg_kg_price'];
            $national_avg_bag += $row['avg_bag_price'];
            $total_markets += $row['markets_count'];
        }
        
        $count = count($comparison);
        $national_avg_kg = $count > 0 ? $national_avg_kg / $count : 0;
        $national_avg_bag = $count > 0 ? $national_avg_bag / $count : 0;
        
        // Get national lowest and highest
        $extremeQuery = "SELECT 
                            MIN(price_min) as national_lowest_kg,
                            MAX(price_max) as national_highest_kg,
                            MIN(price_bag_min) as national_lowest_bag,
                            MAX(price_bag_max) as national_highest_bag
                         FROM crop_prices
                         WHERE crop_name LIKE ?";
        $stmt2 = $this->conn->prepare($extremeQuery);
        $stmt2->bind_param("s", $crop_param);
        $stmt2->execute();
        $extremes = $stmt2->get_result()->fetch_assoc();
        
        return [
            'success' => true,
            'crop' => $crop_name,
            'national_average' => [
                'kg' => round($national_avg_kg),
                'bag' => round($national_avg_bag),
                'bag_size' => 100
            ],
            'national_extremes' => [
                'lowest_kg' => (float)$extremes['national_lowest_kg'],
                'highest_kg' => (float)$extremes['national_highest_kg'],
                'lowest_bag' => (float)$extremes['national_lowest_bag'],
                'highest_bag' => (float)$extremes['national_highest_bag']
            ],
            'markets_count' => $total_markets,
            'by_region' => $comparison,
            'last_updated' => date('Y-m-d H:i:s')
        ];
    }
    
    // Get price history for a crop in a specific district
    public function getPriceHistory($crop_name, $district_id, $days = 30) {
        $query = "SELECT 
                    recorded_at,
                    price_kg,
                    price_bag
                  FROM crop_price_history
                  WHERE crop_name LIKE ? AND district_id = ?
                  AND recorded_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
                  ORDER BY recorded_at ASC";
        
        $stmt = $this->conn->prepare($query);
        $crop_param = "%$crop_name%";
        $stmt->bind_param("sii", $crop_param, $district_id, $days);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $history = [];
        while($row = $result->fetch_assoc()) {
            $history[] = $row;
        }
        
        // Calculate trend
        $trend = 'stable';
        $change = 0;
        if (count($history) >= 2) {
            $first = $history[0]['price_kg'];
            $last = $history[count($history) - 1]['price_kg'];
            $change = (($last - $first) / $first) * 100;
            if ($change > 5) $trend = 'up';
            elseif ($change < -5) $trend = 'down';
        }
        
        return [
            'success' => true,
            'crop' => $crop_name,
            'district_id' => $district_id,
            'history' => $history,
            'trend' => $trend,
            'percentage_change' => round($change, 2),
            'days' => $days
        ];
    }
    
    // Get market summary for dashboard
    public function getMarketSummary() {
        // Top 5 most traded crops
        $topCrops = $this->conn->query("
            SELECT crop_name, COUNT(*) as reports, AVG(price_avg) as avg_price
            FROM crop_prices
            GROUP BY crop_name
            ORDER BY reports DESC
            LIMIT 5
        ")->fetch_all(MYSQLI_ASSOC);
        
        // Regions with highest prices
        $expensiveRegions = $this->conn->query("
            SELECT r.name, AVG(cp.price_avg) as avg_price
            FROM crop_prices cp
            JOIN regions r ON r.id = cp.region_id
            GROUP BY r.id
            ORDER BY avg_price DESC
            LIMIT 5
        ")->fetch_all(MYSQLI_ASSOC);
        
        // Recently updated prices
        $recentUpdates = $this->conn->query("
            SELECT crop_name, region_id, price_avg, last_updated
            FROM crop_prices
            ORDER BY last_updated DESC
            LIMIT 10
        ")->fetch_all(MYSQLI_ASSOC);
        
        return [
            'success' => true,
            'top_crops' => $topCrops,
            'expensive_regions' => $expensiveRegions,
            'recent_updates' => $recentUpdates,
            'last_system_update' => date('Y-m-d H:i:s')
        ];
    }
    
    // Get conversion rates (KG to Bag)
    public function getConversionRates($crop_name = null) {
        $query = "SELECT DISTINCT crop_name, bag_size_kg 
                  FROM crop_prices";
        if ($crop_name) {
            $query .= " WHERE crop_name LIKE '%$crop_name%'";
        }
        
        $result = $this->conn->query($query);
        $conversions = [];
        while($row = $result->fetch_assoc()) {
            $conversions[] = [
                'crop' => $row['crop_name'],
                'bag_size_kg' => (int)$row['bag_size_kg'],
                'kg_to_bag_ratio' => 1 / $row['bag_size_kg'],
                'bag_to_kg_ratio' => $row['bag_size_kg']
            ];
        }
        
        return ['success' => true, 'data' => $conversions];
    }
}

$api = new CropPriceAPI($conn);
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

switch($method) {
    case 'GET':
        switch($action) {
            case 'regions':
                echo json_encode($api->getAllRegions());
                break;
            case 'prices':
                $region_id = isset($_GET['region_id']) && is_numeric($_GET['region_id']) ? (int) $_GET['region_id'] : null;
                $district_id = isset($_GET['district_id']) && is_numeric($_GET['district_id']) ? (int) $_GET['district_id'] : null;
                $crop = $_GET['crop'] ?? null;
                echo json_encode($api->getCurrentPrices($region_id, $district_id, $crop));
                break;
            case 'compare':
                $crop = $_GET['crop'] ?? '';
                echo json_encode($api->getCropPriceComparison($crop));
                break;
            case 'history':
                $crop = $_GET['crop'] ?? '';
                $district_id = isset($_GET['district_id']) && is_numeric($_GET['district_id']) ? (int) $_GET['district_id'] : null;
                $days = isset($_GET['days']) && is_numeric($_GET['days']) ? (int) $_GET['days'] : 30;
                echo json_encode($api->getPriceHistory($crop, $district_id, $days));
                break;
            case 'summary':
                echo json_encode($api->getMarketSummary());
                break;
            case 'convert':
                $crop = $_GET['crop'] ?? null;
                echo json_encode($api->getConversionRates($crop));
                break;
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?>