<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set('Asia/Kuala_Lumpur');

include 'admin_auth.php';
include 'Config.php';

if (!isset($_GET['refund_id']) || trim($_GET['refund_id']) === '') {
    header("Location: admin_refunds.php");
    exit();
}

$refund_id = intval($_GET['refund_id']);
$error_msg = "";

$query = "SELECT r.refund_id, r.refund_amount, r.refund_status, r.booking_id,
                 u.user_name, c.car_brand, c.car_model
          FROM refund r
          JOIN booking b ON r.booking_id = b.booking_id
          JOIN user u ON b.user_id = u.user_id
          JOIN car c ON b.car_id = c.car_id
          WHERE r.refund_id = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $refund_id);
$stmt->execute();
$res = $stmt->get_result();

if (!$res || $res->num_rows === 0) {
    header("Location: admin_refunds.php");
    exit();
}

$refund = $res->fetch_assoc();
$stmt->close();

if ($refund['refund_status'] === 'Completed') {
    header("Location: admin_refunds.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $posted_refund_id = intval($_POST['refund_id'] ?? 0);
    $customer_card_number = preg_replace('/\s+/', '', trim($_POST['customer_card_number'] ?? ''));

    if ($posted_refund_id !== $refund_id) {
        $error_msg = "Invalid refund reference.";
    } elseif (empty($customer_card_number)) {
        $error_msg = "Please insert the customer's card number.";
    } elseif (!preg_match('/^\d{16}$/', $customer_card_number)) {
        $error_msg = "Customer card number must contain exactly 16 digits.";
    } else {
        $conn->begin_transaction();

        try {
            $update = $conn->prepare("UPDATE refund SET refund_status = 'Completed' WHERE refund_id = ?");
            $update->bind_param("i", $refund_id);
            $update->execute();
            $update->close();

            $conn->commit();
            $conn->close();

            header("Location: admin_refunds.php?status=refund_completed");
            exit();
        } catch (Exception $e) {
            $conn->rollback();
            $error_msg = "Refund transfer simulation failed: " . $e->getMessage();
        }
    }
}

$vehicle = $refund['car_brand'] . " " . $refund['car_model'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Refund Transfer Simulation - SHAME Rental</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body class="dashboard-layout">

<?php include 'components/sidebar.php'; ?>

<div class="main-content dashboard-content">
    <div class="header">
        <h1>Refund Transfer Portal</h1>
        <div class="user-dropdown">
            <button onclick="toggleDropdown()" class="profile-btn">
                Admin
                <i class="fas fa-chevron-down" style="font-size: 10px;"></i>
            </button>
            <div id="myDropdown" class="dropdown-content">
                <a href="admin_dashboard.php"><i class="fas fa-chart-line"></i> Admin Dashboard</a>
                <a href="admin_refunds.php"><i class="fas fa-money-bill-wave"></i> Refunds</a>
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </div>

    <div class="payment-container" style="max-width: 600px; margin: 40px auto; background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
        <a href="admin_refunds.php" style="text-decoration: none; color: #4b5563; font-weight: 500; display: inline-flex; align-items: center; gap: 6px; margin-bottom: 20px; font-size: 0.95rem;">
            <i class="fas fa-arrow-left"></i> Back to Refunds
        </a>

        <h2 style="margin-bottom: 8px;">Secure Refund Transfer</h2>
        <p style="color: #6b7280; font-size: 0.9rem; margin-bottom: 24px;">
            Please review the refund details and insert the customer's card number to complete the refund transfer simulation.
        </p>

        <?php if (!empty($error_msg)): ?>
            <div style="background-color: #fef2f2; color: #991b1b; padding: 12px; border-radius: 6px; margin-bottom: 20px; border: 1px solid #fca5a5; font-size: 0.9rem;">
                <i class="fas fa-times-circle"></i> <?php echo htmlspecialchars($error_msg); ?>
            </div>
        <?php endif; ?>

        <div style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 20px; margin-bottom: 24px;">
            <h4 style="margin-top: 0; color: #1e293b; font-size: 1rem; border-bottom: 1px solid #e2e8f0; padding-bottom: 8px; margin-bottom: 12px;">Refund Details</h4>

            <div style="display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 0.9rem; color: #4b5563;">
                <span>Refund Reference ID:</span>
                <strong>#REF-<?php echo htmlspecialchars(str_pad($refund['refund_id'], 4, '0', STR_PAD_LEFT)); ?></strong>
            </div>

            <div style="display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 0.9rem; color: #4b5563;">
                <span>Booking Reference ID:</span>
                <strong>#BKG-<?php echo htmlspecialchars(str_pad($refund['booking_id'], 4, '0', STR_PAD_LEFT)); ?></strong>
            </div>

            <div style="display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 0.9rem; color: #4b5563;">
                <span>Customer:</span>
                <span style="color: #1e293b; font-weight: 500;"><?php echo htmlspecialchars($refund['user_name']); ?></span>
            </div>

            <div style="display: flex; justify-content: space-between; margin-bottom: 12px; font-size: 0.9rem; color: #4b5563;">
                <span>Vehicle:</span>
                <span style="color: #1e293b; font-weight: 500;"><?php echo htmlspecialchars($vehicle); ?></span>
            </div>

            <div style="display: flex; justify-content: space-between; border-top: 1px dashed #cbd5e1; padding-top: 12px; font-size: 1.1rem;">
                <span style="font-weight: 600; color: #0f172a;">Refund Amount:</span>
                <strong style="color: #28a745;">RM <?php echo number_format($refund['refund_amount'], 2); ?></strong>
            </div>
        </div>

        <form method="POST" action="" id="refundForm" style="display: flex; flex-direction: column; gap: 16px;">
            <input type="hidden" name="refund_id" value="<?php echo htmlspecialchars($refund_id); ?>">

            <div style="display: flex; flex-direction: column; gap: 6px;">
                <label style="font-weight: 500; font-size: 0.9rem; color: #374151;">Customer Card Number</label>
                <div style="position: relative;">
                    <input type="text"
                           name="customer_card_number"
                           id="customer_card_number"
                           maxlength="19"
                           placeholder="4532 0000 0000 0000"
                           inputmode="numeric"
                           autocomplete="cc-number"
                           required
                           style="width: 100%; padding: 10px 14px 10px 40px; border: 1px solid #cbd5e1; border-radius: 6px; font-family: inherit; font-size: 0.95rem; box-sizing: border-box;">
                    <i class="fas fa-credit-card" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #94a3b8;"></i>
                </div>
            </div>

            <div style="background:#fffbeb; color:#92400e; padding:14px; border-radius:8px; border:1px solid #fde68a; font-size:0.9rem;">
    <i class="fas fa-exclamation-triangle"></i>
    Please confirm that you want to process this refund. This action will mark the refund as completed.
</div>

<button type="submit" class="rent-btn" style="float: none; width: 100%; padding: 12px; margin-top: 10px; font-size: 1rem; font-weight: 600; cursor: pointer; background-color: #28a745; color: white; border: none; border-radius: 6px; display: flex; justify-content: center; align-items: center; gap: 8px;">
    <i class="fas fa-check-circle"></i> Confirm and Process Refund (RM <?php echo number_format($refund['refund_amount'], 2); ?>)
</button>
        </form>

        <div style="margin-top: 20px; font-size: 13px; color: #666; text-align: center;">
            <i class="fas fa-shield-alt"></i> Simulated Secure Refund Gateway
        </div>
    </div>
</div>

<script>
function toggleDropdown() {
    document.getElementById("myDropdown").classList.toggle("show");
}

window.onclick = function(event) {
    if (!event.target.closest('.profile-btn')) {
        var dropdowns = document.getElementsByClassName("dropdown-content");
        for (var i = 0; i < dropdowns.length; i++) {
            if (dropdowns[i].classList.contains('show')) {
                dropdowns[i].classList.remove('show');
            }
        }
    }
};

// Customer Card Number Formatting: 4532 0000 0000 0000
document.getElementById("customer_card_number").addEventListener("input", function () {
    let value = this.value.replace(/\D/g, "");
    value = value.substring(0, 16);
    value = value.replace(/(\d{4})(?=\d)/g, "$1 ");
    this.value = value;
});
</script>

</body>
</html>
<?php $conn->close(); ?>
