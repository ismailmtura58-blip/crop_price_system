<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../config/database.php';

$crop_id = isset($_GET['crop_id']) ? (int)$_GET['crop_id'] : 0;
$district = isset($_GET['district']) ? $_GET['district'] : '';

if (!$crop_id || !$district) {
    echo json_encode(['success' => false, 'message' => 'Missing parameters']);
    exit;
}

$query = "
    SELECT p.price_per_kg, p.price_per_bag, c.name as crop_name, l.region, l.district
    FROM prices p
    JOIN crops c ON p.crop_id = c.id
    JOIN locations l ON p.location_id = l.id
    WHERE p.crop_id = ? AND l.district = ?
    ORDER BY p.effective_date DESC
    LIMIT 1
";

$stmt = $conn->prepare($query);
$stmt->bind_param("is", $crop_id, $district);
$stmt->execute();
$result = $stmt->get_result();

if ($price = $result->fetch_assoc()) {
    echo json_encode([
        'success' => true,
        'data' => $price
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'No price data available for this selection'
    ]);
}
?>