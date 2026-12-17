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

$refunds_query = "SELECT r.refund_id, r.remaining_hours, r.refund_amount, r.refund_reason, r.refund_status,
                         b.booking_date, b.start_time, b.end_time,
                         c.car_brand, c.car_model,
                         (CEIL(TIMESTAMPDIFF(SECOND, b.start_time, b.end_time) / 3600) * c.price_per_hour) AS original_amount
                  FROM refund r
                  JOIN booking b ON r.booking_id = b.booking_id
                  JOIN car c ON b.car_id = c.car_id
                  WHERE b.user_id = ?
                  ORDER BY r.refund_id DESC";

$stmt = $conn->prepare($refunds_query);
$stmt->bind_param("s", $user_id);
$stmt->execute();
$refunds_result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Refunds - SHAME Rental</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="dashboard-layout">

<?php include 'components/sidebar.php'; ?>

<div class="main-content dashboard-content">
    <div class="header">
        <h1>Refund History</h1>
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

    <div class="refund-container">
        <h2>Refund Transactions</h2>
        
        <?php if($refunds_result && $refunds_result->num_rows > 0): ?>
            <p class="empty-text text-intro">Your calculated cancellation and early return refund records:</p>
            <div class="refund-table-wrapper">
                <table class="refund-table">
                    <thead>
                        <tr>
                            <th>Refund ID</th>
                            <th>Vehicle</th>
                            <th>Details</th>
                            <th>Original Paid</th>
                            <th>Refund Amount</th>
                            <th>Type / Reason</th>
                            <th>Status</th> 
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $refunds_result->fetch_assoc()): 
                            $reason = $row['refund_reason'] ?? '';
                            $is_cancel = (strpos(strtolower($reason), 'cancel') !== false);
                            $pill_class = $is_cancel ? 'status-cancellation' : 'status-early-return';
                            
                            $admin_status = $row['refund_status'] ?? 'Pending'; 
                            
                            if (strtolower($admin_status) === 'completed') {
                                $status_class = 'status-refunded';
                                $display_text = 'Completed';
                                $icon = 'fa-check-circle';
                            } elseif (strtolower($admin_status) === 'denied') {
                                $status_class = 'status-failed';
                                $display_text = 'Denied';
                                $icon = 'fa-times-circle';
                            } else {
                                $status_class = 'status-pending';
                                $display_text = 'Pending';
                                $icon = 'fa-hourglass-half';
                            }
                        ?>
                            <tr>
                                <td><strong>#REF-<?php echo str_pad($row['refund_id'], 4, '0', STR_PAD_LEFT); ?></strong></td>
                                <td><?php echo htmlspecialchars($row['car_brand'] . " " . $row['car_model']); ?></td>
                                
                                <td class="details-cell">
                                    <?php if ($is_cancel): ?>
                                        <span class="text-cancelled"><i class="fas fa-ban"></i> Booking Cancelled</span>
                                    <?php else: ?>
                                        <span class="text-unused"><i class="fas fa-clock"></i> <?php echo number_format(($row['remaining_hours'] ?? 0), 1); ?> hrs unused</span>
                                    <?php endif; ?>
                                </td>
                                
                                <td class="text-muted">RM <?php echo number_format(($row['original_amount'] ?? 0), 2); ?></td>
                                <td class="text-amount-success">RM <?php echo number_format(($row['refund_amount'] ?? 0), 2); ?></td>
                                <td>
                                    <span class="status-pill <?php echo $pill_class; ?>">
                                        <?php echo htmlspecialchars($reason); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-pill <?php echo $status_class; ?>">
                                        <i class="fas <?php echo $icon; ?>"></i> 
                                        <?php echo htmlspecialchars($display_text); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="empty-text">Your refund records will appear here.</p>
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

    // Modal Control Handler Core
    document.addEventListener('DOMContentLoaded', function() {
        // --- DELETE ACCOUNT MODAL LOGIC ---
        const openModalBtn = document.getElementById('openDeleteModal');
        const closeModalBtn = document.getElementById('closeDeleteModal');
        const deleteModal = document.getElementById('deleteAccountModal');

        if (openModalBtn && deleteModal) {
            openModalBtn.addEventListener('click', function(e) {
                e.preventDefault(); 
                document.getElementById("myDropdown").classList.remove("show"); // Dismiss the open dropdown navigation block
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
                e.preventDefault(); // Intercept default anchor navigation redirect
                logoutModal.style.display = 'flex';
            });
        }

        if (closeLogoutBtn) {
            closeLogoutBtn.addEventListener('click', function() {
                logoutModal.style.display = 'none';
            });
        }

        // Close on overlay mask background clicks for both modal scopes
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