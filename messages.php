<?php
require_once __DIR__ . '/config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_name = htmlspecialchars($_SESSION['username'] ?? 'Mtumiaji');
?>
<!DOCTYPE html>
<html lang="sw">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Mawasiliano - SokoShamba</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<style>
body{font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;background:#f4f7fb;color:#1f2937;margin:0;}
.container{max-width:960px;margin:0 auto;padding:40px;}
.header{display:flex;justify-content:space-between;align-items:center;margin-bottom:30px;}
.header h1{font-size:28px;color:#0f4c3f;}
.card{background:#fff;border-radius:18px;box-shadow:0 18px 45px rgba(15,23,43,.08);padding:30px;}
.button{display:inline-flex;align-items:center;gap:10px;padding:12px 18px;background:#0f4c3f;color:#fff;border:none;border-radius:12px;text-decoration:none;font-weight:700;}
.button:hover{opacity:.95;}
.info{margin-top:18px;color:#475569;line-height:1.75;}
</style>
</head>
<body>
<div class="container">
    <div class="header">
        <div>
            <h1><i class="fas fa-comments"></i> Mawasiliano</h1>
            <p>Karibu, <?php echo $user_name; ?>.</p>
        </div>
        <a class="button" href="dashboard.php"><i class="fas fa-arrow-left"></i> Rudi Dashboard</a>
    </div>
    <div class="card">
        <h2>Status</h2>
        <p class="info">Tovuti hii ina sehemu ya mawasiliano inayoja hivi karibuni. Kwa sasa, unaweza kutumia dashboard na soko kwa bei za mazao, au kutuma ombi la msaada kupitia barua pepe yako ya kawaida.</p>
        <p class="info">Ikiwa unahitaji haraka msaada, tafadhali wasiliana na msimamizi wa mfumo au tuma ulazima kupitia njia nyingine za mawasiliano.</p>
    </div>
</div>
</body>
</html>