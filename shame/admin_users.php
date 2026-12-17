<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'admin_auth.php';
include 'Config.php';

// --- ADDED: Fetch Admin Name for Profile Dropdown ---
$admin_id = $_SESSION['user_id'] ?? '060220040077'; 
$admin_q = $conn->prepare("SELECT user_name FROM user WHERE user_id = ? AND role = 'admin'");
$admin_q->bind_param("s", $admin_id); 
$admin_q->execute();
$admin_data = $admin_q->get_result()->fetch_assoc();
$admin_q->close();
$adminName = $admin_data['user_name'] ?? $_SESSION['admin_name'] ?? 'Admin';
$firstName = htmlspecialchars(explode(' ', $adminName)[0]);

// Handle Role or Verification Status Updates
if (isset($_POST['update_user'])) {
    $user_id = trim($_POST['user_id'] ?? '');
    $role = strtolower(trim($_POST['role'] ?? ''));
    $verify_status = strtoupper(trim($_POST['verify_status'] ?? ''));

    // Only the two supported account roles and known licence-verification states are accepted.
    $valid_roles = ['admin', 'customer'];
    $valid_verify_statuses = ['PENDING', 'VERIFIED', 'REJECTED'];

    // Prevent an administrator from accidentally removing their own admin access here.
    if ($user_id !== '' && in_array($role, $valid_roles, true)
        && in_array($verify_status, $valid_verify_statuses, true)
        && !($user_id === (string)$_SESSION['user_id'] && $role !== 'admin')) {
        $stmt = $conn->prepare("UPDATE user SET role = ?, verify_status = ? WHERE user_id = ?");
        $stmt->bind_param("sss", $role, $verify_status, $user_id);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: admin_users.php");
    exit();
}

// Fetch Users - Make sure 'license_image' is pulled from the DB
$result = $conn->query("SELECT user_id, user_name, user_email, user_phone, license_number, license_image, verify_status, role FROM user ORDER BY user_name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Users - SHAME Rental</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="dashboard-layout">

    <?php include 'admin_sidebar.php'; ?>

   <div class="main-content">
    <div class="header">
        <h1>Users Management</h1>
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

        <div class="content-body" style="margin-top: 20px;">
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>User ID / IC</th>
                            <th>Full Name</th>
                            <th>Email Address</th>
                            <th>Phone Number</th>
                            <th>License Image</th> 
                            <th>Verification</th>
                            <th>System Role</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result && $result->num_rows > 0): ?>
                            <?php while($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($row['user_id']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($row['user_name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['user_email']); ?></td>
                                    <td><?php echo htmlspecialchars($row['user_phone']); ?></td>
                                    
                                    <td>
                                        <?php if (!empty($row['license_image'])): ?>
                                            <a href="<?= htmlspecialchars($row['license_image']); ?>" target="_blank" style="color: #1e40af; text-decoration: underline;">
                                                View License
                                            </a>
                                        <?php else: ?>
                                            <em style="color:#9ca3af;">No Image</em>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <span class="status" style="
                                            padding: 5px 10px; 
                                            border-radius: 4px; 
                                            font-size: 12px; 
                                            font-weight: 600;
                                            text-transform: uppercase;
                                            <?php 
                                                $status = strtoupper($row['verify_status']);
                                                if ($status == 'VERIFIED') {
                                                    echo 'background-color: #e6f4ea; color: #137333;'; // Green
                                                } elseif ($status == 'REJECTED') {
                                                    echo 'background-color: #fce8e6; color: #c5221f; border: 1px solid #fad2cf;'; // Red
                                                } else {
                                                    echo 'background-color: #ffeac2; color: #b06000;'; // Orange/Pending
                                                }
                                            ?>">
                                            <?php echo htmlspecialchars($row['verify_status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo ($row['role'] === 'admin') ? 'badge-paid' : 'badge-pending'; ?>" style="background-color: <?php echo ($row['role'] === 'admin') ? '#dbeafe' : '#f1f5f9'; ?>; color: <?php echo ($row['role'] === 'admin') ? '#1e40af' : '#475569'; ?>;">
                                            <?php echo strtoupper($row['role']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <form method="POST" style="display:inline-flex; gap:5px; align-items:center;">
                                            <input type="hidden" name="user_id" value="<?php echo $row['user_id']; ?>">
                                            <select name="role" style="padding:4px 8px; border-radius:4px; border:1px solid #cbd5e1; font-size:12px;">
                                                <option value="customer" <?php if($row['role'] == 'customer') echo 'selected'; ?>>Customer</option>
                                                <option value="admin" <?php if($row['role'] == 'admin') echo 'selected'; ?>>Admin</option>
                                            </select>
                                            <select name="verify_status" style="padding:4px 8px; border-radius:4px; border:1px solid #cbd5e1; font-size:12px;">
                                                <option value="PENDING" <?php if($row['verify_status'] == 'PENDING') echo 'selected'; ?>>Pending</option>
                                                <option value="VERIFIED" <?php if($row['verify_status'] == 'VERIFIED') echo 'selected'; ?>>Verified</option>
                                                <option value="REJECTED" <?php if($row['verify_status'] == 'REJECTED') echo 'selected'; ?>>Rejected</option>
                                            </select>
                                            <button type="submit" name="update_user" class="btn-action btn-approve" style="padding: 5px 10px;">
                                                <i class="fas fa-save"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align:center; color:#9ca3af;">No record data found.</td>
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
            <p>Are you absolutely sure? This action cannot be undone. All profiles and custom rules will be cleared.</p>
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
            <p>Are you sure you want to log out of your admin session?</p>
            <div class="delete-modal-btns">
                <button type="button" class="delete-modal-btn btn-cancel-delete" id="closeLogoutModal">Stay Logged In</button>
                <a href="logout.php" class="delete-modal-btn btn-confirm-delete" style="flex: 1; text-align: center; text-decoration: none; background: #ef4444;">Log Out</a>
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
                openDeleteBtn.addEventListener('click', function(e) { e.preventDefault(); deleteModal.style.display = 'flex'; });
            }
            if (closeDeleteBtn) { closeDeleteBtn.addEventListener('click', function() { deleteModal.style.display = 'none'; }); }
            if (openLogoutBtn && logoutModal) {
                openLogoutBtn.addEventListener('click', function(e) { e.preventDefault(); logoutModal.style.display = 'flex'; });
            }
            if (closeLogoutBtn) { closeLogoutBtn.addEventListener('click', function() { logoutModal.style.display = 'none'; }); }
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>