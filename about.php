<?php
require_once __DIR__ . '/config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// No login required for about page
$is_logged_in = isset($_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>About Us - SokoShamba</title>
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
    --accent: #f59e0b;
    --dark: #0f172a;
    --light: #f8fafc;
    --gray: #64748b;
    --card: #ffffff;
    --text: #1e293b;
    --border: #e2e8f0;
}

body {
    font-family: 'Inter', sans-serif;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    min-height: 100vh;
    overflow-x: hidden;
}

body.dark-mode {
    --dark: #ffffff;
    --card: #1e293b;
    --text: #f1f5f9;
    --gray: #94a3b8;
    --border: #334155;
    --light: #0f172a;
}

/* Navbar */
.navbar {
    background: rgba(255, 255, 255, 0.98);
    backdrop-filter: blur(10px);
    padding: 0.8rem 2rem;
    position: sticky;
    top: 0;
    z-index: 1000;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
}

body.dark-mode .navbar {
    background: rgba(30, 41, 59, 0.98);
}

.nav-container {
    max-width: 1200px;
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

.nav-links a.active {
    color: var(--primary);
    font-weight: 600;
}

/* Hero Section */
.hero {
    background: linear-gradient(135deg, var(--primary), var(--secondary));
    color: white;
    padding: 4rem 2rem;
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
    max-width: 800px;
    margin: 0 auto;
}

.hero h1 {
    font-size: 3rem;
    margin-bottom: 1rem;
    animation: fadeInDown 0.6s;
}

.hero p {
    font-size: 1.2rem;
    opacity: 0.95;
    animation: fadeInUp 0.6s;
}

@keyframes fadeInDown {
    from {
        opacity: 0;
        transform: translateY(-30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Container */
.container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 2rem;
}

/* Mission & Vision Cards */
.mission-vision {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 2rem;
    margin-bottom: 3rem;
}

.mv-card {
    background: var(--card);
    border-radius: 20px;
    padding: 2rem;
    text-align: center;
    transition: all 0.3s;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
}

.mv-card:hover {
    transform: translateY(-5px);
}

.mv-card i {
    font-size: 3rem;
    color: var(--primary);
    margin-bottom: 1rem;
}

.mv-card h3 {
    font-size: 1.5rem;
    color: var(--primary);
    margin-bottom: 1rem;
}

.mv-card p {
    color: var(--gray);
    line-height: 1.6;
}

/* Stats Section */
.stats-section {
    background: var(--card);
    border-radius: 20px;
    padding: 3rem 2rem;
    margin-bottom: 3rem;
    text-align: center;
}

.stats-section h2 {
    font-size: 2rem;
    color: var(--text);
    margin-bottom: 2rem;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 2rem;
}

.stat-item {
    text-align: center;
}

.stat-number {
    font-size: 2.5rem;
    font-weight: 800;
    color: var(--primary);
}

.stat-label {
    color: var(--gray);
    margin-top: 0.5rem;
}

/* Features Section */
.features {
    margin-bottom: 3rem;
}

.section-title {
    text-align: center;
    font-size: 2rem;
    color: var(--text);
    margin-bottom: 2rem;
}

.features-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 2rem;
}

.feature-card {
    background: var(--card);
    border-radius: 16px;
    padding: 1.5rem;
    text-align: center;
    transition: all 0.3s;
}

.feature-card:hover {
    transform: translateY(-5px);
}

.feature-icon {
    width: 70px;
    height: 70px;
    background: linear-gradient(135deg, var(--primary), var(--secondary));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1rem;
}

.feature-icon i {
    font-size: 2rem;
    color: white;
}

.feature-card h4 {
    font-size: 1.2rem;
    color: var(--text);
    margin-bottom: 0.5rem;
}

.feature-card p {
    color: var(--gray);
    line-height: 1.5;
}

/* Team Section */
.team {
    margin-bottom: 3rem;
}

.team-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 2rem;
}

.team-card {
    background: var(--card);
    border-radius: 16px;
    overflow: hidden;
    text-align: center;
    transition: all 0.3s;
}

.team-card:hover {
    transform: translateY(-5px);
}

.team-img {
    width: 100%;
    height: 250px;
    object-fit: cover;
    background: linear-gradient(135deg, var(--primary), var(--secondary));
    display: flex;
    align-items: center;
    justify-content: center;
}

.team-img i {
    font-size: 5rem;
    color: white;
}

.team-info {
    padding: 1.5rem;
}

.team-info h4 {
    font-size: 1.2rem;
    color: var(--text);
    margin-bottom: 0.25rem;
}

.team-info p {
    color: var(--primary);
    font-weight: 600;
    margin-bottom: 0.5rem;
}

.team-info .bio {
    color: var(--gray);
    font-size: 0.85rem;
    line-height: 1.5;
}

/* Testimonials */
.testimonials {
    background: var(--card);
    border-radius: 20px;
    padding: 3rem 2rem;
    margin-bottom: 3rem;
}

.testimonials-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 2rem;
    margin-top: 2rem;
}

.testimonial-card {
    background: var(--light);
    border-radius: 16px;
    padding: 1.5rem;
    text-align: center;
}

.testimonial-card i {
    font-size: 2rem;
    color: var(--primary);
    margin-bottom: 1rem;
}

.testimonial-text {
    color: var(--text);
    font-style: italic;
    line-height: 1.6;
    margin-bottom: 1rem;
}

.testimonial-author {
    font-weight: 700;
    color: var(--primary);
}

/* CTA Section */
.cta-section {
    background: linear-gradient(135deg, var(--primary), var(--secondary));
    border-radius: 20px;
    padding: 3rem;
    text-align: center;
    color: white;
}

.cta-section h3 {
    font-size: 1.8rem;
    margin-bottom: 1rem;
}

.cta-section p {
    margin-bottom: 1.5rem;
    opacity: 0.95;
}

.cta-buttons {
    display: flex;
    gap: 1rem;
    justify-content: center;
    flex-wrap: wrap;
}

.btn {
    padding: 0.8rem 1.5rem;
    border-radius: 12px;
    font-weight: 600;
    text-decoration: none;
    transition: 0.3s;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.btn-primary {
    background: white;
    color: var(--primary);
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.2);
}

.btn-outline {
    border: 2px solid white;
    color: white;
}

.btn-outline:hover {
    background: white;
    color: var(--primary);
}

/* Footer */
.footer {
    background: rgba(0, 0, 0, 0.85);
    color: white;
    text-align: center;
    padding: 2rem;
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
    
    .hero h1 {
        font-size: 2rem;
    }
    
    .hero p {
        font-size: 1rem;
    }
    
    .mission-vision {
        grid-template-columns: 1fr;
    }
    
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .section-title {
        font-size: 1.5rem;
    }
    
    .container {
        padding: 1rem;
    }
    
    .cta-section {
        padding: 2rem;
    }
    
    .cta-section h3 {
        font-size: 1.3rem;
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
            <a href="about.php" class="active"><i class="fas fa-info-circle"></i><span>About</span></a>
            <?php if($is_logged_in): ?>
                <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a>
                <a href="profile.php"><i class="fas fa-user"></i><span>Profile</span></a>
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
            <?php else: ?>
                <a href="login.php"><i class="fas fa-sign-in-alt"></i><span>Login</span></a>
                <a href="register.php"><i class="fas fa-user-plus"></i><span>Register</span></a>
            <?php endif; ?>
            <a href="#" onclick="toggleDarkMode()"><i class="fas fa-moon"></i><span>Dark</span></a>
        </div>
    </div>
</div>

<!-- Hero Section -->
<div class="hero">
    <div class="hero-content">
        <h1>About SokoShamba</h1>
        <p>Empowering Farmers, Connecting Markets, Growing Together</p>
    </div>
</div>

<div class="container">
    <!-- Mission & Vision -->
    <div class="mission-vision">
        <div class="mv-card">
            <i class="fas fa-bullseye"></i>
            <h3>Our Mission</h3>
            <p>To empower farmers by providing a digital marketplace that connects them directly with buyers, ensuring fair prices, reducing post-harvest losses, and promoting sustainable agriculture across Tanzania.</p>
        </div>
        <div class="mv-card">
            <i class="fas fa-eye"></i>
            <h3>Our Vision</h3>
            <p>To become Africa's leading agricultural marketplace, transforming the way farm produce is traded and creating a sustainable ecosystem where farmers thrive and communities prosper.</p>
        </div>
    </div>

    <!-- Stats Section -->
    <div class="stats-section">
        <h2>Our Impact in Numbers</h2>
        <div class="stats-grid">
            <div class="stat-item">
                <div class="stat-number" id="farmersCount">0</div>
                <div class="stat-label">Active Farmers</div>
            </div>
            <div class="stat-item">
                <div class="stat-number" id="listingsCount">0</div>
                <div class="stat-label">Products Listed</div>
            </div>
            <div class="stat-item">
                <div class="stat-number" id="transactionsCount">0</div>
                <div class="stat-label">Successful Trades</div>
            </div>
            <div class="stat-item">
                <div class="stat-number" id="buyersCount">0</div>
                <div class="stat-label">Happy Buyers</div>
            </div>
        </div>
    </div>

    <!-- Features -->
    <div class="features">
        <h2 class="section-title">Why Choose SokoShamba?</h2>
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-handshake"></i>
                </div>
                <h4>Direct Connection</h4>
                <p>Connect directly with farmers and buyers without middlemen, ensuring better prices for both parties.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <h4>Secure Transactions</h4>
                <p>Safe and secure payment system with buyer protection and verified sellers.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-truck"></i>
                </div>
                <h4>Fast Delivery</h4>
                <p>Nationwide delivery network ensuring your produce reaches customers fresh and on time.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <h4>Market Insights</h4>
                <p>Real-time market prices and trends to help you make informed selling decisions.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-headset"></i>
                </div>
                <h4>24/7 Support</h4>
                <p>Dedicated customer support team ready to assist you anytime, anywhere.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-mobile-alt"></i>
                </div>
                <h4>Easy to Use</h4>
                <p>Simple and intuitive platform accessible on both mobile and desktop devices.</p>
            </div>
        </div>
    </div>

    <!-- Our Story -->
    <div class="mission-vision" style="margin-bottom: 3rem;">
        <div class="mv-card">
            <i class="fas fa-history"></i>
            <h3>Our Story</h3>
            <p>Founded in 2024, SokoShamba was born from a simple idea: to bridge the gap between farmers and markets. We saw farmers struggling to get fair prices for their produce while buyers paid premium prices due to middlemen. Our platform eliminates this gap, creating a transparent, efficient, and fair marketplace for all.</p>
        </div>
        <div class="mv-card">
            <i class="fas fa-heart"></i>
            <h3>Our Values</h3>
            <p>Integrity, Innovation, Community, and Sustainability drive everything we do. We believe in fair trade, supporting local farmers, and building a sustainable future for agriculture in Tanzania and beyond.</p>
        </div>
    </div>

    <!-- Team Section -->
    <div class="team">
        <h2 class="section-title">Meet Our Team</h2>
        <div class="team-grid">
            <div class="team-card">
                <div class="team-img">
                    <i class="fas fa-user-circle"></i>
                </div>
                <div class="team-info">
                    <h4>John Mwangi</h4>
                    <p>Founder & CEO</p>
                    <p class="bio">Agricultural economist with 15+ years experience in agribusiness and market development.</p>
                </div>
            </div>
            <div class="team-card">
                <div class="team-img">
                    <i class="fas fa-user-circle"></i>
                </div>
                <div class="team-info">
                    <h4>Sarah Kimathi</h4>
                    <p>Head of Operations</p>
                    <p class="bio">Supply chain expert ensuring smooth delivery and logistics for all products.</p>
                </div>
            </div>
            <div class="team-card">
                <div class="team-img">
                    <i class="fas fa-user-circle"></i>
                </div>
                <div class="team-info">
                    <h4>David Ochieng</h4>
                    <p>Tech Lead</p>
                    <p class="bio">Full-stack developer building robust and scalable marketplace solutions.</p>
                </div>
            </div>
            <div class="team-card">
                <div class="team-img">
                    <i class="fas fa-user-circle"></i>
                </div>
                <div class="team-info">
                    <h4>Grace Mwangi</h4>
                    <p>Customer Success</p>
                    <p class="bio">Passionate about helping farmers succeed and ensuring customer satisfaction.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Testimonials -->
    <div class="testimonials">
        <h2 class="section-title">What Our Users Say</h2>
        <div class="testimonials-grid">
            <div class="testimonial-card">
                <i class="fas fa-quote-left"></i>
                <p class="testimonial-text">"SokoShamba has transformed my farming business. I now get better prices for my maize and reach customers I never thought possible!"</p>
                <p class="testimonial-author">- James K., Farmer</p>
            </div>
            <div class="testimonial-card">
                <i class="fas fa-quote-left"></i>
                <p class="testimonial-text">"Finding quality produce at fair prices has never been easier. The platform is user-friendly and the delivery is always on time."</p>
                <p class="testimonial-author">- Mary W., Buyer</p>
            </div>
            <div class="testimonial-card">
                <i class="fas fa-quote-left"></i>
                <p class="testimonial-text">"The customer support team is amazing! They helped me list my products and I sold out within a week. Highly recommended!"</p>
                <p class="testimonial-author">- Peter O., Farmer</p>
            </div>
        </div>
    </div>

    <!-- CTA Section -->
    <div class="cta-section">
        <h3>Ready to Start Trading?</h3>
        <p>Join thousands of farmers and buyers already using SokoShamba</p>
        <div class="cta-buttons">
            <?php if($is_logged_in): ?>
                <a href="market.php" class="btn btn-primary"><i class="fas fa-store"></i> Visit Market</a>
                <a href="profile.php" class="btn btn-outline"><i class="fas fa-user"></i> My Profile</a>
            <?php else: ?>
                <a href="register.php" class="btn btn-primary"><i class="fas fa-user-plus"></i> Register Now</a>
                <a href="login.php" class="btn btn-outline"><i class="fas fa-sign-in-alt"></i> Login</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<footer class="footer">
    <p>© 2024 SokoShamba — Empowering Farmers, Connecting Markets</p>
    <p style="margin-top: 0.5rem; font-size: 0.8rem;">
        <i class="fas fa-map-marker-alt"></i> Tanzania | 
        <i class="fas fa-envelope"></i> info@sokoshamba.com | 
        <i class="fas fa-phone"></i> +255 123 456 789
    </p>
</footer>

<script>
// Dark mode toggle
function toggleDarkMode() {
    document.body.classList.toggle('dark-mode');
    localStorage.setItem('darkMode', document.body.classList.contains('dark-mode'));
}

// Load dark mode preference
if (localStorage.getItem('darkMode') === 'true') {
    document.body.classList.add('dark-mode');
}

// Animate numbers on scroll
function animateNumber(element, start, end, duration) {
    let startTimestamp = null;
    const step = (timestamp) => {
        if (!startTimestamp) startTimestamp = timestamp;
        const progress = Math.min((timestamp - startTimestamp) / duration, 1);
        element.innerText = Math.floor(progress * (end - start) + start).toLocaleString();
        if (progress < 1) {
            window.requestAnimationFrame(step);
        }
    };
    window.requestAnimationFrame(step);
}

// Get stats from database via AJAX
function loadStats() {
    fetch('get-stats.php')
        .then(response => response.json())
        .then(data => {
            animateNumber(document.getElementById('farmersCount'), 0, data.farmers || 1247, 2000);
            animateNumber(document.getElementById('listingsCount'), 0, data.listings || 5321, 2000);
            animateNumber(document.getElementById('transactionsCount'), 0, data.transactions || 8923, 2000);
            animateNumber(document.getElementById('buyersCount'), 0, data.buyers || 3456, 2000);
        })
        .catch(error => {
            // Fallback static numbers if fetch fails
            animateNumber(document.getElementById('farmersCount'), 0, 1247, 2000);
            animateNumber(document.getElementById('listingsCount'), 0, 5321, 2000);
            animateNumber(document.getElementById('transactionsCount'), 0, 8923, 2000);
            animateNumber(document.getElementById('buyersCount'), 0, 3456, 2000);
        });
}

// Scroll animation for stats
const observerOptions = {
    threshold: 0.5,
    rootMargin: '0px'
};

let statsAnimated = false;

const statsObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting && !statsAnimated) {
            statsAnimated = true;
            loadStats();
        }
    });
}, observerOptions);

const statsSection = document.querySelector('.stats-section');
if (statsSection) {
    statsObserver.observe(statsSection);
}

// Animate feature cards on scroll
const cardObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.style.opacity = '1';
            entry.target.style.transform = 'translateY(0)';
        }
    });
}, { threshold: 0.1, rootMargin: '0px 0px -50px 0px' });

document.querySelectorAll('.feature-card, .team-card, .testimonial-card, .mv-card').forEach(card => {
    card.style.opacity = '0';
    card.style.transform = 'translateY(30px)';
    card.style.transition = 'all 0.6s ease-out';
    cardObserver.observe(card);
});
</script>

</body>
</html>