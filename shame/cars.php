<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'Config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$search_brand = isset($_GET['search_brand']) ? trim($_GET['search_brand']) : '';
if ($search_brand !== '') {
    $car_query = "SELECT * FROM car WHERE availability_status = 'Available' AND car_brand LIKE ? ORDER BY car_id ASC";
    $stmt = $conn->prepare($car_query);
    $like_brand = "%" . $search_brand . "%";
    $stmt->bind_param("s", $like_brand);
    $stmt->execute();
    $car_result = $stmt->get_result();
} else {
    $car_query = "SELECT * FROM car WHERE availability_status = 'Available' ORDER BY car_id ASC";
    $car_result = $conn->query($car_query);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Cars - SHAME Rental</title>
    <link href="https://fonts.googleapis.com/css?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include __DIR__ . '/components/navbar.php'; ?>
 
    <section class="fleet-hero">
        <h1 style="color: white;">Available Vehicles Fleet</h1>
        <p>Select from our vehicle collection kept in prime mechanical health conditions.</p>
        
        <form method="GET" class="search-wrapper">
            <i class="fas fa-search" style="color: #9ca3af;"></i>
            <input type="text" name="search_brand" placeholder="Search by brand name (e.g. Proton, Perodua, Honda)..." value="<?php echo htmlspecialchars($search_brand); ?>">
            <?php if ($search_brand !== ''): ?>
                <a href="cars.php" class="clear-btn">Clear</a>
            <?php endif; ?>
            <button type="submit" class="search-btn">Search</button>
        </form>
    </section>
    
    <div class="catalog-container">
        <div class="catalog-grid">
            <?php if ($car_result && $car_result->num_rows > 0): ?>
                <?php while ($car = $car_result->fetch_assoc()): ?>
                    <div class="car-card">
                        <img src="images/cars/<?php echo htmlspecialchars($car['car_id']); ?>.jpg" alt="<?php echo htmlspecialchars($car['car_brand'] . ' ' . $car['car_model']); ?> Image">
                        <span class="car-badge"><?php echo htmlspecialchars($car['availability_status']); ?></span>
                        <div class="car-info">
                            <div>
                                <h3 style="font-size: 18px; margin-bottom: 6px; color: #1f2937;"><?php echo htmlspecialchars($car['car_brand'] . ' ' . $car['car_model']); ?></h3>
                                <p style="color: #6b7280; font-size: 13px; margin-bottom: 20px;">
                                    <i class="fas fa-fingerprint" style="color: var(--primary-navy); margin-right: 4px;"></i> System ID: <?php echo htmlspecialchars($car['car_id']); ?>
                                </p>
                            </div>
                            <div>
                                <span class="car-price"> RM <?php echo number_format($car['price_per_hour'], 2); ?> <small style="font-size: 12px; color: #6b7280; font-weight: 400;">/hour</small> </span>
                                <form action="set_rent_car.php" method="POST">
    <input type="hidden" name="car_id" value="<?php echo htmlspecialchars($car['car_id']); ?>">
    <button type="submit" class="rent-btn">Rent Now</button>
</form>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-results">
                    <i class="fas fa-car-crash"></i>
                    <h3>No Matching Fleet Cars Available</h3>
                    <p style="margin-top: 8px;">Try modifying your text filter parameters or look at alternative brands.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <?php include __DIR__ . '/components/footer.php'; ?>
</body>
</html>
<?php 
if (isset($stmt)) { $stmt->close(); } 
$conn->close(); 
?>