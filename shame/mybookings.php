<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
// Set the correct timezone for Malaysia so time() matches your local database inputs
date_default_timezone_set('Asia/Kuala_Lumpur'); 

include 'Config.php';

require_once __DIR__ . '/customer_auth.php';

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

// --- DRIVING LICENSE VERIFICATION CHECK ---
$verify_stmt = $conn->prepare("
    SELECT verify_status
    FROM user
    WHERE user_id = ?
");
$verify_stmt->bind_param("s", $user_id); // Changed type from "i" to "s" since user_id is varchar(12)
$verify_stmt->execute();
$user_verify = $verify_stmt->get_result()->fetch_assoc();
$verify_stmt->close();

$status = strtoupper($user_verify['verify_status'] ?? 'PENDING');

// If the status is not verified, block the dashboard and display custom messages
if ($status !== 'VERIFIED') {
    // Configure default visual values based on status types
    if ($status === 'REJECTED') {
        $bg_color = "#fef2f2";
        $border_color = "#fca5a5";
        $text_color = "#dc2626";
        $subtext_color = "#991b1b";
        $icon = "fa-times-circle";
        $btn_color = "#dc2626";
        $title = "Verification Rejected";
        $message = "Your driving license submission has been rejected by the administrator. Please re-upload a valid clear document image inside your profile settings.";
    } else { // Default fallback to PENDING status
        $bg_color = "#fffbeb";
        $border_color = "#fde68a";
        $text_color = "#d97706";
        $subtext_color = "#92400e";
        $icon = "fa-hourglass-half";
        $btn_color = "#d97706";
        $title = "Verification Pending";
        $message = "Your driving license review is currently pending. Booking dashboards and car rental selection profiles will be accessible immediately once system admins grant clearance confirmation.";
    }

    echo "
    <link href='https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap' rel='stylesheet'>
    <link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css'>
    <div style='font-family: Poppins, sans-serif; padding: 40px; display: flex; justify-content: center; align-items: center; min-height: 50vh;'>
        <div style='background-color: {$bg_color}; border: 1px solid {$border_color}; color: {$text_color}; padding: 24px; border-radius: 12px; max-width: 500px; width: 100%; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); text-align: center;'>
            <i class='fas {$icon}' style='font-size: 48px; margin-bottom: 16px; color: {$text_color};'></i>
            <h3 style='margin: 0 0 10px 0; font-size: 20px; font-weight: 600;'>{$title}</h3>
            <p style='margin: 0; font-size: 14px; line-height: 1.6; color: {$subtext_color};'>{$message}</p>
            <a href='profile_settings.php' style='display: inline-block; margin-top: 20px; padding: 10px 20px; background-color: {$btn_color}; color: white; text-decoration: none; border-radius: 6px; font-size: 14px; font-weight: 500;'>Check Profile Status</a>
        </div>
    </div>
    ";
    $conn->close();
    exit();
}
// --- END OF VERIFICATION CHECK ---

$bookings_query = "SELECT b.*, c.car_model, c.car_brand, c.price_per_hour,
                    p.payment_status,
                    COALESCE(p.payment_amount, CEIL(TIMESTAMPDIFF(SECOND, b.start_time, b.end_time) / 3600) * c.price_per_hour) AS display_price
                   FROM booking b 
                   JOIN car c ON b.car_id = c.car_id 
                   LEFT JOIN payment p ON b.booking_id = p.booking_id
                   WHERE b.user_id = ? 
                   ORDER BY b.booking_date DESC";

$stmt = $conn->prepare($bookings_query);
$stmt->bind_param("s", $user_id);
$stmt->execute();
$bookings_result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - SHAME Rental</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="dashboard-layout">

<?php include 'components/sidebar.php'; ?>

<div class="main-content">
    <div class="header">
        <h1>My Bookings</h1>
        <div class="user-dropdown">
            <button onclick="toggleDropdown()" class="profile-btn">
                Hi, <?php echo htmlspecialchars(explode(' ', $user_name)[0]); ?>
                <i class="fas fa-chevron-down" style="font-size: 10px;"></i>
            </button>
            <div id="myDropdown" class="dropdown-content">
                <a href="profile_settings.php"><i class="fas fa-user-cog"></i> Profile Settings</a>
                <a href="#" class="delete-opt" id="openDeleteModal"><i class="fas fa-trash-alt"></i> Delete Account</a>
            </div>
        </div>
    </div>

    <?php if (isset($_GET['success']) && $_GET['success'] === 'booked'): ?>
        <div style="background-color: #d1fae5; color: #065f46; padding: 16px; border-radius: 8px; margin: 0 24px 20px 24px; font-weight: 500; display: flex; align-items: center; gap: 10px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
            <i class="fas fa-check-circle" style="font-size: 18px; color: #10b981;"></i> 
            <span>Success! Your car rental reservation has been recorded. Please check your payment status below.</span>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['error']) && $_GET['error'] === 'not_verified'): ?>
        <div style="background-color: #fffbeb; color: #92400e; padding: 16px; border-radius: 8px; margin: 0 24px 20px 24px; font-weight: 500; display: flex; align-items: center; gap: 10px; border: 1px solid #fde68a;">
            <i class="fas fa-hourglass-half" style="font-size: 18px; color: #d97706;"></i>
            <span>Your account is not verified yet. You cannot make a booking until admin verifies your driving license.</span>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['error']) && $_GET['error'] === 'cannot_cancel_started'): ?>
        <div style="background-color: #fef2f2; color: #991b1b; padding: 16px; border-radius: 8px; margin: 0 24px 20px 24px; font-weight: 500; display: flex; align-items: center; gap: 10px; border: 1px solid #fca5a5;">
            <i class="fas fa-times-circle" style="font-size: 18px; color: #ef4444;"></i>
            <span>This booking has already started, so cancellation is no longer allowed.</span>
        </div>
    <?php endif; ?>

    <div class="booking-list">
        <?php if($bookings_result && $bookings_result->num_rows > 0): ?>
            <?php while($row = $bookings_result->fetch_assoc()): 
                // SYNCHRONIZATION OVERRIDE: If DB table says Pending but payment says Paid, force display to 'Active'
                $displayStatus = $row['status'];
                if ($row['status'] === 'Pending' && isset($row['payment_status']) && strcasecmp($row['payment_status'], 'Paid') === 0) {
                    $displayStatus = 'Active';
                }

                $statusClass = 'badge-completed';
                if ($displayStatus === 'Active') $statusClass = 'badge-active';
                if ($displayStatus === 'Pending') $statusClass = 'badge-pending'; 
                if ($displayStatus === 'Cancelled') $statusClass = 'badge-cancelled';
            ?>
            <div class="booking-card">
                <div class="car-details">
                    <h3>
                        <?php echo htmlspecialchars($row['car_brand'] . " " . $row['car_model']); ?>
                        <span class="badge <?php echo $statusClass; ?>"><?php echo htmlspecialchars($displayStatus); ?></span>
                    </h3>
                    <div class="booking-meta">
                        <span><i class="fas fa-hashtag"></i> <strong>ID:</strong> <?php echo str_pad($row['booking_id'], 4, '0', STR_PAD_LEFT); ?></span>
                        <span><i class="far fa-calendar"></i> <strong>Booked on:</strong> <?php echo date('d M Y', strtotime($row['booking_date'])); ?></span>
                        <span><i class="far fa-clock"></i> <strong>Start:</strong> <?php echo date('d M Y, h:i A', strtotime($row['start_time'])); ?></span>
                        <span><i class="fas fa-history"></i> <strong>End:</strong> <?php echo date('d M Y, h:i A', strtotime($row['end_time'])); ?></span>
                    </div>
                </div>
                
                <div class="status-block">
                    <div class="price-tag">RM <?php echo number_format($row['display_price'], 2); ?></div>

                    <?php
                        $now = time();
                        $startTime = strtotime($row['start_time']);
                        $canCancel = ($now < $startTime);
                    ?>

                    <?php if ($displayStatus === 'Pending'): ?>
                        <?php if (empty($row['payment_status']) || strcasecmp($row['payment_status'], 'Paid') !== 0): ?>
                            <a href="process_payment.php?booking_id=<?php echo urlencode($row['booking_id']); ?>" class="cancel-action-btn" style="color: #16a34a; border-color: #bbf7d0; background-color: #f0fdf4;">
                                <i class="fas fa-wallet"></i> Pay Now
                            </a>
                        <?php endif; ?>

                        <?php if ($canCancel): ?>
                          <a href="#"
                             class="cancel-action-btn cancel-booking-btn"
                              data-booking-id="<?php echo htmlspecialchars($row['booking_id'], ENT_QUOTES, 'UTF-8'); ?>"
                                 style="color:#dc2626;border-color:#fca5a5;background:#fef2f2;">
                            <i class="fas fa-times-circle"></i>
                             Cancel Booking
                        </a>
                    <?php endif; ?>
                    <?php elseif ($displayStatus === 'Active'): ?>
                        <?php if ($now >= $startTime): ?>
                            <form action="return_car.php" method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to return this vehicle?');">
                                <input type="hidden" name="booking_id" value="<?php echo htmlspecialchars($row['booking_id'], ENT_QUOTES, 'UTF-8'); ?>">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                                <button type="submit" class="cancel-action-btn" style="color:#2563eb;border-color:#bfdbfe;background-color:#eff6ff;"><i class="fas fa-key"></i> Return Car</button>
                            </form>
                        <?php elseif ($canCancel): ?>
                            <a href="#"
                            class="cancel-action-btn cancel-booking-btn"
                            data-booking-id="<?php echo htmlspecialchars($row['booking_id'], ENT_QUOTES, 'UTF-8'); ?>"
                            style="color:#dc2626;border-color:#fca5a5;background:#fef2f2;">
                                <i class="fas fa-ban"></i>
                                Cancel Reservation
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="far fa-calendar-times"></i>
                <h2>No Bookings Found</h2>
                <p style="margin-top: 8px;">You haven't made any vehicle reservations yet.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<div id="deleteAccountModal" class="delete-modal-overlay">
    <div class="delete-modal-box">
        <div class="delete-modal-icon-wrap">
            <i class="fas fa-exclamation-triangle"></i>
        </div>
        <h2>Delete Account Permanently?</h2>
        <p>Are you absolutely sure? This action cannot be undone. All your bookings, active configurations, profiles, and transactional data will be completely erased.</p>
        
        <div class="delete-modal-btns">
            <button type="button" class="delete-modal-btn btn-cancel-delete" id="closeDeleteModal">Cancel</button>
            <form action="delete_account.php" method="POST" style="flex: 1; margin: 0;">
                <button type="submit" name="confirm_delete" class="delete-modal-btn btn-confirm-delete">Yes, Delete</button>
            </form>
        </div>
    </div>
</div>

<div id="logoutConfirmationModal" class="delete-modal-overlay">
    <div class="delete-modal-box">
        <div class="delete-modal-icon-wrap" style="background: #fee2e2;">
            <i class="fas fa-sign-out-alt" style="color: #ef4444;"></i>
        </div>
        <h2>Confirm Logout</h2>
        <p>Are you sure you want to log out?</p>
        
        <div class="delete-modal-btns">
            <button type="button" class="delete-modal-btn btn-cancel-delete" id="closeLogoutModal">Stay Logged In</button>
            <a href="logout.php" class="delete-modal-btn btn-confirm-delete" style="flex: 1; text-align: center; text-decoration: none; background: #ef4444;">Log Out</a>
        </div>
    </div>
</div>
<div id="cancelBookingModal" class="delete-modal-overlay">
    <div class="delete-modal-box">

        <div class="delete-modal-icon-wrap" style="background:#fee2e2;">
            <i class="fas fa-ban" style="color:#dc2626;"></i>
        </div>

        <h2>Cancel Booking?</h2>

        <p>
            Are you sure you want to cancel this booking?
            This action cannot be undone.
        </p>

        <div class="delete-modal-btns">
            <button
                type="button"
                class="delete-modal-btn btn-cancel-delete"
                id="closeCancelBookingModal">
                Keep Booking
            </button>

            <form action="cancel_booking.php" method="POST" style="flex:1;margin:0;">
                <input type="hidden" name="booking_id" id="cancelBookingId" value="">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                <button type="submit" class="delete-modal-btn btn-confirm-delete" style="width:100%;background:#dc2626;">Yes, Cancel</button>
            </form>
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

    document.addEventListener('DOMContentLoaded', function() {
        const openModalBtn = document.getElementById('openDeleteModal');
        const closeModalBtn = document.getElementById('closeDeleteModal');
        const deleteModal = document.getElementById('deleteAccountModal');

        if (openModalBtn && deleteModal) {
            openModalBtn.addEventListener('click', function(e) {
                e.preventDefault(); 
                document.getElementById("myDropdown").classList.remove("show");
                deleteModal.style.display = 'flex';
            });
        }

        if (closeModalBtn) {
            closeModalBtn.addEventListener('click', function() {
                deleteModal.style.display = 'none';
            });
        }
        const cancelModal = document.getElementById("cancelBookingModal");
const closeCancelModal = document.getElementById("closeCancelBookingModal");
const cancelBookingId = document.getElementById("cancelBookingId");

document.querySelectorAll(".cancel-booking-btn").forEach(btn => {

    btn.addEventListener("click", function(e) {

        e.preventDefault();

        cancelBookingId.value = this.dataset.bookingId;

        cancelModal.style.display = "flex";
    });

});

closeCancelModal.addEventListener("click", function() {

    cancelModal.style.display = "none";

});

window.addEventListener("click", function(e){

    if(e.target === cancelModal){

        cancelModal.style.display = "none";

    }

});
        const openLogoutBtn = document.getElementById('openLogoutModal');
        const closeLogoutBtn = document.getElementById('closeLogoutModal');
        const logoutModal = document.getElementById('logoutConfirmationModal');

        if (openLogoutBtn && logoutModal) {
            openLogoutBtn.addEventListener('click', function(e) {
                e.preventDefault(); 
                logoutModal.style.display = 'flex';
            });
        }

        if (closeLogoutBtn) {
            closeLogoutBtn.addEventListener('click', function() {
                logoutModal.style.display = 'none';
            });
        }

        window.addEventListener('click', function(e) {
            if (e.target === deleteModal) {
                deleteModal.style.display = 'none';
            }
            if (e.target === logoutModal) {
                logoutModal.style.display = 'none';
            }
        });
    });
</script>
</body>
</html>
<?php 
$stmt->close(); 
$conn->close();
?>