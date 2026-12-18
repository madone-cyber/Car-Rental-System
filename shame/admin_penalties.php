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

// Manual penalty settlement is POST-only, CSRF-protected and idempotent.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];
$action_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_penalty'])) {
    $posted_token = (string)($_POST['csrf_token'] ?? '');
    $penalty_id = filter_input(INPUT_POST, 'penalty_id', FILTER_VALIDATE_INT);

    if (!hash_equals($csrf_token, $posted_token)) {
        $action_message = 'Security check failed. Please refresh and try again.';
    } elseif (!$penalty_id || $penalty_id < 1) {
        $action_message = 'Invalid penalty reference.';
    } else {
        try {
            $conn->begin_transaction();
            $lock = $conn->prepare("SELECT payment_status FROM penalty WHERE penalty_id = ? FOR UPDATE");
            $lock->bind_param('i', $penalty_id);
            $lock->execute();
            $penalty_row = $lock->get_result()->fetch_assoc();
            $lock->close();

            if (!$penalty_row) {
                throw new RuntimeException('Penalty record not found.');
            }
            if ($penalty_row['payment_status'] === 'Paid') {
                throw new RuntimeException('This penalty has already been settled.');
            }

            $update = $conn->prepare("UPDATE penalty SET payment_status = 'Paid' WHERE penalty_id = ? AND payment_status = 'Unpaid'");
            $update->bind_param('i', $penalty_id);
            $update->execute();
            $update->close();
            $conn->commit();
            header('Location: admin_penalties.php?status=settled');
            exit();
        } catch (Throwable $e) {
            $conn->rollback();
            $action_message = $e instanceof RuntimeException ? $e->getMessage() : 'Unable to update this penalty. Please try again.';
        }
    }
}

// Compute total collected penalties
$sum_res = $conn->query("SELECT SUM(penalty_amount) AS total FROM penalty WHERE payment_status = 'Paid'");
$total_penalties = $sum_res->fetch_assoc()['total'] ?? 0.00;

$query = "SELECT pen.penalty_id, pen.late_hours, pen.penalty_amount, pen.payment_status, pen.booking_id, u.user_name 
          FROM penalty pen
          JOIN booking b ON pen.booking_id = b.booking_id
          JOIN user u ON b.user_id = u.user_id
          ORDER BY pen.penalty_id DESC";
$penalties = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Penalties - SHAME Rental</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="dashboard-layout">
    <?php include 'admin_sidebar.php'; ?>

    <div class="main-content">
        <div class="header">
            <div class="header-title">
                <h1>Penalties & Violations Desk</h1>
            </div>
            <div style="display: flex; gap: 20px; align-items: center;">
    <div style="background:var(--primary-navy); color:#fff; padding:12px 24px; border-radius:8px; font-weight:700; font-size:1.1rem; box-shadow:0 4px 12px rgba(30,58,138,0.2);">
        Total Penalties: RM <?php echo number_format($total_penalties, 2); ?>
    </div>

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
    </div>

        <?php if ($action_message !== ''): ?>
            <div style="background:#fef2f2;color:#991b1b;padding:12px 16px;border-radius:8px;margin-top:16px;">
                <?php echo htmlspecialchars($action_message, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php elseif (($_GET['status'] ?? '') === 'settled'): ?>
            <div style="background:#dcfce7;color:#166534;padding:12px 16px;border-radius:8px;margin-top:16px;">Penalty settlement recorded.</div>
        <?php endif; ?>

        <div class="content-body" style="margin-top: 20px;">
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Penalty ID</th>
                            <th>Booking ID</th>
                            <th>Customer Name</th>
                            <th>Overdue Duration (Hours)</th>
                            <th>Fine Amount Issued</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($penalties && $penalties->num_rows > 0): ?>
                            <?php while($p = $penalties->fetch_assoc()): ?>
                            <tr>
                                <td><strong>#<?php echo $p['penalty_id']; ?></strong></td>
                                <td>#<?php echo $p['booking_id']; ?></td>
                                <td><?php echo htmlspecialchars($p['user_name']); ?></td>
                                <td><span style="color:#dc2626; font-weight:600;"><?php echo number_format($p['late_hours'], 2); ?> Hours Overdue</span></td>
                                <td style="font-weight:600; color:#dc2626;">RM <?php echo number_format($p['penalty_amount'], 2); ?></td>
                                <td>
                                    <span class="badge <?php echo ($p['payment_status'] == 'Paid') ? 'badge-paid' : 'badge-refunded'; ?>">
                                        <?php echo htmlspecialchars($p['payment_status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if($p['payment_status'] !== 'Paid'): ?>
                                        <form method="POST" style="margin:0;" onsubmit="return confirm('Confirm settlement of fine collection? Only use this after payment has actually been received.');">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                                            <input type="hidden" name="penalty_id" value="<?php echo (int)$p['penalty_id']; ?>">
                                            <button type="submit" name="clear_penalty" class="btn-action btn-approve">
                                                <i class="fas fa-hand-holding-usd"></i> Settlement Done
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span style="color:#10b981; font-weight:600; font-size:12px;"><i class="fas fa-check-circle"></i> Settled / Cleared</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="text-align:center; color:#9ca3af;">No record data found.</td>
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