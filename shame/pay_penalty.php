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

// Verify penalty_id is provided
if (!isset($_GET['penalty_id']) || trim($_GET['penalty_id']) === '') {
    header("Location: penalty.php");
    exit();
}

$penalty_id = trim($_GET['penalty_id']);
$error_msg = '';
$success_msg = '';

// Fetch target penalty metrics securely ensuring ownership
$query = "SELECT p.*, c.car_name, b.booking_id 
          FROM penalty p
          JOIN booking b ON p.booking_id = b.booking_id
          JOIN car c ON b.car_id = c.car_id
          WHERE p.penalty_id = ? AND b.user_id = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("is", $penalty_id, $user_id);
$stmt->execute();
$res = $stmt->get_result();

if (!$res || $res->num_rows === 0) {
    header("Location: penalty.php");
    exit();
}

$penalty = $res->fetch_assoc();
$stmt->close();

// If penalty has already been paid, do not process again
if (strtolower($penalty['payment_status']) === 'paid') {
    header("Location: penalty.php");
    exit();
}

// Handle Simulated Mock Payment Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $card_name = trim($_POST['card_name'] ?? '');
    $card_number = trim($_POST['card_number'] ?? '');
    
    if (empty($card_name) || empty($card_number)) {
        $error_msg = "Please complete all payment gateway configuration fields.";
    } else {
        $conn->begin_transaction();
        try {
            // 1. Update Penalty Tracking Record Flag
            $update_p = $conn->prepare("UPDATE penalty SET payment_status = 'Paid' WHERE penalty_id = ?");
            $update_p->bind_param("i", $penalty_id);
            $update_p->execute();
            $update_p->close();
            
            // 2. Check if a base payment record exists for logging adjustments
            $pay_check = $conn->prepare("SELECT payment_id, payment_amount FROM payment WHERE booking_id = ?");
            $pay_check->bind_param("s", $penalty['booking_id']);
            $pay_check->execute();
            $pay_res = $pay_check->get_result();
            
            if ($pay_res && $pay_res->num_rows > 0) {
                // Adjust history tracking value to aggregate total costs
                $pay_row = $pay_res->fetch_assoc();
                $new_total = $pay_row['payment_amount'] + $penalty['penalty_amount'];
                
                $update_pay = $conn->prepare("UPDATE payment SET payment_amount = ?, payment_status = 'Paid' WHERE booking_id = ?");
                $update_pay->bind_param("ds", $new_total, $penalty['booking_id']);
                $update_pay->execute();
                $update_pay->close();
            }
            $pay_check->close();
            
            $conn->commit();
            $conn->close();
            
            // Redirect smoothly back to the updated ledger array control view
            header("Location: penalty.php?status=payment_cleared");
            exit();
            
        } catch (Exception $e) {
            $conn->rollback();
            $error_msg = "Critical error processing penalty transaction settlement: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settle Fine - SHAME Rental</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="dashboard-layout">

<?php include 'components/sidebar.php'; ?>

<div class="main-content dashboard-content">
    <div class="header">
        <h1>Settle Penalty Fee</h1>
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
        <a href="penalty.php" style="text-decoration: none; color: #4b5563; font-weight: 500; display: inline-flex; align-items: center; gap: 6px; margin-bottom: 20px; font-size: 0.95rem;">
            <i class="fas fa-arrow-left"></i> Back to Penalty Ledger
        </a>

        <h2 style="margin-bottom: 8px;">Secure Penalty Checkout</h2>
        <p style="color: #6b7280; font-size: 0.9rem; margin-bottom: 24px;">Complete your late fee payment below to clear your vehicle booking restriction history records logs.</p>

        <?php if (!empty($error_msg)): ?>
            <div style="background-color: #fef2f2; color: #991b1b; padding: 12px; border-radius: 6px; margin-bottom: 20px; border: 1px solid #fca5a5; font-size: 0.9rem;">
                <i class="fas fa-times-circle"></i> <?php echo htmlspecialchars($error_msg); ?>
            </div>
        <?php endif; ?>

        <div style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 20px; margin-bottom: 24px;">
            <h4 style="margin-top: 0; color: #1e293b; font-size: 1rem; border-bottom: 1px solid #e2e8f0; padding-bottom: 8px; margin-bottom: 12px;">Invoice Details</h4>
            <div style="display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 0.9rem; color: #4b5563;">
                <span>Penalty Reference:</span>
                <strong>#PEN-<?php echo htmlspecialchars(str_pad($penalty['penalty_id'], 4, '0', STR_PAD_LEFT)); ?></strong>
            </div>
            <div style="display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 0.9rem; color: #4b5563;">
                <span>Vehicle Unit:</span>
                <span style="color: #1e293b; font-weight: 500;"><?php echo htmlspecialchars($penalty['car_name']); ?></span>
            </div>
            <div style="display: flex; justify-content: space-between; margin-bottom: 12px; font-size: 0.9rem; color: #4b5563;">
                <span>Late Duration Context:</span>
                <span style="color: #ef4444; font-weight: 500;"><i class="fas fa-clock"></i> <?php echo htmlspecialchars($penalty['late_hours']); ?> Unreturned Hours</span>
            </div>
            <div style="display: flex; justify-content: space-between; border-top: 1px dashed #cbd5e1; padding-top: 12px; font-size: 1.1rem;">
                <span style="font-weight: 600; color: #0f172a;">Total Amount:</span>
                <strong style="color: #dc2626;">RM <?php echo number_format($penalty['penalty_amount'], 2); ?></strong>
            </div>
        </div>

        <form method="POST" action="" style="display: flex; flex-direction: column; gap: 16px;">
            <div style="display: flex; flex-direction: column; gap: 6px;">
                <label style="font-weight: 500; font-size: 0.9rem; color: #374151;">Cardholder Name</label>
                <input type="text" name="card_name" placeholder="John Doe" required style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 6px; font-family: inherit; font-size: 0.95rem;">
            </div>

            <div style="display: flex; flex-direction: column; gap: 6px;">
                <label style="font-weight: 500; font-size: 0.9rem; color: #374151;">Credit / Debit Card Number</label>
                <div style="position: relative;">
                    <input type="text" name="card_number" maxlength="16" placeholder="4532 0000 0000 0000" required style="width: 100%; padding: 10px 14px 10px 40px; border: 1px solid #cbd5e1; border-radius: 6px; font-family: inherit; font-size: 0.95rem;">
                    <i class="fas fa-credit-card" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #94a3b8;"></i>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <label style="font-weight: 500; font-size: 0.9rem; color: #374151;">Expiry Date</label>
                    <input type="text" placeholder="MM/YY" maxlength="5" required style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 6px; font-family: inherit; font-size: 0.95rem; text-align: center;">
                </div>
                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <label style="font-weight: 500; font-size: 0.9rem; color: #374151;">CVV Security Code</label>
                    <input type="password" placeholder="***" maxlength="3" required style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 6px; font-family: inherit; font-size: 0.95rem; text-align: center;">
                </div>
            </div>

            <button type="submit" class="rent-btn" style="float: none; width: 100%; padding: 12px; margin-top: 10px; font-size: 1rem; font-weight: 600; cursor: pointer; border: none; border-radius: 6px; display: flex; justify-content: center; align-items: center; gap: 8px;">
                <i class="fas fa-lock"></i> Settle Payment (RM <?php echo number_format($penalty['penalty_amount'], 2); ?>)
            </button>
        </form>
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
</script>
</body>
</html>