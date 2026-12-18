<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
include 'Config.php';

// Authorization Guard
require_once __DIR__ . '/customer_auth.php';

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

// Validate incoming Car ID payload
if (!isset($_GET['car_id']) || trim($_GET['car_id']) === '') {
    header("Location: cars.php");
    exit();
}

$car_id = $_GET['car_id'];

// Display booking errors
$error_msg = '';

if (isset($_GET['error'])) {
    switch ($_GET['error']) {

        case 'missing_fields':
            $error_msg = "Please fill in all fields.";
            break;

        case 'invalid_car':
            $error_msg = "Selected car not found.";
            break;

        case 'not_available':
            $error_msg = "This car is not available.";
            break;

        case 'invalid_dates':
            $error_msg = "Invalid date or time.";
            break;

        case 'past_pickup':
            $error_msg = "Pickup time cannot be in the past.";
            break;

        case 'chronology_error':
            $error_msg = "Return time must be after pickup time.";
            break;

        case 'car_already_booked':
            $error_msg = "This car is already booked for the selected time.";
            break;

        case 'min_one_hour':
            $error_msg = "Booking must be at least 1 hour.";
            break;

        case 'db_failure':
            $error_msg = "Something went wrong. Please try again.";
            break;

        default:
            $error_msg = "An unexpected error occurred.";
    }
}

// Check real-time pricing and availability matching process_booking constraints
$stmt = $conn->prepare("SELECT * FROM car WHERE car_id = ? AND availability_status = 'Available'");
$stmt->bind_param("s", $car_id);
$stmt->execute();
$car_res = $stmt->get_result();

if (!$car_res || $car_res->num_rows === 0) {
    header("Location: cars.php?error=not_available");
    exit();
}

$car = $car_res->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configure Rental - SHAME Rental</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="dashboard-layout">

<?php include 'components/sidebar.php'; ?>

<div class="main-content booking-page-layout">
    <div class="content-container">
        <div class="header">
            <h1>Confirm and Choose Your Bookings Time</h1>
        </div>

        <?php if (!empty($error_msg)): ?>
            <div style="background-color: #fef2f2; color: #991b1b; padding: 14px 20px; border-radius: 8px; margin-bottom: 24px; border: 1px solid #fca5a5; font-size: 0.95rem; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-times-circle" style="color: #ef4444; font-size: 1.1rem;"></i> 
                <span><?php echo htmlspecialchars($error_msg); ?></span>
            </div>
        <?php endif; ?>

        <div class="config-card">
            <div class="car-summary-banner">
                <h2 style="font-size: 20px;"><?php echo htmlspecialchars($car['car_brand'] . ' ' . $car['car_model']); ?></h2>
                <p style="font-size: 14px; color: #4b5563; margin-top: 4px;">
                    Hourly Rate : <strong>RM <?php echo number_format($car['price_per_hour'], 2); ?>/hr</strong>
                </p>
            </div>

            <form action="process_booking.php" method="POST" id="rentalForm">
                <input type="hidden" name="car_id" value="<?php echo htmlspecialchars($car['car_id'], ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="far fa-calendar-alt"></i> Pick-up Date</label>
                        <input type="date" name="start_date" id="start_date" min="<?php echo date('Y-m-d'); ?>" required onchange="calculateCost()">
                    </div>
                    <div class="form-group">
                        <label><i class="far fa-clock"></i> Pick-up Time</label>
                        <input type="time" name="start_time" id="start_time" required onchange="calculateCost()">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-calendar-check"></i> Return Date</label>
                        <input type="date" name="end_date" id="end_date" min="<?php echo date('Y-m-d'); ?>" required onchange="calculateCost()">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-history"></i> Return Time</label>
                        <input type="time" name="end_time" id="end_time" required onchange="calculateCost()">
                    </div>
                </div>

                <div class="live-math-panel">
                    <div id="mathSummary">Provide your rental start and completion tracking variables to project estimated invoices.</div>
                </div>

                <button type="submit" class="submit-booking-btn">Confirm & Authorize Payment</button>
            </form>
        </div>
    </div>
</div>

<script>
    const rate = <?php echo floatval($car['price_per_hour']); ?>;
    
    function calculateCost() {
        const sDate = document.getElementById('start_date').value;
        const sTime = document.getElementById('start_time').value;
        const eDate = document.getElementById('end_date').value;
        const eTime = document.getElementById('end_time').value;
        const summaryDiv = document.getElementById('mathSummary');
        
        if (sDate && sTime && eDate && eTime) {
            const startTs = new Date(sDate + 'T' + sTime).getTime();
            const endTs = new Date(eDate + 'T' + eTime).getTime();
            
            if (isNaN(startTs) || isNaN(endTs)) return;
            
            const diffSeconds = (endTs - startTs) / 1000;
            
            if (diffSeconds <= 0) {
                summaryDiv.style.backgroundColor = '#fef2f2';
                summaryDiv.style.borderColor = '#fca5a5';
                summaryDiv.style.borderStyle = 'solid';
                summaryDiv.style.borderWidth = '1px';
                summaryDiv.innerHTML = "<span style='color:#ef4444;'><i class='fas fa-exclamation-circle'></i> Error: Return time must be after pick-up time.</span>";
                return;
            }
            
            if (diffSeconds < 3600) {
                summaryDiv.style.backgroundColor = '#fef2f2';
                summaryDiv.style.borderColor = '#fca5a5';
                summaryDiv.style.borderStyle = 'solid';
                summaryDiv.style.borderWidth = '1px';
                summaryDiv.innerHTML = "<span style='color:#ef4444;'><i class='fas fa-exclamation-circle'></i> Minimum booking duration is 1 hour.</span>";
                return;
            }
            
            const hours = Math.ceil(diffSeconds / 3600);
            const overallCost = hours * rate;
            
            summaryDiv.style.backgroundColor = '#f0fdf4';
            summaryDiv.style.borderColor = '#bbf7d0';
            summaryDiv.style.borderStyle = 'solid';
            summaryDiv.style.borderWidth = '1px';
            summaryDiv.innerHTML = `
                <div style="color:#166534;">
                    <i class='fas fa-calculator' style="margin-right:6px;"></i> <strong>Compiled Calculation:</strong><br>
                    Total Accounted Window: <strong>${hours} Hours</strong><br>
                    Projected Booking Estimate: <strong style="font-size:1.15rem; color:#15803d;">RM ${overallCost.toFixed(2)}</strong>
                </div>
            `;
        } else {
            summaryDiv.style.backgroundColor = '';
            summaryDiv.style.borderColor = '';
            summaryDiv.style.borderStyle = '';
            summaryDiv.style.borderWidth = '';
            summaryDiv.innerHTML = "Provide your rental start and completion tracking variables to project estimated invoices.";
        }
    }
</script>
</body>
</html>
<?php 
$stmt->close();
$conn->close();
?>