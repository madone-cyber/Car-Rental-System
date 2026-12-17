<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'admin_auth.php';
include 'Config.php';

// Fetch Admin Name for Profile Dropdown
$admin_id = $_SESSION['user_id'] ?? '060220040077'; 
$admin_q = $conn->prepare("SELECT user_name FROM user WHERE user_id = ? AND role = 'admin'");
$admin_q->bind_param("s", $admin_id); 
$admin_q->execute();
$admin_data = $admin_q->get_result()->fetch_assoc();
$admin_q->close();
$adminName = $admin_data['user_name'] ?? $_SESSION['admin_name'] ?? 'Admin';
$firstName = htmlspecialchars(explode(' ', $adminName)[0]);

// Query to pull booking data (removed action updates)
$query = "SELECT b.booking_id, b.booking_date, b.start_time, b.return_time, b.end_time, b.status, 
                 u.user_name, c.car_name, c.car_id 
          FROM booking b
          JOIN user u ON b.user_id = u.user_id
          JOIN car c ON b.car_id = c.car_id
          ORDER BY b.booking_id DESC";
$result = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Bookings Management - SHAME Rental</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="dashboard-layout">

    <?php include 'admin_sidebar.php'; ?>

    <div class="main-content">
        <div class="header">
            <h1>Bookings Management</h1>
            <div class="user-dropdown">
                <button onclick="toggleDropdown()" class="profile-btn">
                    Hi, <?= $firstName ?>
                    <i class="fas fa-chevron-down" style="font-size: 10px;"></i>
                </button>
                <div id="myDropdown" class="dropdown-content">
                    <a href="admin_settings.php"><i class="fas fa-user-cog"></i> Profile Settings</a>
                    <a href="#" class="delete-opt" id="openDeleteModal"><i class="fas fa-trash-alt"></i> Delete Account</a>
                </div>
            </div>
        </div>

        <div class="data-table-section" style="margin-top: 20px;">
            <h2>Reservation Ledger</h2>
            <div style="overflow-x:auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Booking ID</th>
                            <th>Customer</th>
                            <th>Vehicle Name</th>
                            <th>Booking Date</th>
                            <th>Rental Duration</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result && $result->num_rows > 0): ?>
                            <?php while($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td>#<?php echo str_pad($row['booking_id'], 4, '0', STR_PAD_LEFT); ?></td>
                                <td><?php echo htmlspecialchars($row['user_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['car_name']); ?></td>
                                <td><?php echo date('d M Y', strtotime($row['booking_date'])); ?></td>
                                <td>
                                    <small>
                                        <strong>From:</strong> 
                                        <?php 
                                        echo (!empty($row['start_time'])) ? date('d/m H:i', strtotime($row['start_time'])) : 'N/A'; 
                                        ?>
                                        <br>
                                        
                                        <strong>To:</strong> 
                                        <?php 
                                        // Checks return_time first, falls back to end_time if null
                                        $to_time = $row['return_time'] ?? $row['end_time'] ?? null;
                                        
                                        // Verify timestamp is valid and higher than Year 1970 
                                        if (!empty($to_time) && strtotime($to_time) > 0) {
                                            echo date('d/m H:i', strtotime($to_time));
                                        } else {
                                            echo '<span style="color:#9ca3af;">--/-- --:--</span>';
                                        }
                                        ?>
                                    </small>
                                </td>
                                <td>
                                    <span class="badge <?php 
                                        $s = strtolower($row['status'] ?? '');
                                        if($s=='approved'||$s=='active') echo 'badge-active';
                                        elseif($s=='completed') echo 'badge-completed';
                                        elseif($s=='cancelled') echo 'badge-cancelled';
                                        else echo 'badge-pending';
                                     ?>">
                                        <?php echo htmlspecialchars($row['status'] ?? 'Pending'); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="text-align:center; color:#9ca3af;">No record data found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div id="deleteAccountModal" class="delete-modal-overlay">
        <div class="delete-modal-box">
            <div class="delete-modal-icon-wrap"><i class="fas fa-exclamation-triangle"></i></div>
            <h2>Delete Admin Account Permanently?</h2>
            <p>Are you absolutely sure? This action cannot be undone.</p>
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
            <div class="delete-modal-icon-wrap" style="background: #fee2e2;"><i class="fas fa-sign-out-alt" style="color: #ef4444;"></i></div>
            <h2>Confirm Logout</h2>
            <p>Are you sure you want to log out?</p>
            <div class="delete-modal-btns">
                <button type="button" class="delete-modal-btn btn-cancel-delete" id="closeLogoutModal">Cancel</button>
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
        document.addEventListener('DOMContentLoaded', function() {
            const openDeleteBtn = document.getElementById('openDeleteModal');
            const closeDeleteBtn = document.getElementById('closeDeleteModal');
            const deleteModal = document.getElementById('deleteAccountModal');
            const openLogoutBtn = document.getElementById('openLogoutModal');
            const closeLogoutBtn = document.getElementById('closeLogoutModal');
            const logoutModal = document.getElementById('logoutConfirmationModal');

            if (openDeleteBtn && deleteModal) { openDeleteBtn.addEventListener('click', function(e) { e.preventDefault(); deleteModal.style.display = 'flex'; }); }
            if (closeDeleteBtn) { closeDeleteBtn.addEventListener('click', function() { deleteModal.style.display = 'none'; }); }
            if (openLogoutBtn && logoutModal) { openLogoutBtn.addEventListener('click', function(e) { e.preventDefault(); logoutModal.style.display = 'flex'; }); }
            if (closeLogoutBtn) { closeLogoutBtn.addEventListener('click', function() { logoutModal.style.display = 'none'; }); }
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>