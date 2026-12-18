<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'admin_auth.php';
include 'Config.php';

$admin_id = $_SESSION['user_id'] ?? '060220040077'; 
$admin_q = $conn->prepare("SELECT user_name FROM user WHERE user_id = ? AND role = 'admin'");
$admin_q->bind_param("s", $admin_id); 
$admin_q->execute();
$admin_data = $admin_q->get_result()->fetch_assoc();
$admin_q->close();

$adminName = $admin_data['user_name'] ?? $_SESSION['admin_name'] ?? 'Admin';
$firstName = htmlspecialchars(explode(' ', $adminName)[0]);

/* Refund denial is a one-way, POST-only admin action. */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];
$action_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['deny_refund'])) {
    $posted_token = (string)($_POST['csrf_token'] ?? '');
    $refund_id_post = filter_input(INPUT_POST, 'refund_id', FILTER_VALIDATE_INT);

    if (!hash_equals($csrf_token, $posted_token)) {
        $action_message = 'Security check failed. Please refresh and try again.';
    } elseif (!$refund_id_post || $refund_id_post < 1) {
        $action_message = 'Invalid refund reference.';
    } else {
        try {
            $conn->begin_transaction();
            $lock = $conn->prepare("SELECT refund_status FROM refund WHERE refund_id = ? FOR UPDATE");
            $lock->bind_param('i', $refund_id_post);
            $lock->execute();
            $refund_row = $lock->get_result()->fetch_assoc();
            $lock->close();

            if (!$refund_row) {
                throw new RuntimeException('Refund record not found.');
            }
            if ($refund_row['refund_status'] !== 'Pending') {
                throw new RuntimeException('Only pending refunds can be denied.');
            }

            $update = $conn->prepare("UPDATE refund SET refund_status = 'Denied' WHERE refund_id = ? AND refund_status = 'Pending'");
            $update->bind_param('i', $refund_id_post);
            $update->execute();
            $update->close();
            $conn->commit();
            header('Location: admin_refunds.php?status=refund_denied');
            exit();
        } catch (Throwable $e) {
            $conn->rollback();
            $action_message = $e instanceof RuntimeException ? $e->getMessage() : 'Unable to update this refund. Please try again.';
        }
    }
}

$query = "SELECT r.refund_id, r.remaining_hours, r.refund_amount, r.refund_reason, 
                 r.refund_status, r.booking_id, u.user_name 
          FROM refund r
          JOIN booking b ON b.booking_id = r.booking_id
          JOIN user u ON b.user_id = u.user_id
          ORDER BY r.refund_id DESC";
$refunds = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Refunds - SHAME Rental</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="dashboard-layout">
    <?php include 'admin_sidebar.php'; ?>

    <div class="main-content">
        <div class="header">
            <div class="header-title">
                <h1>Refund Dispatch Desk</h1>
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

        <?php if ($action_message !== ''): ?>
            <div style="background:#fef2f2;color:#991b1b;padding:14px 18px;border-radius:8px;margin-bottom:18px;">
                <?php echo htmlspecialchars($action_message, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php elseif (isset($_GET['status']) && $_GET['status'] === 'refund_denied'): ?>
            <div style="background:#dcfce7;color:#166534;padding:14px 18px;border-radius:8px;margin-bottom:18px;border:1px solid #bbf7d0;">Refund denied successfully.</div>
        <?php elseif (isset($_GET['status']) && $_GET['status'] === 'refund_completed'): ?>
            <div style="background:#dcfce7; color:#166534; padding:14px 18px; border-radius:8px; margin-bottom:18px; border:1px solid #bbf7d0;">
                <i class="fas fa-check-circle"></i> Refund transfer completed successfully.
            </div>
        <?php endif; ?>

        <div class="content-body" style="margin-top: 20px;">
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Refund ID</th>
                            <th>Linked Booking</th>
                            <th>Payee Name</th>
                            <th>Remaining Time</th>
                            <th>Reason</th>
                            <th>Refund Amount</th>
                            <th>Current Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if($refunds && $refunds->num_rows > 0): ?>
                            <?php while($r = $refunds->fetch_assoc()): ?>
                            <tr>
                                <td><strong>#<?php echo $r['refund_id']; ?></strong></td>
                                <td>#<?php echo $r['booking_id']; ?></td>
                                <td><?php echo htmlspecialchars($r['user_name']); ?></td>
                                <td><?php echo number_format($r['remaining_hours'], 2); ?> Hours</td>

                                <td>
                                    <small class="badge" style="background:#f1f5f9; color:#475569;">
                                        <?php echo htmlspecialchars($r['refund_reason']); ?>
                                    </small>
                                </td>

                                <td style="font-weight:600; color:#2563eb;">
                                    RM <?php echo number_format($r['refund_amount'], 2); ?>
                                </td>

                                <td>
                                    <span class="badge <?php 
                                        echo ($r['refund_status'] == 'Completed') ? 'badge-paid' : 
                                             (($r['refund_status'] == 'Pending') ? 'badge-pending' : 'badge-refunded'); 
                                    ?>">
                                        <?php echo htmlspecialchars($r['refund_status']); ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if ($r['refund_status'] === 'Pending'): ?>
                                       <div style="display:flex; gap:8px; justify-content:center; align-items:center;">
    <a href="admin_process_refund.php?refund_id=<?php echo urlencode($r['refund_id']); ?>"
       class="btn-action btn-approve"
       title="Process Refund"
       style="width:36px; height:36px; display:flex; align-items:center; justify-content:center; padding:0;">
        <i class="fas fa-check"></i>
    </a>

    <form method="POST" style="margin:0;" onsubmit="return confirm('Deny this refund?');">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="refund_id" value="<?php echo (int)$r['refund_id']; ?>">
        <button type="submit"
                name="deny_refund"
                class="btn-action btn-cancel"
                title="Deny Refund"
                style="width:36px; height:36px; display:flex; align-items:center; justify-content:center; padding:0;">
            <i class="fas fa-times"></i>
        </button>
    </form>
</div>
                                    <?php elseif ($r['refund_status'] === 'Completed'): ?>
                                        <span style="color:#10b981; font-weight:600; font-size:12px;">
                                            <i class="fas fa-check-circle"></i> Approve
                                        </span>
                                    <?php else: ?>
                                        <span style="color:#dc2626; font-weight:600; font-size:12px;">
                                            <i class="fas fa-ban"></i> Denied
                                        </span>
                                    <?php endif; ?>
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
            <div class="delete-modal-icon-wrap" style="background: #fee2e2;">
                <i class="fas fa-sign-out-alt" style="color: #ef4444;"></i>
            </div>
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
                openDeleteBtn.addEventListener('click', function(e) {
                    e.preventDefault();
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
                    logoutModal.style.display = 'flex';
                });
            }
            if (closeLogoutBtn) {
                closeLogoutBtn.addEventListener('click', function() {
                    logoutModal.style.display = 'none';
                });
            }
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>
