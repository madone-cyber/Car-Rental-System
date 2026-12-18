<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set('Asia/Kuala_Lumpur');
require_once __DIR__ . '/Config.php';
require_once __DIR__ . '/customer_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: cars.php');
    exit();
}

$user_id = (string)$_SESSION['user_id'];
$token = (string)($_POST['csrf_token'] ?? '');
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
    header('Location: cars.php?error=session_expired');
    exit();
}

$car_id = trim((string)($_POST['car_id'] ?? ''));
$start_date = trim((string)($_POST['start_date'] ?? ''));
$start_time = trim((string)($_POST['start_time'] ?? ''));
$end_date = trim((string)($_POST['end_date'] ?? ''));
$end_time = trim((string)($_POST['end_time'] ?? ''));

if ($car_id === '' || $start_date === '' || $start_time === '' || $end_date === '' || $end_time === '') {
    header('Location: cars.php?error=missing_fields');
    exit();
}

// Strict parsing prevents strtotime() from accepting malformed or normalized dates.
$start = DateTime::createFromFormat('!Y-m-d H:i', $start_date . ' ' . $start_time);
$start_errors = DateTime::getLastErrors();
$end = DateTime::createFromFormat('!Y-m-d H:i', $end_date . ' ' . $end_time);
$end_errors = DateTime::getLastErrors();
$valid_start = $start && ($start_errors === false || ($start_errors['warning_count'] === 0 && $start_errors['error_count'] === 0)) && $start->format('Y-m-d H:i') === $start_date . ' ' . $start_time;
$valid_end = $end && ($end_errors === false || ($end_errors['warning_count'] === 0 && $end_errors['error_count'] === 0)) && $end->format('Y-m-d H:i') === $end_date . ' ' . $end_time;
if (!$valid_start || !$valid_end) {
    header('Location: configure_rental.php?car_id=' . urlencode($car_id) . '&error=invalid_dates');
    exit();
}
$start_timestamp = $start->getTimestamp();
$end_timestamp = $end->getTimestamp();
if ($start_timestamp < time()) {
    header('Location: configure_rental.php?car_id=' . urlencode($car_id) . '&error=past_pickup');
    exit();
}
if ($end_timestamp <= $start_timestamp) {
    header('Location: configure_rental.php?car_id=' . urlencode($car_id) . '&error=chronology_error');
    exit();
}
if (($end_timestamp - $start_timestamp) < 3600) {
    header('Location: configure_rental.php?car_id=' . urlencode($car_id) . '&error=min_one_hour');
    exit();
}
$formatted_start = $start->format('Y-m-d H:i:s');
$formatted_end = $end->format('Y-m-d H:i:s');

$user_stmt = $conn->prepare('SELECT verify_status FROM user WHERE user_id = ?');
$user_stmt->bind_param('s', $user_id);
$user_stmt->execute();
$user_data = $user_stmt->get_result()->fetch_assoc();
$user_stmt->close();
if (strtoupper((string)($user_data['verify_status'] ?? 'PENDING')) !== 'VERIFIED') {
    $conn->close();
    header('Location: mybookings.php?error=not_verified');
    exit();
}

$conn->begin_transaction();
try {
    // Lock the car row so simultaneous booking attempts for this car are serialized.
    $car_stmt = $conn->prepare("SELECT availability_status FROM car WHERE car_id = ? FOR UPDATE");
    $car_stmt->bind_param('s', $car_id);
    $car_stmt->execute();
    $car = $car_stmt->get_result()->fetch_assoc();
    $car_stmt->close();
    if (!$car) {
        throw new RuntimeException('invalid_car');
    }
    if ($car['availability_status'] !== 'Available') {
        throw new RuntimeException('not_available');
    }

    $conflict_stmt = $conn->prepare("SELECT booking_id FROM booking
        WHERE car_id = ? AND status <> 'Cancelled'
        AND (? < end_time AND ? > start_time) LIMIT 1");
    $conflict_stmt->bind_param('sss', $car_id, $formatted_start, $formatted_end);
    $conflict_stmt->execute();
    $has_conflict = $conflict_stmt->get_result()->num_rows > 0;
    $conflict_stmt->close();
    if ($has_conflict) {
        throw new RuntimeException('car_already_booked');
    }

    $booking_date = date('Y-m-d');
    $status = 'Pending';
    $insert = $conn->prepare('INSERT INTO booking (booking_date, start_time, end_time, status, user_id, car_id) VALUES (?, ?, ?, ?, ?, ?)');
    $insert->bind_param('ssssss', $booking_date, $formatted_start, $formatted_end, $status, $user_id, $car_id);
    $insert->execute();
    $insert->close();
    $conn->commit();
    $conn->close();
    header('Location: mybookings.php?success=booked');
    exit();
} catch (Throwable $e) {
    $conn->rollback();
    $conn->close();
    $error = $e instanceof RuntimeException ? $e->getMessage() : 'db_failure';
    header('Location: configure_rental.php?car_id=' . urlencode($car_id) . '&error=' . urlencode($error));
    exit();
}
?>