<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set('Asia/Kuala_Lumpur');
include 'Config.php';

// 1. Authorization Guard
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// 2. Validate Incoming Request Method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: cars.php");
    exit();
}

// 3. Extract and Sanitize Inputs
$car_id     = isset($_POST['car_id']) ? trim($_POST['car_id']) : '';
$start_date = isset($_POST['start_date']) ? trim($_POST['start_date']) : '';
$start_time = isset($_POST['start_time']) ? trim($_POST['start_time']) : '';
$end_date   = isset($_POST['end_date']) ? trim($_POST['end_date']) : '';
$end_time   = isset($_POST['end_time']) ? trim($_POST['end_time']) : '';

if (empty($car_id) || empty($start_date) || empty($start_time) || empty($end_date) || empty($end_time)) {
    header("Location: cars.php?error=missing_fields");
    exit();
}

// 4. Customer verification guard: only VERIFIED customers can create booking records
$user_stmt = $conn->prepare("SELECT verify_status FROM user WHERE user_id = ?");
$user_stmt->bind_param("s", $user_id);
$user_stmt->execute();
$user_data = $user_stmt->get_result()->fetch_assoc();
$user_stmt->close();

if (strtoupper($user_data['verify_status'] ?? 'PENDING') !== 'VERIFIED') {
    header("Location: mybookings.php?error=not_verified");
    exit();
}

// 5. Verify Car Existence and Real-Time Availability
$car_stmt = $conn->prepare("SELECT availability_status FROM car WHERE car_id = ?");
$car_stmt->bind_param("s", $car_id);
$car_stmt->execute();
$car_res = $car_stmt->get_result();

if (!$car_res || $car_res->num_rows === 0) {
    header("Location: cars.php?error=invalid_car");
    exit();
}

$car = $car_res->fetch_assoc();
$car_stmt->close();

if ($car['availability_status'] !== 'Available') {
    header("Location: cars.php?error=not_available");
    exit();
}

// 6. Time Stamp Parsing and Operational Logic Validation
$start_timestamp = strtotime("$start_date $start_time");
$end_timestamp   = strtotime("$end_date $end_time");

if (!$start_timestamp || !$end_timestamp) {
    header("Location: configure_rental.php?car_id=" . urlencode($car_id) . "&error=invalid_dates");
    exit();
}

// Prevent booking in the past based on exact current Malaysia time
if ($start_timestamp < time()) {
    header("Location: configure_rental.php?car_id=" . urlencode($car_id) . "&error=past_pickup");
    exit();
}

if ($end_timestamp <= $start_timestamp) {
    header("Location: configure_rental.php?car_id=" . urlencode($car_id) . "&error=chronology_error");
    exit();
}

// Minimum booking duration: 1 hour
if (($end_timestamp - $start_timestamp) < 3600) {
    header("Location: configure_rental.php?car_id=" . urlencode($car_id) . "&error=min_one_hour");
    exit();
}

$formatted_start = date('Y-m-d H:i:s', $start_timestamp);
$formatted_end   = date('Y-m-d H:i:s', $end_timestamp);

// 7. Check For Existing Booking Conflict
$conflict_stmt = $conn->prepare("
    SELECT booking_id
    FROM booking
    WHERE car_id = ?
    AND status != 'Cancelled'
    AND (? < end_time AND ? > start_time)
");
$conflict_stmt->bind_param("sss", $car_id, $formatted_start, $formatted_end);
$conflict_stmt->execute();
$conflict_result = $conflict_stmt->get_result();

if ($conflict_result->num_rows > 0) {
    header("Location: configure_rental.php?car_id=" . urlencode($car_id) . "&error=car_already_booked");
    exit();
}
$conflict_stmt->close();

// 8. Insert Booking
$booking_date = date('Y-m-d');
$status = 'Pending';

$booking_stmt = $conn->prepare("INSERT INTO booking (booking_date, start_time, end_time, status, user_id, car_id) VALUES (?, ?, ?, ?, ?, ?)");
$booking_stmt->bind_param("ssssss", $booking_date, $formatted_start, $formatted_end, $status, $user_id, $car_id);

if ($booking_stmt->execute()) {
    header("Location: mybookings.php?success=booked");
} else {
    header("Location: configure_rental.php?car_id=" . urlencode($car_id) . "&error=db_failure");
}

$booking_stmt->close();
$conn->close();
exit();
?>
