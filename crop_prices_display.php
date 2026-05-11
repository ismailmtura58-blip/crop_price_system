<?php
require_once __DIR__ . '/config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$is_logged_in = isset($_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Daily Crop Prices - SokoShamba | Tanzania Market Prices</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

.nav-links a:hover, .nav-links a.active {
    color: var(--primary);
}

.container {
    max-width: 1400px;
    margin: 1.5rem auto;
    padding: 0 1.5rem;
}

/* Hero */
.hero {
    background: linear-gradient(135deg, var(--primary), var(--secondary));
    border-radius: 24px;
    padding: 2rem;
    margin-bottom: 2rem;
    color: white;
    text-align: center;
    position: relative;
    overflow: hidden;
}

.hero::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, rgba(255,255,255,0.1) 1px, transparent 1px);
    background-size: 50px 50px;
    animation: moveBg 20s linear infinite;
}

@keyframes moveBg {
    0% { transform: translate(0, 0); }
    100% { transform: translate(50px, 50px); }
}

.hero-content {
    position: relative;
    z-index: 1;
}

.hero h1 {
    font-size: 2rem;
    margin-bottom: 0.5rem;
}

.hero p {
    opacity: 0.95;
}

.update-badge {
    display: inline-block;
    background: rgba(255,255,255,0.2);
    padding: 0.3rem 0.8rem;
    border-radius: 20px;
    font-size: 0.8rem;
    margin-top: 1rem;
}

/* Search Section */
.search-section {
    background: var(--card);
    border-radius: 20px;
    padding: 1.5rem;
    margin-bottom: 2rem;
}

.search-box {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
}

.search-input {
    flex: 2;
    position: relative;
}

.search-input i {
    position: absolute;
    left: 1rem;
    top: 50%;
    transform: translateY(-50%);
    color: var(--primary);
}

.search-input input {
    width: 100%;
    padding: 0.8rem 1rem 0.8rem 2.5rem;
    border: 2px solid var(--border);
    border-radius: 12px;
    font-size: 0.9rem;
    background: var(--bg);
    color: var(--text);
}

.filter-group {
    flex: 1;
}

.filter-group select {
    width: 100%;
    padding: 0.8rem;
    border: 2px solid var(--border);
    border-radius: 12px;
    background: var(--bg);
    color: var(--text);
}

.search-btn {
    padding: 0.8rem 1.5rem;
    background: var(--primary);
    color: white;
    border: none;
    border-radius: 12px;
    cursor: pointer;
    font-weight: 600;
    transition: 0.3s;
}

.search-btn:hover {
    background: var(--primary-dark);
    transform: translateY(-2px);
}

/* Unit Toggle */
.unit-toggle {
    display: flex;
    gap: 0.5rem;
    margin-bottom: 1rem;
    justify-content: flex-end;
}

.unit-btn {
    padding: 0.4rem 1rem;
    background: var(--bg);
    border: 1px solid var(--border);
    border-radius: 20px;
    cursor: pointer;
    font-size: 0.8rem;
    color: var(--text);
}

.unit-btn.active {
    background: var(--primary);
    color: white;
    border-color: var(--primary);
}

/* Price Cards */
.price-cards {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 1rem;
    margin-bottom: 2rem;
}

.price-card {
    background: var(--card);
    border-radius: 16px;
    padding: 1rem;
    transition: 0.3s;
}

.price-card:hover {
    transform: translateY(-3px);
}

.crop-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 0.8rem;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid var(--border);
}

.crop-name {
    font-size: 1.1rem;
    font-weight: 700;
    color: var(--primary);
}

.trend {
    font-size: 0.7rem;
    padding: 0.2rem 0.5rem;
    border-radius: 20px;
}

.trend.up {
    background: rgba(34, 197, 94, 0.2);
    color: var(--success);
}

.trend.down {
    background: rgba(239, 68, 68, 0.2);
    color: var(--danger);
}

.trend.stable {
    background: rgba(245, 158, 11, 0.2);
    color: var(--warning);
}

.location {
    font-size: 0.7rem;
    color: var(--text-light);
    margin-bottom: 0.8rem;
}

.price-row {
    display: flex;
    justify-content: space-between;
    margin: 0.5rem 0;
    padding: 0.5rem;
    background: var(--bg);
    border-radius: 10px;
}

.price-label {
    font-size: 0.7rem;
    color: var(--text-light);
}

.price-value {
    font-weight: 700;
    font-size: 1rem;
}

.price-value.kg {
    color: var(--primary);
}

.price-value.bag {
    color: var(--secondary);
}

.price-range {
    font-size: 0.7rem;
    color: var(--text-light);
}

/* Stats Grid */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: var(--card);
    border-radius: 16px;
    padding: 1rem;
    text-align: center;
}

.stat-card i {
    font-size: 1.5rem;
    color: var(--primary);
    margin-bottom: 0.5rem;
}

.stat-value {
    font-size: 1.3rem;
    font-weight: 800;
    color: var(--primary);
}

.stat-label {
    font-size: 0.7rem;
    color: var(--text-light);
}

/* Chart Container */
.chart-container {
    background: var(--card);
    border-radius: 20px;
    padding: 1.5rem;
    margin-bottom: 2rem;
}

.chart-container h3 {
    margin-bottom: 1rem;
    color: var(--text);
}

canvas {
    max-height: 400px;
}

/* Footer */
.footer {
    background: rgba(0,0,0,0.85);
    color: white;
    text-align: center;
    padding: 1.5rem;
    margin-top: 2rem;
}

.loading {
    text-align: center;
    padding: 2rem;
}

.spinner {
    border: 3px solid var(--border);
    border-top-color: var(--primary);
    width: 40px;
    height: 40px;
    border-radius: 50%;
    animation: spin 1s linear infinite;
    margin: 0 auto;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

@media (max-width: 768px) {
    .navbar {
        padding: 0.8rem 1rem;
    }
    
    .nav-links span {
        display: none;
    }
    
    .search-box {
        flex-direction: column;
    }
    
    .hero h1 {
        font-size: 1.3rem;
    }
    
    .price-cards {
        grid-template-columns: 1fr;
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
            <a href="index.php"><i class="fas fa-home"></i><span>Home</span></a>
            <a href="market.php"><i class="fas fa-store"></i><span>Market</span></a>
            <a href="crop_prices_display.php" class="active"><i class="fas fa-chart-line"></i><span>Prices</span></a>
            <?php if($is_logged_in): ?>
                <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a>
                <a href="profile.php"><i class="fas fa-user"></i><span>Profile</span></a>
            <?php endif; ?>
            <a href="#" onclick="toggleDarkMode()"><i class="fas fa-moon"></i><span>Dark</span></a>
            <?php if(!$is_logged_in): ?>
                <a href="login.php"><i class="fas fa-sign-in-alt"></i><span>Login</span></a>
            <?php else: ?>
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i><span>Exit</span></a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="container">
    <div class="hero">
        <div class="hero-content">
            <h1><i class="fas fa-chart-line"></i> Daily Crop Prices Tanzania</h1>
            <p>Live market prices per kilogram and per bag across all regions</p>
            <div class="update-badge">
                <i class="fas fa-sync-alt"></i> Prices updated daily at 8:00 AM
            </div>
        </div>
    </div>
    
    <!-- Unit Toggle -->
    <div class="unit-toggle">
        <button class="unit-btn active" onclick="setUnit('kg')">Per Kilogram (KG)</button>
        <button class="unit-btn" onclick="setUnit('bag')">Per Bag (100 KG)</button>
    </div>
    
    <!-- Search Section -->
    <div class="search-section">
        <div class="search-box">
            <div class="search-input">
                <i class="fas fa-search"></i>
                <input type="text" id="cropSearch" placeholder="Search crop (Maize, Rice, Beans...)" autocomplete="off">
            </div>
            <div class="filter-group">
                <select id="regionFilter">
                    <option value="">All Regions</option>
                </select>
            </div>
            <div class="filter-group">
                <select id="districtFilter" disabled>
                    <option value="">Select Region First</option>
                </select>
            </div>
            <button class="search-btn" onclick="searchPrices()">Search</button>
        </div>
    </div>
    
    <!-- Stats -->
    <div class="stats-grid" id="statsGrid" style="display: none;">
        <div class="stat-card">
            <i class="fas fa-chart-simple"></i>
            <div class="stat-value" id="avgPrice">-</div>
            <div class="stat-label">National Average (TZS)</div>
        </div>
        <div class="stat-card">
            <i class="fas fa-arrow-trend-down"></i>
            <div class="stat-value" id="lowestPrice">-</div>
            <div class="stat-label">Lowest Price (TZS)</div>
        </div>
        <div class="stat-card">
            <i class="fas fa-arrow-trend-up"></i>
            <div class="stat-value" id="highestPrice">-</div>
            <div class="stat-label">Highest Price (TZS)</div>
        </div>
        <div class="stat-card">
            <i class="fas fa-store"></i>
            <div class="stat-value" id="totalMarkets">-</div>
            <div class="stat-label">Markets Reporting</div>
        </div>
    </div>
    
    <!-- Price Cards -->
    <div id="priceCards" class="price-cards">
        <div class="loading">
            <div class="spinner"></div>
            <p>Loading prices...</p>
        </div>
    </div>
    
    <!-- Price Chart -->
    <div class="chart-container" id="chartContainer" style="display: none;">
        <h3><i class="fas fa-chart-bar"></i> Price Comparison by Region</h3>
        <canvas id="priceChart"></canvas>
    </div>
</div>

<footer class="footer">
    <p>© 2024 SokoShamba — Daily Crop Prices Tanzania</p>
    <p style="margin-top: 0.5rem; font-size: 0.7rem;">
        <i class="fas fa-chart-line"></i> Prices updated daily | 
        <i class="fas fa-balance-scale"></i> 1 Bag = 100 KG | 
        <i class="fas fa-calendar"></i> Last update: Today 8:00 AM
    </p>
</footer>

<script>
let currentUnit = 'kg';
let priceChart = null;
let regionsData = [];

// Load regions
async function loadRegions() {
    try {
        const response = await fetch('api/crop_prices_v2.php?action=regions');
        const data = await response.json();
        
        if (data.success) {
            regionsData = data.data;
            const regionFilter = document.getElementById('regionFilter');
            regionFilter.innerHTML = '<option value="">All Regions</option>';
            
            data.data.forEach(region => {
                regionFilter.innerHTML += `<option value="${region.id}">${region.name} (${region.district_count} districts)</option>`;
            });
        }
    } catch (error) {
        console.error('Error loading regions:', error);
    }
}

// Load districts
async function loadDistricts(regionId) {
    if (!regionId) {
        document.getElementById('districtFilter').innerHTML = '<option value="">Select Region First</option>';
        document.getElementById('districtFilter').disabled = true;
        return;
    }
    
    try {
        const response = await fetch(`api/crop_prices_v2.php?action=prices&region_id=${regionId}`);
        const data = await response.json();
        
        if (data.success) {
            const districts = [...new Map(data.data.map(item => [item.district, item])).values()];
            const select = document.getElementById('districtFilter');
            select.innerHTML = '<option value="">All Districts</option>';
            
            districts.forEach(district => {
                select.innerHTML += `<option value="${district.district}">${district.district}</option>`;
            });
            select.disabled = false;
        }
    } catch (error) {
        console.error('Error loading districts:', error);
    }
}

// Search prices
async function searchPrices() {
    const crop = document.getElementById('cropSearch').value;
    const regionId = document.getElementById('regionFilter').value;
    const districtName = document.getElementById('districtFilter').value;
    
    let url = `api/crop_prices_v2.php?action=prices`;
    if (crop) url += `&crop=${encodeURIComponent(crop)}`;
    if (regionId) url += `&region_id=${regionId}`;
    
    showLoading();
    
    try {
        const response = await fetch(url);
        const data = await response.json();
        
        if (data.success) {
            let filteredData = data.data;
            if (districtName) {
                filteredData = filteredData.filter(p => p.district === districtName);
            }
            displayPrices(filteredData);
            
            if (crop && filteredData.length > 0) {
                loadCropComparison(crop);
                document.getElementById('statsGrid').style.display = 'grid';
                document.getElementById('chartContainer').style.display = 'block';
            } else {
                document.getElementById('statsGrid').style.display = 'none';
                document.getElementById('chartContainer').style.display = 'none';
            }
        }
    } catch (error) {
        console.error('Error searching prices:', error);
    }
}

// Display prices as cards
function displayPrices(prices) {
    const container = document.getElementById('priceCards');
    
    if (prices.length === 0) {
        container.innerHTML = '<div class="loading"><p>No prices found for selected filters</p></div>';
        return;
    }
    
    container.innerHTML = '';
    
    // Calculate stats
    const avgPrices = prices.map(p => currentUnit === 'kg' ? p.kg.avg : p.bag.avg);
    const avgPrice = avgPrices.reduce((a, b) => a + b, 0) / avgPrices.length;
    const lowestPrice = Math.min(...avgPrices);
    const highestPrice = Math.max(...avgPrices);
    
    document.getElementById('avgPrice').innerHTML = `TZS ${Math.round(avgPrice).toLocaleString()}`;
    document.getElementById('lowestPrice').innerHTML = `TZS ${lowestPrice.toLocaleString()}`;
    document.getElementById('highestPrice').innerHTML = `TZS ${highestPrice.toLocaleString()}`;
    document.getElementById('totalMarkets').innerHTML = prices.length;
    
    prices.forEach(price => {
        const card = document.createElement('div');
        card.className = 'price-card';
        
        const currentPrice = currentUnit === 'kg' ? price.kg : price.bag;
        const priceMin = currentUnit === 'kg' ? price.kg.min : price.bag.min;
        const priceMax = currentUnit === 'kg' ? price.kg.max : price.bag.max;
        const unitText = currentUnit === 'kg' ? 'KG' : 'Bag (100 KG)';
        
        card.innerHTML = `
            <div class="crop-header">
                <span class="crop-name">🌾 ${price.crop}</span>
                <span class="trend ${price.trend}">${price.trend_text}</span>
            </div>
            <div class="location">
                <i class="fas fa-map-marker-alt"></i> ${price.region} • ${price.district}
            </div>
            <div class="price-row">
                <span class="price-label">Current Price</span>
                <span class="price-value ${currentUnit}">TZS ${currentPrice.avg.toLocaleString()}</span>
            </div>
            <div class="price-row">
                <span class="price-label">Price Range</span>
                <span class="price-range">TZS ${priceMin.toLocaleString()} - ${priceMax.toLocaleString()} / ${unitText}</span>
            </div>
            ${price.percentage_change !== 0 ? `
            <div class="price-row">
                <span class="price-label">24h Change</span>
                <span class="price-range" style="color: ${price.percentage_change > 0 ? 'var(--success)' : 'var(--danger)'}">
                    ${price.percentage_change > 0 ? '📈 +' : '📉 '}${Math.abs(price.percentage_change).toFixed(1)}%
                </span>
            </div>
            ` : ''}
            <div class="price-row">
                <span class="price-label">Last Updated</span>
                <span class="price-range">${new Date(price.last_updated).toLocaleDateString()}</span>
            </div>
        `;
        
        container.appendChild(card);
    });
}

// Load crop comparison for chart
async function loadCropComparison(crop) {
    try {
        const response = await fetch(`api/crop_prices_v2.php?action=compare&crop=${encodeURIComponent(crop)}`);
        const data = await response.json();
        
        if (data.success && data.by_region) {
            updateChart(data.by_region, crop);
            
            // Update stats with national data
            if (data.national_average) {
                const avgValue = currentUnit === 'kg' ? data.national_average.kg : data.national_average.bag;
                document.getElementById('avgPrice').innerHTML = `TZS ${avgValue.toLocaleString()}`;
                document.getElementById('lowestPrice').innerHTML = `TZS ${(currentUnit === 'kg' ? data.national_extremes.lowest_kg : data.national_extremes.lowest_bag).toLocaleString()}`;
                document.getElementById('highestPrice').innerHTML = `TZS ${(currentUnit === 'kg' ? data.national_extremes.highest_kg : data.national_extremes.highest_bag).toLocaleString()}`;
                document.getElementById('totalMarkets').innerHTML = data.markets_count;
            }
        }
    } catch (error) {
        console.error('Error loading comparison:', error);
    }
}

// Update chart
function updateChart(regionData, cropName) {
    const ctx = document.getElementById('priceChart').getContext('2d');
    
    if (priceChart) {
        priceChart.destroy();
    }
    
    const regions = regionData.map(r => r.region);
    const prices = regionData.map(r => currentUnit === 'kg' ? Math.round(r.avg_kg_price) : Math.round(r.avg_bag_price));
    
    priceChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: regions,
            datasets: [{
                label: `Average Price for ${cropName} (TZS/${currentUnit === 'kg' ? 'KG' : 'Bag'})`,
                data: prices,
                backgroundColor: 'rgba(16, 185, 129, 0.6)',
                borderColor: 'rgba(16, 185, 129, 1)',
                borderWidth: 2,
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    position: 'top',
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return `Price: TZS ${context.raw.toLocaleString()}`;
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: `Price (TZS/${currentUnit === 'kg' ? 'KG' : 'Bag'})`
                    }
                }
            }
        }
    });
}

// Set unit (KG or Bag)
function setUnit(unit) {
    currentUnit = unit;
    document.querySelectorAll('.unit-btn').forEach(btn => btn.classList.remove('active'));
    if (unit === 'kg') {
        document.querySelector('.unit-btn:first-child').classList.add('active');
    } else {
        document.querySelector('.unit-btn:last-child').classList.add('active');
    }
    searchPrices();
}

// Show loading
function showLoading() {
    document.getElementById('priceCards').innerHTML = `
        <div class="loading">
            <div class="spinner"></div>
            <p>Loading prices...</p>
        </div>
    `;
}

// Toggle dark mode
function toggleDarkMode() {
    document.body.classList.toggle('dark-mode');
    localStorage.setItem('darkMode', document.body.classList.contains('dark-mode'));
}

// Event listeners
document.getElementById('regionFilter').addEventListener('change', function() {
    loadDistricts(this.value);
});

document.getElementById('cropSearch').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        searchPrices();
    }
});

// Initialize
if (localStorage.getItem('darkMode') === 'true') {
    document.body.classList.add('dark-mode');
}

loadRegions();
searchPrices();
</script>

</body>
</html>