<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'Config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

// LEFT JOIN with refund table based on booking_id to accurately grab live admin refund_status
$payments_query = "SELECT p.*, b.booking_date, b.start_time, b.end_time, c.car_brand, c.car_model, r.refund_status 
                    FROM payment p
                    JOIN booking b ON p.booking_id = b.booking_id
                    JOIN car c ON b.car_id = c.car_id
                    LEFT JOIN refund r ON b.booking_id = r.booking_id
                    WHERE b.user_id = ? 
                    ORDER BY p.payment_date DESC";

$stmt = $conn->prepare($payments_query);
$stmt->bind_param("s", $user_id);
$stmt->execute();
$payments_result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments - SHAME Rental</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="dashboard-layout">

<?php include 'components/sidebar.php'; ?>

<div class="main-content dashboard-content">
    <div class="header">
        <h1>Payment History</h1>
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

    <!-- CHANGED FROM payment-container TO refund-container TO INHERIT THE EXACT FONT SIZE RULES -->
    <div class="refund-container">
        <h2>Transaction Activity</h2>
        
        <?php if($payments_result && $payments_result->num_rows > 0): ?>
           <p class="empty-text text-intro">Your recent payment transactions are listed below:</p>
            <div class="payment-table-wrapper">
                <table class="payment-table">
                    <thead>
                        <tr>
                            <th>Receipt ID</th>
                            <th>Vehicle Details</th>
                            <th>Payment Date</th>
                            <th>Amount</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $payments_result->fetch_assoc()): 
                            $display_status = $row['payment_status'];
                            $status_class = (strtolower($row['payment_status']) === 'paid') ? 'status-paid' : 'status-failed';
                            $icon_html = '';

                            if (!empty($row['refund_status'])) {
                                if (strtolower($row['refund_status']) === 'pending') {
                                    $display_status = 'Pending';
                                    $status_class = 'status-pending';
                                    $icon_html = '<i class="fas fa-hourglass-half"></i> ';
                                } elseif (strtolower($row['refund_status']) === 'completed') {
                                    $display_status = 'Refunded';
                                    $status_class = 'status-refunded';
                                    $icon_html = '<i class="fas fa-check-circle"></i> ';
                                } elseif (strtolower($row['refund_status']) === 'denied') {
                                    $display_status = 'Denied';
                                    $status_class = 'status-failed';
                                    $icon_html = '<i class="fas fa-times-circle"></i> ';
                                }
                            }
                        ?>
                            <tr>
                                <td><strong>#PAY-<?php echo htmlspecialchars(str_pad($row['payment_id'], 4, '0', STR_PAD_LEFT)); ?></strong></td>
                                <td><?php echo htmlspecialchars($row['car_brand'] . " " . $row['car_model']); ?></td>
                                <td><?php echo date('d M Y, h:i A', strtotime($row['payment_date'])); ?></td>
                                <td style="font-weight: 600;">RM <?php echo number_format($row['payment_amount'], 2); ?></td>
                                <td>
                                    <span class="status-pill <?php echo $status_class; ?>">
                                        <?php echo $icon_html . htmlspecialchars($display_status); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="empty-text">Your payment records will appear here.</p>
        <?php endif; ?>
    </div>
</div>

<!-- Delete Account Modal -->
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

<!-- Logout Confirmation Modal -->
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

    // Modal Control Hook Engine
    document.addEventListener('DOMContentLoaded', function() {
        // --- DELETE ACCOUNT MODAL LOGIC ---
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

        // --- LOGOUT CONFIRMATION MODAL LOGIC ---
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

        // Close on backdrop overlay click mask for both elements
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
if (isset($stmt)) {
    $stmt->close(); 
}
$conn->close();
?>