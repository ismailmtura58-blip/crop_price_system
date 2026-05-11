<?php
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();

// Get statistics
$listings_count = $conn->query("SELECT COUNT(*) as total FROM listings WHERE user_id = $user_id")->fetch_assoc()['total'];
$views_count = $conn->query("SELECT SUM(views) as total FROM listings WHERE user_id = $user_id")->fetch_assoc()['total'] ?? 0;
$likes_count = $conn->query("SELECT COUNT(*) as total FROM likes l JOIN listings li ON l.listing_id = li.id WHERE li.user_id = $user_id")->fetch_assoc()['total'] ?? 0;
$total_crops = $conn->query("SELECT COUNT(*) as total FROM crops")->fetch_assoc()['total'];

// Get recent prices for chart
$recent_prices = $conn->query("
    SELECT cp.*, c.name as crop_name, r.name as region_name 
    FROM crop_prices cp
    JOIN crops c ON cp.crop_id = c.id
    JOIN regions r ON cp.region_id = r.id
    ORDER BY cp.last_updated DESC LIMIT 5
");

// Get data for chart
$chart_data = $conn->query("
    SELECT c.name, cp.price_per_kg, r.name as region
    FROM crop_prices cp
    JOIN crops c ON cp.crop_id = c.id
    JOIN regions r ON cp.region_id = r.id
    LIMIT 10
");

$crop_names = [];
$prices = [];
while($row = $chart_data->fetch_assoc()) {
    $crop_names[] = $row['name'] . ' (' . $row['region'] . ')';
    $prices[] = $row['price_per_kg'];
}

// Get crops for calculator dropdown
$crops = $conn->query("SELECT id, name FROM crops ORDER BY name");
$regions = $conn->query("SELECT id, name FROM regions ORDER BY name");
?>

<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - SokoShamba</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        *{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'Segoe UI',sans-serif;background:#f0f2f5;}
        .navbar{background:linear-gradient(135deg,#10b981,#059669);color:white;padding:15px 30px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:15px;}
        .logo{font-size:24px;font-weight:bold;}
        .logo i{margin-right:10px;}
        .nav-links a{color:white;text-decoration:none;margin-left:20px;padding:8px 15px;border-radius:8px;}
        .nav-links a:hover{background:rgba(255,255,255,0.2);}
        .container{max-width:1400px;margin:0 auto;padding:30px;}
        .welcome-banner{background:linear-gradient(135deg,#667eea,#764ba2);border-radius:20px;padding:30px;color:white;margin-bottom:30px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;}
        .welcome-text h1{font-size:28px;margin-bottom:10px;}
        .stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:20px;margin-bottom:30px;}
        .stat-card{background:white;border-radius:16px;padding:20px;display:flex;align-items:center;gap:15px;box-shadow:0 2px 10px rgba(0,0,0,0.05);}
        .stat-icon{width:50px;height:50px;background:#10b98120;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:24px;color:#10b981;}
        .stat-info h3{font-size:28px;font-weight:800;color:#1f2937;}
        .stat-info p{color:#6b7280;font-size:14px;}
        .calculator-section{background:white;border-radius:20px;padding:25px;margin-bottom:30px;}
        .section-title{font-size:20px;margin-bottom:20px;display:flex;align-items:center;gap:10px;}
        .calc-form{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:15px;align-items:end;}
        .calc-form select,.calc-form input{width:100%;padding:12px;border:1px solid #e5e7eb;border-radius:10px;}
        .calc-btn{background:#10b981;color:white;border:none;padding:12px 25px;border-radius:10px;cursor:pointer;font-weight:bold;}
        .calc-result{margin-top:20px;padding:20px;background:#f0fdf4;border-radius:12px;display:none;}
        .calc-result.show{display:block;}
        .two-columns{display:grid;grid-template-columns:1fr 1fr;gap:25px;margin-bottom:30px;}
        .chart-box,.prices-box{background:white;border-radius:20px;padding:20px;}
        .price-item{display:flex;justify-content:space-between;padding:12px 0;border-bottom:1px solid #e5e7eb;}
        .price-crop{font-weight:600;}
        .price-value{color:#10b981;font-weight:bold;}
        .footer{background:#1f2937;color:white;text-align:center;padding:20px;margin-top:30px;}
        @media(max-width:768px){.two-columns{grid-template-columns:1fr;}.container{padding:15px;}}
    </style>
</head>
<body>
<nav class="navbar">
    <div class="logo"><i class="fas fa-leaf"></i> SokoShamba</div>
    <div class="nav-links">
        <a href="dashboard.php" style="background:rgba(255,255,255,0.2);">Nyumbani</a>
        <a href="market.php">Soko</a>
        <a href="profile.php">Profaili</a>
        <a href="security.php">Usalama</a>
        <a href="logout.php">Toka</a>
    </div>
</nav>

<div class="container">
    <div class="welcome-banner">
        <div class="welcome-text">
            <h1>Karibu, <?php echo htmlspecialchars($user['full_name']); ?>! 👋</h1>
            <p>Karibu kwenye SokoShamba - Mfumo wako wa bei za mazao</p>
        </div>
        <div class="date-badge">
            <i class="fas fa-calendar"></i> <?php echo date('d F Y'); ?>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat-card"><div class="stat-icon"><i class="fas fa-box"></i></div><div class="stat-info"><h3><?php echo $listings_count; ?></h3><p>Matangazo yako</p></div></div>
        <div class="stat-card"><div class="stat-icon"><i class="fas fa-eye"></i></div><div class="stat-info"><h3><?php echo number_format($views_count); ?></h3><p>Marejeo</p></div></div>
        <div class="stat-card"><div class="stat-icon"><i class="fas fa-heart"></i></div><div class="stat-info"><h3><?php echo number_format($likes_count); ?></h3><p>Wateja waliopenda</p></div></div>
        <div class="stat-card"><div class="stat-icon"><i class="fas fa-seedling"></i></div><div class="stat-info"><h3><?php echo $total_crops; ?></h3><p>Mazao mfumoni</p></div></div>
    </div>

    <div class="calculator-section">
        <div class="section-title"><i class="fas fa-calculator"></i><h3>Kikokotoo cha haraka cha bei</h3></div>
        <div class="calc-form">
            <select id="calc_crop">
                <option value="">-- Chagua zao --</option>
                <?php while($crop = $crops->fetch_assoc()): ?>
                    <option value="<?php echo $crop['id']; ?>"><?php echo $crop['name']; ?></option>
                <?php endwhile; ?>
            </select>
            <select id="calc_region">
                <option value="">-- Chagua mkoa --</option>
                <?php while($region = $regions->fetch_assoc()): ?>
                    <option value="<?php echo $region['id']; ?>"><?php echo $region['name']; ?></option>
                <?php endwhile; ?>
            </select>
            <input type="number" id="calc_weight" placeholder="Uzani (KG)">
            <button class="calc-btn" onclick="calculatePrice()"><i class="fas fa-calculator"></i> Hesabu</button>
        </div>
        <div id="calc_result" class="calc-result"><h4>Matokeo:</h4><p id="result_text"></p></div>
    </div>

    <div class="two-columns">
        <div class="chart-box">
            <div class="section-title"><i class="fas fa-chart-line"></i><h3>Mwenendo wa bei</h3></div>
            <canvas id="priceChart" height="250"></canvas>
        </div>
        <div class="prices-box">
            <div class="section-title"><i class="fas fa-clock"></i><h3>Bei za hivi karibuni</h3></div>
            <?php while($price = $recent_prices->fetch_assoc()): ?>
            <div class="price-item">
                <div><div class="price-crop">🌾 <?php echo htmlspecialchars($price['crop_name']); ?></div><div class="price-region"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($price['region_name']); ?></div></div>
                <div class="price-value">TZS <?php echo number_format($price['price_per_kg']); ?>/KG</div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</div>

<footer class="footer">
    <p>© <?php echo date('Y'); ?> SokoShamba - Kuunganisha Wakulima na Masoko</p>
</footer>

<script>
function calculatePrice() {
    const cropId = document.getElementById('calc_crop').value;
    const regionId = document.getElementById('calc_region').value;
    const weight = document.getElementById('calc_weight').value;
    
    if(!cropId || !regionId || !weight){
        alert('Tafadhali jaza sehemu zote');
        return;
    }
    
    fetch(`api/get_prices.php?crop_id=${cropId}&region_id=${regionId}`)
        .then(response => response.json())
        .then(data => {
            if(data.success){
                const total = data.data.price_per_kg * weight;
                document.getElementById('result_text').innerHTML = `
                    <strong>Bei kwa KG:</strong> TZS ${data.data.price_per_kg.toLocaleString()}<br>
                    <strong>Bei kwa Gunia:</strong> TZS ${data.data.price_per_bag.toLocaleString()}<br>
                    <strong>Uzani wako:</strong> ${weight.toLocaleString()} KG<br>
                    <strong>Jumla ya bei:</strong> TZS ${total.toLocaleString()}
                `;
                document.getElementById('calc_result').classList.add('show');
            } else {
                alert('Hakuna bei iliyopatikana kwa chaguo hili');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Kuna tatizo, tafadhali jaribu tena');
        });
}

const ctx = document.getElementById('priceChart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($crop_names); ?>,
        datasets: [{
            label: 'Bei (TZS/KG)',
            data: <?php echo json_encode($prices); ?>,
            backgroundColor: '#10b981',
            borderRadius: 8
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true
    }
});
</script>
</body>
</html>