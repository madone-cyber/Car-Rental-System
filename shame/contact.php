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
    <title>Contact Us | SHAME Car Rental</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include __DIR__ . '/components/navbar.php'; ?>
    
    <div class="page-wrapper">
        <div class="contact-info">
            <h2>Get in Touch</h2>
            <p class="description">Have questions about our fleet or pricing? Our team is here to help you.</p>
            
            <div class="info-item">
                <i class="fas fa-phone"></i>
                <div class="info-text">
                    <p>Call Us</p>
                    <p>+60 166646202</p>
                </div>
            </div>
            
            <div class="info-item">
                <i class="fas fa-envelope"></i>
                <div class="info-text">
                    <p>Email Us</p>
                    <p>shamecarrental@gmail.com</p>
                </div>
            </div>
            
            <div class="info-item">
                <i class="fas fa-map-marker-alt"></i>
                <div class="info-text">
                    <p>Visit Us</p>
                    <p>Raub, Pahang, Malaysia</p>
                </div>
            </div>
            
            <div class="info-item">
                <i class="fas fa-clock"></i>
                <div class="info-text">
                    <p>Business Hours</p>
                    <p>Monday - Friday: 9:00 AM - 6:00 PM<br>Saturday - Sunday: 10:00 AM - 4:00 PM</p>
                </div>
            </div>
        </div>
    </div>
    
    <?php include __DIR__ . '/components/footer.php'; ?>
</body>
</html>