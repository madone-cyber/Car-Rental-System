<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set('Asia/Kuala_Lumpur');
include 'Config.php';

require_once __DIR__ . '/customer_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
    header('Location: mybookings.php?error=session_expired');
    exit();
}

if (!isset($_POST['booking_id']) || trim((string)$_POST['booking_id']) === '') {
    header("Location: mybookings.php");
    exit();
}

$booking_id = trim((string)$_POST['booking_id']);
$user_id = $_SESSION['user_id'];
$current_time = date('Y-m-d H:i:s');

$check_stmt = $conn->prepare("SELECT b.car_id, b.status, b.start_time, b.end_time,
                                     c.price_per_hour,
                                     p.payment_status, p.payment_amount
                              FROM booking b
                              JOIN car c ON b.car_id = c.car_id
                              LEFT JOIN payment p ON b.booking_id = p.booking_id
                              WHERE b.booking_id = ? AND b.user_id = ?");
$check_stmt->bind_param("ss", $booking_id, $user_id);
$check_stmt->execute();
$res = $check_stmt->get_result();

if (!$res || $res->num_rows === 0) {
    $check_stmt->close();
    $conn->close();
    header("Location: mybookings.php");
    exit();
}

$booking = $res->fetch_assoc();

// IMPORTANT: Cancel is only allowed before the booked start time.
if (strtotime($current_time) >= strtotime($booking['start_time'])) {
    $check_stmt->close();
    $conn->close();
    header("Location: mybookings.php?error=cannot_cancel_started");
    exit();
}

if ($booking['status'] === 'Active' || $booking['status'] === 'Pending') {
    $car_id = $booking['car_id'];
    $has_paid = ($booking['payment_status'] === 'Paid');
    $refund_amount = 0.00;

    $conn->begin_transaction();

    try {
        $update_book = $conn->prepare("UPDATE booking SET status = 'Cancelled' WHERE booking_id = ?");
        $update_book->bind_param("s", $booking_id);
        $update_book->execute();
        $update_book->close();

        $update_car = $conn->prepare("UPDATE car SET availability_status = 'Available' WHERE car_id = ?");
        $update_car->bind_param("s", $car_id);
        $update_car->execute();
        $update_car->close();

        if ($has_paid) {
            $start = new DateTime($booking['start_time']);
            $end = new DateTime($booking['end_time']);
            $interval = $start->diff($end);
            $remaining_hours = ($interval->days * 24) + $interval->h + ($interval->i / 60);
            $remaining_hours = ceil($remaining_hours);

            $refund_amount = $remaining_hours * $booking['price_per_hour'];

            if ($refund_amount > $booking['payment_amount']) {
                $refund_amount = $booking['payment_amount'];
            }

            if ($refund_amount > 0) {
                $refund_reason = 'Cancelled Before Rental Start Time';

                $insert_refund = $conn->prepare("INSERT INTO refund (booking_id, remaining_hours, refund_amount, refund_reason) VALUES (?, ?, ?, ?)");
                $insert_refund->bind_param("sdds", $booking_id, $remaining_hours, $refund_amount, $refund_reason);
                $insert_refund->execute();
                $insert_refund->close();

                $update_pay = $conn->prepare("UPDATE payment SET payment_status = 'Refunded' WHERE booking_id = ?");
                $update_pay->bind_param("s", $booking_id);
                $update_pay->execute();
                $update_pay->close();
            }
        }

        $conn->commit();

        $check_stmt->close();
        $conn->close();

        if ($has_paid && $refund_amount > 0) {
            header("Location: refund.php");
            exit();
        }

        header("Location: mybookings.php?status=cancelled");
        exit();

    } catch (Exception $e) {
        $conn->rollback();
        die("Cancellation error: " . $e->getMessage());
    }
}

$check_stmt->close();
$conn->close();
header("Location: mybookings.php");
exit();
?>
