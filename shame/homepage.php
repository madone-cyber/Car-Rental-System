<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'Config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Check if we should display the welcome popup (only once per login session)
$show_welcome = false;
if (isset($_SESSION['just_logged_in']) && $_SESSION['just_logged_in'] === true) {
    $show_welcome = true;
    unset($_SESSION['just_logged_in']); // Clear it so it doesn't fire on page refresh
}

$query = "SELECT c.*, COUNT(b.booking_id) as total_rentals 
          FROM car c 
          LEFT JOIN booking b ON c.car_id = b.car_id 
          WHERE c.availability_status = 'Available' 
          GROUP BY c.car_id 
          ORDER BY total_rentals DESC 
          LIMIT 3"; 

$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SHAME Car Rental</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php if ($show_welcome): ?>
<div id="welcomeModal" class="welcome-modal-overlay">
    <div class="welcome-modal-box">
        <div class="welcome-modal-icon-wrap">
            <i class="fas fa-smile"></i>
        </div>
        <h2>Hi, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?>!</h2>
        <p>Welcome back to SHAME Car Rental</p>
        <button onclick="closeWelcomeModal()" class="welcome-modal-btn">
            Let's Explore
        </button>
    </div>
</div>

<script>
    function closeWelcomeModal() {
        const modal = document.getElementById('welcomeModal');
        modal.style.opacity = '0';
        setTimeout(() => {
            modal.style.display = 'none';
        }, 300);
    }
    
    // Close modal if user clicks anywhere outside of the white box
    window.onclick = function(event) {
        const modal = document.getElementById('welcomeModal');
        if (event.target === modal) {
            closeWelcomeModal();
        }
    }
</script>
<?php endif; ?>

<?php include 'components/navbar.php'; ?>

<section class="hero" id="home">
    <h1 style="color: white;">Drive Your Journey with<br>SHAME Car Rental</h1>
    <p>Ready vehicles at unbeatable prices</p>
    <div class="hero-btns">
        <a href="cars.php" class="btn-orange">Browse Cars <i class="fas fa-chevron-right"></i></a>
    </div>
</section>

<section class="section-padding">
    <div class="section-header">
        <h2>Why Choose SHAME?</h2>
        <p>We make car rental simple and affordable</p>
    </div>
    <div class="features-grid">
        <div class="feature-card">
            <i class="fas fa-dollar-sign"></i>
            <h3>Affordable Prices</h3>
            <p>Competitive rates for all vehicle types</p>
        </div>
        <div class="feature-card">
            <i class="fas fa-clock"></i>
            <h3>Easy Booking</h3>
            <p>Quick and simple rental process</p>
        </div>
        <div class="feature-card">
            <i class="fas fa-star"></i>
            <h3>24/7 Support</h3>
            <p>Always here to help you</p>
        </div>
    </div>
</section>

<section class="section-padding cars-bg" id="cars">
    <div class="section-header">
        <h2>Popular Cars</h2>
        <p>Our most rented and highly requested models</p>
    </div>
    <div class="car-grid">
    <?php if ($result && $result->num_rows > 0): ?>
        <?php while($car = $result->fetch_assoc()): ?>
        <div class="car-card">
            <img src="images/cars/<?php echo htmlspecialchars($car['car_id']); ?>.jpg" alt="<?php echo htmlspecialchars($car['car_brand'] . ' ' . $car['car_model']); ?> Image">
            <div class="car-info">
                <span class="car-badge"><?php echo htmlspecialchars($car['availability_status']); ?></span>
                <h3><?php echo htmlspecialchars($car['car_brand'] . " " . $car['car_model']); ?></h3>
                <p style="color:#6b7280; font-size:14px; margin-bottom:15px;">
                    Top requested fleet car with <?php echo (int)$car['total_rentals']; ?> successful rental trips recorded.
                </p>
                <span class="car-price">
                    RM <?php echo number_format($car['price_per_hour'], 2); ?>
                    <small style="font-size:12px; color:#6b7280; font-weight:400;">/hour</small>
                </span>
                <a href="rent.php?car_id=<?php echo urlencode($car['car_id']); ?>" class="rent-btn">Rent Now</a>
            </div>
        </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div style="grid-column: 1 / -1; text-align: center; color: #6b7280; padding: 50px 0;">
            <i class="fas fa-folder-open" style="font-size: 40px; color: #cbd5e1; margin-bottom: 15px;"></i>
            <h3>None Available</h3>
            <p style="margin-top: 5px; font-size: 14px;">No booked vehicles match popularity metrics at this time.</p>
        </div>
    <?php endif; ?>
    </div> </section>

<?php include 'components/footer.php'; ?>

</body>
</html>
<?php $conn->close(); ?>