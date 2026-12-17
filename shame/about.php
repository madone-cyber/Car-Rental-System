<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'Config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us | SHAME Car Rental</title>
    <link href="https://fonts.googleapis.com/css?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include __DIR__ . '/components/navbar.php'; ?>
    
    <section class="about-hero">
        <h1 style="color: white;">Our Story</h1>
        <p>Providing Raub with reliable journeys since 2026.</p>
    </section>
    
    <section class="content-section">
        <h2>Driven by Quality</h2>
        <p>At <strong>SHAME Car Rental</strong>, we believe that mobility should be accessible, honest, and high-quality. Based in Raub, Malaysia, we have grown from a small fleet to a trusted community partner, helping hundreds of travelers and locals get where they need to go safely.</p>
        
        <div class="mission-grid">
            <div class="mission-card">
                <i class="fas fa-handshake"></i>
                <h3>Honesty</h3>
                <p>No hidden fees, no surprises. What you see is what you pay.</p>
            </div>
            <div class="mission-card">
                <i class="fas fa-shield-alt"></i>
                <h3>Safety</h3>
                <p>Every vehicle in our fleet undergoes rigorous safety checks before every rental.</p>
            </div>
            <div class="mission-card">
                <i class="fas fa-leaf"></i>
                <h3>Efficiency</h3>
                <p>A streamlined digital booking process to get you on the road faster.</p>
            </div>
        </div>
    </section>

    <?php include __DIR__ . '/components/footer.php'; ?>
</body>
</html>