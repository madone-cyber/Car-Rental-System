<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set('Asia/Kuala_Lumpur');
require_once __DIR__ . '/Config.php';
require_once __DIR__ . '/customer_auth.php';

$user_id = (string)$_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'Customer';
$error_msg = '';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

$booking_id = filter_input(INPUT_GET, 'booking_id', FILTER_VALIDATE_INT);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $booking_id = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
}
if (!$booking_id || $booking_id < 1) {
    header('Location: mybookings.php?error=invalid_booking');
    exit();
}

// Always derive the invoice from the database. Never trust an amount in the URL or form.
$booking_query = "SELECT b.booking_id, b.status, b.start_time, b.end_time, c.car_name, c.price_per_hour
                  FROM booking b
                  JOIN car c ON c.car_id = b.car_id
                  WHERE b.booking_id = ? AND b.user_id = ?";
$booking_stmt = $conn->prepare($booking_query);
$booking_stmt->bind_param('is', $booking_id, $user_id);
$booking_stmt->execute();
$booking = $booking_stmt->get_result()->fetch_assoc();
$booking_stmt->close();

if (!$booking) {
    $conn->close();
    header('Location: mybookings.php?error=invalid_booking');
    exit();
}
$car_name = $booking['car_name'];
$duration_seconds = strtotime($booking['end_time']) - strtotime($booking['start_time']);
$billable_hours = (int)ceil(max(0, $duration_seconds) / 3600);
$amount = round($billable_hours * (float)$booking['price_per_hour'], 2);

if (strtolower((string)$booking['status']) !== 'pending') {
    $conn->close();
    header('Location: mybookings.php?error=booking_not_payable');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $posted_token = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals($csrf_token, $posted_token)) {
        $error_msg = 'Your session token expired. Please refresh the page and try again.';
    } else {
        $card_name = trim($_POST['card_name'] ?? '');
        $card_number = preg_replace('/\s+/', '', trim($_POST['card_number'] ?? ''));
        $expiry_date = trim($_POST['expiry_date'] ?? '');
        $cvv = trim($_POST['cvv'] ?? '');

        if ($card_name === '' || $card_number === '' || $expiry_date === '' || $cvv === '') {
            $error_msg = 'Please complete all payment fields.';
        } else {
            $conn->begin_transaction();
            try {
                // Lock the customer's booking to prevent two submissions paying it concurrently.
                $lock_booking = $conn->prepare("SELECT b.status, b.start_time, b.end_time, c.price_per_hour
                    FROM booking b JOIN car c ON c.car_id = b.car_id
                    WHERE b.booking_id = ? AND b.user_id = ? FOR UPDATE");
                $lock_booking->bind_param('is', $booking_id, $user_id);
                $lock_booking->execute();
                $locked = $lock_booking->get_result()->fetch_assoc();
                $lock_booking->close();

                if (!$locked || $locked['status'] !== 'Pending') {
                    throw new RuntimeException('This booking is no longer available for payment.');
                }

                $locked_hours = (int)ceil((strtotime($locked['end_time']) - strtotime($locked['start_time'])) / 3600);
                $system_amount = round($locked_hours * (float)$locked['price_per_hour'], 2);
                if ($system_amount <= 0) {
                    throw new RuntimeException('The booking amount is invalid. Please contact support.');
                }

                $check = $conn->prepare('SELECT payment_id, payment_status FROM payment WHERE booking_id = ? FOR UPDATE');
                $check->bind_param('i', $booking_id);
                $check->execute();
                $existing_payment = $check->get_result()->fetch_assoc();
                $check->close();

                if ($existing_payment && strtolower((string)$existing_payment['payment_status']) === 'paid') {
                    throw new RuntimeException('This booking has already been paid.');
                }

                $payment_status = 'Paid';
                $current_date = date('Y-m-d H:i:s');
                if ($existing_payment) {
                    $update_payment = $conn->prepare("UPDATE payment SET payment_amount = ?, payment_status = ?, payment_date = ? WHERE booking_id = ?");
                    $update_payment->bind_param('dssi', $system_amount, $payment_status, $current_date, $booking_id);
                    $update_payment->execute();
                    $update_payment->close();
                } else {
                    $insert_payment = $conn->prepare("INSERT INTO payment (booking_id, payment_amount, payment_status, payment_date) VALUES (?, ?, ?, ?)");
                    $insert_payment->bind_param('idss', $booking_id, $system_amount, $payment_status, $current_date);
                    $insert_payment->execute();
                    $insert_payment->close();
                }

                $activate = $conn->prepare("UPDATE booking SET status = 'Active' WHERE booking_id = ? AND user_id = ? AND status = 'Pending'");
                $activate->bind_param('is', $booking_id, $user_id);
                $activate->execute();
                if ($activate->affected_rows !== 1) {
                    $activate->close();
                    throw new RuntimeException('Booking status changed before payment could be completed.');
                }
                $activate->close();
                $conn->commit();
                $conn->close();
                header('Location: payment.php?status=success');
                exit();
            } catch (Throwable $e) {
                $conn->rollback();
                $error_msg = $e instanceof RuntimeException ? $e->getMessage() : 'Unable to process this payment. Please try again.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Checkout - SHAME Rental</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="dashboard-layout">

<?php include 'components/sidebar.php'; ?>

<div class="main-content dashboard-content">
    <div class="header">
        <h1>Secure Payment Portal</h1>
        <div class="user-dropdown">
            <button onclick="toggleDropdown()" class="profile-btn">
                Hi, <?php echo htmlspecialchars(explode(' ', $user_name)[0]); ?>
                <i class="fas fa-chevron-down" style="font-size: 10px;"></i>
            </button>
            <div id="myDropdown" class="dropdown-content">
                <a href="profile_settings.php"><i class="fas fa-user-cog"></i> Profile Settings</a>
                <a href="delete_account.php" class="delete-opt" onclick="return confirm('Are you sure?');"><i class="fas fa-trash-alt"></i> Delete Account</a>
            </div>
        </div>
    </div>

    <div class="payment-container" style="max-width: 600px; margin: 40px auto; background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
        <a href="mybookings.php" style="text-decoration: none; color: #4b5563; font-weight: 500; display: inline-flex; align-items: center; gap: 6px; margin-bottom: 20px; font-size: 0.95rem;">
            <i class="fas fa-arrow-left"></i> Back to My Bookings
        </a>

        <h2 style="margin-bottom: 8px;">Secure Payment Checkout</h2>
        <p style="color: #6b7280; font-size: 0.9rem; margin-bottom: 24px;">Please review the total amount due before continuing. This is a demonstration payment form; no real payment gateway is connected.</p>

        <?php if (!empty($error_msg)): ?>
            <div style="background-color: #fef2f2; color: #991b1b; padding: 12px; border-radius: 6px; margin-bottom: 20px; border: 1px solid #fca5a5; font-size: 0.9rem;">
                <i class="fas fa-times-circle"></i> <?php echo htmlspecialchars($error_msg); ?>
            </div>
        <?php endif; ?>

        <div style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 20px; margin-bottom: 24px;">
            <h4 style="margin-top: 0; color: #1e293b; font-size: 1rem; border-bottom: 1px solid #e2e8f0; padding-bottom: 8px; margin-bottom: 12px;">Invoice Details</h4>
            <div style="display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 0.9rem; color: #4b5563;">
                <span>Booking Reference ID:</span>
                <strong>#BKG-<?php echo htmlspecialchars(str_pad($booking_id, 4, '0', STR_PAD_LEFT)); ?></strong>
            </div>
            <div style="display: flex; justify-content: space-between; margin-bottom: 12px; font-size: 0.9rem; color: #4b5563;">
                <span>Assigned Unit:</span>
                <span style="color: #1e293b; font-weight: 500;"><?php echo htmlspecialchars($car_name); ?></span>
            </div>
            <div style="display: flex; justify-content: space-between; border-top: 1px dashed #cbd5e1; padding-top: 12px; font-size: 1.1rem;">
                <span style="font-weight: 600; color: #0f172a;">Total Amount:</span>
                <strong style="color: #28a745;">RM <?php echo number_format($amount, 2); ?></strong>
            </div>
        </div>

        <div style="background:#fffbeb;color:#92400e;border:1px solid #fde68a;padding:12px 14px;border-radius:8px;margin-bottom:16px;font-size:.88rem;">Demo only: do not enter real card details. This form simulates payment and does not process a real bank transaction.</div>

        <form method="POST" action="" style="display: flex; flex-direction: column; gap: 16px;">
            <input type="hidden" name="booking_id" value="<?php echo $booking_id; ?>">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">

            <div style="display: flex; flex-direction: column; gap: 6px;">
                <label style="font-weight: 500; font-size: 0.9rem; color: #374151;">Cardholder Name</label>
                <input type="text" name="card_name" placeholder="John Doe" required style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 6px; font-family: inherit; font-size: 0.95rem; box-sizing: border-box;">
            </div>

            <div style="display: flex; flex-direction: column; gap: 6px;">
                <label style="font-weight: 500; font-size: 0.9rem; color: #374151;">Credit / Debit Card Number</label>
                <div style="position: relative;">
                    <input type="text" name="card_number" id="card_number" maxlength="19" placeholder="4532 0000 0000 0000" required style="width: 100%; padding: 10px 14px 10px 40px; border: 1px solid #cbd5e1; border-radius: 6px; font-family: inherit; font-size: 0.95rem; box-sizing: border-box;">
                    <i class="fas fa-credit-card" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #94a3b8;"></i>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <label style="font-weight: 500; font-size: 0.9rem; color: #374151;">Expiry Date</label>
                    <input type="text" name="expiry_date" id="expiry_date" placeholder="MM/YY" maxlength="5" required style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 6px; font-family: inherit; font-size: 0.95rem; text-align: center; box-sizing: border-box;">
                </div>
                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <label style="font-weight: 500; font-size: 0.9rem; color: #374151;">CVV Security Code</label>
                    <input type="text" name="cvv" id="cvv" placeholder="123" maxlength="3" required style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 6px; font-family: inherit; font-size: 0.95rem; text-align: center; box-sizing: border-box;">
                </div>
            </div>

            <button type="submit" class="rent-btn" style="float: none; width: 100%; padding: 12px; margin-top: 10px; font-size: 1rem; font-weight: 600; cursor: pointer; background-color: #28a745; color: white; border: none; border-radius: 6px; display: flex; justify-content: center; align-items: center; gap: 8px;">
                <i class="fas fa-lock"></i> Pay Now (RM <?php echo number_format($amount, 2); ?>)
            </button>
        </form>

        <div style="margin-top: 20px; font-size: 13px; color: #666; text-align: center;">
            <i class="fas fa-shield-alt"></i> 256-bit SSL Secured Gateway Simulation
        </div>
    </div>
</div>

<script>
    function toggleDropdown() { document.getElementById("myDropdown").classList.toggle("show"); }

    window.onclick = function(event) {
        if (!event.target.closest('.profile-btn')) {
            var dropdowns = document.getElementsByClassName("dropdown-content");
            for (var i = 0; i < dropdowns.length; i++) {
                if (dropdowns[i].classList.contains('show')) dropdowns[i].classList.remove('show');
            }
        }
    }

    document.getElementById("card_number").addEventListener("input", function () {
        let value = this.value.replace(/\D/g, "");
        value = value.substring(0, 16);
        value = value.replace(/(\d{4})(?=\d)/g, "$1 ");
        this.value = value;
    });

    document.getElementById("expiry_date").addEventListener("input", function () {
        let value = this.value.replace(/\D/g, "");
        value = value.substring(0, 4);

        if (value.length > 2) {
            value = value.substring(0, 2) + "/" + value.substring(2);
        }

        this.value = value;
    });

    document.getElementById("cvv").addEventListener("input", function () {
        this.value = this.value.replace(/\D/g, "").substring(0, 3);
    });
</script>
</body>
</html>