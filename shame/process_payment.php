<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set('Asia/Kuala_Lumpur'); 

include 'Config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

/* =========================================================
   GET VALUES SAFELY
========================================================= */
if (!isset($_GET['booking_id']) || !isset($_GET['amount'])) {
    header("Location: mybookings.php");
    exit();
}

$booking_id = intval($_GET['booking_id']);
$amount = floatval($_GET['amount']);
$error_msg = '';

// Optional: Fetch car details for the invoice UI card to match the premium design
$car_name = "Vehicle Booking Reference"; 
$car_query = "SELECT c.car_name FROM booking b JOIN car c ON b.car_id = c.car_id WHERE b.booking_id = ? AND b.user_id = ?";
if ($car_stmt = $conn->prepare($car_query)) {
    $car_stmt->bind_param("is", $booking_id, $user_id);
    $car_stmt->execute();
    $car_res = $car_stmt->get_result();
    if ($car_row = $car_res->fetch_assoc()) {
        $car_name = $car_row['car_name'];
    }
    $car_stmt->close();
}

/* =========================================================
   HANDLE PAYMENT SUBMISSION
========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $booking_id = intval($_POST['booking_id']);
    $system_amount = floatval($_POST['amount']);
    
    $card_name = trim($_POST['card_name'] ?? '');
    $card_number = preg_replace('/\s+/', '', trim($_POST['card_number'] ?? ''));
    $expiry_date = trim($_POST['expiry_date'] ?? '');
    $cvv = trim($_POST['cvv'] ?? '');

    if (empty($card_name) || empty($card_number) || empty($expiry_date) || empty($cvv)) {
        $error_msg = "Please complete all payment fields.";
    } else {
        $payment_status = 'Paid';
        $current_date = date('Y-m-d H:i:s');

        $conn->begin_transaction();
        try {
            /* =====================================================
               CHECK IF PAYMENT RECORD EXISTS
            ===================================================== */
            $check_query = "SELECT payment_id FROM payment WHERE booking_id = ?";
            $stmt = $conn->prepare($check_query);
            $stmt->bind_param("i", $booking_id);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $update_pay_query = "UPDATE payment 
                                     SET payment_amount = ?, payment_status = ?, payment_date = ? 
                                     WHERE booking_id = ?";
                $update_stmt = $conn->prepare($update_pay_query);
                $update_stmt->bind_param("dssi", $system_amount, $payment_status, $current_date, $booking_id);
                $update_stmt->execute();
                $update_stmt->close();
            } else {
                $insert_query = "INSERT INTO payment 
                                (booking_id, payment_amount, payment_status, payment_date) 
                                VALUES (?, ?, ?, ?)";
                $insert_stmt = $conn->prepare($insert_query);
                $insert_stmt->bind_param("idss", $booking_id, $system_amount, $payment_status, $current_date);
                $insert_stmt->execute();
                $insert_stmt->close();
            }
            $stmt->close();

            /* =====================================================
               UPDATE BOOKING STATUS
            ===================================================== */
            $update_booking_query = "UPDATE booking SET status = 'Active' WHERE booking_id = ?";
            $booking_stmt = $conn->prepare($update_booking_query);
            $booking_stmt->bind_param("i", $booking_id);
            $booking_stmt->execute();
            $booking_stmt->close();

            $conn->commit();
            $conn->close();

            header("Location: payment.php?status=success");
            exit();

        } catch (Exception $e) {
            $conn->rollback();
            $error_msg = "Critical error processing your transaction settlement: " . $e->getMessage();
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
        <p style="color: #6b7280; font-size: 0.9rem; margin-bottom: 24px;">Please review the total amount due and execute your card placement to activate your dashboard booking reservation.</p>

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

        <form method="POST" action="" style="display: flex; flex-direction: column; gap: 16px;">
            <input type="hidden" name="booking_id" value="<?php echo $booking_id; ?>">
            <input type="hidden" name="amount" value="<?php echo $amount; ?>">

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