<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Set timezone so dates render correctly matching server calculations
date_default_timezone_set('Asia/Kuala_Lumpur'); 

include 'Config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

// FIXED QUERY: Selected c.car_name to completely synchronize with your exact database schema
$penalty_query = "SELECT p.*, b.booking_date, c.car_name 
                  FROM penalty p
                  JOIN booking b ON p.booking_id = b.booking_id
                  JOIN car c ON b.car_id = c.car_id
                  WHERE b.user_id = ? 
                  ORDER BY p.penalty_id DESC";

$stmt = $conn->prepare($penalty_query);
$stmt->bind_param("s", $user_id);
$stmt->execute();
$penalty_result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penalties - SHAME Rental</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="dashboard-layout">

<?php include 'components/sidebar.php'; ?>

<div class="main-content dashboard-content">
    <div class="header">
        <h1>Penalty Ledger</h1>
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

    <!-- CHANGED FROM payment-container TO refund-container TO MATCH REFUND.PHP TYPOGRAPHY PERFECTLY -->
    <div class="refund-container">
        <h2>Fines & Late Fees</h2>

        <?php if (isset($_GET['status']) && $_GET['status'] === 'penalty_applied'): ?>
            <div style="background-color: #fef2f2; color: #991b1b; padding: 16px; border-radius: 8px; margin-bottom: 24px; border: 1px solid #fca5a5; font-weight: 500; display: flex; align-items: center; gap: 10px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
                <i class="fas fa-exclamation-triangle" style="font-size: 18px; color: #dc2626;"></i> 
                <span>Your vehicle was returned late! A late return fee has been calculated and added below. Please settle outstanding fees immediately.</span>
            </div>
        <?php endif; ?>
        
        <?php if($penalty_result && $penalty_result->num_rows > 0): ?>
            <p class="empty-text text-intro">Review penalties or late return adjustments determined by administration below:</p>
            <div class="payment-table-wrapper">
                <table class="payment-table">
                    <thead>
                        <tr>
                            <th>Penalty ID</th>
                            <th>Vehicle Details</th>
                            <th>Late Duration</th>
                            <th>Penalty Amount</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $penalty_result->fetch_assoc()): 
                            $status = $row['payment_status'] ?? 'Unpaid';
                            // Utilize existing status-pill configurations from your style.css
                            $pill_class = (strtolower($status) === 'paid') ? 'status-paid' : 'status-failed';
                        ?>
                            <tr>
                                <td><strong>#PEN-<?php echo htmlspecialchars(str_pad($row['penalty_id'], 4, '0', STR_PAD_LEFT)); ?></strong></td>
                                
                                <td><?php echo htmlspecialchars($row['car_name']); ?></td>
                                
                                <td class="details-cell">
                                    <span class="text-muted">
                                        <i class="fas fa-clock"></i> <?php echo htmlspecialchars($row['late_hours']); ?> Hours Late
                                    </span>
                                </td>
                                
                                <td class="text-amount-success" style="color: #ef4444; font-weight: 600;">RM <?php echo number_format($row['penalty_amount'], 2); ?></td>
                                
                                <td>
                                    <span class="status-pill <?php echo $pill_class; ?>">
                                        <?php echo htmlspecialchars($status); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if (strtolower($status) === 'unpaid'): ?>
                                        <a href="pay_penalty.php?penalty_id=<?php echo $row['penalty_id']; ?>" class="rent-btn" style="float: none; display: inline-block; padding: 6px 16px; text-decoration: none; text-align: center;">Pay Fee</a>
                                    <?php else: ?>
                                        <span style="color: #10b981; font-size: 0.9rem; font-weight: 500;"><i class="fas fa-check-circle"></i> Cleared</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div style="text-align: center; padding: 40px 20px;">
                <i class="fas fa-smile-beam" style="font-size: 48px; color: #10b981; margin-bottom: 16px;"></i>
                <p class="empty-text" style="font-size: 1.1rem; font-weight: 500; color: #374151;">No penalties or late fee records found.</p>
                <p style="color: #6b7280; margin-top: 4px;">Excellent job returning your vehicles on time!</p>
            </div>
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

    // Modal Display Handling Controller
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

        // Hide overlay on outer mask clicking events for both elements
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