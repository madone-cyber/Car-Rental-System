<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Set correct timezone for precise calculation metrics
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

// FIXED QUERY: Fetches c.car_name to match your exact database table schema columns
$check_stmt = $conn->prepare("SELECT b.car_id, b.status, b.start_time, b.end_time, 
                                     c.price_per_hour, c.car_name,
                                     p.payment_status, p.payment_amount 
                              FROM booking b 
                              JOIN car c ON b.car_id = c.car_id
                              LEFT JOIN payment p ON b.booking_id = p.booking_id 
                              WHERE b.booking_id = ? AND b.user_id = ?");
$check_stmt->bind_param("ss", $booking_id, $user_id);
$check_stmt->execute();
$res = $check_stmt->get_result();

if ($res && $res->num_rows > 0) {
    $booking = $res->fetch_assoc();
    
    // An active rental process context check
    if ($booking['status'] === 'Active') {
        $car_id = $booking['car_id'];
        $has_paid = ($booking['payment_status'] === 'Paid');
        
        $conn->begin_transaction();
        try {
            // 1. Mark the booking as Completed
            $update_book = $conn->prepare("UPDATE booking SET status = 'Completed' WHERE booking_id = ?");
            $update_book->bind_param("s", $booking_id);
            $update_book->execute();
            $update_book->close();
            
            // 2. Free up the vehicle for the next customer
            $update_car = $conn->prepare("UPDATE car SET availability_status = 'Available' WHERE car_id = ?");
            $update_car->bind_param("s", $car_id);
            $update_car->execute();
            $update_car->close();
            
            $refund_amount = 0.00;
            $is_late = ($current_time > $booking['end_time']);

            // ==========================================
            // CONDITION A: EARLY OR ON-TIME RETURN
            // ==========================================
            if (!$is_late) {
                if ($has_paid) {
                    $now = new DateTime($current_time);
                    $end = new DateTime($booking['end_time']);
                    
                    if ($current_time < $booking['end_time']) { 
                        
                        // If they return it before the start window even triggers, refund full scheduled duration
                        if ($current_time < $booking['start_time']) {
                            $start = new DateTime($booking['start_time']);
                            $interval = $start->diff($end);
                        } else {
                            // Standard Early Return: Measure remaining usage hours left on the contract
                            $interval = $now->diff($end);
                        }
                        
                        $remaining_hours = ($interval->days * 24) + $interval->h + ($interval->i / 60);
                        $remaining_hours = floor($remaining_hours); // Only refund fully unused whole hours
                        
                        if ($remaining_hours > 0) {
                            $refund_amount = $remaining_hours * $booking['price_per_hour'];
                            $refund_reason = 'Early Return (Unused Hours)';
                            
                            // Safety Cap: Prevent refunding more than what was historically captured
                            if ($refund_amount > $booking['payment_amount']) {
                                $refund_amount = $booking['payment_amount'];
                            }
                            
                            // Insert tracking line item directly to refund records matrix table
                            $insert_refund = $conn->prepare("INSERT INTO refund (booking_id, remaining_hours, refund_amount, refund_reason) VALUES (?, ?, ?, ?)");
                            $insert_refund->bind_param("sdds", $booking_id, $remaining_hours, $refund_amount, $refund_reason);
                            $insert_refund->execute();
                            $insert_refund->close();
                            
                            // Update payment tracking status flag safely
                            $update_pay = $conn->prepare("UPDATE payment SET payment_status = 'Partially Refunded' WHERE booking_id = ?");
                            $update_pay->bind_param("s", $booking_id);
                            $update_pay->execute();
                            $update_pay->close();
                        }
                    }
                }
            } 
            // ==========================================
            // CONDITION B: LATE RETURN PENALTY GENERATION
            // ==========================================
            else {
                $now = new DateTime($current_time);
                $end = new DateTime($booking['end_time']);
                
                // Calculate difference metrics between target deadline and current arrival time
                $diff_interval = $end->diff($now);
                $total_late_hours = ($diff_interval->days * 24) + $diff_interval->h + ($diff_interval->i / 60);
                
                // Round up fractional hours to the nearest whole hour to guarantee penalty capture
                $late_hours = ceil($total_late_hours);
                
                if ($late_hours > 0) {
                    // OPTION 3 RULE: Purely hourly based fine (Late Hours * Car Price Per Hour)
                    $penalty_amount = $late_hours * $booking['price_per_hour'];
                    
                    // Safe guard check to avoid duplicate penalty row insertion
                    $penalty_check = $conn->prepare("SELECT penalty_id FROM penalty WHERE booking_id = ?");
                    $penalty_check->bind_param("s", $booking_id);
                    $penalty_check->execute();
                    $penalty_exists = $penalty_check->get_result()->num_rows > 0;
                    $penalty_check->close();
                    
                    if (!$penalty_exists) {
                        // Write details straight to your penalty table structure
                        $insert_penalty = $conn->prepare("INSERT INTO penalty (booking_id, late_hours, penalty_amount, payment_status) VALUES (?, ?, ?, 'Unpaid')");
                        $insert_penalty->bind_param("sid", $booking_id, $late_hours, $penalty_amount);
                        $insert_penalty->execute();
                        $insert_penalty->close();
                    }
                }
            }
            
            $conn->commit();
            
            // Redirect paths routing control loop
            if ($is_late) {
                $check_stmt->close();
                $conn->close();
                header("Location: penalty.php?status=penalty_applied"); 
                exit();
            } elseif ($has_paid && $refund_amount > 0) {
                $check_stmt->close();
                $conn->close();
                header("Location: refund.php");
                exit();
            }
            
        } catch (Exception $e) {
            $conn->rollback();
            die("Critical Error executing car return transaction processing: " . $e->getMessage());
        }
    }
}

$check_stmt->close();
$conn->close();

// Fallback safety redirect back to standard active logs list panel area
header("Location: mybookings.php?status=returned");
exit();
?>