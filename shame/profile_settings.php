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
$success_msg = "";
$error_msg = "";

if (isset($_POST['update_profile'])) {
    $new_name = trim($_POST['full_name']);
    $new_email = trim($_POST['email']);
    $new_phone = trim($_POST['phone']);

    $license_image_sql = "";
    $license_image_path = "";

    if (isset($_FILES['license_image']) && $_FILES['license_image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = "uploads/licenses/";

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $allowed = ['jpg', 'jpeg', 'png'];
        $ext = strtolower(pathinfo($_FILES['license_image']['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed)) {
            $error_msg = "Only JPG, JPEG and PNG license images are allowed.";
        } else {
            $fileName = time() . "_" . uniqid() . "." . $ext;
            $targetFile = $uploadDir . $fileName;

            if (move_uploaded_file($_FILES['license_image']['tmp_name'], $targetFile)) {
                $license_image_path = $targetFile;
                $license_image_sql = ", license_image = ?, verify_status = 'PENDING'";
            } else {
                $error_msg = "Failed to upload license image. Please try again.";
            }
        }
    }

    if (empty($error_msg)) {
        if (!empty($license_image_sql)) {
            $stmt = $conn->prepare("UPDATE user SET user_name = ?, user_email = ?, user_phone = ? $license_image_sql WHERE user_id = ?");
            $stmt->bind_param("sssss", $new_name, $new_email, $new_phone, $license_image_path, $user_id);
        } else {
            $stmt = $conn->prepare("UPDATE user SET user_name = ?, user_email = ?, user_phone = ? WHERE user_id = ?");
            $stmt->bind_param("ssss", $new_name, $new_email, $new_phone, $user_id);
        }

        if ($stmt->execute()) {
            $_SESSION['user_name'] = $new_name;

            if (!empty($license_image_path)) {
                $success_msg = "Profile updated successfully! Your new license image is now pending admin verification.";
            } else {
                $success_msg = "Profile updated successfully!";
            }
        } else {
            $error_msg = "Failed to update profile.";
        }

        $stmt->close();
    }
}

$user_q = $conn->prepare("SELECT user_name, user_email, user_phone, verify_status, license_image FROM user WHERE user_id = ?");
$user_q->bind_param("s", $user_id); 
$user_q->execute();
$user_data = $user_q->get_result()->fetch_assoc();
$user_q->close();

$profile_status = $user_data['verify_status'] ?? 'PENDING'; 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile Settings - SHAME Rental</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    
    <style>
        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            font-size: 12px;
            font-weight: 600;
            border-radius: 4px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .status-verified { background-color: #e6f4ea; color: #137333; border: 1px solid #c4eed0; }
        .status-pending { background-color: #fef7e0; color: #b06000; border: 1px solid #ffeab6; }
        .status-rejected, .status-suspended { background-color: #fce8e6; color: #c5221f; border: 1px solid #fad2cf; }

        .license-preview {
            margin-top: 10px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 10px;
            background: #f9fafb;
        }

        .license-preview img {
            max-width: 220px;
            height: auto;
            border-radius: 6px;
            display: block;
            margin-top: 8px;
        }
    </style>
</head>
<body class="dashboard-layout">

<?php include 'components/sidebar.php'; ?>

<div class="main-content">
    <div class="header">
        <h1>Profile Settings</h1>
        
        <div class="user-dropdown">
            <button onclick="toggleDropdown()" class="profile-btn">
                Hi, <?php echo htmlspecialchars(explode(' ', $user_data['user_name'] ?? 'User')[0]); ?>
                <i class="fas fa-chevron-down" style="font-size: 10px;"></i>
            </button>
            <div id="myDropdown" class="dropdown-content">
                <a href="profile_settings.php"><i class="fas fa-user-cog"></i> Profile Settings</a>
                <a href="#" class="delete-opt" id="openDeleteModal">
                <i class="fas fa-trash-alt"></i> Delete Account
                </a>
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

            <?php if($error_msg): ?>
                <div class="alert" style="background-color: #fce8e6; color: #c5221f; padding: 12px; border-radius: 6px; margin-bottom: 20px; font-weight: 500; font-size: 14px;">
                    <?php echo htmlspecialchars($error_msg); ?>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <div class="input-group" style="margin-bottom: 22px;">
                    <label style="display: block; margin-bottom: 6px; color: #4b5563;">Account Verification Status</label>
                    <span class="status-badge status-<?php echo strtolower($profile_status); ?>">
                        <i class="fas <?php echo strtolower($profile_status) === 'verified' ? 'fa-check-circle' : 'fa-shield-alt'; ?>" style="margin-right: 4px;"></i> 
                        <?php echo htmlspecialchars($profile_status); ?>
                    </span>
                    <small style="color: #9ca3af; font-size: 11px; margin-top: 4px; display: block;">
                        If you change your driving license image, your verification status will return to PENDING.
                    </small>
                </div>

                <hr style="border: 0; border-top: 1px solid #e5e7eb; margin-bottom: 20px;">

                <div class="input-group">
                    <label>IC Number</label>
                    <input type="text" value="<?php echo htmlspecialchars($user_id); ?>" readonly style="background-color: #f3f4f6; color: #4b5563; cursor: not-allowed; font-weight: 600;">
                </div>

                <div class="input-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" value="<?php echo htmlspecialchars($user_data['user_name'] ?? ''); ?>" required>
                </div>

                <div class="input-group">
                    <label>Email</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($user_data['user_email'] ?? ''); ?>" required>
                </div>

                <div class="input-group">
                    <label>Phone</label>
                    <input type="text" name="phone" value="<?php echo htmlspecialchars($user_data['user_phone'] ?? ''); ?>" required>
                </div>

                <div class="input-group">
                    <label>Driving License Image</label>
                    <input type="file" name="license_image" accept=".jpg,.jpeg,.png,image/jpeg,image/png">

                    <?php if (!empty($user_data['license_image'])): ?>
                        <div class="license-preview">
                            <small style="color:#6b7280;">Current uploaded license:</small>
                            <img src="<?php echo htmlspecialchars($user_data['license_image']); ?>" alt="Current License Image">
                        </div>
                    <?php else: ?>
                        <small style="color:#9ca3af;">No license image uploaded yet.</small>
                    <?php endif; ?>
                </div>

                <button type="submit" name="update_profile" class="save-btn">Save Changes</button>
            </form>
        </div>
    </div>
</div>
<div id="deleteAccountModal" class="delete-modal-overlay">
    <div class="delete-modal-box">
        <div class="delete-modal-icon-wrap">
            <i class="fas fa-exclamation-triangle"></i>
        </div>

        <h2>Delete Account Permanently?</h2>
        <p>Are you sure? This action cannot be undone. All your bookings and account data will be deleted.</p>

        <div class="delete-modal-btns">
            <button type="button" class="delete-modal-btn btn-cancel-delete" id="closeDeleteModal">
                Cancel
            </button>

            <a href="delete_account.php"
               class="delete-modal-btn btn-confirm-delete"
               style="flex:1;text-align:center;text-decoration:none;">
                Yes, Delete
            </a>
        </div>
    </div>
</div>
<div id="logoutConfirmationModal" class="delete-modal-overlay">
    <div class="delete-modal-box">

        <div class="delete-modal-icon-wrap" style="background:#fee2e2;">
            <i class="fas fa-sign-out-alt" style="color:#ef4444;"></i>
        </div>

        <h2>Confirm Logout</h2>

        <p>Are you sure you want to log out?</p>

        <div class="delete-modal-btns">

            <button
                type="button"
                class="delete-modal-btn btn-cancel-delete"
                id="closeLogoutModal">
                Stay Logged In
            </button>

            <a href="logout.php"
               class="delete-modal-btn btn-confirm-delete"
               style="flex:1;text-align:center;text-decoration:none;background:#ef4444;">
                Log Out
            </a>

        </div>

    </div>
</div>
<script>
function toggleDropdown() { 
    document.getElementById("myDropdown").classList.toggle("show"); 
}

document.addEventListener("DOMContentLoaded", function() {
    const openDeleteModal = document.getElementById("openDeleteModal");
    const closeDeleteModal = document.getElementById("closeDeleteModal");
    const deleteModal = document.getElementById("deleteAccountModal");

    openDeleteModal.addEventListener("click", function(e) {
        e.preventDefault();
        document.getElementById("myDropdown").classList.remove("show");
        deleteModal.style.display = "flex";
    });

    closeDeleteModal.addEventListener("click", function() {
        deleteModal.style.display = "none";
    });

    window.addEventListener("click", function(event) {
        if (!event.target.closest(".profile-btn")) {
            document.getElementById("myDropdown").classList.remove("show");
        }

        if (event.target === deleteModal) {
            deleteModal.style.display = "none";
        }
    });
    const openLogoutBtn = document.getElementById("openLogoutModal");
const closeLogoutBtn = document.getElementById("closeLogoutModal");
const logoutModal = document.getElementById("logoutConfirmationModal");

if (openLogoutBtn && logoutModal) {
    openLogoutBtn.addEventListener("click", function(e) {
        e.preventDefault();
        logoutModal.style.display = "flex";
    });
}

if (closeLogoutBtn) {
    closeLogoutBtn.addEventListener("click", function() {
        logoutModal.style.display = "none";
    });
}
});
</script>
</body>
</html>