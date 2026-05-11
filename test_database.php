<?php
require_once 'config/database.php';

echo "<h1>🔍 Database Connection Test</h1>";
echo "<style>body{font-family:Arial;background:#f4f7fb;padding:20px;}h1{color:#0f4c3f;}.success{color:#10b981;}.error{color:#ef4444;}.table-result{background:#fff;padding:20px;border-radius:10px;margin:20px 0;box-shadow:0 2px 10px rgba(0,0,0,0.1);}table{width:100%;border-collapse:collapse;}th,td{padding:12px;text-align:left;border-bottom:1px solid #e2e8f0;}th{background:#0f4c3f;color:#fff;}</style>";

// 1. Test connection
echo "<div class='table-result'><h2>1️⃣ Konekesheni ya Database</h2>";
if ($conn && $conn->connect_error === null) {
    echo "<p class='success'>✅ Database imekonekta vizuri</p>";
} else {
    echo "<p class='error'>❌ Kosa la konekesheni: " . $conn->connect_error . "</p>";
    exit();
}
echo "</div>";

// 2. Check tables
echo "<div class='table-result'><h2>2️⃣ Jedwali zilizopo</h2>";
$tables = ['users', 'crops', 'locations', 'prices', 'regions', 'districts', 'crop_prices', 'crop_price_history', 'listings', 'likes'];
foreach ($tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    $status = ($result && $result->num_rows > 0) ? "<span class='success'>✅ Ipo</span>" : "<span class='error'>❌ Hakipo</span>";
    echo "📊 <strong>$table</strong>: $status<br>";
}
echo "</div>";

// 3. Check data in key tables
echo "<div class='table-result'><h2>3️⃣ Data kwenye Jedwali</h2>";
$counts = [
    'crops' => 'SELECT COUNT(*) as cnt FROM crops',
    'locations' => 'SELECT COUNT(*) as cnt FROM locations',
    'regions' => 'SELECT COUNT(*) as cnt FROM regions',
    'districts' => 'SELECT COUNT(*) as cnt FROM districts',
    'prices' => 'SELECT COUNT(*) as cnt FROM prices',
    'crop_prices' => 'SELECT COUNT(*) as cnt FROM crop_prices'
];

foreach ($counts as $name => $query) {
    $result = $conn->query($query);
    $count = $result ? $result->fetch_assoc()['cnt'] : 0;
    echo "📈 <strong>$name</strong>: $count rekodi<br>";
}
echo "</div>";

// 4. Sample prices from crop_prices
echo "<div class='table-result'><h2>4️⃣ Bei za Mazao kutoka crop_prices</h2>";
$sample = $conn->query("
    SELECT cp.crop_name, r.name as region, d.name as district, cp.price_avg, cp.price_bag_avg, cp.trend
    FROM crop_prices cp
    JOIN regions r ON cp.region_id = r.id
    JOIN districts d ON cp.district_id = d.id
    LIMIT 10
");

if ($sample && $sample->num_rows > 0) {
    echo "<table><tr><th>Zao</th><th>Mkoa</th><th>Wilaya</th><th>Bei/KG</th><th>Bei/Gunia</th><th>Hali</th></tr>";
    while ($row = $sample->fetch_assoc()) {
        echo "<tr>
            <td>{$row['crop_name']}</td>
            <td>{$row['region']}</td>
            <td>{$row['district']}</td>
            <td>TZS " . number_format($row['price_avg']) . "</td>
            <td>TZS " . number_format($row['price_bag_avg']) . "</td>
            <td>{$row['trend']}</td>
        </tr>";
    }
    echo "</table>";
} else {
    echo "<p class='error'>❌ Hakuna bei katika crop_prices</p>";
}
echo "</div>";

// 5. Test API calls
echo "<div class='table-result'><h2>5️⃣ Jaribio la API</h2>";
echo "<p><strong>GET /api/crop_prices_v2.php?action=regions</strong></p>";
$ch = curl_init('http://localhost/crop_price_system/api/crop_prices_v2.php?action=regions');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
curl_close($ch);
$data = json_decode($response, true);
if ($data && isset($data['success']) && $data['success']) {
    echo "<p class='success'>✅ API inarudisha mkoa: " . count($data['data']) . " mikoa</p>";
    echo "<pre>" . json_encode($data['data'][0] ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "</pre>";
} else {
    echo "<p class='error'>❌ API isiterudi sahihi</p>";
    echo "<pre>$response</pre>";
}
echo "</div>";

// 6. Test get_prices.php
echo "<div class='table-result'><h2>6️⃣ Jaribio la get_prices.php</h2>";
echo "<p><strong>GET /api/get_prices.php?crop_id=1&district=Kinondoni</strong></p>";
$ch = curl_init('http://localhost/crop_price_system/api/get_prices.php?crop_id=1&district=Kinondoni');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
curl_close($ch);
$data = json_decode($response, true);
if ($data && isset($data['success'])) {
    if ($data['success']) {
        echo "<p class='success'>✅ API inarudisha bei vizuri</p>";
        echo "<pre>" . json_encode($data['data'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "</pre>";
    } else {
        echo "<p class='error'>⚠️ " . $data['message'] . "</p>";
    }
} else {
    echo "<p class='error'>❌ API isiterudi JSON sahihi</p>";
    echo "<pre>$response</pre>";
}
echo "</div>";

// 7. Test prices API with crop_prices table
echo "<div class='table-result'><h2>7️⃣ Jaribio la crop_prices_v2.php (prices)</h2>";
echo "<p><strong>GET /api/crop_prices_v2.php?action=prices&region_id=1</strong></p>";
$ch = curl_init('http://localhost/crop_price_system/api/crop_prices_v2.php?action=prices&region_id=1');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
curl_close($ch);
$data = json_decode($response, true);
if ($data && isset($data['success']) && $data['success']) {
    echo "<p class='success'>✅ API inarudisha bei: " . count($data['data']) . " rekodi</p>";
    if (count($data['data']) > 0) {
        echo "<pre>" . json_encode($data['data'][0], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "</pre>";
    }
} else {
    echo "<p class='error'>❌ API isiterudi sahihi</p>";
    echo "<pre>" . ($response ?: 'Hakuna response') . "</pre>";
}
echo "</div>";

echo "<div class='table-result'><h2>✅ Muhtasari</h2>";
echo "<p>Database na API zinatakikana kuwa zinakonekta. Jaribu API endpoint kwenye browser au dashboard.</p>";
echo "</div>";
?>
