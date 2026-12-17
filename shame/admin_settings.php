<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'admin_auth.php';
include 'Config.php';

$admin_id = $_SESSION['user_id'] ?? '060220040077'; 
$success_msg = "";

if (isset($_POST['update_admin_profile'])) {
    $new_name = trim($_POST['full_name']);
    $new_email = trim($_POST['email']);
    $new_phone = trim($_POST['phone']);

    $stmt = $conn->prepare("UPDATE user SET user_name = ?, user_email = ?, user_phone = ? WHERE user_id = ? AND role = 'admin'");
    $stmt->bind_param("ssss", $new_name, $new_email, $new_phone, $admin_id); 
    
    if ($stmt->execute()) {
        $_SESSION['admin_name'] = $new_name; 
        $success_msg = "Admin profile updated successfully!";
    }
    $stmt->close();
}

$admin_q = $conn->prepare("SELECT user_name, user_email, user_phone FROM user WHERE user_id = ? AND role = 'admin'");
$admin_q->bind_param("s", $admin_id); 
$admin_q->execute();
$admin_data = $admin_q->get_result()->fetch_assoc();
$admin_q->close();

$display_name = $_SESSION['admin_name'] ?? $admin_data['user_name'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Profile Settings - SHAME Rental</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="dashboard-layout"> 

    <?php include 'admin_sidebar.php'; ?>

    <div class="main-content"> 
        <div class="header"> 
            <h1>Profile Settings</h1>
            
            <div class="user-dropdown">
                <button onclick="toggleDropdown()" class="profile-btn">
                    Hi, <?php echo htmlspecialchars(explode(' ', $display_name)[0]); ?>
                    <i class="fas fa-chevron-down" style="font-size: 10px;"></i>
                </button>
                <div id="myDropdown" class="dropdown-content">
                    <a href="admin_settings.php"><i class="fas fa-user-cog"></i> Profile Settings</a>
                    <a href="#" class="delete-opt" id="openDeleteModal"><i class="fas fa-trash-alt"></i> Delete Account</a>
                </div>
            </div>
        </div>

        <div class="card-container">
            <div class="profile-card">
                <h2>Update Information</h2>

                <?php if($success_msg): ?>
                    <div class="alert" style="background-color: #e6f4ea; color: #137333; padding: 12px; border-radius: 6px; margin-bottom: 20px; font-weight: 500; font-size: 14px;">
                        <?php echo htmlspecialchars($success_msg); ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="input-group">
                        <label>IC Number</label>
                        <input type="text" value="<?php echo htmlspecialchars($admin_id); ?>" readonly style="background-color: #f3f4f6; color: #4b5563; cursor: not-allowed; font-weight: 600;">
                        <small style="color: #9ca3af; font-size: 11px; margin-top: 4px; display: block;">Your Identification Key cannot be modified.</small>
                    </div>

                    <div class="input-group">
                        <label>Full Name</label>
                        <input type="text" name="full_name" value="<?php echo htmlspecialchars($admin_data['user_name'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="input-group">
                        <label>Email</label>
                        <input type="text" name="email" value="<?php echo htmlspecialchars($admin_data['user_email'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="input-group">
                        <label>Phone</label>
                        <input type="text" name="phone" value="<?php echo htmlspecialchars($admin_data['user_phone'] ?? ''); ?>" required>
                    </div>
                    
                    <button type="submit" name="update_admin_profile" class="save-btn">Save Changes</button>
                </form>
            </div>
        </div>
    </div>

    <div id="deleteAccountModal" class="delete-modal-overlay">
        <div class="delete-modal-box">
            <div class="delete-modal-icon-wrap"><i class="fas fa-exclamation-triangle"></i></div>
            <h2>Delete Admin Account Permanently?</h2>
            <p>Are you absolutely sure? This action cannot be undone. All system privileges will be wiped out.</p>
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
            <p>Are you sure you want to log out of your session?</p>
            <div class="delete-modal-btns">
                <button type="button" class="delete-modal-btn btn-cancel-delete" id="closeLogoutModal">Cancel</button>
                <a href="logout.php" class="delete-modal-btn" style="flex: 1; text-align: center; background: #ef4444; color: white; text-decoration: none; display: flex; align-items: center; justify-content: center; border-radius: 6px; font-weight: 500;">Yes, Logout</a>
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

            if (openDeleteBtn && deleteModal) {
                openDeleteBtn.addEventListener('click', function(e) {
                    e.preventDefault(); 
                    document.getElementById("myDropdown").classList.remove("show");
                    deleteModal.style.display = 'flex';
                });
            }
            if (closeDeleteBtn) {
                closeDeleteBtn.addEventListener('click', function() {
                    deleteModal.style.display = 'none';
                });
            }

            if (openLogoutBtn && logoutModal) {
                openLogoutBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    document.getElementById("myDropdown").classList.remove("show");
                    logoutModal.style.display = 'flex';
                });
            }
            if (closeLogoutBtn) {
                closeLogoutBtn.addEventListener('click', function() {
                    logoutModal.style.display = 'none';
                });
            }

            window.addEventListener('click', function(e) {
                if (e.target === deleteModal) deleteModal.style.display = 'none';
                if (e.target === logoutModal) logoutModal.style.display = 'none';
            });
        });
    </script>
</body>
</html>